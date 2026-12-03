<?php
// The day by day feed scan of system_measurements.php in C: measurements_scan
// (measurements_scan.c, built with make in this directory) does the work on the
// 10 s samples and prints each day's raw sums; the rounding and the day's
// array are done here, as scan_days_php does them, so the stored days are the
// same whichever scanned them (scan_compare.php checks).

define('MEASUREMENTS_SCAN_BIN', __DIR__."/measurements_scan");

// The scanned days keyed by local midnight, including days with no heat data,
// as scan_days_php; or a reason string where the C scanner can't be used.
// The feeds are read from $ctx['dir'] if set (tests), else PHPFINA_DIR
function scan_days_c($ctx)
{
    if (!is_executable(MEASUREMENTS_SCAN_BIN)) return "C scanner not built";
    $meta = $ctx['meta'];

    // Input: the phpfina directory, the running threshold, the feeds, the days
    $in = ($ctx['dir'] ?? PHPFINA_DIR)."\n".sprintf("%.17g", $ctx['starting_power'])."\n".count($meta)."\n";
    foreach ($meta as $k => $m) {
        $in .= sprintf("%s %d %d %d %d\n", $k, $m->id, $m->interval, $m->start_time, $m->npoints);
    }
    $date = clone $ctx['date'];
    $list = "";
    $ndays = 0;
    while ($date->getTimestamp() < $ctx['end']) {
        $day = $date->getTimestamp();
        $date->modify("+1 day");
        $list .= $day." ".$date->getTimestamp()."\n";
        $ndays++;
    }
    $in .= "$ndays\n$list";

    $proc = proc_open(array(MEASUREMENTS_SCAN_BIN), array(0 => array("pipe", "r"), 1 => array("pipe", "w"), 2 => array("pipe", "w")), $pipes);
    if (!is_resource($proc)) return "C scanner did not start";
    fwrite($pipes[0], $in);
    fclose($pipes[0]);

    $has_dhw = isset($meta["dhw"]);
    $has_flowmap = isset($meta["flowT"]) && isset($meta["outsideT"]);
    $has_room = isset($meta["roomT"]);
    $out = array();
    while (($line = fgets($pipes[1])) !== false) {
        $c = json_decode($line, true);
        if (!is_array($c)) break;
        $out[$c['day']] = scan_day_from_c($c, $has_dhw, $has_flowmap, $has_room);
    }
    fclose($pipes[1]);
    $err = trim(stream_get_contents($pipes[2]));
    fclose($pipes[2]);
    $status = proc_close($proc);
    if ($status != 0 || count($out) != $ndays) {
        return "C scanner failed".($err !== "" ? ": ".strtok($err, "\n") : "");
    }
    return $out;
}

// One day as scan_days_php makes it, from the C scanner's raw sums
function scan_day_from_c($c, $has_dhw, $has_flowmap, $has_room)
{
    $round2 = function ($v) { return $v === null ? null : round($v, 2); };
    $fm = null;
    if ($has_flowmap) {
        $s = array();
        foreach ($c['fm'] as $b) $s[$b[0].",".$b[1]] = round($b[2], 1);
        $fm = array('ob' => FLOWMAP_OUTSIDE_BINS, 'fb' => FLOWMAP_FLOW_BINS, 's' => $s);
    }
    $events = null;
    if (isset($c['ev'])) {
        $e = $c['ev'];
        $loop = array();
        foreach ($e['loop'] as $l) $loop[] = array($l[0], r($l[1], 1), r($l[2], 2), r($l[3], 2), r($l[4], 1));
        $starts = array();
        foreach ($e['starts'] as $l) $starts[] = array($l[0], round($l[1]), r($l[2], 1), r($l[3], 2), $l[4]);
        $events = array('v' => EVENTS_VERSION, 'loop' => $loop, 'starts' => $starts,
            'emit' => array(round($e['emit'][0]), r($e['emit'][1], 1), $e['emit'][2]),
            'room' => $e['room'],
            'meter' => $e['meter'] !== null ? array(round($e['meter'][0]), r($e['meter'][1], 2), $e['meter'][2]) : null,
            'pump' => $e['pump'] !== null ? array('n' => $e['pump'][0], 'elec' => round($e['pump'][1], 1)) : null,
            'fr_k' => $e['fr_k'] !== null ? r($e['fr_k'], 4) : null);
    }
    return array(
        'data_s' => $c['heat_n'] * 10,
        'heat_kwh' => $c['heat_n'] ? $c['heat_sum'] * 10 / 3600000 : null,
        'outsideT' => $c['out_n'] ? $c['out_sum'] / $c['out_n'] : null,
        'roomT' => $c['room_n'] ? $c['room_sum'] / $c['room_n'] : null,
        'outsideT_hourly' => $c['out_n'] ? array_map($round2, $c['hourly']) : null,
        'roomT_hourly' => $has_room ? array_map($round2, $c['room_hourly']) : null,
        'space_kwh' => $c['sp_h'] * 10 / 3600000,
        'space_flowT' => $c['sp_h'] > 0 ? $c['sp_hf'] / $c['sp_h'] : null,
        'space_outsideT' => $c['sp_hoh'] > 0 ? $c['sp_ho'] / $c['sp_hoh'] : null,
        'heat_max4h' => $c['hmax'], 'heat_max4h_start' => $c['hmax_start'],
        'space_flowT_max4h' => $c['fmax'], 'space_flowT_max4h_start' => $c['fmax_start'],
        'dhw_flag' => $has_dhw ? 1 : 0,
        'events' => $events,
        'flowmap' => $fm
    );
}
