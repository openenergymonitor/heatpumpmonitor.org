<?php

// Daily stats for one myheatpump app, run directly in emoncms on the same
// machine. Started by process_daily_cli.php and load_and_process_cli.php, once
// per system; it does what the app's cleardaily, processdaily and
// enabledailymode web actions do, without the web requests or their time limit.
//
// The days are computed by the C daily processor (daily_processor/) when the
// app's sample feeds are all PHPFina and it is built, otherwise by the app's
// own PHP; the output says which ("engine"), and why not C ("c_note").
//
// Safety: HPMON_READKEY, the system's read key from heatpumpmonitor, must be
// the app owner's read key in this emoncms, so a machine whose local emoncms is
// not the one the system is on never writes to it. Checked before anything is
// changed.
//
// It loads emoncms (not heatpumpmonitor), so it runs as its own process: the
// two codebases both define a User class, $settings and EMONCMS_EXEC.
//
// Usage: HPMON_READKEY=<readkey> php process_daily_worker.php <app_id> [--clear] [--php|--c-only]
//   --clear   delete the app's daily stats first, so every day is processed
//             again (otherwise processing continues from the last day stored)
//   --php     use the app's PHP even where the C processor could be used
//   --c-only  skip the app (changing nothing, not even --clear) if the C
//             processor can't be used for it; and don't fall back to PHP if C
//             fails part way
//
// Prints one line of JSON: success, app_id, cleared, engine, c_note, days,
// days_processed, days_left, processing_time; or success false and a message
// (wrong_host true if the read key check failed: nothing was changed); or, with
// --c-only, success true, skipped true and c_note saying why.
// Emoncms is loaded from EMONCMS_DIR (default /var/www/emoncms).

if (php_sapi_name() != 'cli') die("This script can only be run from the command line\n");

function done($result) {
    print json_encode($result)."\n";
    exit($result['success'] ? 0 : 1);
}

$app_id = isset($argv[1]) ? (int) $argv[1] : 0;
if ($app_id < 1) done(array("success" => false, "message" => "usage: process_daily_worker.php <app_id> [--clear]"));
$clear = in_array("--clear", array_slice($argv, 2));
$force_php = in_array("--php", array_slice($argv, 2));
$c_only = in_array("--c-only", array_slice($argv, 2));
if ($force_php && $c_only) done(array("success" => false, "message" => "--php and --c-only together"));
$readkey = (string) getenv('HPMON_READKEY');
if ($readkey === "") done(array("success" => false, "message" => "HPMON_READKEY not set"));

$emoncms_dir = getenv('EMONCMS_DIR') ?: "/var/www/emoncms";
if (!is_file("$emoncms_dir/Lib/load_emoncms.php")) done(array("success" => false, "message" => "emoncms not found in $emoncms_dir"));

// Sets up $settings, $mysqli and $redis for emoncms, and moves into its directory
require "$emoncms_dir/Lib/load_emoncms.php";
// emoncms's shared functions (tr(), get(), ...), which the web front end always
// loads: virtual feeds, for one, read through the process module, which calls
// tr(). Only function definitions, as emoncms_mqtt.php also loads it
require_once "core.php";

require_once "Modules/app/app_model.php";
$appconfig = new AppConfig($mysqli, array());

$app = $appconfig->get_app_by_id($app_id);
if (!$app) done(array("success" => false, "message" => "app $app_id not found"));
if ($app->app != "myheatpump") done(array("success" => false, "message" => "app $app_id is not a myheatpump app"));

// Is this the emoncms the system is on? Its read key must be the app owner's.
$result = $mysqli->query("SELECT apikey_read FROM users WHERE id = ".(int) $app->userid);
$owner = $result ? $result->fetch_object() : null;
if (!$owner || !hash_equals((string) $owner->apikey_read, $readkey)) {
    done(array("success" => false, "wrong_host" => true, "message" => "read key does not match app $app_id's owner: the system is not on this emoncms"));
}

// The user's timezone, as the app controller works it out
$timezone = false;
$result = $mysqli->query("SELECT timezone FROM users WHERE id = ".(int) $app->userid);
if ($result && $row = $result->fetch_object()) $timezone = $row->timezone;
if (!$timezone || is_numeric($timezone) || $timezone == "UTC") $timezone = "Europe/London";

// Feed model with the app controller's datapoint limit
require_once "Modules/feed/feed_model.php";
$settings['feed']['max_datapoints'] = 1200000;
$feed = new Feed($mysqli, $redis, $settings['feed']);

require_once "Modules/app/apps/OpenEnergyMonitor/myheatpump/myheatpump_process.php";
require_once "Modules/app/apps/OpenEnergyMonitor/myheatpump/myheatpump_model.php";
$myheatpump = new MyHeatPump($mysqli, $redis, $feed, $appconfig, $timezone);

require_once __DIR__."/daily_processor/daily_processor.php";
$phpfina_dir = $settings['feed']['phpfina']['datadir'] ?? null;

// --c-only: skip, before anything is changed, if C can't be used
if ($c_only) {
    $why = mhp_c_unavailable($appconfig, $feed, $app_id, $phpfina_dir);
    if ($why !== null) done(array("success" => true, "skipped" => true, "app_id" => $app_id, "c_note" => $why,
        "days_processed" => 0, "processing_time" => 0));
}

// cleardaily
if ($clear) {
    $mysqli->query("DELETE FROM myheatpump_daily_stats WHERE `id`='$app_id'");
}

// processdaily, with no time limit: in C where it can be, otherwise (or if C
// fails part way, carrying on from the days it saved) the app's PHP
$engine = "php";
$c_note = null;
if ($force_php) {
    $c_note = "--php";
    $result = null;
} else {
    $result = mhp_c_process_daily($myheatpump, $appconfig, $feed, $mysqli, $app_id, $timezone, $phpfina_dir);
    if (is_string($result)) {
        $c_note = $result;
        $result = null;
    } else if (!empty($result['c_failed'])) {
        if ($c_only) done(array("success" => false, "message" => "C failed (".$result['message']."), ".$result['days_processed']." days saved", "c_note" => $result['message']));
        $c_note = $result['message'];
        $result = null;
    } else {
        $engine = "c";
    }
}
if ($result === null) {
    $result = $myheatpump->process_daily($app_id, 7 * 24 * 3600);   // a week, in seconds
}
if (!$result['success']) done(array("success" => false, "message" => $result['message'], "c_note" => $c_note));

// enabledailymode: set enable_process_daily in the app config if it is not set
$row = $mysqli->query("SELECT config FROM app WHERE `id`='$app_id'")->fetch_object();
$config = json_decode($row->config);
if (!isset($config->enable_process_daily)) {
    $config->enable_process_daily = true;
    $config = json_encode($config);
    $stmt = $mysqli->prepare("UPDATE app SET `config`=? WHERE `id`=?");
    $stmt->bind_param("si", $config, $app_id);
    $stmt->execute();
    $stmt->close();
}

done(array(
    "success" => true,
    "app_id" => $app_id,
    "cleared" => $clear,
    "engine" => $engine,
    "c_note" => $c_note,
    "days" => $result['days'],
    "days_processed" => $result['days_processed'],
    "days_left" => $result['days_left'],
    "processing_time" => $result['processing_time']
));
