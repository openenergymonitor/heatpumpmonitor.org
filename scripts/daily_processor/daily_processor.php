<?php

// C fast path for the myheatpump daily stats, for apps whose sample feeds are
// all PHPFina (mhp_daily.c does the per-sample work; this file does the rest).
// Runs inside emoncms: the caller has loaded emoncms, the Feed model and the
// myheatpump app (myheatpump_process.php and myheatpump_model.php).
//
// mhp_c_process_daily() does what MyHeatPump::process_daily() does, the same
// days and the same rows, with every day computed by one run of mhp_daily.
// mhp_c_finish() turns mhp_daily's sums and counts into what get_heatpump_stats()
// returns; its rounding and assembly are copied from the app's functions, so a
// change there must be made here (and in mhp_daily.c) too. compare.php checks
// the two still agree.

define('MHP_DAILY_BIN', __DIR__."/mhp_daily");

// The feeds get_heatpump_stats reads sample by sample
define('MHP_DAILY_KEYS', array("heatpump_elec", "heatpump_flowT", "heatpump_returnT", "heatpump_outsideT",
    "heatpump_roomT", "heatpump_heat", "heatpump_dhw", "heatpump_error", "heatpump_cooling",
    "immersion_elec", "boiler_heat"));

// mhp_daily's feed lines for an app, or a string saying why the C path can't
// be used (a feed that is not read straight from a PHPFina file)
function mhp_c_feed_lines($app, $reader) {
    $lines = array();
    foreach (MHP_DAILY_KEYS as $key) {
        if (!isset($app->config->$key) || !($app->config->$key > 0)) continue;
        $id = (int) $app->config->$key;
        $m = $reader->meta($id);
        if ($m === false) return "$key (feed $id) is not a PHPFina feed";
        $lines[] = "$key $id {$m->interval} {$m->start_time}";
    }
    if (!count($lines) || strpos($lines[0], "heatpump_elec ") !== 0) return "no heatpump_elec feed";
    return $lines;
}

// Run mhp_daily over $days (array of [start, end]) and call $on_day with each
// day's stats, as get_heatpump_stats returns them. Returns true, or an error string.
function mhp_c_run($feed, $app, $reader, $feed_lines, $days, $starting_power, $phpfina_dir, $on_day) {
    $auto_cool = (isset($app->config->auto_detect_cooling) && $app->config->auto_detect_cooling) ? 1 : 0;
    $in = $phpfina_dir."\n".((int) $starting_power)." $auto_cool\n".count($feed_lines)."\n".implode("\n", $feed_lines)."\n".count($days)."\n";
    foreach ($days as $d) $in .= ((int) $d[0])." ".((int) $d[1])."\n";

    $proc = proc_open(array(MHP_DAILY_BIN), array(0 => array("pipe", "r"), 1 => array("pipe", "w"), 2 => array("pipe", "w")), $pipes);
    if (!is_resource($proc)) return "could not start ".MHP_DAILY_BIN;
    // mhp_daily reads all its input before writing any output
    fwrite($pipes[0], $in);
    fclose($pipes[0]);
    $n = 0;
    while (($line = fgets($pipes[1])) !== false) {
        $r = json_decode($line, true);
        if (!is_array($r)) break;
        $on_day(mhp_c_finish($r, $feed, $app, $reader));
        $n++;
    }
    fclose($pipes[1]);
    $err = trim(stream_get_contents($pipes[2]));
    fclose($pipes[2]);
    $exit = proc_close($proc);
    if ($exit !== 0) return "mhp_daily failed (exit $exit)".($err ? ": $err" : "");
    if ($n != count($days)) return "mhp_daily returned $n of ".count($days)." days";
    return true;
}

// Why the C path can't be used for app $id, or null if it can. Reads feed meta
// only: changes nothing.
function mhp_c_unavailable($appconfig, $feed, $id, $phpfina_dir) {
    if (!is_executable(MHP_DAILY_BIN)) return "C processor not built (make -C ".__DIR__.")";
    if (!$phpfina_dir) return "no PHPFina data directory in the emoncms settings";
    $app = $appconfig->get_app_by_id((int) $id);
    if (!$app) return "app $id not found";
    $reader = new MyHeatPumpFeedReader($feed, $phpfina_dir);
    $feed_lines = mhp_c_feed_lines($app, $reader);
    $reader->close();
    return is_array($feed_lines) ? null : $feed_lines;
}

