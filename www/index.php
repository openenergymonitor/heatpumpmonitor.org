<?php
// die;
/*
All HeatpumpMonitor.org code is released under the GNU Affero General Public License.
See COPYRIGHT.txt and LICENSE.txt.
Part of the OpenEnergyMonitor project:
http://openenergymonitor.org
*/

// This is the front controller for the HeatpumpMonitor.org web application
// It is responsible for routing requests to the correct controller and action
// It also loads the necessary models and views

// This is a very simple and lightweight MVC implementation.
// Designed to keep dependencies to a minimum and to implement only the basics.

// Load mysql & redis database
// $req_time_start = microtime(true);
define('EMONCMS_EXEC', 1);
require "Lib/load_database.php";
require "core.php";
require "route.php";

// ----------------------------------------------------------------------------------
// Security headers, sent on every response before any output
// ----------------------------------------------------------------------------------
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
if (is_https()) {
    header('Strict-Transport-Security: max-age=31536000');
}
// Vue 2 compiles templates in the browser ('unsafe-eval') and the views carry
// inline <script> blocks ('unsafe-inline'), so this policy is about limiting
// *where* code can load from, plus framing, object embedding and form targets.
// All third party libraries are vendored under theme/vendor (see MANIFEST.md
// there) and load with SRI hashes; the PayPal donate SDK is the one exception.
header("Content-Security-Policy: "
    ."default-src 'self'; "
    ."script-src 'self' 'unsafe-inline' 'unsafe-eval' https://www.paypalobjects.com; "
    ."style-src 'self' 'unsafe-inline'; "
    ."font-src 'self' data:; "
    ."img-src 'self' data: blob: https:; "
    ."connect-src 'self'; "
    ."frame-src https://www.paypal.com https://www.paypalobjects.com; "
    ."worker-src 'self' blob:; "
    ."manifest-src 'self'; "
    ."object-src 'none'; "
    ."base-uri 'self'; "
    ."form-action 'self'; "
    ."frame-ancestors 'self'");

// User model is required for session management
// RememberMe model is required for remember me functionality
//
// Rememberme takes the emoncms connection, not ours: accounts and their
// persistent login tokens both live in the emoncms database, which this site
// shares. Storing the tokens there rather than in a local table is what makes a
// password reset on emoncms.org revoke the cookies held here as well. The cookie
// name is ours, and cookies are host scoped, so a token issued by one site is
// never presented to the other; only the storage and the revocation are shared.
require("Modules/user/rememberme_model.php");
$rememberme = new Rememberme($emoncms_mysqli, "HPMON_ORG_REMEMBERME");
require("Modules/user/user_model.php");
$user = new User($mysqli,$rememberme);

// System model is used for loading system meta data
require ("Modules/system/system_model.php");
$system = new System($mysqli);

// System stats model is used for loading system stats data
require ("Modules/system/system_stats_model.php");
$system_stats = new SystemStats($mysqli,$system);

require_once "Modules/system/system_photos_model.php";
$system_photos = new SystemPhotos($mysqli, $system);

// Path and route
// Build $path from the configured domain rather than the request's Host header,
// so it cannot be steered by a client (open redirect / reflected XSS). Falls
// back to HTTP_HOST only when settings.php has no domain set.
$path = get_application_path($settings['domain'] ?? false);
$route = new Route(get('q'), server('DOCUMENT_ROOT'), server('REQUEST_METHOD'));

// Session
$session = $user->emon_session_start();

// Default route
if ($route->controller=="") {
    // If public mode is enabled, show public systems
    if ($settings['public_mode_enabled']) {
        $route->controller = "home";
        $route->action = "";
    } else {
        // If user is not logged in, show login page
        if (!$session['userid']) {
            $route->controller = "user";
            $route->action = "login";
        } else {
            // If user is logged in, show user systems
            $route->controller = "home";
            $route->action = "";
        }
    }
}

// Redirects
if ($route->controller=="economics") { $route->controller = "home"; $route->action = "economics"; }
if ($route->controller=="flowtemp") { $route->controller = "home"; $route->action = "flowtemp"; }
if ($route->controller=="predictors") { $route->controller = "home"; $route->action = "predictors"; }


$output = "";

// Dynamically load the controller based on the route
$controller_file = "Modules/".$route->controller."/".$route->controller."_controller.php";
// Resolve and restrict included controller files to the Modules directory to prevent path traversal
$modules_real = realpath('Modules');
$controller_real = realpath($controller_file);
if ($modules_real !== false && $controller_real !== false && strpos($controller_real, $modules_real . DIRECTORY_SEPARATOR) === 0) {
    require $controller_real;
    $fn = $route->controller . "_controller";
    if (function_exists($fn)) {
        $output = $fn();
    }
}

