<?php

// no direct access
defined('EMONCMS_EXEC') or die('Restricted access');

class System
{
    private $mysqli;
    private $emoncms_mysqli;
    private $host;
    public $schema_meta;

    // Links a system (sm) to its heat pump model (hm) by manufacturer, model,
    // capacity and refrigerant. hp_output is a FLOAT column, so it's cast as well:
    // 11.2 is stored as 11.1999998 and wouldn't equal a DECIMAL 11.20
    const HEATPUMP_MODEL_JOIN = "LEFT JOIN manufacturers m ON sm.hp_manufacturer = m.name
                  LEFT JOIN heatpump_model hm ON m.id = hm.manufacturer_id
                      AND sm.hp_model = hm.name
                      AND CAST(hm.capacity AS DECIMAL(10,2)) = CAST(sm.hp_output AS DECIMAL(10,2))
                      AND (hm.refrigerant = sm.refrigerant OR sm.refrigerant IS NULL OR hm.refrigerant IS NULL)";

    public function __construct($mysqli)
    {
        $this->mysqli = $mysqli;

        global $emoncms_mysqli;
        $this->emoncms_mysqli = $emoncms_mysqli;

        global $settings;
        $this->host = $settings['emoncms_host'];

        $schema = array();
        require "Modules/system/system_schema.php";
        $this->schema_meta = $schema['system_meta'];
        $this->schema_meta = $this->populate_codes($this->schema_meta);
    }

    /**
     * Build a SQL query with common JOINs for photo count, manufacturer, and heat pump model
     * 
     * @param string $select Additional SELECT fields (default: "sm.*")
     * @param string $additionalJoins Additional JOIN clauses (e.g., "JOIN users u ON sm.userid = u.id")
     * @param string $where WHERE clause (without WHERE keyword)
     * @param string $orderBy ORDER BY clause (without ORDER BY keyword, default: "sm.id")
     * @return string The complete SQL query
     */
    private function build_system_list_query($select = "sm.*", $additionalJoins = "", $where = "", $orderBy = "sm.id") {
        $query = "SELECT $select, COALESCE(pc.photo_count, 0) as photo_count,
                    m.id as manufacturer_id, hm.id as heatpump_model_id
                  FROM system_meta sm 
                  $additionalJoins
                  LEFT JOIN (
                      SELECT system_id, COUNT(*) as photo_count 
                      FROM system_images 
                      GROUP BY system_id
                  ) pc ON sm.id = pc.system_id 
                  " . self::HEATPUMP_MODEL_JOIN;
        
        if ($where) {
            $query .= " WHERE $where";
        }
        
        if ($orderBy) {
            $query .= " ORDER BY $orderBy";
        }
        
        return $query;
    }

    /**
     * Process result rows from system list queries
     * Adds heatpump_url if a matching heat pump model is found
     * 
     * @param object $row The database row to process
     * @param bool $removePrivateFields Whether to remove private fields (url, userid, etc.)
     * @return object The processed row
     */
    private function process_system_row($row, $removePrivateFields = false) {
        global $path;

        $row = $this->typecast($row);
        
        // Add heatpump_url if both manufacturer and model are matched
        if ($row->heatpump_model_id) {
            $row->heatpump_url = $path . 'heatpump/view?id=' . (int)$row->heatpump_model_id;
        }

        // Get last updated times
        $row->heatpump_elec_feedid = false;
        $row->heatpump_heat_feedid = false;
        $row->heatpump_elec_ago = 876000;
        $row->heatpump_heat_ago = 876000;
        $row->heatpump_max_age = 876000;

        if (!$removePrivateFields) {
            if ($last_updated = $this->get_last_updated($row->app_id)) {
                $row->heatpump_elec_feedid = $last_updated['elec_feedid'];
                $row->heatpump_heat_feedid = $last_updated['heat_feedid'];
                $row->heatpump_elec_ago = $last_updated['elec_ago'];
                $row->heatpump_heat_ago = $last_updated['heat_ago'];
                $row->heatpump_max_age = $last_updated['max_age'];
            }
        }
        
        // Remove private fields for public lists
        if ($removePrivateFields) {
            unset($row->url);
            unset($row->userid);
            unset($row->app_id);
            unset($row->readkey);
        }
        
        return $row;
    }

    // Returns a list of public systems
    public function list_public($userid=false) {
        $userid = (int) $userid;
        $query = $this->build_system_list_query(
            "sm.*",
            "",
            "sm.share=1 AND sm.published=1",
            ""
        );
        
        $result = $this->mysqli->query($query);
        $list = array();
        while ($row = $result->fetch_object()) {
            $list[] = $this->process_system_row($row, true);
        }
        return $list;
    }

    // Return number of public systems
    public function count_public() {
        $result = $this->mysqli->query("SELECT COUNT(*) as count FROM system_meta WHERE share=1 AND published=1");
        $row = $result->fetch_object();
        return $row->count;
    }


    // Add this helper method to fetch usernames efficiently
    private function fetch_usernames($userids) {
        if (empty($userids)) {
            return array();
        }
        
        // Convert to array of integers and remove duplicates
        $userids = array_map('intval', array_unique($userids));
        $ids_string = implode(',', $userids);
        
        $usernames = array();
        $result = $this->emoncms_mysqli->query("SELECT id, username FROM users WHERE id IN ($ids_string)");
        while ($row = $result->fetch_object()) {
            $usernames[(int)$row->id] = $row->username;
        }
        
        return $usernames;
    }

