<?php

/**
 * Make a hot-water flag feed with the longest history we can give it: the predicted flag
 * (heatpumpmonitor:dhw_predicted, from dhw_feed.php) up to the first reading of the system's own
 * heatpump_dhw feed, and that feed's own data, unchanged, from then on. It is written to a new feed in
 * the system owner's emoncms account, heatpumpmonitor:heatpump_dhw_with_prediction; neither source
 * feed is changed, and nor is the app's config.
 *
 * Run on the emoncms server, after dhw_feed.php has installed the predicted feed:
 *
 *   php scripts/dhw_merge_feed.php 927                # dry run: say what would happen, change nothing
 *   php scripts/dhw_merge_feed.php --apply 927        # create the feed if missing, write its data
 *
 * Each run rewrites the whole feed from the two sources (each file to a temp file, then renamed over
 * the old one), so it is up to date as of the run: run it again, e.g. from cron after dhw_feed.php,
 * to bring it forward. Like dhw_feed.php it writes the files directly, not through the feedqueue, so
 * the feed is not replicated; it can be made again from its sources at any time. It refuses to write
 * unless it runs as the owner of the PHPFina data folder, and refuses to write to a feed that is not
 * PHPFina at the measured feed's interval in the owner's account.
 *
 * The feed has the measured feed's interval. Before the switch it holds the prediction, which is a
 * prediction, not a measurement: 1 hot water, 0 not, NaN where there is none. Where the measured feed
 * has gaps after the switch, so does this feed.
 */

define('EMONCMS_EXEC', 1);

const EMONCMS_DIR = '/var/www/emoncms';
const HPM_DIR = '/opt/openenergymonitor/heatpumpmonitor';
const FEED_TAG = 'heatpumpmonitor';
const PRED_NAME = 'dhw_predicted';
const MERGED_NAME = 'heatpump_dhw_with_prediction';
const READ_CHUNK = 1 << 20;   // bytes
const USAGE = "usage: php scripts/dhw_merge_feed.php [--apply] SYSTEM_ID...\n";

// ------------------------------------------------------------------------------------------------
// Main
// ------------------------------------------------------------------------------------------------

$options = parseArguments($argv);
$apply = $options['apply'];

echo ($apply ? 'APPLY' : 'DRY RUN (add --apply to make changes)') . "\n";

$appIds = loadAppIds($options['systemIds']);

// emoncms, as dhw_feed.php: process_settings.php defines $settings as a global, so these are
// required at the top level.
chdir(EMONCMS_DIR);
require 'process_settings.php';
require 'Lib/EmonLogger.php';
require 'Modules/feed/feed_model.php';

$mysqli = @new mysqli(
    $settings['sql']['server'],
    $settings['sql']['username'],
    $settings['sql']['password'],
    $settings['sql']['database'],
    $settings['sql']['port']
);
if ($mysqli->connect_error) {
    exit("can't connect to the emoncms database\n");
}

$redis = new Redis();
$redis->connect('127.0.0.1');

$feed = new Feed($mysqli, $redis, $settings['feed']);
$dataDir = $settings['feed']['phpfina']['datadir'];

$uid = posix_geteuid();
$dataDirOwner = fileowner($dataDir);
echo "phpfina datadir: $dataDir\n";
echo "running as uid $uid, datadir owned by uid $dataDirOwner\n";
if ($apply && $uid !== $dataDirOwner) {
    exit("ABORT: run as the owner of $dataDir (uid $dataDirOwner), e.g. with sudo -u\n");
}

$failed = 0;
foreach ($options['systemIds'] as $systemId) {
    echo "\nsystem $systemId\n";
    try {
        if (!isset($appIds[$systemId])) {
            throw new RuntimeException('not in system_meta, or it has no app');
        }
        mergeSystem($appIds[$systemId], $mysqli, $feed, $dataDir, $apply);
    } catch (RuntimeException $e) {
        echo "  FAILED: {$e->getMessage()}\n";
        $failed++;
    }
}

$succeeded = count($options['systemIds']) - $failed;
echo "\n$succeeded of " . count($options['systemIds']) . ' ok' . ($apply ? '' : ' (dry run, nothing changed)') . "\n";
exit($failed > 0 ? 1 : 0);

// ------------------------------------------------------------------------------------------------
// Functions
// ------------------------------------------------------------------------------------------------

/**
 * @return array{apply: bool, systemIds: int[]}
 */
