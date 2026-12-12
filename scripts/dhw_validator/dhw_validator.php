<?php

/**
 * Compare a system's own hot-water flag (heatpump_dhw) with the predicted one (dhw_predicted, from
 * analysis/dhw_detection): how much electricity and heat each puts down to hot water, and where they
 * agree. Read only: changes nothing.
 *
 * Both flags split the energy with the myheatpump app's own rule (see dhw_validator.c), so the hot
 * water figures are what the daily stats would show with either flag. The predicted flag is a
 * prediction, not a measurement.
 *
 * One total, over the time both hot-water feeds cover: from the later start to the earlier end.
 *
 * Usage (from the HPM folder, after make -C scripts/dhw_validator):
 *   php scripts/dhw_validator/dhw_validator.php 927
 *
 * The app, its owner and the feeds all come from the system id.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
define('EMONCMS_EXEC', 1);

const EMONCMS_DIR = '/var/www/emoncms';
const HPM_DIR = '/opt/openenergymonitor/heatpumpmonitor';
const VALIDATOR_BIN = __DIR__ . '/dhw_validator';
const TIMEZONE = 'Europe/London';
const STARTING_POWER = 100;         // W, when the app config has none, as the daily stats
const ENGINE_PHPFINA = 5;
const PRED_TAG = 'heatpumpmonitor';
const PRED_NAME = 'dhw_predicted';
const USAGE = "usage: php scripts/dhw_validator/dhw_validator.php SYSTEM_ID\n";
const CHUNK_S = 86400;              // the scanner reads a day at a time at most
// The scanner's parts, each [s, e, h]: see dhw_validator.c
const PARTS = ['run', 'm', 'p', 'both', 'm_only', 'p_only', 'neither', 'm_missing', 'p_missing'];

require HPM_DIR . '/scripts/feed_scan/phpfina_reader.php';

$systemId = parseArguments($argv);
if (!is_executable(VALIDATOR_BIN)) {
    exit('not built: make -C ' . __DIR__ . "\n");
}
$appId = loadAppId($systemId);

// emoncms, as analysis/dhw_detection/scripts/dhw_feed.php: process_settings.php defines $settings
// as a global, so it is required at the top level.
chdir(EMONCMS_DIR);
require 'process_settings.php';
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
$dataDir = $settings['feed']['phpfina']['datadir'];

try {
    $app = loadApp($mysqli, $appId);
    $feeds = findFeeds($mysqli, $dataDir, $app);
} catch (RuntimeException $e) {
    exit('ABORT: ' . $e->getMessage() . "\n");
}

$tz = new DateTimeZone(TIMEZONE);
// Both hot-water feeds, on the scanner's 10 s steps
$start = (int) ceil(max($feeds['dhw']->start_time, $feeds['pred']->start_time) / 10) * 10;
$end = (int) floor(min($feeds['dhw']->end_time, $feeds['pred']->end_time) / 10) * 10;
if ($end <= $start) {
    exit("the two hot-water feeds don't overlap\n");
}
$chunks = [];
for ($t = $start; $t < $end; $t += CHUNK_S) {
    $chunks[] = [$t, min($t + CHUNK_S, $end)];
}

echo "system $systemId, app $appId, userid $app->userId ($app->username)\n";
foreach ($feeds as $key => $f) {
    printf("  %-8s feed %-8d %3d s  %s to %s\n", $key, $f->id, $f->interval, local($f->start_time, $tz), local($f->end_time, $tz));
}
echo "  starting power $app->startingPower W\n";

$t = microtime(true);
$rows = runValidator($dataDir, $app->startingPower, $feeds, $chunks);
printf("scanned in %.1f s\n\n", microtime(true) - $t);
printSummary($rows, $start, $end, $tz);

// ------------------------------------------------------------------------------------------------

function parseArguments(array $argv): int
{
    if (count($argv) !== 2 || !ctype_digit($argv[1]) || (int) $argv[1] < 1) {
        exit(USAGE);
    }
    return (int) $argv[1];
}

/**
 * The system's emoncms app id, from HPM's system_meta. load_database.php reads HPM's settings and
 * creates $mysqli; inside this function its connection is local and closed on return.
 */