    // All systems
    public function list_admin() {

        /*
        // May be useful later if we combine databases
        $query = $this->build_system_list_query(
            "sm.*, u.username",
            "JOIN users u ON sm.userid = u.id",
            "",
            "sm.id"
        );*/

        $query = $this->build_system_list_query(
            "sm.*",
            "",
            "",
            "sm.id"
        );
        
        $result = $this->mysqli->query($query);
        $list = array();
        $userids = array();
        
        // First pass: collect user IDs
        while ($row = $result->fetch_object()) {
            $list[] = $row;
            $userids[] = $row->userid;
        }
        
        // Fetch all usernames in one query
        $usernames = $this->fetch_usernames($userids);
        
        // Second pass: process rows and attach usernames
        foreach ($list as $index => $row) {
            $list[$index] = $this->process_system_row($row, false);
            if (isset($usernames[$row->userid])) {
                $list[$index]->username = $usernames[$row->userid];
            } else {
                $list[$index]->username = "DELETED: $row->userid"; // Fallback to user ID if username not found
            }
        }
        return $list;
    }

    // User systems
    public function list_user($userid=false) {
        $userid = (int) $userid;

        $account_ids = $this->get_user_accounts($userid);
        $account_ids_list = implode(",", $account_ids);

        // Get all systems for user and their linked accounts in a single query

        /*
        // May be useful later if we combine databases
        $query = $this->build_system_list_query(
            "sm.*, u.username",
            "JOIN users u ON sm.userid = u.id",
            "sm.userid IN ($account_ids_list)",
            "sm.id"
        );*/

        $query = $this->build_system_list_query(
            "sm.*",
            "",
            "sm.userid IN ($account_ids_list)",
            "sm.id"
        );
        
        $result = $this->mysqli->query($query);

        $list = array();
        $userids = array();
        
        // First pass: collect user IDs
        while ($row = $result->fetch_object()) {
            $list[] = $row;
            $userids[] = $row->userid;
        }
        
        // Fetch all usernames in one query
        $usernames = $this->fetch_usernames($userids);
        
        // Second pass: process rows and attach usernames
        foreach ($list as $index => $row) {
            $list[$index] = $this->process_system_row($row, false);
            if (isset($usernames[$row->userid])) {
                $list[$index]->username = $usernames[$row->userid];
            } else {
                $list[$index]->username = "DELETED: $row->userid"; // Fallback to user ID if username not found
            }
        }

        return $list;
    }

    public function create($userid) {
        $userid = (int) $userid;

        $this->mysqli->query("INSERT INTO system_meta (userid) VALUES ('$userid')");
        $systemid = $this->mysqli->insert_id;

        return $systemid;
    }

    // Returns blank form data following the schema
    public function new($userid=false) {

        $userid = (int) $userid;

        $form_data = new stdClass();
        foreach ($this->schema_meta as $key=>$schema_row) {
            // if editable
            if ($schema_row['editable']) {
                $form_data->$key = '';
                // set default value
                if (isset($schema_row['default'])) {
                    $form_data->$key = $schema_row['default'];
                }

                //if ($schema_row["code"]=='i') $form_data->$key = (int) $form_data->$key;
                //if ($schema_row["code"]=='d') $form_data->$key = (float) $form_data->$key;
            }
        }
        $form_data->id = false;


        // Pre-fill installer details from user's latest system
        $user_system_list = $this->list_user($userid);
        if (count($user_system_list)) {
            // Get latest system
            $latest_system = end($user_system_list);

            $fields_to_copy = array(
                "installer_name",
                "installer_url",
                "installer_logo",
                "heatgeek",
                "heatingacademy",
                "guild"
            );

            foreach ($fields_to_copy as $field) {
                if (isset($latest_system->$field)) {
                    $form_data->$field = $latest_system->$field;
                }
            }

        }

        return $form_data;
    }

    public function get($userid,$systemid) {
        $userid = (int) $userid;
        $systemid = (int) $systemid;

        // Check if user has access
        if ($this->has_read_access($userid,$systemid)===false) {
            return array("success"=>false, "message"=>"Invalid access");
        }
        
        $result = $this->mysqli->query("SELECT * FROM system_meta WHERE id='$systemid'");
        if (!$row = $result->fetch_object()) {
            return array("success"=>false, "message"=>"System does not exist");
        }

        $row = $this->typecast($row);
        // remove readkey and app_id

        if ($this->has_write_access($userid,$systemid)===false) {
            unset($row->url);
            unset($row->userid);
            unset($row->app_id);
            unset($row->readkey);
        }
        return $row;
    }

