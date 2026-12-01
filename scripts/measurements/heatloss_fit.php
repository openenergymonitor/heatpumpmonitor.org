<?php

// Heat loss fit functions used by scripts/measurements/system_measurements.php.
// Ported from the heat demand explorer (www/views/heatloss.php, since removed): robust line fit,
// then exclude days below the balance point and refit until it settles. The dashboard's heat
// demand tool (www/Modules/dashboard/myheatpump_heatdemand.js) uses the same method on the
// days in its window; keep the two in step when either changes.

// Ordinary least squares over points [[x,y],...] with x >= min_x. Null with
// fewer than 2 points or all at the same x
function calculateLineOfBestFit($points, $min_x) {
    $xSum = 0; $ySum = 0; $xySum = 0; $xxSum = 0; $n = 0;
    foreach ($points as $p) {
        if ($p[0] >= $min_x) {
            $xSum += $p[0]; $ySum += $p[1];
            $xxSum += $p[0] * $p[0]; $xySum += $p[0] * $p[1];
            $n++;
        }
    }
    if ($n < 2) return null;
    $denom = ($n * $xxSum - $xSum * $xSum);
    if ($denom == 0) return null;
    $m = ($n * $xySum - $xSum * $ySum) / $denom;
    $b = ($ySum - $m * $xSum) / $n;
    return array('m' => $m, 'b' => $b);
}

// OLS with iterative outlier trimming (drop residuals > k*s, refit). Null
// with fewer than 3 points
function calculateRobustFit($points, $min_x, $k, $maxIter) {
    $pts = array();
    foreach ($points as $p) if ($p[0] >= $min_x) $pts[] = $p;
    if (count($pts) < 3) return null;

    $fit = calculateLineOfBestFit($pts, -INF);
    if (!$fit) return null;
    for ($iter = 0; $iter < $maxIter; $iter++) {
        $sse = 0;
        foreach ($pts as $p) { $r = $p[1] - ($fit['m'] * $p[0] + $fit['b']); $sse += $r * $r; }
        $s = sqrt($sse / max(1, count($pts) - 2));
        if ($s <= 0) break;
        $thresh = $k * $s;
        $kept = array();
        foreach ($pts as $p) if (abs($p[1] - ($fit['m'] * $p[0] + $fit['b'])) <= $thresh) $kept[] = $p;
        if (count($kept) === count($pts) || count($kept) < 3) break;
        $f = calculateLineOfBestFit($kept, -INF);
        if (!$f) break;
        $pts = $kept; $fit = $f;
    }
    return $fit;
}

// Heat demand fit with iterated exclusion of the low-ΔT DHW/standby floor.
// Returns array('m'=>, 'b'=>, 'base_DT'=>), or null when the fit has no
// positive slope. A refit that fails stops the iteration at the last good fit,
// as the dashboard's heatdemand_fit
function calculateHeatDemandFit($dataPoints, $min_x) {
    $fit = calculateRobustFit($dataPoints, $min_x, 2.5, 3);
    if (!$fit || !($fit['m'] > 0)) return null;
    $base = -$fit['b'] / $fit['m'];

    for ($it = 0; $it < 6; $it++) {
        if ($base <= $min_x) break; // nothing below the filter to exclude
        $f = calculateRobustFit($dataPoints, $base, 2.5, 3);
        if (!$f || !($f['m'] > 0)) break;
        $fit = $f;
        $nb = -$fit['b'] / $fit['m'];
        if (abs($nb - $base) < 0.1) { $base = $nb; break; }
        $base = $nb;
    }

    return array('m' => $fit['m'], 'b' => $fit['b'], 'base_DT' => $base);
}

// Prediction-interval stats about y = m*x + b over points with x >= minx
function calculatePIStats($points, $m, $b, $minx) {
    $n = 0; $xSum = 0;
    foreach ($points as $p) { if ($p[0] < $minx) continue; $n++; $xSum += $p[0]; }
    if ($n < 3) return null;
    $xbar = $xSum / $n;
    $Sxx = 0; $sse = 0;
    foreach ($points as $p) {
        if ($p[0] < $minx) continue;
        $r = $p[1] - ($m * $p[0] + $b);
        $Sxx += ($p[0] - $xbar) * ($p[0] - $xbar);
        $sse += $r * $r;
    }
    if ($Sxx <= 0) return null;
    return array('n' => $n, 'xbar' => $xbar, 'Sxx' => $Sxx, 's' => sqrt($sse / ($n - 2)));
}

function piHalfWidth($stats, $x0, $z) {
    return $z * $stats['s'] * sqrt(1 + 1 / $stats['n'] + ($x0 - $stats['xbar']) * ($x0 - $stats['xbar']) / $stats['Sxx']);
}
