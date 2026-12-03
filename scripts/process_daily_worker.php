<?php

// Daily stats for one myheatpump app, run directly in emoncms on the same
// machine. Started by process_daily_cli.php, once per system; it does what the
// app's cleardaily, processdaily and enabledailymode web actions do, without
// the web requests or their time limit.
//
// It loads emoncms (not heatpumpmonitor), so it runs as its own process: the
// two codebases both define a User class, $settings and EMONCMS_EXEC.
//
// Usage: php process_daily_worker.php <app_id> [--clear]
//   --clear  delete the app's daily stats first, so every day is processed
//            again (otherwise processing continues from the last day stored)
//
// Prints one line of JSON: success, app_id, cleared, days, days_processed,
// days_left, processing_time; or success false and a message.
// Emoncms is loaded from EMONCMS_DIR (default /var/www/emoncms).

if (php_sapi_name() != 'cli') die("This script can only be run from the command line\n");

function done($result) {
    print json_encode($result)."\n";
    exit($result['success'] ? 0 : 1);
}

$app_id = isset($argv[1]) ? (int) $argv[1] : 0;
if ($app_id < 1) done(array("success" => false, "message" => "usage: process_daily_worker.php <app_id> [--clear]"));
$clear = in_array("--clear", array_slice($argv, 2));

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

// cleardaily
if ($clear) {
    $mysqli->query("DELETE FROM myheatpump_daily_stats WHERE `id`='$app_id'");
}

// processdaily, with no time limit (a week, in seconds)
$result = $myheatpump->process_daily($app_id, 7 * 24 * 3600);
if (!$result['success']) done(array("success" => false, "message" => $result['message']));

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
    "days" => $result['days'],
    "days_processed" => $result['days_processed'],
    "days_left" => $result['days_left'],
    "processing_time" => $result['processing_time']
));
