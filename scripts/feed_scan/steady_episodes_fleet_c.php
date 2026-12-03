<?php

// C-accelerated version of steady_episodes_fleet.php. The system list, feed
// lookups, scan window and database writes are the same PHP; the per-sample scan
// runs in steady_episodes_scan.c (about 30x faster), which this script calls once
// per system with the parameters below. The two give identical episodes; a change
// to the detection logic in steady_episodes_fleet.php must be made in the C too.
//
// Build the scanner once (and after any change to it), in this directory:
//   gcc -O2 -o steady_episodes_scan steady_episodes_scan.c -lm
//
// Fleet episode scan: detect stable steady-state episodes for every public
// system and write them to signature_episodes. The MID metering and H4
// metering-boundary filters are left commented out below so all systems are
// included; re-enable them to restrict the scan.
//
// The system list uses the same combined_meta_stats_query filters as
// find_homes_like_this / hstar_fleet.php. Public visibility (share + published)
// is enforced inside combined_meta_stats_query and cannot be overridden here.
// hstar_fleet's hp_type='Air Source' filter is intentionally NOT applied: that
// restriction exists for H*'s evaporator reconstruction, which this raw episode
// scan does not do.
//
// Each system's overlapping feed window is scanned at 10s resolution for periods
// of at least 10 minutes where the compressor is running (elec > MIN_ELEC) and
// flowT is stable. Stability splits the rolling 10 min flowT variation into its
// two causes: a line is fitted to each window, the stdev of the residuals around
// it (noise, which averages out in the means) must be below NOISE_MAX, and the
// fitted slope (trend, which biases them) must be below SLOPE_MAX. The whole
// episode's slope must also be below SLOPE_MAX. elec and heat must not ramp:
// their slope relative to their mean must be below POWER_SLOPE_MAX per window
// and over the episode (heat lags elec, so a ramp biases the COP). Each episode is
// collapsed to a single representative point (mean of each feed). Gaps shorter
// than FILL_MAX_S are forward-filled first (as in the myheatpump app), so a
// single dropped sample does not end an episode.
//
// Usage: php steady_episodes_fleet_c.php [max_systems] [--id=N]
//   max_systems  0 or omitted = all
//   --id=N       scan only system N (it must still match the filters)

$dir = dirname(__FILE__);
chdir($dir."/../../www");

define('EMONCMS_EXEC', 1);
require "Lib/load_database.php";
require $dir."/phpfina_reader.php";

require ("Modules/system/system_model.php");
$system = new System($mysqli);

require ("Modules/system/system_stats_model.php");
$system_stats = new SystemStats($mysqli,$system);

$max_systems = 0;
$only_id = 0;
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--id=(\d+)$/', $arg, $mt)) $only_id = (int) $mt[1];
    else if (is_numeric($arg)) $max_systems = (int) $arg;
    else die("Unknown option $arg\n");
}

// Episode detection parameters
define('WINDOW', 60);          // rolling window: 60 x 10s = 10 minutes
define('NOISE_MAX', 0.05);     // max flowT residual stdev about the window's fitted line (°C)
define('SLOPE_MAX', 0.3);      // max |flowT slope| per window and over the whole episode (°C/hour)
                               // (0.3 is ~2.3x the slope uncertainty of a 10 min window at 0.05 noise)
define('POWER_SLOPE_MAX', 30); // max |elec| and |heat| slope relative to their mean, per window and
                               // over the whole episode (%/hour). Heat lags elec by a minute or two,
                               // so a ramp biases the episode COP: 30 %/h x 1.5 min lag ~ 0.75%.
define('MIN_ELEC', 100);       // compressor running threshold (W)
define('BLOCK_SIZE', 86400);   // 10s samples read per block per feed (10 days, ~340kB)
define('MAX_EPISODES', 0);     // per-system cap for testing (0 = scan everything)
define('PHPFINA_DIR', "/var/opt/emoncms/phpfina/");
define('FILL_MAX_S', 60);      // forward-fill gaps shorter than this (s), e.g. one dropped 30s sample

