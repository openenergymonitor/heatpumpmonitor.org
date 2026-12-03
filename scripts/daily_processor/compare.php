<?php

// Check the C daily processor against the app's own PHP, day by day, for one
// app: every value of every daily stats row must be the same. Run it after any
// change to myheatpump_process.php, mhp_daily.c or daily_processor.php.
// Read only: nothing is saved.
//
// Usage: php compare.php <app_id> [days] [config overrides as JSON]
//   days       from the start of the app's data (default: all)
//   overrides  change the app config for this run only, the same for both, to
//              reach other branches, e.g. '{"immersion_elec":625,"auto_detect_cooling":1}'
// Emoncms is loaded from EMONCMS_DIR (default /var/www/emoncms).

if (php_sapi_name() != 'cli') die("This script can only be run from the command line\n");

$app_id = isset($argv[1]) ? (int) $argv[1] : 0;
if ($app_id < 1) die("Usage: php compare.php <app_id> [days] [config overrides as JSON]\n");
$ndays = isset($argv[2]) ? (int) $argv[2] : 0;
$over = isset($argv[3]) ? json_decode($argv[3]) : null;

$emoncms_dir = getenv('EMONCMS_DIR') ?: "/var/www/emoncms";
require "$emoncms_dir/Lib/load_emoncms.php";
require_once "core.php";
require_once "Modules/app/app_model.php";
$appconfig = new AppConfig($mysqli, array());
require_once "Modules/feed/feed_model.php";
$settings['feed']['max_datapoints'] = 1200000;
$feed = new Feed($mysqli, $redis, $settings['feed']);
require_once "Modules/app/apps/OpenEnergyMonitor/myheatpump/myheatpump_process.php";
require_once "Modules/app/apps/OpenEnergyMonitor/myheatpump/myheatpump_model.php";
require __DIR__."/daily_processor.php";

$app = $appconfig->get_app_by_id($app_id);
if (!$app || $app->app != "myheatpump") die("app $app_id is not a myheatpump app\n");
if ($over) foreach ($over as $k => $v) $app->config->$k = $v;

$timezone = false;
$result = $mysqli->query("SELECT timezone FROM users WHERE id = ".(int) $app->userid);
if ($result && $row = $result->fetch_object()) $timezone = $row->timezone;
if (!$timezone || is_numeric($timezone) || $timezone == "UTC") $timezone = "Europe/London";
$mhp = new MyHeatPump($mysqli, $redis, $feed, $appconfig, $timezone);

$starting_power = 100;
if (isset($app->config->starting_power)) { $starting_power = (int) $app->config->starting_power; if ($starting_power < 0) $starting_power = 0; }

// Days as process_daily makes them, from the start of the data
$period = $mhp->get_data_period($app_id);
if ($period['start'] === false || $period['end'] === false) die("No data available\n");
$date = new DateTime(); $date->setTimezone(new DateTimeZone($timezone));
$date->setTimestamp($period['end']); $date->modify("midnight"); $date->modify("+1 day");
$end = $date->getTimestamp();
$date->setTimestamp($period['start']); $date->modify("midnight");
$days = array();
for ($time = $date->getTimestamp(); $time < $end && (!$ndays || count($days) < $ndays); $time = $date->getTimestamp()) {
    $days[] = array($time, $time + 3600 * 24);
    $date->modify("+1 day");
}

$phpfina_dir = $settings['feed']['phpfina']['datadir'] ?? null;
$reader = new MyHeatPumpFeedReader($feed, $phpfina_dir);
$feed_lines = mhp_c_feed_lines($app, $reader);
if (!is_array($feed_lines)) die("The C processor can't be used for this app: $feed_lines\n");
if (!is_executable(MHP_DAILY_BIN)) die("Not built: make -C ".__DIR__."\n");

// PHP, as it is
$t = microtime(true);
$rows_php = array();
foreach ($days as $d) $rows_php[] = $mhp->format_flat_keys(get_heatpump_stats($feed, $app, $d[0], $d[1], $starting_power, $timezone, $reader));
$t_php = microtime(true) - $t;

// C
$t = microtime(true);
$rows_c = array();
$ok = mhp_c_run($feed, $app, $reader, $feed_lines, $days, $starting_power, $phpfina_dir,
    function ($stats) use ($mhp, &$rows_c) { $rows_c[] = $mhp->format_flat_keys($stats); });
$t_c = microtime(true) - $t;
if ($ok !== true) die("C processor: $ok\n");

// Same keys, and values equal as the database stores them
$bad_days = 0; $bad_fields = array(); $nvals = 0;
foreach ($rows_php as $i => $a) {
    $b = $rows_c[$i] ?? array();
    $bad = false;
    foreach (array_unique(array_merge(array_keys($a), array_keys($b))) as $k) {
        $nvals++;
        $x = $a[$k] ?? null; $y = $b[$k] ?? null;
        $same = ($x === null && $y === null) || ($x !== null && $y !== null && (float) $x === (float) $y);
        if (!$same) {
            $bad = true;
            if (count($bad_fields) < 10) $bad_fields[] = "day {$a['timestamp']} $k: php ".var_export($x, true)." c ".var_export($y, true);
        }
    }
    if ($bad) $bad_days++;
}

// How often the less common branches were reached, so a match means something
$cnt = function ($f) use ($rows_php) { $n = 0; foreach ($rows_php as $r) if ($f($r)) $n++; return $n; };
printf("%d days, %d values: %s\n", count($rows_php), $nvals, $bad_days ? "$bad_days days DIFFER" : "all identical");
foreach ($bad_fields as $l) print "  $l\n";
printf("Days with: heat meter errors %d, cooling %d, water %d, compressor starts %d, elec quality < 100%% %d\n",
    $cnt(function ($r) { return ($r['error_air'] ?? null) !== null; }),
    $cnt(function ($r) { return ($r['cooling_data_length'] ?? 0) > 0; }),
    $cnt(function ($r) { return ($r['water_data_length'] ?? 0) > 0; }),
    $cnt(function ($r) { return ($r['combined_starts'] ?? 0) > 0; }),
    $cnt(function ($r) { return ($r['quality_elec'] ?? 100) < 100; }));
printf("PHP %.2f ms/day, C %.2f ms/day (including the PHP that finishes each day)\n",
    1000 * $t_php / max(1, count($days)), 1000 * $t_c / max(1, count($days)));
exit($bad_days ? 1 : 0);
