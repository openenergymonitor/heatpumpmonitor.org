<?php

// Test adding elec and heat trend checks to steady-state episode detection.
//
// Base method (as steady_episodes_fleet.php): per 10 min window, flowT residual
// stdev about a fitted line < NOISE_MAX and |flowT slope| < FLOWT_SLOPE_MAX;
// whole-episode |flowT slope| < FLOWT_SLOPE_MAX.
//
// Power check (tested here): elec and heat slope relative to their mean (%/h)
// must be below a limit per window and over the whole episode. Only the trend is
// limited, not the noise: noise averages out in the episode means, but a ramp
// combined with the lag between elec and heat biases the episode COP.
//
// All runs forward-fill gaps < 60s, elec > MIN_ELEC, heat > 0 while running.
// Nothing is written to the database.
//
// Usage: php steady_episodes_diag.php <system_id> [--at=<unix time>]
//   --at  print the episode covering this time under each config

$dir = dirname(__FILE__);
chdir($dir."/../../www");

define('EMONCMS_EXEC', 1);
require "Lib/load_database.php";
require $dir."/phpfina_reader.php";

$system_id = 0; $at = 0;
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--at=(\d+)$/', $arg, $mt)) $at = (int) $mt[1];
    else if (is_numeric($arg)) $system_id = (int) $arg;
    else die("Unknown option $arg\n");
}
if (!$system_id) die("Usage: php steady_episodes_diag.php <system_id> [--at=<unix time>]\n");

define('WINDOW', 60);
define('MIN_ELEC', 100);
define('BLOCK_SIZE', 86400);
define('FILL_MAX_S', 60);
define('NOISE_MAX', 0.05);
define('FLOWT_SLOPE_MAX', 0.3);
define('PHPFINA_DIR', "/var/opt/emoncms/phpfina/");

// power slope limits (%/h relative to mean, 0 = no power check)
$plimits = array(0, 60, 30, 15);

// ---- feeds -------------------------------------------------------------
$result = $mysqli->query("SELECT app_id FROM system_meta WHERE id = $system_id");
if (!$result || !($row = $result->fetch_object())) die("no system_meta row\n");
$result = $emoncms_mysqli->query("SELECT * FROM app WHERE id = ".(int)$row->app_id);
if (!$result || !($row = $result->fetch_object())) die("no app row\n");
$app_config = json_decode($row->config);

$feedids = array();
foreach (array("heatpump_elec", "heatpump_flowT", "heatpump_heat") as $key) {
    if (isset($app_config->$key)) {
        $feedid = (int) $app_config->$key;
        $r = $emoncms_mysqli->query("SELECT id FROM feeds WHERE id = $feedid AND engine = 5");
        if ($r->num_rows > 0) $feedids[$key] = $feedid;
    }
}
if (!isset($feedids["heatpump_elec"]) || !isset($feedids["heatpump_flowT"])) die("elec and flowT feeds required\n");

$meta = array();
foreach ($feedids as $key => $feedid) {
    $m = getmeta(PHPFINA_DIR, $feedid);
    if ($m === false || $m->npoints <= 0) {
        if ($key == "heatpump_heat") { unset($feedids[$key]); continue; }
        die("$key missing/empty\n");
    }
    $meta[$key] = $m;
}

$t_start = max($meta["heatpump_elec"]->start_time, $meta["heatpump_flowT"]->start_time);
$t_end = min($meta["heatpump_elec"]->end_time, $meta["heatpump_flowT"]->end_time);
$t_start = intdiv($t_start + 9, 10) * 10;
$npoints = intdiv($t_end - $t_start, 10);
if ($npoints <= 0) die("no overlap\n");

printf("System %d  %s -> %s (%.0f days)%s\n", $system_id, date("Y-m-d", $t_start), date("Y-m-d", $t_end),
    $npoints * 10 / 86400, isset($feedids["heatpump_heat"]) ? "" : "  (no heat feed)");

$r = scan($meta, $feedids, $t_start, $npoints, $plimits, $at);

$pct = function ($a, $label) {
    sort($a); $n = count($a);
    printf("  %-34s", $label);
    if (!$n) { print "(none)\n"; return; }
    foreach (array(25, 50, 75, 90, 95) as $p) printf("p%-2d %6.1f  ", $p, $a[min($n - 1, (int)($n * $p / 100))]);
    print "\n";
};
print "Relative slopes, %/h (abs):\n";
$pct($r['w_e'], "elec, windows passing flowT test");
$pct($r['w_h'], "heat, windows passing flowT test");
$pct($r['e_e'], "elec, episodes (no power check)");
$pct($r['e_h'], "heat, episodes (no power check)");

print "\n  power limit   episodes   stable h  mean min   rej flowT slope  rej power slope\n";
foreach ($plimits as $pi => $pl) {
    $e = $r['ep'][$pi];
    printf("  %-11s   %8d   %8.1f  %8.1f   %15d  %15d\n", $pl ? "$pl %/h" : "none", $e['n'], $e['dur'] / 3600,
        $e['n'] > 0 ? $e['dur'] / $e['n'] / 60 : 0, $e['rej_f'], $e['rej_p']);
}