switch ($route->controller) {

    // These are individual pages that are not *yet* part of the main modules

    // The heat demand explorer is now part of the MyHeatpump dashboard, with the
    // measured heat demand worked out nightly (scripts/measurements). Old links
    // open the dashboard's heat demand tool, or without a system the list with
    // the measured heat demand columns.
    case "heatloss":
        $systemid = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($systemid > 0) {
            header("Location: ".$path."dashboard?id=$systemid&heatdemand=1", true, 302);
        } else {
            header("Location: ".$path."system/list/public?add=heat_loss,m_heat_loss_design,oversizing_factor", true, 302);
        }
        exit();

    case "daily":
        $route->format = "html";

        $systemid = 2;
        if (isset($_GET['id'])) $systemid = (int) $_GET['id'];
        
        $output = view("views/daily.php", array(
            "userid"=>$session['userid'],
            "systemid"=>$systemid,
            "stats_schema"=>$system_stats->schema['system_stats_daily']  
        ));
        break;

    case "outsidetemp":
        $route->format = "html";

        $systemid = 2;
        if (isset($_GET['id'])) $systemid = (int) $_GET['id'];

        $output = view("views/outsidetemp.php", array(
            "systemid"=>$systemid
        ));
        break;

    case "monthly":
        $route->format = "html";
        
        $systemid = 2;
        if (isset($_GET['id'])) $systemid = (int) $_GET['id'];
        
        $output = view("views/monthly.php", array(
            "userid"=>$session['userid'],
            "systemid"=>$systemid,   
            'system_stats_monthly'=>$system_stats->schema['system_stats_monthly_v2']
        ));
        break;

    case "compare":
        $route->format = "html";
        $output = view("views/compare.php", array("userid"=>$session['userid']));
        break;

    case "about":
        $route->format = "html";
        $output = view("views/about.php", array(
            "userid"=>$session['userid'],
            "number_of_systems"=>$system->count_public()    
        ));
        break;
        
    case "api-helper":
        $route->format = "html";
        $output = view("views/api.php", array("userid"=>$session['userid']));
        break;

    case "aggregation":
        $route->format = "html";
        $output = view("views/aggregation.php", array());
        break;

    case "remote-feed":
        $route->format = "json";
        require "remote_feed.php";
        $output = get_data_remote();
        break;
}

// The final step is to output the content
// The output format is determined by the route format
// html, json, text

switch ($route->format) {

    case "html":
        echo view("theme/theme.php", array("content"=>$output, "route"=>$route, "session"=>$session));
        break;
        
    case "json":
        header('Content-Type: application/json');
        header('Vary: Accept-Encoding');
        // Public data that other sites may read from the browser, e.g heatlossjs.
        // '*' does not allow credentials, so a visitor's login can't be used.
        $cors_routes = array("system/list/public", "system/stats/last365", "measurement/list", "measurement/system");
        if ($settings['public_mode_enabled'] && in_array(rtrim($route->controller."/".$route->action."/".$route->subaction, "/"), $cors_routes, true)) {
            header('Access-Control-Allow-Origin: *');
        }
        $json = json_encode($output);
        // Gzip JSON for clients that accept it: Apache's default mod_deflate
        // config leaves application/json uncompressed, and the large responses
        // (signature/list, timeseries/data, stats) shrink 5-10x.
        if (strlen($json) > 1024 && !headers_sent() && !ini_get('zlib.output_compression')
            && isset($_SERVER['HTTP_ACCEPT_ENCODING']) && stripos($_SERVER['HTTP_ACCEPT_ENCODING'], 'gzip') !== false) {
            header('Content-Encoding: gzip');
            $json = gzencode($json, 6);
        }
        echo $json;
        break;
        
    case "text":
        header('Content-Type: text/plain');
        echo $output;
        break;
}

// That's it! We welcome contributions to the HeatpumpMonitor.org project

/*
// debug slow requests
$elapsed =  microtime(true) - $req_time_start;
if ($elapsed>0.1) {
  $fh = fopen("/var/log/heatpumpmonitor/request_time.log","a");

  $system_id = isset($_GET['id']) ? (int) $_GET['id'] : '';
  $userid = isset($session['userid']) ? (int) $session['userid'] : '';

  fwrite($fh,$_SERVER['REMOTE_ADDR']." u:".$userid." s:".$system_id." ".get('q')." ".$elapsed."\n");
  fclose($fh);
}
*/