define('SCAN_BIN', $dir."/steady_episodes_scan");
if (!is_executable(SCAN_BIN)) {
    die("Scanner not built: cd $dir && gcc -O2 -o steady_episodes_scan steady_episodes_scan.c -lm\n");
}

// 1. Pull the system list: all public systems (MID / H4 filters disabled).
//    (share/published are enforced inside combined_meta_stats_query.)
$query = array(
    'meta_filters' => array(
//        'mid_metering' => 1,
//        'metering_boundary_code' => 4
    ),
    'meta_fields' => array('id', 'hp_manufacturer', 'hp_model', 'hp_output'),
    'stats_fields' => array('combined_data_length'),
    'sort' => array('field' => 'combined_cop', 'order' => 'desc'),
    'stats_table' => 'system_stats_last365_v2'
);

$systems = $system_stats->combined_meta_stats_query($query);

if ($only_id) {
    $systems = array_values(array_filter($systems, function ($s) use ($only_id) { return (int) $s->id == $only_id; }));
    if (!count($systems)) die("System $only_id does not match the filters (public, MID, H4)\n");
}

$N = count($systems);
print "Systems matching filters (public, MID, H4): $N\n";
if ($max_systems > 0 && $N > $max_systems) {
    $systems = array_slice($systems, 0, $max_systems);
    $N = $max_systems;
    print "Limited to first $N (by combined_cop desc)\n";
}
print "\n";

// 2. Scan each system and write its episodes to signature_episodes.
$fleet_start = microtime(true);
$total_written = 0;
$scanned = 0;
$skipped = array();

foreach ($systems as $n => $s) {
    $system_id = (int) $s->id;
    printf("[%3d/%3d] %5d %-24s ", $n + 1, $N, $system_id,
        substr($s->hp_manufacturer." ".$s->hp_model, 0, 24));

    $r = scan_system_episodes($mysqli, $emoncms_mysqli, $system_id);
    if (!is_array($r)) {
        print "SKIP: $r\n";
        $skipped[$system_id] = $r;
        continue;
    }

    $written = signature_write($mysqli, $system_id, $r['episodes']);
    $total_written += $written;
    $scanned++;

    printf(" %5.0fd  episodes %5d  wrote %5d  stable %6.1fh (%4.1f%%)  %5.1fs\n",
        $r['scanned'] * 10 / 86400,
        count($r['episodes']), $written,
        $r['total_stable'] / 3600,
        $r['scanned'] > 0 ? 100 * $r['total_stable'] / ($r['scanned'] * 10) : 0,
        $r['elapsed']);
}

$elapsed = microtime(true) - $fleet_start;

// 3. Summary
print "\n";
print "Scanned $scanned systems, wrote $total_written episodes in ".round($elapsed, 1)."s, skipped ".count($skipped)."\n";
if (count($skipped)) {
    print "\nSkipped systems:\n";
    foreach ($skipped as $id => $reason) print "  $id: $reason\n";
}
print "\n";