function parseArguments(array $argv): array
{
    $apply = false;
    $systemIds = [];
    for ($i = 1; $i < count($argv); $i++) {
        $arg = $argv[$i];
        if ($arg === '--apply') {
            $apply = true;
        } elseif (ctype_digit($arg) && (int) $arg > 0) {
            $systemIds[] = (int) $arg;
        } else {
            exit(USAGE);
        }
    }
    if (count($systemIds) === 0) {
        exit(USAGE);
    }
    return ['apply' => $apply, 'systemIds' => $systemIds];
}

/**
 * Each system's emoncms app id, from HPM's system_meta. load_database.php reads HPM's settings and
 * creates $mysqli; inside this function its connection is local and closed on return.
 *
 * @param int[] $systemIds
 * @return array<int, int> system id => app id
 */
function loadAppIds(array $systemIds): array
{
    chdir(HPM_DIR . '/www');
    require 'Lib/load_database.php';

    $appIds = [];
    $stmt = $mysqli->prepare('SELECT app_id FROM system_meta WHERE id = ?');
    foreach ($systemIds as $systemId) {
        $stmt->bind_param('i', $systemId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_object();
        if ($row && (int) $row->app_id > 0) {
            $appIds[$systemId] = (int) $row->app_id;
        }
    }
    $stmt->close();
    $mysqli->close();
    return $appIds;
}

/**
 * Check, and with $apply write, one system's merged hot-water feed.
 *
 * @throws RuntimeException when anything does not check out; nothing is written for that system
 */
function mergeSystem(int $appId, mysqli $mysqli, Feed $feed, string $dataDir, bool $apply): void
{
    $app = loadApp($mysqli, $appId);
    echo "  app $appId, owner userid $app->userId ($app->username)\n";

    $measuredId = (int) ($app->config->heatpump_dhw ?? 0);
    if ($measuredId < 1) {
        throw new RuntimeException('the app has no heatpump_dhw feed');
    }
    $measured = sourceFeed($mysqli, $dataDir, $measuredId, $app->userId, 'heatpump_dhw');
    $predId = findTagged($mysqli, $app->userId, PRED_NAME);
    if ($predId === null) {
        throw new RuntimeException('no ' . FEED_TAG . ':' . PRED_NAME . ' feed; run dhw_feed.php first');
    }
    $pred = sourceFeed($mysqli, $dataDir, $predId, $app->userId, PRED_NAME);
    foreach ([$measured, $pred] as $f) {
        echo "  $f->label: feed $f->id, $f->interval s, $f->npoints points, " . utc($f->start_time) . ' to ' . utc($f->end_time) . " UTC\n";
    }

    $interval = $measured->interval;
    $switch = firstReading($dataDir, $measured);
    if ($switch === null) {
        throw new RuntimeException('heatpump_dhw has no readings yet');
    }
    $start = intdiv($pred->start_time, $interval) * $interval;
    if ($start >= $switch) {
        throw new RuntimeException('the prediction starts no earlier than heatpump_dhw, so there is no history to add');
    }

    $predPoints = intdiv($switch - $start, $interval);
    $measuredFrom = intdiv($switch - $measured->start_time, $interval);
    $measuredPoints = $measured->npoints - $measuredFrom;
    $npoints = $predPoints + $measuredPoints;
    echo '  switch to heatpump_dhw at ' . utc($switch, 'Y-m-d H:i:s') . " UTC, its first reading\n";
    echo "  merged: $npoints points of $interval s from " . utc($start) . ' UTC: '
        . "$predPoints predicted, then $measuredPoints from heatpump_dhw\n";

    $mergedId = findTagged($mysqli, $app->userId, MERGED_NAME);
    if ($mergedId !== null) {
        checkTarget($mysqli, $feed, $mergedId, $app->userId, $interval);
    }

    if (!$apply) {
        $target = $mergedId ?? '<new id>';
        if ($mergedId === null) {
            echo '  would create feed ' . FEED_TAG . ':' . MERGED_NAME . " (PHPFina, $interval s) for userid $app->userId\n";
        } else {
            echo "  feed $mergedId exists (" . FEED_TAG . ':' . MERGED_NAME . ")\n";
        }
        $megabytes = round($npoints * 4 / 1e6, 1);
        echo "  would write $npoints points ($megabytes MB) to $dataDir$target.dat and .meta\n";
        return;
    }

    $data = predictedPart($dataDir, $pred, $start, $interval, $predPoints)
        . readBytes($dataDir, $measured, $measuredFrom, $measuredPoints);
    if (strlen($data) !== $npoints * 4) {
        throw new RuntimeException('built ' . strlen($data) . ' bytes, expected ' . ($npoints * 4));
    }

    if ($mergedId === null) {
        $mergedId = createFeed($feed, $app->userId, $interval);
    }
    writeFeed($feed, $dataDir, $mergedId, $start, $interval, $data);
}

function loadApp(mysqli $mysqli, int $appId): object
{
    $stmt = $mysqli->prepare('SELECT app.userid, app.config, users.username FROM app LEFT JOIN users ON users.id = app.userid WHERE app.id = ?');
    $stmt->bind_param('i', $appId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_object();
    $stmt->close();
    if (!$row) {
        throw new RuntimeException("app $appId not found");
    }
    return (object) [
        'userId' => (int) $row->userid,
        'username' => $row->username ?? '?',
        'config' => json_decode($row->config),
    ];
}

/**
 * The id of the user's feed with our tag and this name, or null if there is none.
 */
function findTagged(mysqli $mysqli, int $userId, string $name): ?int
{
    $tag = FEED_TAG;
    $stmt = $mysqli->prepare('SELECT id FROM feeds WHERE userid = ? AND tag = ? AND name = ?');
    $stmt->bind_param('iss', $userId, $tag, $name);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    if (count($rows) > 1) {
        throw new RuntimeException(count($rows) . " feeds $tag:$name in userid $userId, expected at most 1");
    }
    return count($rows) ? (int) $rows[0]['id'] : null;
}

/**
 * A feed to read from: PHPFina on this server, in the owner's account, with data.
 */
function sourceFeed(mysqli $mysqli, string $dataDir, int $id, int $userId, string $label): object
{
    $stmt = $mysqli->prepare('SELECT userid, engine, server FROM feeds WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_object();
    $stmt->close();
    if (!$row) {
        throw new RuntimeException("$label feed $id not found");
    }
    if ((int) $row->userid !== $userId) {
        throw new RuntimeException("$label feed $id belongs to userid $row->userid, not the app's $userId");
    }
    if ((int) $row->engine !== Engine::PHPFINA || (int) $row->server !== 0) {
        throw new RuntimeException("$label feed $id is not a PHPFina feed on this server");
    }
    $meta = readMeta($dataDir, $id);
    if ($meta->npoints < 1 || $meta->interval < 1) {
        throw new RuntimeException("$label feed $id has no data");
    }
    $meta->label = $label;
    return $meta;
}

/**
 * The feed we write to must be PHPFina on this server, in the owner's account, at the measured interval.
 */
function checkTarget(mysqli $mysqli, Feed $feed, int $id, int $userId, int $interval): void
{
    $stmt = $mysqli->prepare('SELECT engine, server FROM feeds WHERE id = ? AND userid = ?');
    $stmt->bind_param('ii', $id, $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_object();
    $stmt->close();
    if (!$row || (int) $row->engine !== Engine::PHPFINA || (int) $row->server !== 0) {
        throw new RuntimeException("feed $id exists but is not a PHPFina feed on this server");
    }
    $meta = $feed->get_meta($id);
    if ($meta && (int) $meta->interval !== $interval) {
        throw new RuntimeException("feed $id has interval $meta->interval, not heatpump_dhw's $interval");
    }
}

/**
 * Interval, start time and point count from a PHPFina feed's files, as the engine reads them.
 */
function readMeta(string $dataDir, int $id): object
{
    $bytes = @file_get_contents($dataDir . "$id.meta");
    if ($bytes === false || strlen($bytes) < 16) {
        throw new RuntimeException("feed $id has no meta file");
    }
    $u = unpack('Iinterval/Istart_time', substr($bytes, 8, 8));
    clearstatcache(true, $dataDir . "$id.dat");
    $npoints = intdiv((int) @filesize($dataDir . "$id.dat"), 4);
    return (object) [
        'id' => $id,
        'interval' => (int) $u['interval'],
        'start_time' => (int) $u['start_time'],
        'npoints' => $npoints,
        'end_time' => (int) $u['start_time'] + (int) $u['interval'] * ($npoints - 1),
    ];
}

/**
 * The time of the feed's first value that is not NaN, or null if it has none.
 */
function firstReading(string $dataDir, object $f): ?int
{
    $fh = fopen($dataDir . "$f->id.dat", 'rb');
    if (!$fh) {
        throw new RuntimeException("can't open feed $f->id");
    }
    $pos = 0;
    while ($pos < $f->npoints && ($chunk = fread($fh, READ_CHUNK)) !== false && $chunk !== '') {
        foreach (unpack('f*', $chunk) as $i => $v) {
            if (!is_nan($v)) {
                fclose($fh);
                return $f->start_time + ($pos + $i - 1) * $f->interval;
            }
        }
        $pos += intdiv(strlen($chunk), 4);
    }
    fclose($fh);
    return null;
}

/**
 * $n points of a feed's raw data from point $from.
 */
function readBytes(string $dataDir, object $f, int $from, int $n): string
{
    if ($n <= 0) {
        return '';
    }
    $bytes = file_get_contents($dataDir . "$f->id.dat", false, null, $from * 4, $n * 4);
    if ($bytes === false || strlen($bytes) !== $n * 4) {
        throw new RuntimeException("short read from feed $f->id");
    }
    return $bytes;
}

/**
 * The prediction on the merged feed's grid, $n points from $start: the predicted value at each step,
 * NaN where there is none. When the two intervals are the same, a straight copy.
 */
function predictedPart(string $dataDir, object $pred, int $start, int $interval, int $n): string
{
    $nan = pack('f', NAN);
    if ($interval === $pred->interval && $start === $pred->start_time) {
        $have = min($n, $pred->npoints);
        return readBytes($dataDir, $pred, 0, $have) . str_repeat($nan, $n - $have);
    }
    $values = unpack('f*', readBytes($dataDir, $pred, 0, $pred->npoints));
    $out = '';
    for ($k = 0; $k < $n; $k++) {
        $t = $start + $k * $interval;
        $p = intdiv($t - $pred->start_time, $pred->interval);
        $out .= ($t >= $pred->start_time && $p < $pred->npoints) ? pack('f', $values[$p + 1]) : $nan;
    }
    return $out;
}

function createFeed(Feed $feed, int $userId, int $interval): int
{
    $result = $feed->create($userId, FEED_TAG, MERGED_NAME, Engine::PHPFINA, (object) ['interval' => $interval]);
    if (!$result['success']) {
        throw new RuntimeException('create: ' . json_encode($result));
    }
    $feedId = (int) $result['feedid'];
    $meta = $feed->get_meta($feedId);
    if ((int) $meta->interval !== $interval) {
        throw new RuntimeException("created feed $feedId with interval $meta->interval, not $interval");
    }
    echo "  created feed $feedId (" . FEED_TAG . ':' . MERGED_NAME . ")\n";
    return $feedId;
}

/**
 * Write the data and its meta, check they read back, then set the feed's last time and value in
 * redis. Each file goes to a temp file and is renamed over the old one, data first, as dhw_feed.php.
 */
function writeFeed(Feed $feed, string $dataDir, int $feedId, int $start, int $interval, string $data): void
{
    $base = $dataDir . $feedId;
    $npoints = intdiv(strlen($data), 4);

    if (file_put_contents("$base.dat.tmp", $data) !== strlen($data)) {
        @unlink("$base.dat.tmp");
        throw new RuntimeException("could not write $base.dat.tmp");
    }
    $metaBytes = pack('I', 0) . pack('I', 0) . pack('I', $interval) . pack('I', $start);
    if (file_put_contents("$base.meta.tmp", $metaBytes) !== 16) {
        unlink("$base.dat.tmp");
        throw new RuntimeException("could not write $base.meta.tmp");
    }
    if (!rename("$base.dat.tmp", "$base.dat") || !rename("$base.meta.tmp", "$base.meta")) {
        throw new RuntimeException('rename failed');
    }

    clearstatcache();
    $meta = $feed->get_meta($feedId);
    if ((int) $meta->npoints !== $npoints || (int) $meta->start_time !== $start) {
        throw new RuntimeException("written feed reads back as $meta->npoints points from $meta->start_time");
    }

    // The last value that is not NaN, for the feed list
    for ($k = $npoints - 1; $k >= 0; $k--) {
        $v = unpack('f', substr($data, $k * 4, 4))[1];
        if (!is_nan($v)) {
            $feed->set_timevalue($feedId, $v, $start + $k * $interval);
            break;
        }
    }

    echo "  wrote feed $feedId: $meta->npoints points, " . utc($meta->start_time) . ' to ' . utc($meta->end_time) . " UTC\n";
}

function utc(?int $time, string $format = 'Y-m-d H:i'): string
{
    return $time === null ? '-' : gmdate($format, $time);
}
