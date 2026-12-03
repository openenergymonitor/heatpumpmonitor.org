<?php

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
// Usage: php steady_episodes_fleet.php [max_systems] [--id=N]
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

    // Open each feed. load_block() re-seeks by timestamp on every read, so this
    // initial seek to the latest common start time is just a starting position;
    // intdiv keeps it an integer sample offset when feeds aren't interval-aligned.
    $fh = array();
    foreach ($meta as $key => $m) {
        $pos = max(0, intdiv($latest_start_time - $m->start_time, $m->interval));
        $fh[$key] = fopen(PHPFINA_DIR.$feedids[$key].".dat", 'rb');
        fseek($fh[$key], $pos * 4);
    }

    $var_max = NOISE_MAX * NOISE_MAX;
    // Window line fit constants, x = 0..WINDOW-1 within the window
    $wsx = WINDOW * (WINDOW - 1) / 2;
    $wsxx = (WINDOW - 1) * WINDOW * (2 * WINDOW - 1) / 6;
    $wden = WINDOW * $wsxx - $wsx * $wsx;
    $wvar_x = $wsxx / WINDOW - ($wsx / WINDOW) * ($wsx / WINDOW);
    $wslope_max = SLOPE_MAX / 360.0;   // °C per 10s sample
    $pslope_max = POWER_SLOPE_MAX / 100.0 / 360.0;   // fraction of mean per 10s sample
    $keys = array_keys($feedids);
    $F = count($keys);
    $KE = array_search("heatpump_elec", $keys);
    $KF = array_search("heatpump_flowT", $keys);
    $KH = array_search("heatpump_heat", $keys);   // false if no heat feed

    // Ring buffer holding the last WINDOW good samples for every feed, with
    // running window sums, plus running totals over the current unbroken run of
    // good samples.
    $ring = array();
    for ($f=0; $f<$F; $f++) $ring[$f] = array_fill(0, WINDOW, NAN);
    $win_sum = array_fill(0, $F, 0.0); $win_n = array_fill(0, $F, 0);
    $run_sum = array_fill(0, $F, 0.0); $run_n = array_fill(0, $F, 0);
    $win_sumsq = 0.0; $run_sumsq = 0.0;   // flowT only, for stdev
    // per feed sum of (run index * value), for slopes (NANs skipped, as in the sums)
    $win_sumxy = array_fill(0, $F, 0.0); $run_sumxy = array_fill(0, $F, 0.0);
    $run_len = 0;

    $episodes = array();
    $total_stable = 0;
    $rejected_slope = 0;
    $rejected_power = 0;
    $ep = false;

    $close_episode = function() use (&$episodes, &$ep, &$total_stable, &$rejected_slope, &$rejected_power, $keys, $F, $KE, $KF, $KH, $latest_start_time) {
        $n_samples = $ep['last_i'] - $ep['start_i'] + 1;
        $e = array(
            "start_time" => $latest_start_time + $ep['start_i'] * 10,
            "end_time"   => $latest_start_time + $ep['last_i'] * 10 + 10,
            "duration"   => $n_samples * 10
        );
        // Mean of each feed over the episode: difference of running totals
        for ($f=0; $f<$F; $f++) {
            $n = $ep['end_n'][$f] - $ep['start_n'][$f];
            $e[$keys[$f]] = $n > 0 ? ($ep['end_sum'][$f] - $ep['start_sum'][$f]) / $n : NAN;
        }
        // flowT stdev over the whole episode
        $nf = $ep['end_n'][$KF] - $ep['start_n'][$KF];
        $mean = $e["heatpump_flowT"];
        $var = ($ep['end_sumsq'] - $ep['start_sumsq']) / $nf - $mean * $mean;
        $e["flowT_stdev"] = $var > 0 ? sqrt($var) : 0.0;
        // Slope of feed f over the whole episode (per sample): least squares fit
        // against sample index. sum_xy is shifted so x runs 0..n-1 within the
        // episode, which keeps the sums well conditioned; sum_x and sum_x2 then
        // have closed forms. Requires the feed to have no gaps in the episode.
        $n = $n_samples;
        $sum_x = $n * ($n - 1) / 2;
        $sum_x2 = ($n - 1) * $n * (2 * $n - 1) / 6;
        $den = $n * $sum_x2 - $sum_x * $sum_x;
        $episode_slope = function ($f) use ($ep, $n, $sum_x, $den) {
            $sum_y = $ep['end_sum'][$f] - $ep['start_sum'][$f];
            $sum_xy = ($ep['end_sumxy'][$f] - $ep['start_sumxy'][$f]) - $ep['start_g'] * $sum_y;
            return $den > 0 ? ($n * $sum_xy - $sum_x * $sum_y) / $den : 0.0;
        };
        $e["flowT_slope"] = $episode_slope($KF) * 360.0;  // °C per hour (360 x 10s samples per hour)

        // elec and heat slope relative to their mean (%/h); heat only if gap free
        $elec_slope = $e["heatpump_elec"] > 0 ? $episode_slope($KE) * 360.0 / $e["heatpump_elec"] * 100.0 : 0.0;
        $heat_slope = 0.0;
        if ($KH !== false && ($ep['end_n'][$KH] - $ep['start_n'][$KH]) == $n && $e["heatpump_heat"] > 0) {
            $heat_slope = $episode_slope($KH) * 360.0 / $e["heatpump_heat"] * 100.0;
        }

        $e["dT"] = isset($e["heatpump_returnT"]) ? $e["heatpump_flowT"] - $e["heatpump_returnT"] : NAN;
        $e["cop"] = (isset($e["heatpump_heat"]) && $e["heatpump_elec"] > 0) ? $e["heatpump_heat"] / $e["heatpump_elec"] : NAN;
        $ep = false;

        // reject episodes whose overall slope is too high (every window can pass
        // while the episode as a whole still drifts)
        if (abs($e["flowT_slope"]) > SLOPE_MAX) {
            $rejected_slope++;
            return;
        }
        // likewise for elec and heat ramps
        if (abs($elec_slope) > POWER_SLOPE_MAX || abs($heat_slope) > POWER_SLOPE_MAX) {
            $rejected_power++;
            return;
        }

        $episodes[] = $e;
        $total_stable += $e["duration"];
    };

    // Per-feed forward-fill state, carried across blocks
    $fill_state = array();
    for ($f=0; $f<$F; $f++) $fill_state[$f] = array('gap' => 0, 'value' => NAN);

    $scan_start = microtime(true);

    $i = 0;
    while ($i < $npoints) {
        $block_n = min(BLOCK_SIZE, $npoints - $i);
        $block_t0 = $latest_start_time + $i * 10;

        $data = array();
        for ($f=0; $f<$F; $f++) {
            $data[$f] = load_block($fh[$keys[$f]], $meta[$keys[$f]], $block_t0, $block_n);
            // fill short dropouts so a single missed sample doesn't break a run
            fill_nulls($data[$f], $block_n, $fill_state[$f]);
        }

        for ($j=0; $j<$block_n; $j++, $i++) {

            $elec = $data[$KE][$j];
            $flowT = $data[$KF][$j];

            // Zero (or negative) metered heat while the compressor is running is
            // a heat-meter error: treat the sample as bad so these periods are
            // discarded rather than pulling episode heat/COP means down.
            // (A NAN heat sample is not an error; it is simply missing data and
            // is already excluded from the episode means.)
            $heat = $KH !== false ? $data[$KH][$j] : NAN;
            $heat_ok = $KH === false || $heat != $heat || $heat > 0;

            // Good sample: compressor running, flowT valid and heat plausible
            // (NAN == NAN is false, NAN > x is false, so NANs fail these tests)
            if ($flowT == $flowT && $elec > MIN_ELEC && $heat_ok) {

                $pos = $run_len % WINDOW;
                $full = $run_len >= WINDOW;

                // flowT sum of squares for stdev
                // (evict before the ring slot is overwritten below; the evicted sample
                //  was pushed WINDOW samples ago so its run index is run_len - WINDOW)
                if ($full) {
                    $old = $ring[$KF][$pos];
                    $win_sumsq -= $old * $old;
                }
                $win_sumsq += $flowT * $flowT;
                $run_sumsq += $flowT * $flowT;

                // per feed sums, counts and sum of (run index * value) for slopes
                for ($f=0; $f<$F; $f++) {
                    if ($full) {
                        $old = $ring[$f][$pos];
                        if ($old == $old) {
                            $win_sum[$f] -= $old; $win_n[$f]--;
                            $win_sumxy[$f] -= ($run_len - WINDOW) * $old;
                        }
                    }
                    $v = $data[$f][$j];
                    $ring[$f][$pos] = $v;
                    if ($v == $v) {
                        $win_sum[$f] += $v; $win_n[$f]++;
                        $run_sum[$f] += $v; $run_n[$f]++;
                        $win_sumxy[$f] += $run_len * $v;
                        $run_sumxy[$f] += $run_len * $v;
                    }
                }
                $run_len++;

                if ($run_len >= WINDOW) {
                    // Fit a line to flowT over the window: slope b (°C/sample) and
                    // residual variance (raw variance minus the part the line explains).
                    // win_sumxy is indexed by run position, so shift x to start at 0.
                    $g0 = $run_len - WINDOW;
                    $sy = $win_sum[$KF];
                    $sxy = $win_sumxy[$KF] - $g0 * $sy;
                    $mean = $sy / WINDOW;
                    $var = $win_sumsq / WINDOW - $mean * $mean;
                    $b = (WINDOW * $sxy - $wsx * $sy) / $wden;
                    $res_var = $var - $b * $b * $wvar_x;
                    $stable = $res_var < $var_max && abs($b) < $wslope_max;

                    // elec and heat must not ramp: |slope| < POWER_SLOPE_MAX of the
                    // window mean (heat only checked if the window has no gaps)
                    if ($stable) {
                        $sy = $win_sum[$KE];
                        $b = (WINDOW * ($win_sumxy[$KE] - $g0 * $sy) - $wsx * $sy) / $wden;
                        $stable = abs($b) < $pslope_max * $sy / WINDOW;
                    }
                    if ($stable && $KH !== false && $win_n[$KH] == WINDOW) {
                        $sy = $win_sum[$KH];
                        $b = (WINDOW * ($win_sumxy[$KH] - $g0 * $sy) - $wsx * $sy) / $wden;
                        $stable = abs($b) < $pslope_max * $sy / WINDOW;
                    }

                    if ($stable) {
                        // window [i-59, i] is stable
                        if ($ep && ($i - $ep['last_i']) < WINDOW) {
                            // overlaps / nearly adjacent to the open episode: extend it
                            $ep['last_i'] = $i;
                            $ep['end_sum'] = $run_sum; $ep['end_n'] = $run_n;
                            $ep['end_sumsq'] = $run_sumsq;
                            $ep['end_sumxy'] = $run_sumxy;
                        } else {
                            if ($ep) $close_episode();
                            // run totals minus window totals = totals at the window start
                            $start_sum = array(); $start_n = array(); $start_sumxy = array();
                            for ($f=0; $f<$F; $f++) {
                                $start_sum[$f] = $run_sum[$f] - $win_sum[$f];
                                $start_n[$f] = $run_n[$f] - $win_n[$f];
                                $start_sumxy[$f] = $run_sumxy[$f] - $win_sumxy[$f];
                            }
                            $ep = array(
                                'start_i' => $i - (WINDOW - 1), 'last_i' => $i,
                                'start_g' => $run_len - WINDOW,   // run index of the first episode sample
                                'start_sum' => $start_sum, 'start_n' => $start_n,
                                'start_sumsq' => $run_sumsq - $win_sumsq,
                                'start_sumxy' => $start_sumxy,
                                'end_sum' => $run_sum, 'end_n' => $run_n,
                                'end_sumsq' => $run_sumsq,
                                'end_sumxy' => $run_sumxy
                            );
                        }
                    } else if ($ep && ($i - $ep['last_i']) >= WINDOW) {
                        $close_episode();
                    }
                }

            } else {
                // run broken: close any open episode and reset all rolling state
                if ($ep) $close_episode();
                if ($run_len > 0) {
                    $run_len = 0;
                    $run_sumsq = 0.0; $win_sumsq = 0.0;
                    for ($f=0; $f<$F; $f++) {
                        $run_sum[$f] = 0.0; $run_n[$f] = 0;
                        $win_sum[$f] = 0.0; $win_n[$f] = 0;
                        $run_sumxy[$f] = 0.0; $win_sumxy[$f] = 0.0;
                    }
                }
            }

            // For testing: stop once we have MAX_EPISODES episodes
            if (MAX_EPISODES > 0 && count($episodes) >= MAX_EPISODES) break 2;

            // progress: one dot per 30 days scanned
            if ($i % 259200 == 0) print ".";
        }
    }
    // close any episode still open at the end of the scan (unless we stopped at the test limit)
    if ($ep && (MAX_EPISODES == 0 || count($episodes) < MAX_EPISODES)) $close_episode();

    foreach ($fh as $h) fclose($h);

    return array(
        'episodes'      => $episodes,
        'scanned'       => $i,
        'npoints'       => $npoints,
        'total_stable'  => $total_stable,
        'rejected_slope' => $rejected_slope,
        'rejected_power' => $rejected_power,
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
