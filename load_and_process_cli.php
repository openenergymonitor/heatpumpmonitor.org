<?php

$dir = dirname(__FILE__);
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

logger("############################################");
logger("HeatpumpMonitor.org CLI: ".date("Y-m-d H:i:s"));
logger("############################################");
logger("Settings:");
logger("- directory: $dir");

$starttimer = time();

$single_system = false;
if (isset($argv[1])) {
    $single_system = (int) $argv[1];
    if ($single_system<1) {
        $single_system = false;
    } else {
        logger("- single system: $single_system");
    }
}
if (!$single_system) {
    logger("- all systems");
}

$reload = false;
if (isset($argv[2])) {
    if ($argv[2] == "all") {
        $reload = true;
        logger("- reload all");
    }
}
if (!$reload) {
    logger("- load new data only");
}

// Load all systems
$systemlist = $system->list_admin();

load_daily_stats($systemlist, $single_system, $reload);
//process_rolling_stats($systemlist, $single_system, $reload);
//process_monthly_stats($systemlist, $single_system, $reload);

function load_daily_stats($systemlist, $single_system, $reload) {
    global $user;
    
    $loaded_systems = 0;

    foreach ($systemlist as $row) {
        $systemid = $row->id;
        if ($single_system && $systemid!=$single_system) continue;
        
        $userid = (int) $row->userid;
        //if ($systemid<426) continue;
  
        if ($user_data = $user->get($userid)) {
            load_daily_stats_system($row, $reload);

            process_rolling_stats($systemlist, $systemid, $reload);
            process_monthly_stats($systemlist, $systemid, $reload);
            $loaded_systems ++;
        }
    }
    logger("- loaded systems: ".$loaded_systems);
}

function load_daily_stats_system($meta, $reload) {

    global $mysqli, $user, $system, $system_stats;

    $systemid = $meta->id;

    $url = parse_url($meta->url);
    $host = "";
    if (isset($url['host'])) {
        $host = $url['host'];
    }

    logger("----------------------------------");
    logger("System: ".$meta->id.", Host: ".$host);
    logger("----------------------------------");

    if ($reload !== false) {
        // Clearing daily data on data server
        $result = $system_stats->clear_daily($systemid);
        if ($result['success']) {
            logger("- daily data cleared");
        } else {
            logger(json_encode($result));
            logger("- error clearing daily data");
            return false;
        }
    }

    for ($i=0; $i<1000; $i++) {
        $result = $system_stats->process_data($systemid,10);
        if ($result['success']) {
            if ($result['data']->days_left <= 0) {
                logger("- total days: ".$result['data']->days.", processed: ".$result['data']->days_processed.", remaining: ".$result['data']->days_left);

                // Enable daily mode in dashboard
                $system_stats->enable_daily_mode($systemid);

                break;
            } else {
                logger("- days left: ".$result['data']->days_left);
                sleep(1);
            }
        } else {
            logger(json_encode($result));
            logger("- error processing daily data");
            return false;
        }
    }

    // get data period
    $result = $system_stats->get_data_period($systemid);

    if (!$result['success']) {
        logger("- error loading data period");
        return false;
    } else {
        logger("- data period: ".$result['data']->days." days");
    }

    if ($reload !== false) {
        clear_system_stats($systemid);
    }
}