function loadAppId(int $systemId): int
{
    chdir(HPM_DIR . '/www');
    require 'Lib/load_database.php';
    $stmt = $mysqli->prepare('SELECT app_id FROM system_meta WHERE id = ?');
    $stmt->bind_param('i', $systemId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_object();
    $stmt->close();
    $mysqli->close();
    if (!$row || !$row->app_id) {
        exit("system $systemId not found, or it has no app\n");
    }
    return (int) $row->app_id;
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
    $config = json_decode($row->config);
    $startingPower = STARTING_POWER;
    if (isset($config->starting_power)) {
        $startingPower = max(0, (int) $config->starting_power);
    }
    return (object) [
        'userId' => (int) $row->userid,
        'username' => $row->username ?? '?',
        'config' => $config,
        'startingPower' => $startingPower,
    ];
}

/**
 * The feeds to compare, each checked to be a PHPFina feed on this server in the app owner's account.
 * The predicted flag is found by tag and name, as dhw_feed.php made it.
 */
function findFeeds(mysqli $mysqli, string $dataDir, object $app): array
{
    $ids = [
        'elec' => (int) ($app->config->heatpump_elec ?? 0),
        'heat' => (int) ($app->config->heatpump_heat ?? 0),
        'dhw' => (int) ($app->config->heatpump_dhw ?? 0),
    ];
    $stmt = $mysqli->prepare('SELECT id FROM feeds WHERE userid = ? AND tag = ? AND name = ?');
    $tag = PRED_TAG;
    $name = PRED_NAME;
    $stmt->bind_param('iss', $app->userId, $tag, $name);
    $stmt->execute();
    $found = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    if (count($found) !== 1) {
        throw new RuntimeException(count($found) . ' feeds ' . PRED_TAG . ':' . PRED_NAME . " in userid $app->userId, expected 1");
    }
    $ids['pred'] = (int) $found[0]['id'];
    $coolingId = (int) ($app->config->heatpump_cooling ?? 0);
    if ($coolingId > 0) {
        $ids['cooling'] = $coolingId;
    }

    $feeds = [];
    $stmt = $mysqli->prepare('SELECT userid, engine, server FROM feeds WHERE id = ?');
    foreach ($ids as $key => $id) {
        if ($id < 1) {
            throw new RuntimeException("the app has no $key feed");
        }
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_object();
        if (!$row) {
            throw new RuntimeException("$key feed $id not found");
        }
        if ((int) $row->userid !== $app->userId) {
            throw new RuntimeException("$key feed $id belongs to userid $row->userid, not the app's $app->userId");
        }
        if ((int) $row->engine !== ENGINE_PHPFINA || (int) $row->server !== 0) {
            throw new RuntimeException("$key feed $id is not a PHPFina feed on this server");
        }
        $meta = getmeta($dataDir, $id);
        if ($meta === false || $meta->npoints < 1) {
            throw new RuntimeException("$key feed $id has no data");
        }
        $meta->id = $id;
        $feeds[$key] = $meta;
    }
    $stmt->close();
    return $feeds;
}

/**
 * One row per chunk from dhw_validator: see dhw_validator.c for the fields.
 */
function runValidator(string $dataDir, int $startingPower, array $feeds, array $chunks): array
{
    $in = rtrim($dataDir, '/') . "/\n$startingPower\n" . count($feeds) . "\n";
    foreach ($feeds as $key => $f) {
        $in .= "$key $f->id $f->interval $f->start_time\n";
    }
    $in .= count($chunks) . "\n";
    foreach ($chunks as $d) {
        $in .= "$d[0] $d[1]\n";
    }

    $proc = proc_open([VALIDATOR_BIN], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($proc)) {
        exit("could not start " . VALIDATOR_BIN . "\n");
    }
    // dhw_validator reads all its input before writing any output
    fwrite($pipes[0], $in);
    fclose($pipes[0]);
    $rows = [];
    while (($line = fgets($pipes[1])) !== false) {
        $row = json_decode($line, true);
        if (!is_array($row)) {
            break;
        }
        $rows[] = $row;
    }
    fclose($pipes[1]);
    $err = trim(stream_get_contents($pipes[2]));
    fclose($pipes[2]);
    $status = proc_close($proc);
    if ($status !== 0 || count($rows) !== count($chunks)) {
        exit("dhw_validator failed" . ($err !== '' ? ": $err" : '') . "\n");
    }
    return $rows;
}

// ------------------------------------------------------------------------------------------------
// Output

/**
 * The rows summed. Each part is [s, e, h]; starts are summed too.
 */
function sumRows(array $rows): array
{
    $s = ['m_starts' => 0, 'p_starts' => 0];
    foreach (PARTS as $part) {
        $s[$part] = [0, 0.0, 0.0];
    }
    foreach ($rows as $r) {
        $s['m_starts'] += $r['m_starts'];
        $s['p_starts'] += $r['p_starts'];
        foreach (PARTS as $part) {
            for ($i = 0; $i < 3; $i++) {
                $s[$part][$i] += $r[$part][$i];
            }
        }
    }
    return $s;
}

function printSummary(array $rows, int $start, int $end, DateTimeZone $tz): void
{
    $s = sumRows($rows);
    $s['days'] = ($end - $start) / 86400;
    printf("overlap of both hot-water feeds: %s to %s, %.1f days\n", local($start, $tz), local($end, $tz), $s['days']);
    printf("running:             %8.1f kWh elec  %9.1f kWh heat  COP %s\n", $s['run'][1], $s['run'][2], ratio($s['run'][2], $s['run'][1]));
    foreach (['m' => 'hot water, measured', 'p' => 'hot water, predicted'] as $k => $name) {
        printf(
            "%-21s%8.1f kWh elec  %9.1f kWh heat  COP %s  %s of heat  %.0f h  %.1f starts/day\n",
            "$name:",
            $s[$k][1],
            $s[$k][2],
            ratio($s[$k][2], $s[$k][1]),
            $s['run'][2] > 0 ? sprintf('%.1f%%', 100 * $s[$k][2] / $s['run'][2]) : '-',
            $s[$k][0] / 3600,
            $s[$k . '_starts'] / $s['days']
        );
    }
    printf(
        "predicted - measured: %+.1f kWh elec (%s), %+.1f kWh heat (%s)\n\n",
        $s['p'][1] - $s['m'][1],
        pct($s['p'][1] - $s['m'][1], $s['m'][1]),
        $s['p'][2] - $s['m'][2],
        pct($s['p'][2] - $s['m'][2], $s['m'][2])
    );

    echo "agreement while running      heat kWh    elec kWh     hours\n";
    $names = ['both' => 'both hot water', 'm_only' => 'measured only', 'p_only' => 'predicted only', 'neither' => 'both space heating'];
    foreach ($names as $k => $name) {
        printf("  %-24s %10.1f  %10.1f  %8.1f\n", $name, $s[$k][2], $s[$k][1], $s[$k][0] / 3600);
    }
    foreach ([2 => 'by heat', 0 => 'by time'] as $i => $name) {
        $tp = $s['both'][$i];
        $precision = $tp + $s['p_only'][$i] > 0 ? $tp / ($tp + $s['p_only'][$i]) : null;
        $recall = $tp + $s['m_only'][$i] > 0 ? $tp / ($tp + $s['m_only'][$i]) : null;
        $f1 = $precision && $recall ? 2 * $precision * $recall / ($precision + $recall) : null;
        printf("  %-8s precision %s  recall %s  F1 %s\n", $name, num($precision), num($recall), num($f1));
    }
    printf(
        "running with no prediction: %.1f kWh heat (%.0f h); with no measured flag: %.1f kWh heat (%.0f h). Both counted as space heating, as the app does.\n",
        $s['p_missing'][2],
        $s['p_missing'][0] / 3600,
        $s['m_missing'][2],
        $s['m_missing'][0] / 3600
    );
    echo "The predicted flag is a prediction, not a measurement.\n";
}

function local(int $time, DateTimeZone $tz, string $format = 'Y-m-d H:i'): string
{
    return (new DateTime('@' . $time))->setTimezone($tz)->format($format);
}

function ratio(float $a, float $b): string
{
    return $b > 0 ? sprintf('%.2f', $a / $b) : '-';
}

function pct(float $a, float $b): string
{
    return $b > 0 ? sprintf('%+.1f%%', 100 * $a / $b) : '-';
}

function num(?float $v): string
{
    return $v === null ? '-' : sprintf('%.3f', $v);
}
