<?php

// Steps shared by load_and_process_cli.php and scripts/process_daily_cli.php:
// direct daily processing, and, once a system's daily stats are in
// myheatpump_daily_stats, its rolling (all, last 365/90/30/7 days) and monthly
// stats tables.
//
// They use the globals the including script sets up: $mysqli, $emoncms_mysqli,
// $user, $system, $system_stats and $starttimer.

// ---- Direct daily processing ------------------------------------------------
// For systems on the emoncms this machine runs, the daily stats are processed by
// scripts/process_daily_worker.php, started as its own process (it loads
// emoncms), instead of through the app's processdaily web requests. It uses the
// C daily processor where it can. It checks the system's read key against the
// app owner's in its emoncms before changing anything, so a machine whose local
// emoncms is not the system's host is refused and the web route is used.

define('DAILY_WORKER', __DIR__."/scripts/process_daily_worker.php");

function daily_host_of($url) {
    $host = strtolower((string) parse_url((string) $url, PHP_URL_HOST));
    return preg_replace('/^www\./', '', $host);
}

// Can this system's daily stats be processed directly here?
function direct_daily_possible($row) {
    global $settings;
    if ((int) $row->app_id < 1 || (string) $row->readkey === "") return false;
    if (daily_host_of($row->url) !== daily_host_of($settings['emoncms_host'])) return false;
    $emoncms_dir = getenv('EMONCMS_DIR') ?: "/var/www/emoncms";
    return is_file("$emoncms_dir/Lib/load_emoncms.php") && is_file(DAILY_WORKER);
}

// Start the worker for a system: function JIT (for the PHP path), under nice as
// this is a live server; the read key goes in the environment, not the command
// line. Returns array(process, stdout pipe) or false.
function start_daily_worker($row, $reload, $c_only = false) {
    $cmd = array();
    if (is_executable("/usr/bin/nice")) $cmd = array("/usr/bin/nice", "-n", "10");
    $cmd = array_merge($cmd, array(PHP_BINARY,
        "-d", "opcache.enable_cli=1", "-d", "opcache.jit=function", "-d", "opcache.jit_buffer_size=64M",
        DAILY_WORKER, (string) (int) $row->app_id));
    if ($reload) $cmd[] = "--clear";
    if ($c_only) $cmd[] = "--c-only";
    $env = getenv();
    $env['HPMON_READKEY'] = (string) $row->readkey;
    $proc = proc_open($cmd, array(1 => array("pipe", "w"), 2 => STDERR), $pipes, null, $env);
    if (!is_resource($proc)) return false;
    return array($proc, $pipes[1]);
}

// The worker's result from its output: its JSON line, or a failure with the
// first line of whatever it printed (the rest has gone to the terminal)
function daily_worker_result($out) {
    $lines = array_values(array_filter(explode("\n", trim($out)), 'strlen'));
    $result = count($lines) ? json_decode(end($lines), true) : null;
    if (is_array($result)) return $result;
    $first = count($lines) ? trim($lines[0]) : "no output";
    return array("success" => false, "message" => "worker failed: ".substr($first, 0, 200));
}

// Run the worker for a system and wait for it
function run_daily_worker($row, $reload) {
    $w = start_daily_worker($row, $reload);
    if ($w === false) return array("success" => false, "message" => "could not start the worker");
    $out = stream_get_contents($w[1]);
    fclose($w[1]);
    proc_close($w[0]);
    return daily_worker_result($out);
}

// One line for the log: days, time and how they were computed
function daily_worker_summary($result) {
    if (!empty($result['skipped'])) return "skipped, not C (".($result['c_note'] ?? "").")";
    $engine = ($result['engine'] ?? "") == "c" ? "C" : "PHP".(!empty($result['c_note']) ? " (".$result['c_note'].")" : "");
    return $result['days_processed']." days processed in ".$result['processing_time']."s, $engine";
}

// Remove a system's rolling and monthly stats, before they are rebuilt on a
// reload (so months no longer in the daily data don't linger)
function clear_system_stats($systemid) {
    global $mysqli;
    $systemid = (int) $systemid;
    $mysqli->query("DELETE FROM system_stats_all_v2 WHERE `id`='$systemid'");
    $mysqli->query("DELETE FROM system_stats_last365_v2 WHERE `id`='$systemid'");
    $mysqli->query("DELETE FROM system_stats_last90_v2 WHERE `id`='$systemid'");
    $mysqli->query("DELETE FROM system_stats_last30_v2 WHERE `id`='$systemid'");
    $mysqli->query("DELETE FROM system_stats_last7_v2 WHERE `id`='$systemid'");
    $mysqli->query("DELETE FROM system_stats_monthly_v2 WHERE `id`='$systemid'");
}

