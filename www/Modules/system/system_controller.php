<?php

// no direct access
defined('EMONCMS_EXEC') or die('Restricted access');

function system_controller() {

    global $session, $route, $user, $system, $mysqli, $system_stats, $system_photos, $settings, $redis;

    if ($route->action=="new") {
        $route->format = "html";
        if ($session['userid']) {
            $system_data = $system->new($session['userid']);
            return view("Modules/system/system_view.php", array(
                "mode"=>"edit", 
                "system_data"=>$system_data, 
                'admin'=>$session['admin'], 
                'schema'=>$system->schema_meta,
                'email'=>"",
                'system_stats_monthly'=>$system_stats->schema['system_stats_monthly_v2']
            ));
        }
    }

    if ($route->action=="edit") {
        $route->format = "html";
        if ($session['userid']) {
            $systemid = get("id",false);
            $system_data = $system->get($session['userid'],$systemid);
            if (is_object($system_data)) {
                // Owner's email, for the admin "Email" button only
                $email = "";
                if ($session['admin'] && isset($system_data->userid)) {
                    $u = $user->get($system_data->userid);
                    if (is_object($u) && isset($u->email)) $email = (string) $u->email;
                }
                
                return view("Modules/system/system_view.php", array(
                    "mode"=>"edit", 
                    "system_data"=>$system_data, 
                    'admin'=>$session['admin'], 
                    'schema'=>$system->schema_meta,
                    'email'=>$email,
                    'system_stats_monthly'=>$system_stats->schema['system_stats_monthly_v2']
                ));
            }
        }
    }

    if ($route->action=="view") {
        $route->format = "html";
        $systemid = get("id",false);
        $system_data = $system->get($session['userid'],$systemid);

        // As above; $system_data is an error array when the system is unreadable
        $email = "";
        if ($session['admin'] && is_object($system_data) && isset($system_data->userid)) {
            $u = $user->get($system_data->userid);
            if (is_object($u) && isset($u->email)) $email = (string) $u->email;
        }

        return view("Modules/system/system_view.php", array(
            "mode"=>"view", 
            "system_data"=>$system_data, 
            'admin'=>$session['admin'], 
            'schema'=>$system->schema_meta,
            'email'=>$email,
            'system_stats_monthly'=>$system_stats->schema['system_stats_monthly_v2']
        ));
    }
    
    if ($route->action=="log" && $session['admin']) {
        if ($route->format=="json") {
            $system_id = (int) get("id",false);
            return $system->get_changes($system_id);
        } else {
            $route->format = "html";
            $system_id = (int) get("id",false);
            return view("Modules/system/system_log_view.php", array(
                "system_id"=>$system_id
            ));
        }
    }

    if ($route->action=="list") {
        if ($route->format=="html") {
            // Measured design parameters, as extra list columns
            require_once "Modules/measurement/measurement_model.php";
            $measurement_columns = (new Measurement($mysqli, $system_stats))->columns();

            // Public list view
            if ($route->subaction=="public" && $settings['public_mode_enabled']) {
                return view("Modules/system/system_list.php",array(
                    "mode"=>"public",
                    "systems"=>$system->list_public(),
                    "columns"=>$system->get_columns(),
                    "stats_columns"=>$system_stats->schema['system_stats_monthly_v2'],
                    "measurement_columns"=>$measurement_columns
                ));

            // User list view
            } else if ($route->subaction=="user") {
                if ($session['userid']) {
                    return view("Modules/system/system_list.php",array(
                        "mode" => "user",
                        "systems"=>$system->list_user($session['userid']),
                        "columns"=>$system->get_columns(),
                        "stats_columns"=>$system_stats->schema['system_stats_monthly_v2'],
                        "measurement_columns"=>$measurement_columns,
                        "user_config"=>$system->get_list_config($session['userid'])
                    ));
                }

            // Admin list view
            } else if ($route->subaction=="admin") {
                if ($session['userid'] && $session['admin']) {
                    return view("Modules/system/system_list.php",array(
                        "mode" => "admin",
                        "systems"=>$system->list_admin(),
                        "columns"=>$system->get_columns(),
                        "stats_columns"=>$system_stats->schema['system_stats_monthly_v2'],
                        "measurement_columns"=>$measurement_columns
                    ));
                }
            } else if ($settings['public_mode_enabled']) {
                return view("Modules/system/system_list.php",array(
                    "mode"=>"public",
                    "systems"=>$system->list_public(),
                    "columns"=>$system->get_columns(),
                    "stats_columns"=>$system_stats->schema['system_stats_monthly_v2'],
                    "measurement_columns"=>$measurement_columns
                ));
            }
        } else {
            // Public list view
            if ($route->subaction=="public") {
                return $system->list_public();

            // User list view
            } else if ($route->subaction=="user") {
                if ($session['userid']) {
                    return $system->list_user($session['userid']);
                }

            // Admin list view
            } else if ($route->subaction=="admin") {
                if ($session['userid'] && $session['admin']) {
                    return $system->list_admin();
                }
            }
        }
    }

    // Return system stats
    if ($route->action=="stats") {
        $route->format = "json";
        
        $system_id = false;
        if (isset($_GET['id'])) {
            $system_id = (int) $_GET['id'];
        }

        $mode = "public";
        if (isset($_GET['mode'])) {
            if ($_GET['mode']=="user") {
                $mode = "user";
            } else if ($_GET['mode']=="admin" && $system->is_admin($session['userid'])) {
                $mode = "admin";
            }
        }

        // Read key access option
        if (isset($_GET['readkey']) && !$session['userid']) {
            // false for an unknown key: cast to 0, not logged in
            $session['userid'] = (int) $user->get_userid_from_apikey_read($_GET['readkey']);
        }

        // check userid has access to system
        if ($system_id!==false && !$system->has_read_access($session['userid'], $system_id)) {
            return array("success"=>false, "message"=>"Invalid access");
        }

        // stats?start=2016-01-01&end=2016-01-02
        if ($route->subaction == "") {
            return $system_stats->get_monthly(
                get('start',true),
                get('end',true),
                $system_id
            );
            
        // stats/last7
        } else if ($route->subaction == "last7") { 
            return $system_stats->get_last7($session['userid'], $system_id, $mode);

        // stats/last30
        } else if ($route->subaction == "last30") { 
            return $system_stats->get_last30($session['userid'], $system_id, $mode);

        // stats/last90
        } else if ($route->subaction == "last90") { 
            return $system_stats->get_last90($session['userid'], $system_id, $mode);

        // stats/last365
        } else if ($route->subaction == "last365") {
            return $system_stats->get_last365($session['userid'], $system_id, $mode);

        // stats/all
        } else if ($route->subaction == "all") {
            return $system_stats->get_all($session['userid'], $system_id, $mode);

        // stats/custom
        } else if ($route->subaction == "custom") {
            return $system_stats->get_custom($session['userid'], $system_id, $mode);

        // stats/custom
        // } else if ($route->subaction == "custom") {
        //     return false;
        //     return $system_stats->get_custom($session['userid'], $system_id, $mode,
        //         get('start',true),
        //         get('end',true)
        //     );

        } else if ($route->subaction == "export") {
            if ($route->subaction2 == "daily") {
                $system_stats->export_daily($system_id);
            }
        } else if ($route->subaction == "daily") {
            $route->format = "text";
            
            return $system_stats->get_daily(
                $system_id,
                get('start',false),
                get('end',false),   
                get('fields',false),     
            );
        } else if ($route->subaction=="monthly") {
            $route->format = "json";
            return $system_stats->system_get_monthly($system_id);
        }
    }

    // system/estimates?id=: design-stage estimates for this system's last 365 days,
    // with the same comparison across the fleet
    // Public comparison group for the system page chart, see SystemStats::peer_group
    if ($route->action=="peers") {
        $route->format = "json";
        // Plain string only: get() fails on array parameters such as period[]=
        $period = isset($_GET['period']) && is_string($_GET['period']) ? $_GET['period'] : "last365";
        $result = $system_stats->peer_group($period);
        if ($result === false) return array("success"=>false, "message"=>"Invalid period");
        return $result;
    }

    // This system's row in the same form, for a system outside the group (not
    // MID metered, private or unpublished, say), to place it against the group
    // for reference. Same access as the system page: public, owner or admin.
    if ($route->action=="peer_self") {
        $route->format = "json";
        $system_id = (int) get("id", true);
        if (!$system->has_read_access($session['userid'], $system_id)) {
            return array("success"=>false, "message"=>"Invalid access");
        }
        $period = isset($_GET['period']) && is_string($_GET['period']) ? $_GET['period'] : "last365";
        $result = $system_stats->peer_self($system_id, $period);
        if ($result === false) return array("success"=>false, "message"=>"Invalid period");
        return array("success"=>true, "system"=>$result);
    }

    if ($route->action=="estimates") {
        $route->format = "json";
        $system_id = (int) get("id", true);
        if (!$system->has_read_access($session['userid'], $system_id)) {
            return array("success"=>false, "message"=>"Invalid access");
        }
        $result = $mysqli->query("SELECT * FROM system_meta WHERE id='$system_id'");
        if (!$meta = $result->fetch_object()) {
            return array("success"=>false, "message"=>"System does not exist");
        }
        $meta = $system->typecast($meta);
        $stats = $system_stats->get_last365($session['userid'], $system_id);
        $stats = isset($stats[$system_id]) ? (object) $stats[$system_id] : null;

        require_once "Modules/system/design_estimates_model.php";
        $estimates = new DesignEstimates($system_stats, $redis, $mysqli);
        return array(
            "success"=>true,
            "mcs031"=>$estimates->mcs031($meta, $stats),
            "mcs031_fleet"=>$estimates->mcs031_fleet_summary(),
            "scop"=>$estimates->scop($meta, $stats),
            "scop_fleet"=>$estimates->scop_fleet_summary()
        );
    }

    if ($route->action=="get") {
        $route->format = "json";
        $systemid = get("id",true);
        return $system->get($session['userid'],$systemid);  
    }

    if ($route->action=="save") {
        $route->format = "json";

        if ($settings['read_only_mode']) return read_only_mode_response();

        if ($session['userid']) {
            $input = json_decode(file_get_contents('php://input'));
            $result = $system->save($session['userid'],$input->id,$input->data);

            // Design flow temperature, emitters etc. may have changed
            if (is_array($result) && !empty($result['success']) && !empty($result['systemid'])) {
                require_once "Modules/system/design_estimates_model.php";
                $estimates = new DesignEstimates($system_stats, $redis, $mysqli);
                $estimates->update_meta($result['systemid']);
            }
            return $result;
        }
    }

    // check if user has access to system
    // hasaccess?id=1
    if ($route->action=="hasaccess") {
        $route->format = "text";
        if ($session['userid']) {
            $systemid = get("id",false);
            if ($system->has_write_access($session['userid'],$systemid)) {
                return 1;
            } else {
                return 0;
            }
        } else {
            return 0;
        }
    }

    if ($route->action=="delete") {
        $route->format = "json";

        if ($settings['read_only_mode']) return read_only_mode_response();

        if ($session['userid']) {
            $systemid = (int) get("id",true);
            return $system->delete($session['userid'],$systemid);
        }
    }

    if ($route->action=="loadstats") {
        $route->format = "json";
        // return array("success"=>false, "message"=>"Reloading stats temporarily disabled");

        if ($settings['read_only_mode']) return read_only_mode_response();

        if ($session['userid']) {
            $systemid = (int) get("id",false);
            
            // Check if user has access
            if ($system->has_write_access($session['userid'],$systemid)==false) {
                return array("success"=>false, "message"=>"Invalid access");
            }

            $mode = ""; // default to recent
            if (isset($_GET['mode']) && $_GET['mode']=="all") {
                $mode = "all";
            }

            $path = "/opt/openenergymonitor/heatpumpmonitor";
            if (isset($settings['path'])) {
                $path = $settings['path'];
            }
            
            $fp = fopen("$path/hpmon.lock", "w");
            if (!flock($fp, LOCK_EX | LOCK_NB)) {
                return array("success"=>false, "message"=>"Already running");
            }
            fclose($fp);
            
            // Use escapeshellarg and explicit casting to avoid command injection
            $systemid_arg = escapeshellarg((int)$systemid);
            $logfile = '/var/log/heatpumpmonitor/reload' . (int)$systemid . '.log';
            $cmd = "php $path/load_and_process_cli.php {$systemid_arg} $mode > " . escapeshellarg($logfile) . " 2>&1 &";
            shell_exec($cmd);
            return array("success"=>false, "message"=>"Loading data and processing in background, check back in 5 minutes.");
        }
    }

    // Load reload log
    if ($route->action=="reloadlog") {
        $route->format = "text";

        if ($session['userid']) {
            $systemid = (int) get("id",false);
            
            // Check if user has access
            if ($system->has_write_access($session['userid'],$systemid)==false) {
                return array("success"=>false, "message"=>"Invalid access");
            }

            // check if file exists
            if (file_exists("/var/log/heatpumpmonitor/reload$systemid.log")) {
                $log = file_get_contents("/var/log/heatpumpmonitor/reload$systemid.log");
                return $log;
            } else {
                return "No log file found";
            }
        }
    }

    // Per-user system list column configuration
    // listconfig          - get saved config
    // listconfig/save     - save config (JSON body: {template, columns, headings})
    // listconfig/delete   - clear saved config
    if ($route->action=="listconfig") {
        $route->format = "json";
        if (!$session['userid']) return array("success"=>false, "message"=>"Authentication required");

        if ($route->subaction=="save") {
            if ($settings['read_only_mode']) return read_only_mode_response();
            $input = json_decode(file_get_contents('php://input'));
            return $system->save_list_config($session['userid'], $input);
        } else if ($route->subaction=="delete") {
            if ($settings['read_only_mode']) return read_only_mode_response();
            return $system->delete_list_config($session['userid']);
        } else {
            return array("success"=>true, "config"=>$system->get_list_config($session['userid']));
        }
    }

    // Get list off myheatpump apps associated with linked emoncms account
    if ($route->action=="available") {
        $route->format = "json";
        if ($session['userid']) {
            return $system->available_apps($session['userid']);
        }
    }

    // Upload photo endpoint
    if ($route->action=="upload-photo") {
        $route->format = "json";
        if ($session['userid']) {
            return $system_photos->upload_photo($session['userid']);
        }
        return array("success" => false, "message" => "Authentication required");
    }

    // Admin photos page - list all uploaded photos
    if ($route->action=="photos" && $route->subaction=="admin") {
        if ($session['userid'] && $session['admin']) {
            if ($route->format=="html") {
                return view("Modules/system/system_photos_admin_view.php", array());
            } else if ($route->format=="json") {
                $page = get("page", 1);
                $limit = get("limit", 50);
                return $system_photos->get_all_photos_admin($session['userid'], $page, $limit);
            }
        }
    }

    // Admin delete photo endpoint
    if ($route->action=="photos" && $route->subaction=="delete") {
        if ($session['userid'] && $session['admin']) {
            $route->format = "json";
            $photo_id = get("photo_id", false);
            if ($photo_id) {
                return $system_photos->admin_delete_photo($session['userid'], $photo_id);
            }
            return array("success" => false, "message" => "Photo ID required");
        }
        return array("success" => false, "message" => "Authentication required");
    }

    // Get photos for a system (only if no subaction)
    if ($route->action=="photos" && $route->subaction=="") {
        $route->format = "json";
        $system_id = get("id", false);
        if ($system_id) {
            return $system_photos->get_photos($session['userid'], $system_id);
        }
        return array("success" => false, "message" => "System ID required");
    }

    // Delete photo
    if ($route->action=="delete-photo") {
        $route->format = "json";
        if ($session['userid']) {
            $photo_id = get("photo_id", false);
            if ($photo_id) {
                return $system_photos->delete_photo($session['userid'], $photo_id);
            }
            return array("success" => false, "message" => "Photo ID required");
        }
        return array("success" => false, "message" => "Authentication required");
    }


    return false;
}