    public function validate($userid,$form_data,$full_validation=false) {
        $error_log = array();
        $warning_log = array();

        foreach ($this->schema_meta as $key=>$value) {
            if ($this->schema_meta[$key]['editable']) {
                if ($full_validation) {
                    // Check if key is set, report missing
                    if (!isset($form_data->$key)) {
                        $error_log[] = array("key"=>$key,"message"=>"missing");
                    // Check if key is empty, report required
                    // if not optional or admin
                    } else if ($form_data->$key===null || $form_data->$key==='') {
                        // Only enforce required fields if the system is set to be shared
                        $is_sharing = isset($form_data->share) && $form_data->share;
                        if (!$this->schema_meta[$key]['optional'] && $this->is_admin($userid)==false && $is_sharing) {
                            $error_log[] = array("key"=>$key,"message"=>"required");
                        }
                    }
                }

                // Sanitise data types
                if (isset($form_data->$key) && $form_data->$key !== null && $form_data->$key !== '') {
                    $type = $this->schema_meta[$key]['type'];
                    
                    // Handle numeric types
                    if ($type === 'float') {
                        if (!is_numeric($form_data->$key)) {
                            $error_log[] = array("key"=>$key,"message"=>"must be a number");
                        } else {
                            $form_data->$key = (float) $form_data->$key;
                        }
                    } 
                    else if (strpos($type, 'int') === 0) {
                        // Handles int(11), tinyint(1), etc.
                        if (!is_numeric($form_data->$key)) {
                            $error_log[] = array("key"=>$key,"message"=>"must be an integer");
                        } else {
                            $form_data->$key = (int) $form_data->$key;
                        }
                    }
                    else if ($type === 'bool' || $type === 'tinyint(1)') {
                        // Convert to boolean/tinyint
                        if ($form_data->$key===1 || $form_data->$key===true || $form_data->$key==='1' || $form_data->$key==='true') {
                            $form_data->$key = 1;
                        } else {
                            $form_data->$key = 0;
                        }
                    }
                    // Handle all text types
                    else {
                        // Validate text content

                        // If the text/varchar has options then check that the value is in the options list
                        if (isset($this->schema_meta[$key]['options'])) {
                            if (!in_array($form_data->$key, $this->schema_meta[$key]['options'])) {
                                $error_log[] = array("key"=>$key,"message"=>"invalid option");
                            }
                        } else {

                            // No options so validate text
                            $filter_regex = false;
                            if (isset($this->schema_meta[$key]['filter_regex'])) {
                                $filter_regex = $this->schema_meta[$key]['filter_regex'];
                            }

                            $validation_result = $this->validate_text($form_data->$key, $filter_regex);
                            if ($validation_result['success']==false) {
                                $error_log[] = array("key"=>$key,"message"=>$validation_result['message']);
                            } else {
                                $form_data->$key = $validation_result['text'];
                            }
                        }
                    }
                }
            }
        }
        
        if (isset($form_data->share) && !$form_data->share) {
            $warning_log[] = array("message"=>"Share is un-ticked? Please tick share if you are happy to share your submission publicly");
        }
        
        if(count($error_log)) {
            return array("success"=>false, "message"=>"Error saving", "error_log"=>$error_log);
        }
        return array("success"=>true, "warning_log"=>$warning_log);
    }

    public function validate_text($original_text, $filter_regex=false) {

        if (is_numeric($original_text)) {
            $original_text = (string) $original_text;
        }

        // Check for html tags 
        $text = strip_tags($original_text);
        if ($text !== $original_text) {
            return array("success"=>false, "message"=>"HTML tags are not allowed");
        }
        
        // Block common XSS patterns (always enforced)
        $xss_patterns = array(
            '/on\w+\s*=/i',           // onclick=, onerror=, onload=, etc.
            '/javascript:/i',          // javascript: protocol
            '/data:text\/html/i',      // data: protocol
            '/<script/i',              // script tags (backup)
            '/<iframe/i',              // iframe tags
            '/expression\s*\(/i'       // CSS expression()
        );
        
        foreach ($xss_patterns as $pattern) {
            if (preg_match($pattern, $original_text)) {
                return array("success"=>false, "message"=>"Potentially malicious content detected");
            }
        }
        
        // Apply character filtering
        if ($filter_regex) {
            // Special case: URL validation
            if ($filter_regex === 'url') {
                // replace with empty spaces with +
                $original_text = str_replace(' ', '+', $original_text);
                if (!filter_var($original_text, FILTER_VALIDATE_URL)) {
                    return array("success"=>false, "message"=>"Invalid URL format");
                }
                if (!preg_match('/^https?:\/\//i', $original_text)) {
                    return array("success"=>false, "message"=>"URL must start with http:// or https://");
                }
                // FILTER_VALIDATE_URL allows quotes, which could break out of an
                // HTML attribute or script. Encoded, the link still works.
                $original_text = str_replace(
                    array("'", '"', '<', '>', '`'),
                    array('%27', '%22', '%3C', '%3E', '%60'),
                    $original_text
                );
            } 
            // Standard regex filtering
            else {
                $text = preg_replace($filter_regex, '', $original_text);
                if ($text !== $original_text) {
                    return array("success"=>false, "message"=>"Invalid characters detected");
                }
            }
        }

        // Trim whitespace
        $text = trim($original_text);

        return array("success"=>true, "text"=>$text);
    }