// MyHeatPump::process_daily($id) with no time limit, the days computed in C.
// Returns what process_daily returns, or a string saying why the C path can't
// be used for this app (nothing has been changed then: call process_daily). If
// mhp_daily fails part way, success is false and c_failed is set.
function mhp_c_process_daily($myheatpump, $appconfig, $feed, $mysqli, $id, $timezone, $phpfina_dir) {
    $id = (int) $id;
    if (!is_executable(MHP_DAILY_BIN)) return "C processor not built (make -C ".__DIR__.")";
    if (!$phpfina_dir) return "no PHPFina data directory in the emoncms settings";

    $app = $appconfig->get_app_by_id($id);
    $reader = new MyHeatPumpFeedReader($feed, $phpfina_dir);
    $feed_lines = mhp_c_feed_lines($app, $reader);
    if (!is_array($feed_lines)) { $reader->close(); return $feed_lines; }

    // From here as process_daily
    $myheatpump->process_lock($id);

    $result = $myheatpump->get_data_period($id);
    if ($result['start'] === false || $result['end'] === false) {
        $myheatpump->process_unlock($id);
        $reader->close();
        return array("success" => false, "message" => "No data available");
    }

    $start_time = 0;
    $last = $mysqli->query("SELECT `timestamp` FROM myheatpump_daily_stats WHERE `id`='$id' ORDER BY `timestamp` DESC LIMIT 1");
    if ($row = $last->fetch_object()) $start_time = $row->timestamp;
    if ($start_time == 0) $start_time = $result['start'];
    $end_time = $result['end'];

    $date = new DateTime();
    $date->setTimezone(new DateTimeZone($timezone));
    $date->setTimestamp($end_time);
    $date->modify("midnight");
    $date->modify("+1 day");
    $end = $date->getTimestamp();
    $date->setTimestamp($start_time);
    $date->modify("midnight");
    $start = $date->getTimestamp();
    $days = ($end - $start) / 86400;

    $starting_power = 100;
    if (isset($app->config->starting_power)) {
        $starting_power = (int) $app->config->starting_power;
        if ($starting_power < 0) $starting_power = 0;
    }

    $timer_start = microtime(true);

    // The same days as process_daily's loop: each from a local midnight, 24 h long
    $list = array();
    $time = $start;
    while ($time < $end) {
        $list[] = array($time, $time + (3600 * 24));
        $date->modify("+1 day");
        $time = $date->getTimestamp();
    }

    $days_processed = 0;
    $ok = mhp_c_run($feed, $app, $reader, $feed_lines, $list, $starting_power, $phpfina_dir,
        function ($stats) use ($myheatpump, $app, &$days_processed) {
            $myheatpump->save_day($app->id, $myheatpump->format_flat_keys($stats));
            $days_processed++;
        });

    $reader->close();
    $myheatpump->process_unlock($id);

    // c_failed: the days saved so far stand; process_daily can carry on from them
    if ($ok !== true) return array("success" => false, "c_failed" => true, "message" => $ok, "days_processed" => $days_processed);

    return array(
        "success" => true,
        "days" => round($days),
        "days_processed" => $days_processed,
        "days_left" => round($days - $days_processed),
        "processing_time" => number_format(microtime(true) - $timer_start, 3) * 1
    );
}

