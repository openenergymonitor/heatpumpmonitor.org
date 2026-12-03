<?php

// Which systems' daily stats read a feed the slow way. The myheatpump daily
// processor reads PHPFina feeds straight from their files (about 10 ms per day
// of data); any other engine, a virtual feed above all, goes through
// $feed->get_data for every day, which can make a system several times slower
// (system 2 with one virtual feed: 100 s against 24 s without it).
//
// Read only. Covers the systems process_daily_cli.php processes: url host
// matching emoncms_host, with an app and a user.
//
// Usage: php scripts/daily_feed_engines.php

$dir = dirname(__DIR__);
chdir("$dir/www");

define('EMONCMS_EXEC', 1);
require "core.php";
require "Lib/load_database.php";

require("Modules/user/user_model.php");
$user = new User($mysqli, false);

require ("Modules/system/system_model.php");
$system = new System($mysqli);

// Feeds read by get_heatpump_stats for every day (the cumulative kWh feeds
// are only read at two points, so their engine hardly matters)
$keys = array("heatpump_elec", "heatpump_flowT", "heatpump_returnT", "heatpump_outsideT",
    "heatpump_roomT", "heatpump_heat", "heatpump_dhw", "heatpump_error",
    "heatpump_cooling", "immersion_elec", "boiler_heat");

$engines = array(0 => "MySQL", 1 => "TIMESTORE", 2 => "PHPTimeSeries", 4 => "PHPTIMESTORE",
    5 => "PHPFina", 6 => "PHPFiwa", 7 => "Virtual", 8 => "MySQL Memory", 9 => "Redis buffer", 10 => "CassandraEngine");

$host_of = function ($url) {
    $host = strtolower((string) parse_url((string) $url, PHP_URL_HOST));
    return preg_replace('/^www\./', '', $host);
};
$emoncms_host = $host_of($settings['emoncms_host']);

$checked = 0;
$slow = array();          // systemid => list of "key: engine (feed id)"
$by_key = array();        // "key engine" => count

foreach ($system->list_admin() as $row) {
    if ($host_of($row->url) !== $emoncms_host) continue;
    if ((int) $row->app_id < 1) continue;
    if (!$user->get((int) $row->userid)) continue;

    $result = $emoncms_mysqli->query("SELECT config FROM app WHERE id = ".(int) $row->app_id);
    if (!$result || !($app = $result->fetch_object())) continue;
    $config = json_decode($app->config);
    if (!$config) continue;
    $checked++;

    foreach ($keys as $key) {
        if (!isset($config->$key) || (int) $config->$key < 1) continue;
        $feedid = (int) $config->$key;
        $result = $emoncms_mysqli->query("SELECT engine FROM feeds WHERE id = $feedid");
        if (!$result || !($feed = $result->fetch_object())) {
            $engine = "missing";
        } else if ((int) $feed->engine == 5) {
            continue;
        } else {
            $engine = $engines[(int) $feed->engine] ?? "engine ".$feed->engine;
        }
        $slow[(int) $row->id][] = "$key: $engine (feed $feedid)";
        $by_key["$key $engine"] = ($by_key["$key $engine"] ?? 0) + 1;
    }
}

print "Systems on $emoncms_host checked: $checked\n";
print "Systems with a daily feed that is not PHPFina: ".count($slow)."\n\n";
if (count($by_key)) {
    arsort($by_key);
    print "By feed and engine:\n";
    foreach ($by_key as $k => $n) printf("  %-40s %4d\n", $k, $n);
    print "\nSystems:\n";
    ksort($slow);
    foreach ($slow as $id => $list) printf("  %5d  %s\n", $id, implode(", ", $list));
}