    public function save($userid,$systemid,$form_data,$validate=true) {
        $userid = (int) $userid;
        $systemid = (int) $systemid;

        // Make sure first form submission has all fields validated
        $full_validation = false;
        if ($systemid==false) $full_validation = true;

        if ($validate) {
            $validate_result = $this->validate($userid,$form_data,$full_validation);
            if ($validate_result['success']==false) {
                return $validate_result;
            }
        } else {
            $validate_result = array("success"=>true, "warning_log"=>array());
        }

        // Check that the app_id, readkey and userid are valid
        // Check that the readkey matches the userid
        // If they are valid and the userid has not been created on heatpumpmonitor.org we also create the user

        $new_system = false;
        if ($systemid==false) {

            // Checked before create() so a refused link leaves no empty row behind
            if ($validate && !$this->app_link_allowed($userid, $userid, 0, '', $form_data)) {
                return array("success"=>false, "message"=>"That MyHeatpump app is not linked to your account");
            }

            // Determine owner of system based on app_id first
            $available_apps = $this->available_apps($userid);

            // Foreach available_apps check if form_data->app_id and form_data->readkey match
            $system_owner = $userid;
            foreach ($available_apps as $app) {
                if (isset($form_data->app_id) && isset($form_data->readkey)) {
                    if ($app['id']==$form_data->app_id && $app['readkey']==$form_data->readkey) {
                        // Get the userid for this app
                        $system_owner = $app['userid'];
                        break;
                    }
                }
            }

            $systemid = $this->create($system_owner);
            $new_system = $systemid;
        }

        // Check if user has access
        if ($this->has_write_access($userid,$systemid)==false) {
            return array("success"=>false, "message"=>"Invalid access");
        }

        // Compile change log
        $original = $this->get($userid, $systemid);

        if ($validate && !$this->app_link_allowed($userid, $original->userid, $original->app_id, $original->readkey, $form_data)) {
            return array("success"=>false, "message"=>"That MyHeatpump app is not linked to your account");
        }

        // Loop through the form schema and generate the query
        $query = array();
        $codes = array();
        $values = array();
        $change_log = array();
        
        foreach ($this->schema_meta as $key=>$value) {
            if ($this->schema_meta[$key]['editable']) {
                if (isset($form_data->$key)) {
                    $values[] = $form_data->$key;
                    $query[] = $key."=?";
                    $codes[] = $this->schema_meta[$key]["code"];

                    if ($original->$key!=$form_data->$key) {
                        $change_log[] = array("key"=>$key,"old"=>$original->$key,"new"=>$form_data->$key);
                    }
                }
            }
        }

        // Check for admin published
        if ($this->is_admin($userid)) {
            if (isset($form_data->published)) {
                $values[] = $form_data->published;
                $query[] = "published=?";
                $codes[] = "i";
                if ($original->published!=$form_data->published) {
                    $change_log[] = array("key"=>"published","old"=>$original->published,"new"=>$form_data->published);
                }
            }
        } else {
            // require admin to publish
            // this could be removed.. 
            // $values[] = 0;
            // $query[] = "published=?";
            // $codes[] = "i";        
        }

        if (!count($values)) {
            return array("success"=>false, "message"=>"No changes");
        }

        // Add systemid to the end
        $values[] = $systemid;
        $codes[] = "i";

        // convert to string
        $query = implode(",",$query);
        $codes = implode("",$codes);
        
        // Prepare and execute the query with error checking
        // Database error details go to the server log only, never to the client
        if (!$stmt = $this->mysqli->prepare("UPDATE system_meta SET $query WHERE id=?")) {
            error_log("system_model::save prepare failed: (" . $this->mysqli->errno . ") " . $this->mysqli->error);
            return array("success"=>false,"message"=>"Database error saving system");
        }
        if (!$stmt->bind_param($codes, ...$values)) {
            error_log("system_model::save bind_param failed: (" . $stmt->errno . ") " . $stmt->error);
            return array("success"=>false,"message"=>"Database error saving system");
        }
        if (!$stmt->execute()) {
            error_log("system_model::save execute failed: (" . $stmt->errno . ") " . $stmt->error);
            return array("success"=>false,"message"=>"Database error saving system");
        }

        $affected = $stmt->affected_rows;
        $stmt->close();

        if ($affected==0) {
            return array("success"=>true,"message"=>"No changes");
        }  else {
            // $this->send_change_notification($userid,$systemid,$change_log);
            $this->log_changes($systemid,$userid,$change_log);

            if ($new_system) {
                // Sent new system notification
                $this->send_change_notification($userid,$systemid,$change_log,true);
            }

            // If location is in change_log then update latitude and longitude
            foreach ($change_log as $change) {
                if ($change['key']=='location') {
                    // Get latitude and longitude from location
                    $this->update_lat_lon($systemid, $change['new']);
                }
            }

            // $this->computed_fields($systemid);

            // Update last updated time
            $now = time();
            $this->mysqli->query("UPDATE system_meta SET last_updated='$now' WHERE id='$systemid'");
            return array(
                "success"=>true,
                "message"=>"Saved",
                "change_log"=>$change_log,
                "warning_log"=>$validate_result["warning_log"],
                "systemid"=>$systemid,
                "new_system"=>$new_system
            );
        }
    }