// ---------------------------------------------------------------------------
// The tail of get_heatpump_stats and of each function it calls, from the raw
// sums and counts mhp_daily prints for one day. Rounding and assembly copied
// from myheatpump_process.php as they are.
function mhp_c_finish($r, $feed, $app, $reader) {
    $interval = $r['interval']; $start = $r['start']; $end = $r['end'];

    $errors = array("air" => $r['err'][0], "air_kwh" => $r['err'][1]);
    $immersion_kwh = number_format($r['imm'], 3, '.', '') * 1;
    $boiler_kwh = number_format($r['boil'], 3, '.', '') * 1;

    // calculate_window_cops
    $cop_stats = array("combined" => array(), "running" => array(), "space" => array(), "water" => array(), "cooling" => array());
    foreach ($cop_stats as $category => $value) {
        $cop_stats[$category]["elec_kwh"] = 0;
        $cop_stats[$category]["heat_kwh"] = 0;
        $cop_stats[$category]["data_length"] = 0;
        $cop_stats[$category]["cop"] = null;
    }
    if ($r['wc'] !== null) {
        $names = array("combined", "running", "cooling", "water", "space");
        foreach ($names as $i => $category) {
            $cop_stats[$category]["elec_kwh"] += $r['wc']['ek'][$i];
            $cop_stats[$category]["heat_kwh"] += $r['wc']['hk'][$i];
            $cop_stats[$category]["data_length"] += $r['wc']['dl'][$i];
        }
        foreach ($cop_stats as $category => $stats) {
            $cop_stats[$category]["cop"] = 0;
            if ($cop_stats[$category]["elec_kwh"] > 0) {
                $cop_stats[$category]["cop"] = $cop_stats[$category]["heat_kwh"] / $cop_stats[$category]["elec_kwh"];
            }
            $cop_stats[$category]["elec_kwh"] = number_format($cop_stats[$category]["elec_kwh"], 4, ".", "") * 1;
            $cop_stats[$category]["heat_kwh"] = number_format($cop_stats[$category]["heat_kwh"], 4, ".", "") * 1;
            $cop_stats[$category]["cop"] = number_format($cop_stats[$category]["cop"], 3, ".", "") * 1;
            if ($cop_stats[$category]["data_length"] == 0) {
                $cop_stats[$category]["elec_kwh"] = null;
                $cop_stats[$category]["heat_kwh"] = null;
                $cop_stats[$category]["cop"] = null;
            }
        }
    }

    // process_stats
    $stats = array('combined' => array(), 'running' => array(), 'space' => array(), 'water' => array(), 'cooling' => array());
    $feed_options = array(
        "elec" => array("unit" => "W", "dp" => 1), "heat" => array("unit" => "W", "dp" => 1),
        "flowT" => array("unit" => "°C", "dp" => 2), "returnT" => array("unit" => "°C", "dp" => 2),
        "outsideT" => array("unit" => "°C", "dp" => 2), "roomT" => array("unit" => "°C", "dp" => 2));
    foreach ($feed_options as $key => $props) foreach ($stats as $x => $val) $stats[$x][$key] = array('sum' => 0, 'count' => 0, 'mean' => null, 'kwh' => null);
    $psnames = array("elec", "heat", "flowT", "returnT", "outsideT", "roomT");
    $cats = array("combined", "running", "cooling", "water", "space");
    foreach ($r['ps'] as $i => $per_cat) {
        foreach ($cats as $c => $x) {
            $stats[$x][$psnames[$i]]['sum'] += $per_cat[$c][0];
            $stats[$x][$psnames[$i]]['count'] += $per_cat[$c][1];
        }
    }
    foreach ($stats as $x => $val) {
        foreach ($feed_options as $key => $props) {
            $stats[$x][$key]["mean"] = null;
            if ($stats[$x][$key]["count"] > 0) $stats[$x][$key]["mean"] = $stats[$x][$key]["sum"] / $stats[$x][$key]["count"];
        }
    }
    foreach ($stats as $x => $val) {
        foreach ($feed_options as $key => $props) {
            if ($props["unit"] == "W" && $stats[$x][$key]["mean"] !== null) {
                $stats[$x][$key]["kwh"] = ($stats[$x][$key]["mean"] * $stats[$x][$key]["count"] * $interval) / 3600000;
                $stats[$x][$key]["kwh"] = number_format($stats[$x][$key]["kwh"], 4, ".", "") * 1;
            } else {
                unset($stats[$x][$key]["kwh"]);
            }
            unset($stats[$x][$key]["sum"]);
            unset($stats[$x][$key]["count"]);
            if ($stats[$x][$key]["mean"] !== null) $stats[$x][$key]["mean"] = number_format($stats[$x][$key]["mean"], $props["dp"], ".", "") * 1;
        }
    }

    foreach ($stats as $category => $val) {
        $cop_stats[$category]["elec_mean"] = $stats[$category]["elec"]["mean"];
        $cop_stats[$category]["heat_mean"] = $stats[$category]["heat"]["mean"];
        $cop_stats[$category]["flowT_mean"] = $stats[$category]["flowT"]["mean"];
        $cop_stats[$category]["returnT_mean"] = $stats[$category]["returnT"]["mean"];
        $cop_stats[$category]["outsideT_mean"] = $stats[$category]["outsideT"]["mean"];
        $cop_stats[$category]["roomT_mean"] = $stats[$category]["roomT"]["mean"];
    }

    // carnot_simulator: C order combined, running, space, water
    $ideal_carnot_heat_mean = false;
    if ($r['carnot'] !== null) {
        $m = array();
        foreach (array("combined", "running", "space", "water") as $i => $c) {
            $m[$c] = null;
            if ($r['carnot'][$i][1] > 0) $m[$c] = round($r['carnot'][$i][0] / $r['carnot'][$i][1]);
        }
        $m["cooling"] = null;
        $ideal_carnot_heat_mean = $m;
    }
    foreach ($stats as $category => $val) {
        $cop_stats[$category]["prc_carnot"] = null;
        if ($ideal_carnot_heat_mean !== false) {
            if ($ideal_carnot_heat_mean[$category] !== null && $ideal_carnot_heat_mean[$category] > 0) {
                $cop_stats[$category]["prc_carnot"] = number_format(100 * $stats[$category]["heat"]["mean"] / $ideal_carnot_heat_mean[$category], 3, '.', '') * 1;
            }
        }
    }

    $cop_stats["combined"]["cooling_kwh"] = number_format($r['defrost'], 3, '.', '') * 1;

    // process_weighted_average
    $cop_stats["weighted"] = false;
    if ($r['wa'] !== null) {
        list($flowT_weighted_sum, $elec_weighted_sum, $heat_weighted_sum, $flowT_minus_outsideT_weighted_sum,
            $outsideT_weighted_sum, $dt_weighted_sum, $kwh_heat, $kwh_elec, $kwh_carnot_elec, $kwh_elec_running,
            $kwh_heat_running, $time_on, $time_total, $cycle_count) = $r['wa'];
        $waft = null; $waot = null; $wafmo = null; $wadt = null; $waelec = null; $waheat = null;
        if ($kwh_heat > 0) {
            $waft = $flowT_weighted_sum / $kwh_heat;
            $waot = $outsideT_weighted_sum / $kwh_heat;
            $wafmo = $flowT_minus_outsideT_weighted_sum / $kwh_heat;
            $wadt = $dt_weighted_sum / $kwh_heat;
            $waheat = $heat_weighted_sum / $kwh_heat;
        }
        $cop = null;
        if ($kwh_elec > 0) { $waelec = $elec_weighted_sum / $kwh_elec; $cop = $kwh_heat / $kwh_elec; }
        $wa_prc_carnot = 0;
        if ($kwh_elec_running > 0 && $kwh_carnot_elec > 0) {
            $wa_prc_carnot = 100 * ($kwh_heat_running / $kwh_elec_running) / ($kwh_heat_running / $kwh_carnot_elec);
        }
        $cop_stats["weighted"] = array(
            "flowT" => $waft, "outsideT" => $waot, "flowT_minus_outsideT" => $wafmo, "flowT_minus_returnT" => $wadt,
            "elec" => $waelec, "heat" => $waheat, "prc_carnot" => $wa_prc_carnot, "kwh_elec" => $kwh_elec,
            "kwh_heat" => $kwh_heat, "cop" => $cop, "kwh_heat_running" => $kwh_heat_running,
            "kwh_elec_running" => $kwh_elec_running, "kwh_carnot_elec" => $kwh_carnot_elec,
            "time_on" => $time_on, "time_total" => $time_total, "cycle_count" => $cycle_count);
    }

    // compressor_starts
    $starts = $r['starts'][0];
    $hours = $r['starts'][1] / 3600;
    $starts_per_hour = 0;
    if ($hours > 0) $starts_per_hour = $starts / $hours;
    $cop_stats["combined"]["starts"] = $starts;
    $cop_stats["combined"]["starts_per_hour"] = number_format($starts_per_hour, 2, '.', '') * 1;

    // from_energy_feeds: two point reads, left in PHP
    $elec_kwh = 0;
    if (isset($app->config->heatpump_elec_kwh)) $elec_kwh = get_cumulative_kwh($feed, $app->config->heatpump_elec_kwh, $start, $end, $reader);
    $heat_kwh = 0;
    if (isset($app->config->heatpump_heat_kwh)) $heat_kwh = get_cumulative_kwh($feed, $app->config->heatpump_heat_kwh, $start, $end, $reader);
    $cop = null;
    if ($elec_kwh > 0) $cop = $heat_kwh / $elec_kwh;
    if ($elec_kwh !== null) $elec_kwh = number_format($elec_kwh, 4, '.', '') * 1;
    if ($heat_kwh !== null) $heat_kwh = number_format($heat_kwh, 4, '.', '') * 1;
    if ($cop !== null) $cop = number_format($cop, 3, '.', '') * 1;
    $cop_stats["from_energy_feeds"] = array("elec_kwh" => $elec_kwh, "heat_kwh" => $heat_kwh, "cop" => $cop);

    // get_quality
    $q = array();
    foreach (array("elec", "heat", "flowT", "returnT", "outsideT", "roomT") as $i => $k) {
        $q[$k] = 0;
        if ($r['q'][$i] !== null && $r['q'][$i][0] >= 1) {
            $q[$k] = number_format(100 * (1 - ($r['q'][$i][1] / $r['q'][$i][0])), 3, '.', '') * 1;
        }
    }

    return array("start" => (int) $start, "end" => (int) $end, "interval" => (int) $interval, "stats" => $cop_stats,
        "quality" => $q, "errors" => $errors, "immersion_kwh" => $immersion_kwh, "boiler_kwh" => $boiler_kwh);
}
