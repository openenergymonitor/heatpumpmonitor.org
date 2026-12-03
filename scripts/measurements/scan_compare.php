<?php
// Check the C feed scan (measurements_scan.c) against the PHP one
// (scan_days_php in system_measurements.php) for one system: every field of
// every scanned day, its events and flow map included, must be the same,
// types and all. Run it after any change to either. Read only: nothing is saved.
//
// Usage: php scripts/measurements/scan_compare.php <systemid> [days]
//   days   from the start of the system's data (default: all)
//
// Run it with opcache on as well (php -d opcache.enable_cli=1 ...) to check the
// PHP scan gives the same days with the optimizer as without.

if (PHP_SAPI !== 'cli') exit(1);

$systemid = isset($argv[1]) ? (int) $argv[1] : 0;
if ($systemid < 1) die("Usage: php scan_compare.php <systemid> [days]\n");
$ndays = isset($argv[2]) ? (int) $argv[2] : 0;

define('MEASUREMENTS_LIB', 1);
require __DIR__."/system_measurements.php";
if (!is_executable(MEASUREMENTS_SCAN_BIN)) die("Not built: make -C ".__DIR__."\n");

$tz = new DateTimeZone(TIMEZONE);
$ctx = scan_setup($mysqli, $emoncms_mysqli, $systemid, array(), true, $tz);
if (is_string($ctx)) die("Can't be scanned: $ctx\n");
if ($ctx === null) die("No data\n");
if ($ndays) {
    $date = clone $ctx['date'];
    $date->modify("+$ndays days");
    $ctx['end'] = min($ctx['end'], $date->getTimestamp());
}

$t = microtime(true);
$php = scan_days_php($ctx);
$t_php = microtime(true) - $t;

$t = microtime(true);
$c = scan_days_c($ctx);
$t_c = microtime(true) - $t;
foreach ($ctx['fh'] as $h) fclose($h);
if (is_string($c)) die("C scanner: $c\n");

// Same days, each the same in every field: serialize tells int from float and -0.0 from 0.0
$bad_days = 0; $bad = array(); $nfields = 0;
foreach (array_unique(array_merge(array_keys($php), array_keys($c))) as $ts) {
    $a = $php[$ts] ?? null; $b = $c[$ts] ?? null;
    if ($a === null || $b === null) { $bad_days++; $bad[] = "day $ts only in ".($a === null ? "C" : "PHP"); continue; }
    $diff = false;
    foreach (array_unique(array_merge(array_keys($a), array_keys($b))) as $k) {
        $nfields++;
        if (serialize($a[$k] ?? null) !== serialize($b[$k] ?? null)) {
            $diff = true;
            if (count($bad) < 10) $bad[] = "day ".date("Y-m-d", $ts)." $k:\n    php ".substr(json_encode($a[$k] ?? null, JSON_PRESERVE_ZERO_FRACTION), 0, 300).
                "\n    c   ".substr(json_encode($b[$k] ?? null, JSON_PRESERVE_ZERO_FRACTION), 0, 300);
        }
    }
    if ($diff) $bad_days++;
}

printf("%d days, %d fields: %s\n", count($php), $nfields, $bad_days ? "$bad_days days DIFFER" : "all identical");
foreach ($bad as $l) print "  $l\n";

// How much of the scan the days reached, so a match means something
$n = array('heat' => 0, 'flowmap' => 0, 'max4h' => 0, 'flow max4h' => 0, 'loop events' => 0, 'starts' => 0,
    'meter' => 0, 'pump' => 0, 'fr_k' => 0, 'room feed' => 0);
foreach ($php as $d) {
    if ($d['data_s']) $n['heat']++;
    if ($d['flowmap'] && count($d['flowmap']['s'])) $n['flowmap']++;
    if ($d['heat_max4h'] !== null) $n['max4h']++;
    if ($d['space_flowT_max4h'] !== null) $n['flow max4h']++;
    if ($e = $d['events']) {
        $n['loop events'] += count($e['loop']);
        $n['starts'] += count($e['starts']);
        if ($e['meter'] && $e['meter'][2]) $n['meter']++;
        if ($e['pump']) $n['pump']++;
        if ($e['fr_k'] !== null) $n['fr_k']++;
        if ($e['room']) $n['room feed']++;
    }
}
$l = array(); foreach ($n as $k => $v) $l[] = "$k $v";
print "Days with: ".implode(", ", $l)."\n";
printf("PHP %.1fs (%.2f ms/day), C %.2fs (%.2f ms/day, including the PHP that finishes each day)\n",
    $t_php, 1000 * $t_php / max(1, count($php)), $t_c, 1000 * $t_c / max(1, count($php)));
exit($bad_days ? 1 : 0);