    /**
     * May this save point the system at the app_id / readkey in $form_data?
     *
     * app_id decides whose emoncms data the system reads, and some of those
     * reads skip emoncms's own apikey check: get_daily(), process_from_daily()
     * and the CLI loaders query myheatpump_daily_stats and the app config
     * straight from the emoncms database by app_id. So the client cannot be
     * trusted to choose it. A new link must be one of the apps the editor, or
     * the system's owner, can see (available_apps() covers sub accounts), with
     * that app owner's current read key.
     *
     * Unchanged values pass, so a system whose stored readkey has gone stale
     * can still be saved; refresh_readkey in the form sends the matching one.
     * Unlinking (app_id 0) always passes. Site admins may link any app.
     *
     * @return bool
     */
    private function app_link_allowed($userid, $owner_userid, $original_app_id, $original_readkey, $form_data) {
        $original_app_id = (int) $original_app_id;
        $original_readkey = (string) $original_readkey;

        $app_id = isset($form_data->app_id) ? (int) $form_data->app_id : $original_app_id;
        $readkey = isset($form_data->readkey) ? (string) $form_data->readkey : $original_readkey;

        if ($app_id === $original_app_id && $readkey === $original_readkey) return true;
        if ($app_id === 0) return true;
        if ($this->is_admin($userid)) return true;

        foreach (array_unique(array((int) $userid, (int) $owner_userid)) as $uid) {
            foreach ($this->available_apps($uid) as $app) {
                if ($app['id'] === $app_id && hash_equals((string) $app['readkey'], $readkey)) {
                    return true;
                }
            }
        }
        return false;
    }

    public function computed_fields($systemid=false) {
        $systemid = (int) $systemid;
        $where = "";
        if ($systemid) $where = "WHERE id='$systemid'";        
        
        // kwh_m2
        $result = $this->mysqli->query("SELECT id,heat_demand,floor_area FROM system_meta $where");
        while ($row = $result->fetch_object()) {
            $kwh_m2 = 0;
            if ($row->floor_area>0) $kwh_m2 = round($row->heat_demand / $row->floor_area);
            $this->mysqli->query("UPDATE system_meta SET kwh_m2='$kwh_m2' WHERE id='$row->id'");
        }
    }

    public function delete($userid,$systemid) {
        $userid = (int) $userid;
        $systemid = (int) $systemid;

        // Check if user has access
        if ($this->has_write_access($userid,$systemid)==false) {
            return array("success"=>false, "message"=>"Invalid access");
        }
        // Delete the system
        $this->mysqli->query("DELETE FROM system_meta WHERE id='$systemid'");

        return array("success"=>true, "message"=>"Deleted");
    }

    public function get_system_userid($systemid) {
        $systemid = (int) $systemid;
        $result = $this->mysqli->query("SELECT userid FROM system_meta WHERE id='$systemid'");
        if (!$row = $result->fetch_object()) {
            return false;
        }
        return $row->userid;
    }

    public function get_username($userid) {
        $userid = (int) $userid;
        $result = $this->emoncms_mysqli->query("SELECT username FROM users WHERE id='$userid'");
        if (!$row = $result->fetch_object()) {
            return false;
        }
        return $row->username;
    }

    public function send_change_notification($userid,$systemid,$change_log, $new_system=false) {
        $userid = (int) $userid;
        $systemid = (int) $systemid;
        $change_count = count($change_log);

        global $settings;
        if (isset($settings['change_notifications_enabled'])) {
            if ($settings['change_notifications_enabled']==false) {
                return;
            }
        } else {
            return;
        }

        // Is system published
        $result = $this->mysqli->query("SELECT published FROM system_meta WHERE id='$systemid'");
        $row = $result->fetch_object();
        if ($row->published) {
            $published_str = "";
        } else {
            $published_str = " (unpublished, admin review required)";
        }

        // Get system owner username and name
        $system_userid = $this->get_system_userid($systemid);
        $system_username = $this->get_username($system_userid);

        $by = "";
        if ($userid!=$system_userid) {
            $by_username = $this->get_username($userid);
            $by = "by $by_username";
        }

        if ($new_system) {
            $subject = "New system $systemid user $system_username has been created $by $published_str";
            $text = "New system $systemid user $system_username has been created $by";

            $html = "<h3>New system $systemid user $system_username has been created $by</h3>";
            $html .= "<p>$change_count fields set</p>";

            $html .= "<ul>";
            foreach ($change_log as $change) {
                // as list
                $html .= "<li><b>".$change['key']."</b>: <b>".$change['new']."</b></li>";
            }
            $html .= "</ul>";

        } else {
            $subject = "System $systemid user $system_username has been updated $by $published_str";
            $text = "System $systemid has been updated, $change_count fields updated";

            $html = "<h3>System $systemid user $system_username has been updated $by</h3>";
            $html .= "<p>$change_count fields updated</p>";

            $html .= "<ul>";
            foreach ($change_log as $change) {
                // as list
                $html .= "<li><b>".$change['key']."</b> changed from <b>".$change['old']."</b> to <b>".$change['new']."</b></li>";
            }
            $html .= "</ul>";
        }

        // Move this to background task
        
        require_once "Lib/email.php";
        $email_class = new Email();
        $email_class->send(array(
            "to" => $settings['admin_emails'],
            "subject" => $subject,
            "text" => $text,
            "html" => $html
        ));
    }