function process_rolling_stats($systemlist, $single_system, $reload) {
    global $mysqli, $user, $system, $system_stats;

    $date = new DateTime();
    $date->setTimezone(new DateTimeZone('Europe/London'));
    $date->modify("midnight");
    $end = $date->getTimestamp()+(3600*24);

    $date->modify("-7 days");
    $start_last7 = $date->getTimestamp();

    $date->setTimestamp($end);
    $date->modify("-30 days");
    $start_last30 = $date->getTimestamp();

    $date->setTimestamp($end);
    $date->modify("-90 days");
    $start_last90 = $date->getTimestamp();

    $date->setTimestamp($end);
    $date->modify("-365 days");
    $start_last365 = $date->getTimestamp();

    require_once "Modules/system/design_estimates_model.php";
    $design_estimates = new DesignEstimates($system_stats, false, $mysqli);

    $processed_systems = 0;
    
    foreach ($systemlist as $row) {
        $systemid = $row->id;
        if ($single_system && $systemid!=$single_system) continue;
        
        $userid = (int) $row->userid;
        if ($user_data = $user->get($userid)) {

            $processed_systems ++;

            // ALL
            $stats = $system_stats->process_from_daily($systemid,false,false);
            if ($stats == false) continue;
            $mysqli->query("DELETE FROM system_stats_all_v2 WHERE id=$systemid");
            $system_stats->save_stats_table('system_stats_all_v2',$stats);
        
            // Last 365 days
            $stats = $system_stats->process_from_daily($systemid,$start_last365,$end);
            if ($stats == false) continue;
            $mysqli->query("DELETE FROM system_stats_last365_v2 WHERE id=$systemid");
            $system_stats->save_stats_table('system_stats_last365_v2',$stats);

            // MCS 031 fields in system_meta are based on the last 365 days
            $design_estimates->update_meta($systemid);

            // Last 90 days
            $stats = $system_stats->process_from_daily($systemid,$start_last90,$end);
            if ($stats == false) continue;
            $mysqli->query("DELETE FROM system_stats_last90_v2 WHERE id=$systemid");
            $system_stats->save_stats_table('system_stats_last90_v2',$stats);

            // Last 30 days
            $stats = $system_stats->process_from_daily($systemid,$start_last30,$end);
            if ($stats == false) continue;
            $mysqli->query("DELETE FROM system_stats_last30_v2 WHERE id=$systemid");
            $system_stats->save_stats_table('system_stats_last30_v2',$stats);

            // Last 7 days
            $stats = $system_stats->process_from_daily($systemid,$start_last7,$end);
            if ($stats == false) continue;
            $mysqli->query("DELETE FROM system_stats_last7_v2 WHERE id=$systemid");
            $system_stats->save_stats_table('system_stats_last7_v2',$stats);
            
                      
        }
    }
    logger("- processed rolling systems: ".$processed_systems);
}

function process_monthly_stats($systemlist, $single_system, $reload) {
    global $mysqli, $emoncms_mysqli, $user, $system, $system_stats;
    
    $date = new DateTime();
    $date->setTimezone(new DateTimeZone('Europe/London'));
    $date->modify("midnight");
    $end = $date->getTimestamp();

    $date->modify("-30 days");
    $start_last30 = $date->getTimestamp();

    $date->setTimestamp($end);
    $date->modify("-365 days");
    $start_last365 = $date->getTimestamp();

    $processed_systems = 0;
    
    foreach ($systemlist as $row) {
        $systemid = $row->id;
        if ($single_system && $systemid!=$single_system) continue;
        
        $userid = (int) $row->userid;
        if ($user_data = $user->get($userid)) {
            
            $appid = $system_stats->get_app_id($systemid);
            
            // Get earliest day of data for this system
            $result = $emoncms_mysqli->query("SELECT MIN(timestamp) AS start FROM myheatpump_daily_stats WHERE `id` = '$appid'");
            $row = $result->fetch_object();
            $data_start = $row->start;
            if ($data_start == null) {
                continue;
            }

            // Get last day of data for this system
            $result = $emoncms_mysqli->query("SELECT MAX(timestamp) AS end FROM myheatpump_daily_stats WHERE `id` = '$appid'");
            $row = $result->fetch_object();
            $data_end = $row->end;
            if ($data_end == null) {
                continue;
            }

            $date->setTimestamp($data_start);
            // modify to start of month
            $date->modify("midnight first day of this month");
            $start = $date->getTimestamp();
            $start_str = $date->format("Y-m-d");
            $date->modify("+1 month");
            $end = $date->getTimestamp();
            $end_str = $date->format("Y-m-d");

            // for each month
            while ($start < $data_end) {

                $stats = $system_stats->process_from_daily($systemid,$start,$end);
                if ($stats == false) {
                    logger("No data for system $systemid");
                    break;
                }
                
                $mysqli->query("DELETE FROM system_stats_monthly_v2 WHERE id=$systemid AND timestamp=$start");
                $system_stats->save_stats_table('system_stats_monthly_v2',$stats);

                $start = $end;
                $date->modify("+1 month");
                $end = $date->getTimestamp();
                $start_str = $end_str;
                $end_str = $date->format("Y-m-d");

            }
            
            $processed_systems ++;
        }
    }
    logger("- processed monthly systems: ".$processed_systems);

    global $starttimer;
    $elapsed = time()-$starttimer;
    logger("- time elapsed: ".$elapsed);
}

function logger($message) {
    print $message."\n";
}