if ($at) {
    print "\nEpisode covering ".date("Y-m-d H:i:s", $at)." ($at):\n";
    foreach ($plimits as $pi => $pl) {
        printf("  %-9s ", $pl ? "$pl %/h" : "none");
        if (!isset($r['at'][$pi])) { print "no episode covers this time\n"; continue; }
        $a = $r['at'][$pi];
        printf("%s -> %s  %4.1f min  elec %5.0fW heat %5.0fW flowT %5.2f  slopes: flowT %+5.2f°C/h  elec %+6.1f%%/h  heat %+6.1f%%/h  max window: elec %5.1f heat %5.1f  %s\n",
            date("H:i:s", $a['start']), date("H:i:s", $a['end']), $a['dur'] / 60, $a['elec'], $a['heat'], $a['flowT'],
            $a['fslope'], $a['eslope'], $a['hslope'], $a['wmax_e'], $a['wmax_h'], $a['status']);
    }
}
print "\n";

// ---- scan --------------------------------------------------------------
function scan($meta, $feedids, $t_start, $npoints, $plimits, $at)
{
    $keys = array_keys($feedids);
    $has_heat = isset($feedids["heatpump_heat"]);
    $fh = array(); $fill_state = array();
    foreach ($keys as $key) {
        $fh[$key] = fopen(PHPFINA_DIR.$feedids[$key].".dat", 'rb');
        $fill_state[$key] = array('gap' => 0, 'value' => NAN);
    }

    $P = count($plimits);
    $ep = array();
    for ($pi = 0; $pi < $P; $pi++) $ep[$pi] = array('n' => 0, 'dur' => 0, 'rej_f' => 0, 'rej_p' => 0,
        'open' => false, 's' => 0, 'l' => 0, 'wmax_e' => 0, 'wmax_h' => 0);

    $n = WINDOW;
    $wsx = $n * ($n - 1) / 2;
    $wsxx = ($n - 1) * $n * (2 * $n - 1) / 6;
    $wden = $n * $wsxx - $wsx * $wsx;
    $var_x = $wsxx / $n - ($wsx / $n) * ($wsx / $n);

    $w_e = array(); $w_h = array(); $e_e = array(); $e_h = array();
    $at_info = array();
    $win_count = 0;

    // prefix sums over the current run (index k = run position): flowT, elec, heat
    $S = array(0.0); $SQ = array(0.0); $SXY = array(0.0);
    $SE = array(0.0); $SXE = array(0.0);
    $SH = array(0.0); $SXH = array(0.0); $NH = array(0);
    $run_len = 0; $run_i0 = 0;

    // least squares slope over run positions [a, b] per sample, and relative %/h
    $slope = function ($Sa, $SXa, $a, $b) {
        $n = $b - $a + 1;
        $sy = $Sa[$b + 1] - $Sa[$a];
        $sxy = ($SXa[$b + 1] - $SXa[$a]) - $a * $sy;
        $sx = $n * ($n - 1) / 2;
        $sxx = ($n - 1) * $n * (2 * $n - 1) / 6;
        $den = $n * $sxx - $sx * $sx;
        return array($den > 0 ? ($n * $sxy - $sx * $sy) / $den : 0.0, $sy / $n);
    };
    $rel = function ($sm) { return $sm[1] != 0 ? $sm[0] * 360.0 / $sm[1] * 100.0 : 0.0; };

    $close = function ($pi) use (&$ep, &$e_e, &$e_h, &$at_info, $plimits, $slope, $rel, $has_heat, $at, $t_start,
                                 &$S, &$SXY, &$SE, &$SXE, &$SH, &$SXH, &$NH, &$run_i0) {
        $e = &$ep[$pi];
        $e['open'] = false;
        $a = $e['s']; $b = $e['l'];
        $f = $slope($S, $SXY, $a, $b);
        $fslope = $f[0] * 360.0;
        $es = $slope($SE, $SXE, $a, $b);
        $eslope = $rel($es);
        $heat_full = $has_heat && ($NH[$b + 1] - $NH[$a]) == ($b - $a + 1);
        $hs = $heat_full ? $slope($SH, $SXH, $a, $b) : array(0.0, NAN);
        $hslope = $heat_full ? $rel($hs) : 0.0;
        $pl = $plimits[$pi];

        $status = "kept";
        if (abs($fslope) > FLOWT_SLOPE_MAX) { $e['rej_f']++; $status = "rejected: flowT slope"; }
        else if ($pl > 0 && (abs($eslope) > $pl || abs($hslope) > $pl)) { $e['rej_p']++; $status = "rejected: power slope"; }
        else {
            $e['n']++; $e['dur'] += ($b - $a + 1) * 10;
            if ($pl == 0) { $e_e[] = abs($eslope); if ($heat_full) $e_h[] = abs($hslope); }
        }

        $ts = $t_start + ($run_i0 + $a) * 10; $te = $t_start + ($run_i0 + $b) * 10 + 10;
        if ($at && $at >= $ts && $at < $te) {
            $at_info[$pi] = array('start' => $ts, 'end' => $te, 'dur' => $te - $ts, 'elec' => $es[1], 'heat' => $hs[1],
                'flowT' => $f[1], 'fslope' => $fslope, 'eslope' => $eslope, 'hslope' => $hslope,
                'wmax_e' => $e['wmax_e'], 'wmax_h' => $e['wmax_h'], 'status' => $status);
        }
    };
    $end_run = function () use (&$run_len, &$ep, &$S, &$SQ, &$SXY, &$SE, &$SXE, &$SH, &$SXH, &$NH, $close, $P) {
        if ($run_len == 0) return;
        for ($pi = 0; $pi < $P; $pi++) if ($ep[$pi]['open']) $close($pi);
        $run_len = 0;
        $S = array(0.0); $SQ = array(0.0); $SXY = array(0.0);
        $SE = array(0.0); $SXE = array(0.0);
        $SH = array(0.0); $SXH = array(0.0); $NH = array(0);
    };

    for ($i = 0; $i < $npoints; ) {
        $block_n = min(BLOCK_SIZE, $npoints - $i);
        $t0 = $t_start + $i * 10;
        $d = array();
        foreach ($keys as $key) {
            $d[$key] = load_block($fh[$key], $meta[$key], $t0, $block_n);
            fill_nulls($d[$key], $block_n, $fill_state[$key]);
        }
        $E = $d["heatpump_elec"]; $F = $d["heatpump_flowT"]; $H = $has_heat ? $d["heatpump_heat"] : null;

        for ($j = 0; $j < $block_n; $j++, $i++) {
            $elec = $E[$j]; $flowT = $F[$j];
            $heat = $has_heat ? $H[$j] : NAN;
            $good = $elec == $elec && $flowT == $flowT && $elec > MIN_ELEC && !($heat == $heat && $heat <= 0);
            if (!$good) { $end_run(); continue; }

            $k = $run_len;
            if ($k == 0) $run_i0 = $i;
            $S[$k + 1] = $S[$k] + $flowT;
            $SQ[$k + 1] = $SQ[$k] + $flowT * $flowT;
            $SXY[$k + 1] = $SXY[$k] + $k * $flowT;
            $SE[$k + 1] = $SE[$k] + $elec;
            $SXE[$k + 1] = $SXE[$k] + $k * $elec;
            $hv = $heat == $heat ? $heat : 0.0;
            $SH[$k + 1] = $SH[$k] + $hv;
            $SXH[$k + 1] = $SXH[$k] + $k * $hv;
            $NH[$k + 1] = $NH[$k] + ($heat == $heat ? 1 : 0);
            $run_len++;
            if ($run_len < WINDOW) continue;

            // window [a, k]: flowT fit
            $a = $k - WINDOW + 1;
            $sy = $S[$k + 1] - $S[$a];
            $sxy = ($SXY[$k + 1] - $SXY[$a]) - $a * $sy;
            $mean = $sy / $n;
            $var = ($SQ[$k + 1] - $SQ[$a]) / $n - $mean * $mean;
            $b = ($n * $sxy - $wsx * $sy) / $wden;
            $res_var = $var - $b * $b * $var_x;
            $flowT_ok = $res_var < NOISE_MAX * NOISE_MAX && abs($b * 360.0) < FLOWT_SLOPE_MAX;

            // window elec / heat relative slopes (%/h); heat unchecked if window has gaps
            $we = abs($rel($slope($SE, $SXE, $a, $k)));
            $heat_full = $has_heat && ($NH[$k + 1] - $NH[$a]) == WINDOW;
            $wh = $heat_full ? abs($rel($slope($SH, $SXH, $a, $k))) : 0.0;

            if ($flowT_ok && ($win_count++ % 10) == 0) { $w_e[] = $we; if ($heat_full) $w_h[] = $wh; }

            for ($pi = 0; $pi < $P; $pi++) {
                $pl = $plimits[$pi];
                $stable = $flowT_ok && ($pl == 0 || ($we < $pl && $wh < $pl));
                $e = &$ep[$pi];
                if ($stable) {
                    if ($e['open'] && ($k - $e['l']) < WINDOW) $e['l'] = $k;
                    else {
                        if ($e['open']) $close($pi);
                        $e['open'] = true; $e['s'] = $a; $e['l'] = $k; $e['wmax_e'] = 0; $e['wmax_h'] = 0;
                    }
                    if ($we > $e['wmax_e']) $e['wmax_e'] = $we;
                    if ($wh > $e['wmax_h']) $e['wmax_h'] = $wh;
                } else if ($e['open'] && ($k - $e['l']) >= WINDOW) {
                    $close($pi);
                }
                unset($e);
            }
        }
    }
    $end_run();
    foreach ($fh as $h) fclose($h);

    return array('ep' => $ep, 'w_e' => $w_e, 'w_h' => $w_h, 'e_e' => $e_e, 'e_h' => $e_h, 'at' => $at_info);
}