// ---- Per-system scan ---------------------------------------------------
// Scan one system's overlapping feed window at 10s resolution, detecting stable
// episodes and collapsing each to a single representative point (mean of each
// feed). Returns an array of results (including 'episodes'), or an error string
// if the system cannot be scanned.
//
// Efficiency: feeds are read in large blocks (one fread + unpack per feed per
// ~10 days) and the rolling window uses a ring buffer with running sum and
// sum-of-squares, so the per-sample cost is O(1). The window's fitted slope and
// residual variance come from the running flowT sums (sum, sum of squares, sum
// of index x flowT); variance is compared against NOISE_MAX squared to avoid
// sqrt in the hot loop. Episode means are recovered
// by differencing running totals at episode start and end.
function scan_system_episodes($mysqli, $emoncms_mysqli, $system_id)
{
    // app id -> app config -> feed ids
    $result = $mysqli->query("SELECT app_id FROM system_meta WHERE id = $system_id");
    if (!$result || !($row = $result->fetch_object())) return "no system_meta row";

    $result = $emoncms_mysqli->query("SELECT * FROM app WHERE id = ".(int)$row->app_id);
    if (!$result || !($row = $result->fetch_object())) return "no app row";
    $app_config = json_decode($row->config);

    // phpfina feeds of interest (elec and flowT are required; the rest optional)
    $feeds_to_load = array(
        "heatpump_elec",
        "heatpump_heat",
        "heatpump_flowT",
        "heatpump_returnT",
        "heatpump_flowrate",
        "heatpump_outsideT",
        "heatpump_roomT"
    );
    $feedids = array();
    foreach ($feeds_to_load as $key) {
        if (isset($app_config->$key)) {
            $feedid = (int) $app_config->$key;
            $result = $emoncms_mysqli->query("SELECT id FROM feeds WHERE id = $feedid AND engine = 5");
            if ($result->num_rows > 0) $feedids[$key] = $feedid;
        }
    }
    if (!isset($feedids["heatpump_elec"]) || !isset($feedids["heatpump_flowT"])) {
        return "heatpump_elec and heatpump_flowT feeds required";
    }

    // Feeds with missing meta or no data abort the scan if required, and are
    // silently dropped if optional (so e.g. an empty roomT feed doesn't stop
    // the rest of the system's episodes being processed).
    $meta = array();
    foreach ($feedids as $key => $feedid) {
        $m = getmeta(PHPFINA_DIR, $feedid);
        if ($m === false || $m->npoints <= 0) {
            $reason = ($m === false) ? "missing meta for" : "empty feed";
            if ($key == "heatpump_elec" || $key == "heatpump_flowT") {
                return "$reason $key (feed $feedid)";
            }
            unset($feedids[$key]);
            continue;
        }
        $meta[$key] = $m;
    }

    // Scan window: overlap of the required feeds (elec, flowT) only. Optional
    // feeds read as NAN outside their own range and are excluded from the means,
    // so a short roomT or outsideT feed doesn't truncate the scan.
    $latest_start_time = 0;
    $earliest_end_time = PHP_INT_MAX;
    foreach (array("heatpump_elec", "heatpump_flowT") as $key) {
        $m = $meta[$key];
        if ($m->start_time > $latest_start_time) $latest_start_time = $m->start_time;
        if ($m->end_time < $earliest_end_time) $earliest_end_time = $m->end_time;
    }
    $npoints = intdiv($earliest_end_time - $latest_start_time, 10);
    if ($npoints <= 0) return "no overlapping feed data";

    // Run the C scanner over the window. Feeds are passed in $feedids order
    // with their meta, so it reads exactly what load_block() would.
    $params = implode(",", array_map(function ($v) { return sprintf("%.17g", $v); }, array(
        WINDOW, NOISE_MAX, SLOPE_MAX, POWER_SLOPE_MAX, MIN_ELEC, FILL_MAX_S, BLOCK_SIZE, MAX_EPISODES
    )));
    $cmd = array(SCAN_BIN, PHPFINA_DIR, (string) $latest_start_time, (string) $npoints, $params);
    $keys = array_keys($feedids);
    foreach ($keys as $key) {
        $m = $meta[$key];
        $cmd[] = sprintf("%s:%d:%d:%d:%d", $key, $feedids[$key], $m->interval, $m->start_time, $m->npoints);
    }

    $scan_start = microtime(true);

    // stdout is piped back; stderr (progress dots, errors) goes straight to the terminal
    $proc = proc_open($cmd, array(1 => array("pipe", "w"), 2 => STDERR), $pipes);
    if (!is_resource($proc)) return "could not start ".SCAN_BIN;
    $out = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $exit = proc_close($proc);
    if ($exit !== 0) return "scanner failed (exit $exit)";

    // E lines: one episode each; S line: summary. Empty fields are NAN.
    $num = function ($s) { return $s === "" ? NAN : (float) $s; };
    $episodes = array();
    $summary = false;
    foreach (explode("\n", $out) as $line) {
        if ($line === "") continue;
        $p = explode(",", $line);
        if ($p[0] === "E") {
            $e = array(
                "start_time" => (int) $p[1],
                "end_time"   => (int) $p[2],
                "duration"   => (int) $p[3]
            );
            $k = 4;
            foreach ($keys as $key) $e[$key] = $num($p[$k++]);
            $e["flowT_stdev"] = $num($p[$k++]);
            $e["flowT_slope"] = $num($p[$k++]);
            $e["dT"]          = $num($p[$k++]);
            $e["cop"]         = $num($p[$k++]);
            $episodes[] = $e;
        } else if ($p[0] === "S") {
            $summary = $p;
        }
    }
    if ($summary === false) return "scanner output has no summary line";

    return array(
        'episodes'      => $episodes,
        'scanned'       => (int) $summary[1],
        'npoints'       => $npoints,
        'total_stable'  => (int) $summary[2],
        'rejected_slope' => (int) $summary[3],
        'rejected_power' => (int) $summary[4],
        'elapsed'       => microtime(true) - $scan_start
    );
}

