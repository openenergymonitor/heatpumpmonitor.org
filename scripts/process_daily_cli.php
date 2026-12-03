<?php

// Daily, rolling and monthly stats for systems whose data is on the emoncms
// this server runs (emoncms.org), processed directly rather than through the
// app's processdaily web requests that load_and_process_cli.php uses.
//
// The daily stats for each system run in process_daily_worker.php, as its own
// process inside emoncms, with function JIT (the daily processing is 2-3x
// faster with it, with identical results) and under nice, as this is a live
// server. Several systems can run at once. As each system's daily stats
// finish, its rolling and monthly stats are rebuilt here, with the same
// functions load_and_process_cli.php uses.
//
// Only systems whose url host matches the emoncms_host setting are processed;
// the rest still go through load_and_process_cli.php. Takes the same lock as
// load_and_process_cli.php, so the two never run at once.
//
// Usage: php scripts/process_daily_cli.php [systemid|0] [all] [--parallel=N]
//   systemid    one system (0 or omitted: every matching system)
//   all         reload: clear the daily stats and process every day again
//               (otherwise only days since the last one stored)
//   --parallel  systems processed at once (default 1)

$dir = dirname(__DIR__);
chdir("$dir/www");

$fp = fopen("/opt/openenergymonitor/heatpumpmonitor/hpmon.lock", "w");
if (! flock($fp, LOCK_EX | LOCK_NB)) { echo "Already running\n"; die; }

define('EMONCMS_EXEC', 1);
require "core.php";
require "Lib/load_database.php";

require("Modules/user/user_model.php");
$user = new User($mysqli, false);

require ("Modules/system/system_model.php");
$system = new System($mysqli);

require ("Modules/system/system_stats_model.php");
$system_stats = new SystemStats($mysqli,$system);

// process_rolling_stats, process_monthly_stats, clear_system_stats, logger
require "$dir/load_and_process_lib.php";

define('WORKER', __DIR__."/process_daily_worker.php");
define('WORKER_PHP', array(PHP_BINARY,
    "-d", "opcache.enable_cli=1", "-d", "opcache.jit=function", "-d", "opcache.jit_buffer_size=64M"));

$single_system = 0;
$reload = false;
$parallel = 1;
foreach (array_slice($argv, 1) as $arg) {
    if ($arg == "all") $reload = true;
    else if (preg_match('/^--parallel=(\d+)$/', $arg, $m)) $parallel = max(1, (int) $m[1]);
    else if (is_numeric($arg)) $single_system = (int) $arg;
    else die("Unknown option $arg\n");
}

$starttimer = time();

logger("############################################");
logger("HeatpumpMonitor.org daily stats (direct): ".date("Y-m-d H:i:s"));
logger("############################################");
logger("Settings:");
logger("- directory: $dir");
logger($single_system ? "- single system: $single_system" : "- all systems on this emoncms");
logger($reload ? "- reload all" : "- load new data only");
logger("- parallel: $parallel");

// Systems on this server's emoncms: url host matches emoncms_host (www. ignored)
$host_of = function ($url) {
    $host = strtolower((string) parse_url((string) $url, PHP_URL_HOST));
    return preg_replace('/^www\./', '', $host);
};
$emoncms_host = $host_of($settings['emoncms_host']);
logger("- emoncms host: $emoncms_host");

$systemlist = $system->list_admin();
$jobs = array();
foreach ($systemlist as $row) {
    if ($single_system && $row->id != $single_system) continue;
    if ($host_of($row->url) !== $emoncms_host) continue;
    if ((int) $row->app_id < 1) continue;
    if (!$user->get((int) $row->userid)) continue;
    $jobs[] = $row;
}
logger("- systems to process: ".count($jobs));
if ($single_system && !count($jobs)) {
    logger("System $single_system is not on $emoncms_host, has no app or no user: use load_and_process_cli.php");
}

// Run the workers, up to $parallel at once. Each one's output is a single
// line of JSON, so it is read once the worker has exited.
define('PROGRESS_S', 30);    // seconds between progress lines
$last_progress = microtime(true);

$running = array();
$done = 0;
$failed = array();
$days_total = 0;
$nice = is_executable("/usr/bin/nice") ? array("/usr/bin/nice", "-n", "10") : array();

while (count($jobs) || count($running)) {

    while (count($running) < $parallel && count($jobs)) {
        $row = array_shift($jobs);
        $cmd = array_merge($nice, WORKER_PHP, array(WORKER, (string) (int) $row->app_id));
        if ($reload) $cmd[] = "--clear";
        $proc = proc_open($cmd, array(1 => array("pipe", "w"), 2 => STDERR), $pipes);
        if (!is_resource($proc)) {
            logger("System {$row->id}: could not start the worker");
            $failed[$row->id] = "could not start the worker";
            continue;
        }
        stream_set_blocking($pipes[1], false);
        $running[] = array('row' => $row, 'proc' => $proc, 'out' => $pipes[1], 'buf' => "", 'start' => microtime(true));
    }

    usleep(100000);

    // Progress every PROGRESS_S: each running system's days saved so far (on a
    // reload the count starts from 0; otherwise it includes the days already stored)
    if (microtime(true) - $last_progress >= PROGRESS_S) {
        $last_progress = microtime(true);
        foreach ($running as $job) {
            $result = $emoncms_mysqli->query("SELECT COUNT(*) AS n FROM myheatpump_daily_stats WHERE `id`=".(int) $job['row']->app_id);
            $n = ($result && $r = $result->fetch_object()) ? (int) $r->n : 0;
            logger(sprintf("  ... system %d (app %d): %d days saved, %.0fs",
                $job['row']->id, $job['row']->app_id, $n, microtime(true) - $job['start']));
        }
    }

    foreach ($running as $k => $job) {
        $running[$k]['buf'] .= stream_get_contents($job['out']);
        $status = proc_get_status($job['proc']);
        if ($status['running']) continue;

        $buf = $running[$k]['buf'].stream_get_contents($job['out']);
        fclose($job['out']);
        proc_close($job['proc']);
        unset($running[$k]);

        $row = $job['row'];
        $systemid = (int) $row->id;
        $lines = array_values(array_filter(explode("\n", trim($buf)), 'strlen'));
        $result = count($lines) ? json_decode(end($lines), true) : null;

        if (!is_array($result) || empty($result['success'])) {
            // The worker's stderr (e.g. a stack trace) has already gone to the
            // terminal, so the log and summary keep only the first line
            $first = count($lines) ? trim($lines[0]) : "no output";
            $message = is_array($result) && isset($result['message']) ? $result['message'] : "worker failed: ".substr($first, 0, 200);
            logger("System $systemid (app {$row->app_id}): ERROR $message");
            $failed[$systemid] = $message;
            continue;
        }

        $days_total += $result['days_processed'];
        logger(sprintf("System %d (app %d): %d days processed in %.1fs",
            $systemid, $row->app_id, $result['days_processed'], microtime(true) - $job['start']));

        // Rolling and monthly stats from the new daily stats
        if ($reload) clear_system_stats($systemid);
        process_rolling_stats($systemlist, $systemid, $reload);
        process_monthly_stats($systemlist, $systemid, $reload);
        $done++;
    }
}

logger("----------------------------------");
logger("Systems processed: $done, days: $days_total, failed: ".count($failed).", time: ".(time() - $starttimer)."s");
foreach ($failed as $id => $message) logger("  $id: $message");