    public function typecast($row) {
        foreach ($this->schema_meta as $key=>$schema_row) {
            if (isset($row->$key)) {
                if ($schema_row["code"]=='i') $row->$key = (int) $row->$key;
                if ($schema_row["code"]=='d') $row->$key = (float) $row->$key;
            } else {
                if ($schema_row["code"]=='i') $row->$key = 0;
                if ($schema_row["code"]=='d') $row->$key = 0.0;
            }
        }        
        return $row;
    }

    public function populate_codes($schema) {
        // populate schema codes based on type
        foreach ($schema as $key=>$value) {
            if (strpos($schema[$key]['type'],'varchar')!==false) $schema[$key]['code'] = 's';
            else if (strpos($schema[$key]['type'],'text')!==false) $schema[$key]['code'] = 's';
            else if (strpos($schema[$key]['type'],'int')!==false) $schema[$key]['code'] = 'i';
            else if (strpos($schema[$key]['type'],'float')!==false) $schema[$key]['code'] = 'd';
            else if (strpos($schema[$key]['type'],'bool')!==false) $schema[$key]['code'] = 'b';
        }
        return $schema;
    }

    // get columns
    public function get_columns() {
        $columns = array();
        foreach ($this->schema_meta as $key=>$row) {
            // name and group for each key
            if (!isset($row['group']) || !isset($row['name'])) continue;
            $helper = "";
            if (isset($row['helper'])) $helper = $row['helper'];
            $colum = array("name"=>$row['name'], "group"=>$row['group'], "helper"=>$helper);
            if (isset($row['options'])) $colum['options'] = $row['options'];
            $columns[$key] = $colum;
        }
        /*
        foreach ($this->schema_stats_monthly as $key=>$row) {
            // name and group for each key
            if (!isset($row['group']) || !isset($row['name'])) continue;
            $columns[$key] = array("name"=>$row['name'], "group"=>$row['group']);
        }*/


        return $columns;
    }

    // --------------------------------------------------------------------------------
    // Per-user system list configuration (default columns & custom column titles)
    // --------------------------------------------------------------------------------

    public function get_list_config($userid) {
        $userid = (int) $userid;
        $result = $this->mysqli->query("SELECT config FROM system_list_user_config WHERE userid='$userid'");
        if ($result && $row = $result->fetch_object()) {
            $config = json_decode($row->config);
            if ($config !== null) return $config;
        }
        return false;
    }

    public function save_list_config($userid, $config) {
        $userid = (int) $userid;
        $config = $this->validate_list_config($config);
        if ($config === false) {
            return array("success"=>false, "message"=>"Invalid configuration");
        }
        $json = json_encode($config);
        $stmt = $this->mysqli->prepare("INSERT INTO system_list_user_config (userid, config, last_updated) VALUES (?,?,?) ON DUPLICATE KEY UPDATE config=VALUES(config), last_updated=VALUES(last_updated)");
        if (!$stmt) {
            return array("success"=>false, "message"=>"Database error");
        }
        $time = time();
        $stmt->bind_param("isi", $userid, $json, $time);
        $stmt->execute();
        $stmt->close();
        return array("success"=>true, "config"=>$config);
    }

    public function delete_list_config($userid) {
        $userid = (int) $userid;
        $this->mysqli->query("DELETE FROM system_list_user_config WHERE userid='$userid'");
        return array("success"=>true);
    }

    // Validate and sanitise a user submitted list configuration
    // {"template":"topofthescops","columns":["..."],"headings":{"column_key":"Custom title"}}
    private function validate_list_config($config) {
        if (!is_object($config)) return false;

        $clean = new stdClass();

        // Template that the saved column selection applies to
        $clean->template = 'topofthescops';
        $valid_templates = array('topofthescops','heatpumpfabric','costs');
        if (isset($config->template) && in_array($config->template, $valid_templates, true)) {
            $clean->template = $config->template;
        }

        // Selected columns: list of column keys
        if (!isset($config->columns) || !is_array($config->columns)) return false;
        $clean->columns = array();
        foreach ($config->columns as $column) {
            if (count($clean->columns) >= 50) break;
            if (is_string($column) && preg_match('/^[a-zA-Z0-9_]{1,64}$/', $column)) {
                if (!in_array($column, $clean->columns, true)) $clean->columns[] = $column;
            }
        }
        if (count($clean->columns) == 0) return false;

        // Custom column titles: column key => title
        $clean->headings = new stdClass();
        $heading_count = 0;
        if (isset($config->headings) && is_object($config->headings)) {
            foreach ($config->headings as $key => $value) {
                if ($heading_count >= 50) break;
                if (!preg_match('/^[a-zA-Z0-9_]{1,64}$/', $key) || !is_string($value)) continue;
                $value = trim(preg_replace('/[^\p{L}\p{N}\s\.\,\-\+\(\)\&\%\/°²]/u', '', $value));
                if ($value === '' || mb_strlen($value) > 40) continue;
                $clean->headings->$key = $value;
                $heading_count++;
            }
        }

        return $clean;
    }

    // --------------------------------------------------------------------------------
    // System meta changes log
    // --------------------------------------------------------------------------------

    // Convert change log in to log calls
    public function log_changes($systemid,$userid,$change_log) {
        $timestamp = time();
        foreach ($change_log as $change) {
            $this->log($timestamp,$systemid,$userid,$change['key'],$change['old'],$change['new']);
        }
    }

