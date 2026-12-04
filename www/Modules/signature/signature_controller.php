<?php

// no direct access
defined('EMONCMS_EXEC') or die('Restricted access');

function signature_controller() {

    global $session, $route, $user, $mysqli, $settings, $system, $system_stats;

    if ($route->action == "") {
        return view("Modules/signature/views/signature_view.php", array());
    }

    require "Modules/signature/signature_model.php";
    $signature_model = new Signature($mysqli);

    // List the episodes of a system: signature/list.json?id=&start=&end=
    // start and end (unix seconds, optional) keep episodes with
    // start <= start_time < end; without them, all of the system's episodes.
    if ($route->action == "list") {
        $route->format = "json";
        if (!isset($_GET['id']) || !is_string($_GET['id']) || !ctype_digit($_GET['id'])) {
            return array("error" => "id must be a system id number");
        }
        $system_id = (int) $_GET['id'];

        // Only return episodes the user is allowed to see. has_read_access grants
        // access to public/published systems (so anonymous viewing works), plus
        // the system's owner and admins.
        $userid = isset($session['userid']) ? (int) $session['userid'] : 0;
        if (!$system->has_read_access($userid, $system_id)) {
            return array("error" => "Access denied");
        }

        $start = null;
        $end = null;
        if (isset($_GET['start']) && $_GET['start'] !== '') {
            if (!is_string($_GET['start']) || !ctype_digit($_GET['start'])) {
                return array("error" => "start must be a unix timestamp in seconds");
            }
            $start = (int) $_GET['start'];
        }
        if (isset($_GET['end']) && $_GET['end'] !== '') {
            if (!is_string($_GET['end']) || !ctype_digit($_GET['end'])) {
                return array("error" => "end must be a unix timestamp in seconds");
            }
            $end = (int) $_GET['end'];
        }
        if ($start !== null && $end !== null && $end <= $start) {
            return array("error" => "end must be after start");
        }

        return $signature_model->get_episodes($system_id, $start, $end);
    }

    // List the systems with a count of signatures for each: only the systems
    // the user may read, so the ids of private systems aren't disclosed.
    if ($route->action == "systems") {
        $route->format = "json";
        $userid = isset($session['userid']) ? (int) $session['userid'] : 0;
        return $signature_model->get_system_counts($userid, $system->is_admin($userid));
    }
}