// Write episodes to the signature_episodes table. Existing rows for this system
// are removed first so the scan can be re-run idempotently. Inserts run inside a
// single transaction with a prepared statement for speed. Optional feed means and
// derived metrics that are missing or non-finite (NAN) are stored as NULL.
function signature_write($mysqli, $system_id, $episodes)
{
    $system_id = (int) $system_id;

    // finite value or null (NAN / INF -> NULL for nullable columns)
    $nn = function ($v) { return (isset($v) && is_finite($v)) ? $v : null; };

    $mysqli->query("DELETE FROM signature_episodes WHERE system_id = $system_id");

    $sql = "INSERT INTO signature_episodes
        (system_id, start_time, end_time, duration,
         elec, flowT, heat, returnT, flowrate, outsideT, roomT,
         dT, cop, flowT_stdev, flowT_slope)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        print "signature_write prepare failed: " . $mysqli->error . "\n";
        return 0;
    }

    // Bind variables (assigned per row below; bind_param binds by reference)
    $start_time = $end_time = $duration = 0;
    $elec = $flowT = $heat = $returnT = $flowrate = $outsideT = $roomT = null;
    $dT = $cop = $flowT_stdev = $flowT_slope = null;

    $stmt->bind_param(
        "iiiiddddddddddd",
        $system_id, $start_time, $end_time, $duration,
        $elec, $flowT, $heat, $returnT, $flowrate, $outsideT, $roomT,
        $dT, $cop, $flowT_stdev, $flowT_slope
    );

    $mysqli->begin_transaction();
    $written = 0;
    foreach ($episodes as $e) {
        $start_time  = (int) $e['start_time'];
        $end_time    = (int) $e['end_time'];
        $duration    = (int) $e['duration'];
        $elec        = $nn($e['heatpump_elec'] ?? null);
        $flowT       = $nn($e['heatpump_flowT'] ?? null);
        $heat        = $nn($e['heatpump_heat'] ?? null);
        $returnT     = $nn($e['heatpump_returnT'] ?? null);
        $flowrate    = $nn($e['heatpump_flowrate'] ?? null);
        $outsideT    = $nn($e['heatpump_outsideT'] ?? null);
        $roomT       = $nn($e['heatpump_roomT'] ?? null);
        $dT          = $nn($e['dT'] ?? null);
        $cop         = $nn($e['cop'] ?? null);
        $flowT_stdev = $nn($e['flowT_stdev'] ?? null);
        $flowT_slope = $nn($e['flowT_slope'] ?? null);
        $stmt->execute();
        $written++;
    }
    $mysqli->commit();
    $stmt->close();

    return $written;
}