    // System log
    public function log($timestamp,$systemid,$userid,$field,$old_value,$new_value) {
        $timestamp = (int) $timestamp;
        $systemid = (int) $systemid;
        $userid = (int) $userid;

        if (!$stmt = $this->mysqli->prepare("INSERT INTO system_meta_changes (timestamp,systemid,userid,field,old_value,new_value) VALUES (?,?,?,?,?,?)")) {
            return false;
        }
        if (!$stmt->bind_param("iiisss", $timestamp,$systemid,$userid,$field,$old_value,$new_value)) {
            return false;
        }
        if (!$stmt->execute()) {
            return false;
        }
        $stmt->close();
        return true;
    }

    // Get system changes log
    public function get_changes($systemid = false) {

        // Disabled for now
        return array();

        // If systemid is set then get changes for that system
        $where = "";
        if ($systemid) {
            $systemid = (int) $systemid;
            $where = "WHERE systemid='$systemid'";
        }

        // Get list of usernames
        // $result = $this->emoncms_mysqli->query("SELECT id,username,admin FROM users");
        // $users = array();
        // while ($row = $result->fetch_object()) {
        //     $users[$row->id] = $row;
        // }

        // Get changes
        $result = $this->mysqli->query("SELECT * FROM system_meta_changes $where ORDER BY timestamp DESC LIMIT 1000");
        $list = array();
        while ($row = $result->fetch_object()) {

            // Convert timestamp to date
            $date = new DateTime();
            // Europe/London timezone
            $date->setTimezone(new DateTimeZone('Europe/London'));
            $date->setTimestamp($row->timestamp);
            // 12th Dec 2024 08:00
            $row->datetime = $date->format('jS M Y H:i');

            // add username
            $row->username = ""; // $users[$row->userid]->username;
            $row->admin = ""; // $users[$row->userid]->admin;

            $list[] = $row;
        }
        return $list;
    }

    // get available apps
    public function available_apps($userid) {
        $userid = (int) $userid;

        $account_ids = $this->get_user_accounts($userid);
        
        $myheatpump_apps = array();

        foreach ($account_ids as $account_id) {
            $account_id = (int) $account_id;

            // Fetch username and readkey for this account
            $user_result = $this->emoncms_mysqli->query("SELECT username, apikey_read FROM users WHERE id='$account_id'");
            if (!$user_row = $user_result->fetch_object()) {
                continue; // Skip if user not found
            }
            $username = $user_row->username;
            $readkey = $user_row->apikey_read;


            $result = $this->emoncms_mysqli->query("SELECT * FROM app WHERE userid='$account_id'");
            while ($app_row = $result->fetch_object()) {

                if (!isset($app_row->app)) {
                    continue;
                }
                if ($app_row->app=="myheatpump") {

                    // Check if app is already added, skip if it is
                    $result2 = $this->mysqli->query("SELECT id FROM system_meta WHERE app_id='{$app_row->id}' LIMIT 1");
                    if ($result2->num_rows>0) {
                        $app_row->in_use = 1;
                    } else {
                        $app_row->in_use = 0;
                    }

                    $myheatpump_apps[] = array(
                        "id" => (int) $app_row->id,
                        "userid" => $account_id,
                        "username" => $username,
                        "name" => $app_row->name,
                        "readkey" => $readkey,
                        "url" => $this->host."/app/view?name=".$app_row->name."&readkey=".$readkey,
                        "public" => (int) $app_row->public,
                        "in_use" => $app_row->in_use
                    );
                }
            }
        }

        return $myheatpump_apps;
    }

    public function update_lat_lon($systemid, $location) {
        global $settings;
        if (!isset($settings['opencagedata_api_key'])) return;
        $apikey = $settings['opencagedata_api_key'];

        $id = (int) $systemid;

        $location = urlencode($location);
        $url = "https://api.opencagedata.com/geocode/v1/json?q=$location&key=$apikey";
        $json = file_get_contents($url);
        $data = json_decode($json);
        if (isset($data->results[0]->geometry->lat) && isset($data->results[0]->geometry->lng)) {
            // 1 dp ~11 km
            // 2 dp ~1.1 km
            // 3 dp ~110 m **
            // 4 dp ~11 m
            // 5 dp ~1.1 m
            $latitude = round($data->results[0]->geometry->lat, 3);
            $longitude = round($data->results[0]->geometry->lng, 3);

            $stmt = $this->mysqli->prepare("UPDATE system_meta SET latitude = ?, longitude = ? WHERE id = ?");
            $stmt->bind_param("ddi", $latitude, $longitude, $id);
            $stmt->execute();
        }
    }
    
    // Access control

    public function has_write_access($userid,$systemid) {
        $userid = (int) $userid;
        $systemid = (int) $systemid;

        $result = $this->mysqli->query("SELECT userid FROM system_meta WHERE id='$systemid'");
        if (!$row = $result->fetch_object()) {
            return false;
        }

        // 1. The user owns the system
        if ($userid === intval($row->userid)) {
            return true;
        }

        // 2. The user is an admin
        if ($this->is_admin($userid)) {
            return true;
        }

        // 3. The user is an admin of the account that owns the system
        if ($this->is_account_admin($userid, (int) $row->userid)) {
            return true;
        }

        return false;
    }

