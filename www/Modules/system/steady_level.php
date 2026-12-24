<?php

// no direct access
defined('EMONCMS_EXEC') or die('Restricted access');

// Steady running against the Vaillant Arotherm+ datasheet, from the steady
// episodes (signature_episodes), for every system at once. The fit and the
// episode filters match level_from_episodes() and AROTHERM_FIT in
// Modules/dashboard/myheatpump_measurements.js (the Measurements card), which
// were ported from scripts/feed_scan/arotherm_model.php: change them together.
//
// Level = datasheet electricity for the same heat / measured electricity, over
// steady space heating episodes at 30-70 rps, flow 25-45 °C and at least 15 K
// of lift. Other makes are measured against the Arotherm+ fit as a common
// benchmark, as % of Carnot is.
class SteadyLevel
{
    const MIN_HOURS = 20;

    // Heat output per rps as a share of nominal capacity, to infer speed
    private static function volcap($f, $o)
    {
        return max((1.070e-2 + 2.889e-4 * $o + 6.495e-7 * $o * $o) * (1 - 9.330e-3 * ($f - 50)), 1e-4);
    }

    public static function speed($q, $f, $o, $kw)
    {
        return $kw / ($q * self::volcap($f, $o));
    }

    // Datasheet COP (generic v2 fit, before defrost, no standby)
    public static function cop($q, $f, $o, $kw)
    {
        $p = array(0.24930, 0.74153, -0.48742, 0.66656, -1.05159, 0.32990, -0.03477, -0.00303);
        $qh = $kw / $q;
        $s = min(max(self::speed($q, $f, $o, $kw), 30), 120) / 100;
        $Tc = $f + 273.15 + 4 * $qh;
        $Te = $o + 273.15 - 7 * $qh;
        $L = max($Tc - $Te, 5);
        $z = ($L - 45) / 45;
        $w = ($f - 50) / 15;
        $eta = ($p[0] + $p[1] * $s + $p[2] * $s * $s + $p[3] * $s * $z)
             * (1 + $p[4] * $z + $p[5] * $z * $z + $p[6] * $z * $z * $z)
             * (1 + $p[7] * $w);
        return $eta * $Tc / $L;
    }

    // Levels for the given systems: array(id => nominal kW), episodes starting
    // at or after $start (null for all). Returns array(id => array(level, hours))
    // for the systems with any qualifying episodes; level is null below MIN_HOURS.
    public static function levels($mysqli, $qnom_by_id, $start = null)
    {
        if (!count($qnom_by_id)) return array();
        $sql = "SELECT system_id, heat, elec, flowT, outsideT, duration FROM signature_episodes
                WHERE heat > 0 AND elec > 0 AND duration > 0 AND outsideT IS NOT NULL
                AND flowT >= 25 AND flowT <= 45 AND flowT - outsideT >= 15";
        if ($start !== null) $sql .= " AND start_time >= " . (int) $start;
        // A few systems (the system page asking for its own): don't scan everyone's episodes
        if (count($qnom_by_id) <= 20) $sql .= " AND system_id IN (" . implode(',', array_map('intval', array_keys($qnom_by_id))) . ")";
        $result = $mysqli->query($sql, MYSQLI_USE_RESULT);
        if (!$result) return array();

        $sums = array();
        while ($r = $result->fetch_row()) {
            $id = (int) $r[0];
            if (!isset($qnom_by_id[$id])) continue;
            $q = $qnom_by_id[$id];
            $h = (float) $r[1]; $el = (float) $r[2]; $f = (float) $r[3]; $o = (float) $r[4]; $d = (float) $r[5];
            $kw = $h / 1000;
            $rps = self::speed($q, $f, $o, $kw);
            if ($rps < 30 || $rps > 70) continue;
            if (!isset($sums[$id])) $sums[$id] = array(0.0, 0.0, 0.0);
            $sums[$id][0] += $h / self::cop($q, $f, $o, $kw) * $d;
            $sums[$id][1] += $el * $d;
            $sums[$id][2] += $d / 3600;
        }
        $result->free();

        $levels = array();
        foreach ($sums as $id => $s) {
            $ok = $s[2] >= self::MIN_HOURS && $s[1] > 0;
            $levels[$id] = array($ok ? $s[0] / $s[1] : null, $s[2]);
        }
        return $levels;
    }
}