    /**
     * Heat pump database model matched by the system's make, model, capacity and refrigerant,
     * the same match the system list uses for heatpump_model_id. False when there is none.
     */
    public function get_heatpump_model_id($systemid) {
        $systemid = (int) $systemid;
        $result = $this->mysqli->query("SELECT hm.id AS heatpump_model_id FROM system_meta sm " .
            self::HEATPUMP_MODEL_JOIN . " WHERE sm.id = $systemid AND hm.id IS NOT NULL LIMIT 1");
        if ($result && $row = $result->fetch_object()) {
            return (int) $row->heatpump_model_id;
        }
        return false;
    }

    public function has_read_access($userid, $systemid) {
        $userid = (int) $userid;
        $systemid = (int) $systemid;

        // A user has read access to a system:
        // - in all cases if the user is an admin
        // - if the user owns the system
        // - if the system is both shared and published
        
        $result = $this->mysqli->query("SELECT userid,share,published FROM system_meta WHERE id='$systemid'");
        if (!$row = $result->fetch_object()) {
            return false;
        }

        // 1. The system is public anyway
        if (intval($row->share) === 1 && intval($row->published) === 1) {
            return true;
        }

        // 2. The user owns the system
        if ($userid === (int) $row->userid) {
            return true;
        }

        // 3. The user is an admin
        if ($this->is_admin($userid)) {
            return true;
        }

        // 4. The user is an admin of the account that owns the system
        if ($this->is_account_admin($userid, (int) $row->userid)) {
            return true;
        }

        return false;
    }

    private function is_account_admin($adminuser, $linkeduser) {
        $adminuser = (int) $adminuser;
        $linkeduser = (int) $linkeduser;
        
        $stmt = $this->emoncms_mysqli->prepare("SELECT COUNT(*) FROM accounts WHERE linkeduser=? AND adminuser=?");
        $stmt->bind_param("ii", $linkeduser, $adminuser);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();
        return $count > 0;
    }

    /**
     * Does $userid hold site admin rights for this request?
     *
     * On the web the session decides, not just the users table: a session
     * resumed from a remember me cookie is deliberately given admin=0 (see
     * User::create_session), and reading only the stored flag here handed
     * every system read/write and photo admin path back to it anyway. The
     * stored flag is still required too, so revoking admin in the users table
     * takes effect on live sessions straight away. CLI scripts have no session
     * and keep the plain users table check.
     *
     * @param int $userid
     * @return bool
     */
    public function is_admin($userid) {
        $userid = (int) $userid;
        if ($userid < 1) return false;

        if (PHP_SAPI !== 'cli') {
            global $session;
            if (empty($session['admin']) || (int) $session['userid'] !== $userid) return false;
        }

        $result = $this->emoncms_mysqli->query("SELECT admin FROM users WHERE id='$userid'");
        if (!$row = $result->fetch_object()) {
            return false;
        }

        $admin = (int) $row->admin;
        if ($admin===1) {
            return true;
        } else {
            return false;
        }
    }

    // Get last updated time for heatpump_elec and heatpump_heat
    public function get_last_updated($app_id) {
        $app_id = (int) $app_id;
        global $redis;

        if ($app_id==0) {
            return false;
        }

        // Get app row
        $result = $this->emoncms_mysqli->query("SELECT * FROM app WHERE id='$app_id' LIMIT 1");
        if (!$app_row = $result->fetch_object()) {
            return false;
        }

        // Get app config
        $config = json_decode($app_row->config);

        $now = time();
        $heatpump_elec_feedid = false;
        $heatpump_heat_feedid = false;

        // Oldest time is 100 years ago

        $elec_ago = 876000;
        $heat_ago = 876000;
        $max_age = 876000;
        if (isset($config->heatpump_elec)) {
            $heatpump_elec_feedid = (int) $config->heatpump_elec;
            $elec_last_updated = $redis->hget("feed:$heatpump_elec_feedid",'time');
            if ($elec_last_updated>0) {
                $elec_ago = ($now - $elec_last_updated)/3600;
                $max_age = $elec_ago;
            }
        }

        if (isset($config->heatpump_heat)) {
            $heatpump_heat_feedid = (int) $config->heatpump_heat;
            $heat_last_updated = $redis->hget("feed:$heatpump_heat_feedid",'time');
            if ($heat_last_updated>0) {
                $heat_ago = ($now - $heat_last_updated)/3600;
                if ($max_age===876000 || $heat_ago>$max_age) {
                    $max_age = $heat_ago;
                }
            }
        }


        return array(
            "elec_feedid" => $heatpump_elec_feedid,
            "heat_feedid" => $heatpump_heat_feedid,
            "elec_ago" => $elec_ago,
            "heat_ago" => $heat_ago,
            "max_age" => $max_age
        );
    }

    // Get list of linked users for an admin user
    public function get_user_accounts($admin_userid)
    {
        $admin_userid = (int) $admin_userid;
        $accounts = array($admin_userid);

        // Get linked users
        $result = $this->emoncms_mysqli->query("SELECT linkeduser FROM accounts WHERE adminuser='$admin_userid'");
        while ($row = $result->fetch_object()) {
            $accounts[] = (int) $row->linkeduser;
        }

        return $accounts;
    }
}
