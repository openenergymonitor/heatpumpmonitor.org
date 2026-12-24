<?php

// no direct access
defined('EMONCMS_EXEC') or die('Restricted access');

class SystemStats
{
    private $mysqli;
    private $emoncms_mysqli;
    private $system;
    private $redis;
    private $host;
    
    public $schema = array();

    public function __construct($mysqli,$system)
    {
        $this->mysqli = $mysqli;
        
        global $emoncms_mysqli;
        $this->emoncms_mysqli = $emoncms_mysqli;

        $this->system = $system;

        global $settings;
        $this->host = $settings['emoncms_host'];
        
        global $redis;
        $this->redis = $redis;

        $schema = array();
        require "Modules/system/system_schema.php";

        $this->schema['system_stats_monthly_v2'] = $this->system->populate_codes($schema['system_stats_monthly_v2']);
        $this->schema['system_stats_last7_v2'] = $this->system->populate_codes($schema['system_stats_last7_v2']);
        $this->schema['system_stats_last30_v2'] = $this->system->populate_codes($schema['system_stats_last30_v2']);
        $this->schema['system_stats_last90_v2'] = $this->system->populate_codes($schema['system_stats_last90_v2']);
        $this->schema['system_stats_last365_v2'] = $this->system->populate_codes($schema['system_stats_last365_v2']);
        $this->schema['system_stats_custom'] = $this->system->populate_codes($schema['system_stats_custom']);
        $this->schema['system_stats_all_v2'] = $this->system->populate_codes($schema['system_stats_all_v2']);
        $this->schema['system_stats_daily'] = $this->system->populate_codes($schema['system_stats_daily']);
    }
    
    // --------------------------------------------------------------------------------------------

    // Get system config with meta data (server, apikey)
    public function get_system_config_with_meta($userid, $systemid)
    {
        $userid = (int) $userid;
        $systemid = (int) $systemid;

        if (!$this->system->has_read_access($userid, $systemid)) {
            return array(
                "success" => false,
                "message" => "Invalid access"
            );
        }

        if ($this->redis && $result = $this->redis->get("appconfig:$systemid")) {
            $config = json_decode($result);
            $config->config_cache = true;
            return $config;
        }

        $result = $this->emoncms_app_request($systemid, 'getconfigmeta');
        if ($result['success']) {
            $config = $result['data'];
            $config->server = $this->host;
            $config->apikey = $result['readkey'];
            if ($config->apikey=="") $config->apikey = false;

            if ($this->redis) {
                $this->redis->set("appconfig:$systemid",json_encode($config));
                $this->redis->expire("appconfig:$systemid",300);
            }
            return $config;
        }
        return $result;
    }

    // Load processed stats from emoncms app
    public function load_from_emoncms($systemid, $start = false, $end = false, $api = 'getstats') {
        $params = array();
        if ($start && $end) {
            $params = array("start"=>$start, "end"=>$end);
        }
        return $this->emoncms_app_request($systemid, $api, $params, 'csv');
    }

    // Trigger processing of daily data
    public function process_data($systemid, $timeout = 5) {
        return $this->emoncms_app_request($systemid, 'processdaily', array('timeout' => (int) $timeout));
    }

    // Clear daily data
    public function clear_daily($systemid) {
        global $settings;
        return $this->emoncms_app_request($systemid, 'cleardaily', array('clearkey' => $settings['clearkey']));
    }

    // Enable daily mode
    public function enable_daily_mode($systemid) {
        return $this->emoncms_app_request($systemid, 'enabledailymode');
    }

    // Get data period
    public function get_data_period($systemid) {
        return $this->emoncms_app_request($systemid, 'getdailydatarange');
    }

    // Make request to emoncms app (generic reusable function)
    public function emoncms_app_request($systemid, $action, $params = array(), $format = 'json') 
    {
        $systemid = (int) $systemid;

        // 1. Get app_id and readkey from system_meta table
        $result = $this->mysqli->query("SELECT app_id, readkey FROM system_meta WHERE id='$systemid'");
        if (!$row = $result->fetch_object()) {
            return array("success"=>false, "message"=>"System does not exist");
        }

        // 2. Construct request URL. readkey is a user editable field, so every
        //    parameter is url encoded rather than interpolated.
        $query = array_merge(
            array("id" => (int) $row->app_id, "apikey" => $row->readkey),
            $params
        );
        $request_url = $this->host."/app/$action.json?".http_build_query($query);

        // 4. Make the request
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $request_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        $result = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        // no curl_close(): a no-op since PHP 8.0 and deprecated in 8.5, where
        // the notice lands in CLI script output; the handle is freed on scope exit
        unset($ch);

        // 5. Handle the response
        if ($httpCode == 200) {

            if ($format != 'json') {
                return array("success" => true, "data" => $result, "readkey" => $row->readkey);
            }

            $data = json_decode($result);

            if ($data !== null) {

                if (isset($data->success) && $data->success === false) {
                    return array("success" => false, "http_code" => $httpCode, "message" => $data->message);
                }

                return array(
                    "success" => true, 
                    "data" => $data,
                    "readkey" => $row->readkey
                );
            }
        }

        return array("success" => false, "http_code" => $httpCode, "message" => $result);
    }
    
    // --------------------------------------------------------------------------------------------

    public function save_stats_table($table_name,$stats) {
        // Generate query from schema
        $fields = array();
        $qmarks = array();
        $codes = array();
        $values = array();
        foreach ($this->schema[$table_name] as $field => $field_schema) {
            if (isset($stats[$field])) {
                $fields[] = $field;
                $qmarks[] = '?';
                $codes[] = $field_schema['code'];
                $values[] = $stats[$field];
            }
        }
        $fields = implode(',',$fields);
        $qmarks = implode(',',$qmarks);
        $codes = implode('',$codes);

        $stmt = $this->mysqli->prepare("INSERT INTO $table_name ($fields) VALUES ($qmarks)");
        $stmt->bind_param($codes, ...$values);
        $stmt->execute();
        $stmt->close();
    }

    public function get_monthly($start,$end,$system_id = false) {
        return $this->get('system_stats_monthly_v2',$start,$end,$system_id);
    }

    public function get_last7($session_userid, $system_id = false, $mode = "public") {
        return $this->get('system_stats_last7_v2',false,false,$system_id,$session_userid,$mode);
    }

    public function get_last30($session_userid, $system_id = false, $mode = "public") {
        return $this->get('system_stats_last30_v2',false,false,$system_id,$session_userid,$mode);
    }

    public function get_last90($session_userid, $system_id = false, $mode = "public") {
        return $this->get('system_stats_last90_v2',false,false,$system_id,$session_userid,$mode);
    }

    public function get_last365($session_userid, $system_id = false, $mode = "public") {
        return $this->get('system_stats_last365_v2',false,false,$system_id,$session_userid,$mode);
    }

    public function get_custom($session_userid, $system_id = false, $mode = "public") {
        return $this->get('system_stats_custom',false,false,$system_id,$session_userid,$mode);
    }
    
    public function get_all($session_userid, $system_id = false, $mode = "public") {
        return $this->get('system_stats_all_v2',false,false,$system_id,$session_userid,$mode);
    }

    // Get system stats
    public function get($table_name, $start=false, $end=false, $system_id = false, $session_userid = false, $mode = "public")
    {
        $where_parts = array();
        
        // Build timestamp filter with correct table alias
        if ($start!==false && $end!==false) {
            $date = new DateTime();
            $date->setTimezone(new DateTimeZone('Europe/London'));
            $date->setTime(0, 0, 0);
            // start
            $date->modify($start);
            $start = $date->getTimestamp();
            // end
            $date->modify($end);
            $date->modify('+1 month');
            $end = $date->getTimestamp();

            $where_parts[] = "s.timestamp>=$start AND s.timestamp<$end";
        }

        // Build system/access filter
        if ($system_id!==false) {
            $system_id = (int) $system_id;
            $where_parts[] = "sm.id=$system_id";
        }
        else if ($mode == "user") {
            $session_userid = (int) $session_userid;
            if ($session_userid < 1) return array();
            $account_ids = $this->get_user_accounts($session_userid);
            $account_ids_list = implode(",", $account_ids);
            $where_parts[] = "sm.userid IN ($account_ids_list)";
        }
        else if ($mode != "admin") {
            // Anything but admin mode (checked by the caller) is public only
            $where_parts[] = "sm.published=1 AND sm.share=1";
        }
        
        $where = '';
        if (count($where_parts) > 0) {
            $where = "WHERE " . implode(" AND ", $where_parts);
        }
        
        $system_rows = array();
        $result = $this->mysqli->query("SELECT s.* FROM $table_name s JOIN system_meta sm ON s.id = sm.id $where");
        
        if (!$result) {
            error_log("Query failed: " . $this->mysqli->error);
            return array();
        }

        while ($row = $result->fetch_object()) {
            $systemid = $row->id;
            if (!isset($system_rows[$systemid])) {
                $system_rows[$systemid] = array();
            }
            $system_rows[$systemid][] = $row;
        }

        $stats = array();        
        foreach ($system_rows as $systemid => $rows) {
            $stats[$systemid] = $this->process($rows,$systemid,$start);
        }

        return $stats;
    }

    public function system_get_monthly($systemid, $start = false, $end = false) {

        $systemid = (int) $systemid;

        if ($start === false || $end === false) {
            $date = new DateTime();
            $date->setTimezone(new DateTimeZone('Europe/London'));
            $date->setTime(0, 0, 0);
            $end = $date->getTimestamp();
            $date->modify("-1 year");
            $start = $date->getTimestamp();        
        }

        $monthly = array();
        $result = $this->mysqli->query("SELECT * FROM system_stats_monthly_v2 WHERE timestamp BETWEEN $start AND $end AND id = $systemid ORDER BY timestamp ASC");
        while ($row = $result->fetch_object()) {
            $monthly[] = $row;
        }
        return $monthly;
    }

    public function process_from_daily($systemid, $start = false, $end = false) {

        $systemid = (int) $systemid;

        if (!$appid = $this->get_app_id($systemid)) {
            return false;
        }
        
        if ($start===false && $end===false) {
            $where = "WHERE id = $appid";
        } else {
            $start = (int) $start;
            $end = (int) $end;
            $where = "WHERE timestamp >= $start AND timestamp < $end AND id = $appid";
        }
        
        $rows = array();

        // Get daily data from system_stats_daily table for this system and time period
        $result = $this->emoncms_mysqli->query("SELECT * FROM myheatpump_daily_stats $where");
        while ($row = $result->fetch_object()) {
            $rows[] = $row;
        }

        return $this->process($rows,$systemid,$start);
    }
    
    public function process($rows,$systemid,$start) {

        $categories = array('combined','running','space','water','cooling');

        $weight_by_heat = true;

        // Totals only
        $totals = array();
        $total_fields = array('elec_kwh','heat_kwh','data_length');
        foreach ($categories as $category) {
            foreach ($total_fields as $field) {
                $totals[$category][$field] = 0;
            }
        }

        // sum x data_length
        $sum = array();
        $sum_length = array();
        $sum_heat_kwh = array();
        $sum_fields = array('elec_mean','heat_mean','flowT_mean','returnT_mean','outsideT_mean','roomT_mean','prc_carnot');
        foreach ($categories as $category) {
            foreach ($sum_fields as $field) {
                $sum[$category][$field] = 0;
                $sum_length[$category][$field] = 0;
                $sum_heat_kwh[$category][$field] = 0;
            }
        }

        // Custom fields
        $totals['combined']['cooling_kwh'] = 0;
        $totals['combined']['starts'] = 0;
        $totals['from_energy_feeds'] = array('elec_kwh'=>0,'heat_kwh'=>0);
        $totals['agile_cost'] = 0;
        $totals['cosy_cost'] = 0;
        $totals['go_cost'] = 0;
        $totals['eon_next_pumped_v2_cost'] = 0;
        $totals['error_air'] = 0;
        $totals['error_air_kwh'] = 0;
        $totals['immersion_kwh'] = 0;
        $totals['boiler_kwh'] = 0;

        // Quality
        $quality_fields = array('elec','heat','flowT','returnT','outsideT','roomT');
        $quality_totals = array();
        foreach ($quality_fields as $field) {
            $quality_totals[$field] = 0;
        }
        
        // Count days
        $days = 0;

        foreach ($rows as $row) {

            foreach ($categories as $category) {
                foreach ($total_fields as $field) {
                    $totals[$category][$field] += $row->{$category."_".$field};
                }
                foreach ($sum_fields as $field) {
                    if ($row->{$category."_".$field} != null) {
                        if ($weight_by_heat) {
                            $sum[$category][$field] += $row->{$category."_".$field} * $row->{$category."_heat_kwh"};
                        } else {
                            $sum[$category][$field] += $row->{$category."_".$field} * $row->{$category."_data_length"};
                        }
                        $sum_length[$category][$field] += $row->{$category."_data_length"};
                        $sum_heat_kwh[$category][$field] += $row->{$category."_heat_kwh"};
                    }
                }
            }

            foreach ($quality_fields as $field) {
                $quality_totals[$field] += $row->{"quality_".$field};
            }

            $totals['combined']['starts'] += $row->combined_starts*1;
            $totals['combined']['cooling_kwh'] += $row->combined_cooling_kwh;
            $totals['from_energy_feeds']['elec_kwh'] += $row->from_energy_feeds_elec_kwh;
            $totals['from_energy_feeds']['heat_kwh'] += $row->from_energy_feeds_heat_kwh;

            $agile_cost = $row->unit_rate_agile * 0.01 * $totals['from_energy_feeds']['elec_kwh'];
            $totals['agile_cost'] += $agile_cost;

            $cosy_cost = $row->unit_rate_cosy * 0.01 * $totals['from_energy_feeds']['elec_kwh'];
            $totals['cosy_cost'] += $cosy_cost;

            $go_cost = $row->unit_rate_go * 0.01 * $totals['from_energy_feeds']['elec_kwh'];
            $totals['go_cost'] += $go_cost;

            //$eon_next_pumped_v2_cost = $row->unit_rate_eon_next_pumped_v2 * 0.01 * $totals['from_energy_feeds']['elec_kwh'];
            //$totals['eon_next_pumped_v2_cost'] += $eon_next_pumped_v2_cost;

            $totals['error_air'] += $row->error_air;
            $totals['error_air_kwh'] += $row->error_air_kwh;
            
            $totals['immersion_kwh'] += $row->immersion_kwh;
            $totals['boiler_kwh'] += $row->boiler_kwh;

            $days++;
        }

        if ($days == 0) {
            return false;
        }

        // Calculate mean from sum
        $mean = array();
        foreach ($categories as $category) {
            foreach ($sum_fields as $field) {
                $mean[$category][$field] = null;

                if ($weight_by_heat) {
                    if ($sum_heat_kwh[$category][$field] > 0) {
                        $mean[$category][$field] = $sum[$category][$field] / $sum_heat_kwh[$category][$field];
                    }
                } else {
                    if ($sum_length[$category][$field] > 0) {
                        $mean[$category][$field] = $sum[$category][$field] / $sum_length[$category][$field];
                    }
                }
            }
        }

        // Calculate quality
        $quality = array();
        foreach ($quality_fields as $field) {
            $quality[$field] = 0;
            if ($days > 0) {
                $quality[$field] = $quality_totals[$field] / $days;
            }
        }

        $stats = array(
            'id' => $systemid,
            'timestamp' => $start   
        );

        // As above but without number formatting
        foreach ($categories as $category) {
            $stats[$category.'_elec_kwh'] = $totals[$category]['elec_kwh'];
            $stats[$category.'_heat_kwh'] = $totals[$category]['heat_kwh'];

            if ($totals[$category]['elec_kwh'] > 0) {
                $stats[$category.'_cop'] = $totals[$category]['heat_kwh'] / $totals[$category]['elec_kwh'];
            } else {
                $stats[$category.'_cop'] = null;
            }
            $stats[$category.'_data_length'] = $totals[$category]['data_length'];

            $stats[$category.'_elec_mean'] = $mean[$category]['elec_mean'];
            $stats[$category.'_heat_mean'] = $mean[$category]['heat_mean'];
            $stats[$category.'_flowT_mean'] = $mean[$category]['flowT_mean'];
            $stats[$category.'_returnT_mean'] = $mean[$category]['returnT_mean'];
            $stats[$category.'_outsideT_mean'] = $mean[$category]['outsideT_mean'];
            $stats[$category.'_roomT_mean'] = $mean[$category]['roomT_mean'];
            $stats[$category.'_prc_carnot'] = $mean[$category]['prc_carnot'];
        }

        // Calculation of H4 boundary condition if the system uses an immersion heater.
        if ($totals['combined']['elec_kwh'] > 0) {
            $stats['combined_cop'] = $totals['combined']['heat_kwh'] / $totals['combined']['elec_kwh'];
            // If auxiliary immersion kWh is greater than 0, then calculate COP adding immersion kWh to elec and heat
            if ($totals['immersion_kwh'] > 0) {
                $stats['combined_cop'] = ($totals['combined']['heat_kwh'] + $totals['immersion_kwh']) / ($totals['combined']['elec_kwh'] + $totals['immersion_kwh']);
            }
        } else {
            $stats['combined_cop'] = null;
        }


        $stats['combined_cooling_kwh'] = $totals['combined']['cooling_kwh'];
        $stats['combined_starts'] = $totals['combined']['starts'];
        if ($totals['combined']['data_length']>0) {
            $stats['combined_starts_per_hour'] = $totals['combined']['starts'] / ($totals['combined']['data_length'] / 3600.0);
        } else {
            $stats['combined_starts_per_hour'] = 0;
        }
        $stats['from_energy_feeds_elec_kwh'] = $totals['from_energy_feeds']['elec_kwh'];
        $stats['from_energy_feeds_heat_kwh'] = $totals['from_energy_feeds']['heat_kwh'];
        $stats['from_energy_feeds_cop'] = 0;
        if ($totals['from_energy_feeds']['elec_kwh'] > 0) {
            $stats['from_energy_feeds_cop'] = $totals['from_energy_feeds']['heat_kwh'] / $totals['from_energy_feeds']['elec_kwh'];
        }

        foreach ($quality_fields as $field) {
            $stats['quality_'.$field] = $quality[$field];
        }

        $stats['error_air'] = $totals['error_air'];
        $stats['error_air_kwh'] = $totals['error_air_kwh'];

        $stats['immersion_kwh'] = $totals['immersion_kwh'];
        $stats['boiler_kwh'] = $totals['boiler_kwh'];

        $stats['unit_rate_agile'] = null;
        $stats['unit_rate_cosy'] = null;
        $stats['unit_rate_go'] = null;
        $stats['unit_rate_eon_next_pumped_v2'] = null;

        if ($totals['from_energy_feeds']['elec_kwh'] > 0) {
            $stats['unit_rate_agile'] = round(100*$totals['agile_cost'] / $totals['from_energy_feeds']['elec_kwh'],1);
            $stats['unit_rate_cosy'] = round(100*$totals['cosy_cost'] / $totals['from_energy_feeds']['elec_kwh'],1);
            $stats['unit_rate_go'] = round(100*$totals['go_cost'] / $totals['from_energy_feeds']['elec_kwh'],1);
            $stats['unit_rate_eon_next_pumped_v2'] = round(100*$totals['eon_next_pumped_v2_cost'] / $totals['from_energy_feeds']['elec_kwh'],1);
        }

        if ($stats['unit_rate_agile'] === 0) $stats['unit_rate_agile'] = null;
        if ($stats['unit_rate_cosy'] === 0) $stats['unit_rate_cosy'] = null;
        if ($stats['unit_rate_go'] === 0) $stats['unit_rate_go'] = null;
        if ($stats['unit_rate_eon_next_pumped_v2'] === 0) $stats['unit_rate_eon_next_pumped_v2'] = null;

        $weighted_flowT_sum = 0;
        $weighted_outsideT_sum = 0;
        $weighted_flowT_minus_outsideT_sum = 0;
        $weighted_flowT_minus_returnT_sum = 0;
        $weighted_elec_sum = 0;
        $weighted_heat_sum = 0;
        $total_kwh_elec = 0;
        $total_kwh_heat = 0;
        $total_kwh_heat_running = 0;
        $total_kwh_elec_running = 0;
        $total_kwh_carnot_elec = 0;
        $total_time_on = 0;
        $total_time_total = 0;
        $total_cycle_count = 0;

        foreach ($rows as $row) {
            $kwh_elec = $row->weighted_kwh_elec;
            $kwh_heat = $row->weighted_kwh_heat;

            $weighted_flowT_sum += $row->weighted_flowT * $kwh_heat;
            $weighted_outsideT_sum += $row->weighted_outsideT * $kwh_heat;
            $weighted_flowT_minus_outsideT_sum += ($row->weighted_flowT_minus_outsideT) * $kwh_heat;
            $weighted_flowT_minus_returnT_sum += ($row->weighted_flowT_minus_returnT) * $kwh_heat;
            $weighted_elec_sum += $row->weighted_elec * $kwh_elec;
            $weighted_heat_sum += $row->weighted_heat * $kwh_heat;

            $total_kwh_elec += $kwh_elec;
            $total_kwh_heat += $kwh_heat;

            $total_kwh_heat_running += $row->weighted_kwh_heat_running;
            $total_kwh_elec_running += $row->weighted_kwh_elec_running;
            $total_kwh_carnot_elec += $row->weighted_kwh_carnot_elec;
            $total_time_on += $row->weighted_time_on;
            $total_time_total += $row->weighted_time_total;
            $total_cycle_count += $row->weighted_cycle_count;
        }
        $stats['weighted_flowT'] = null;
        $stats['weighted_outsideT'] = null;
        $stats['weighted_flowT_minus_outsideT'] = null;
        $stats['weighted_flowT_minus_returnT'] = null;
        $stats['weighted_elec'] = null;
        $stats['weighted_heat'] = null;

        if ($total_kwh_heat > 0) {
            $stats['weighted_flowT'] = $weighted_flowT_sum / $total_kwh_heat;
            $stats['weighted_outsideT'] = $weighted_outsideT_sum / $total_kwh_heat;
            $stats['weighted_flowT_minus_outsideT'] = $weighted_flowT_minus_outsideT_sum / $total_kwh_heat;
            $stats['weighted_flowT_minus_returnT'] = $weighted_flowT_minus_returnT_sum / $total_kwh_heat;
            $stats['weighted_heat'] = $weighted_heat_sum / $total_kwh_heat;
        }

        if ($total_kwh_elec > 0) {
            $stats['weighted_elec'] = $weighted_elec_sum / $total_kwh_elec;
        }

        $stats['weighted_prc_carnot'] = 0;
        if ($total_kwh_elec_running > 0 && $total_kwh_carnot_elec > 0) {
            $stats['weighted_prc_carnot'] = 100 * ($total_kwh_heat_running / $total_kwh_elec_running) / ($total_kwh_heat_running / $total_kwh_carnot_elec);
        }

        $stats['weighted_kwh_elec'] = $total_kwh_elec;
        $stats['weighted_kwh_heat'] = $total_kwh_heat;
        $stats['weighted_kwh_heat_running'] = $total_kwh_heat_running;
        $stats['weighted_kwh_elec_running'] = $total_kwh_elec_running;
        $stats['weighted_kwh_carnot_elec'] = $total_kwh_carnot_elec;
        $stats['weighted_time_on'] = $total_time_on;
        $stats['weighted_time_total'] = $total_time_total;
        $stats['weighted_cycle_count'] = $total_cycle_count;

        return $stats;
    }

    public function get_daily($systemid, $start, $end, $fields) {

        $systemid = (int) $systemid;
        $start = (int) $start;
        $end = (int) $end;

        // Get app id
        if (!$app_id = $this->get_app_id($systemid)) {
            return false;
        }

        // Print header based on system_stats_daily schema
        $all_fields = array();
        foreach ($this->schema['system_stats_daily'] as $field => $field_schema) {
            $all_fields[] = $field;
        }

        if ($fields) {
            $fields = explode(",",$fields);
            $valid_fields = array();
            foreach ($fields as $field) {
                if (in_array($field,$all_fields)) {
                    $valid_fields[] = $field;
                }
            }
            $field_select = implode(",",$valid_fields);
        } else {
            $valid_fields = $all_fields;
            $field_select = "*";
        }
        
        $out = implode(",",$valid_fields)."\n";

        $date = new DateTime();
        $date->setTimezone(new DateTimeZone('Europe/London'));

        if ($start == false || $end == false) {
            $where = "WHERE id=$app_id";
        } else {
            $where = "WHERE id=$app_id AND timestamp>=$start AND timestamp<$end";
        }
        // Get data
        $result = $this->emoncms_mysqli->query("SELECT $field_select FROM myheatpump_daily_stats $where ORDER BY timestamp ASC");
        while ($row = $result->fetch_object()) {
            $data = array();
            foreach ($valid_fields as $field) {
            
                $value = $row->$field;
                
                if ($field == "timestamp") {
                    // convert DateTime
                    // $date->setTimestamp($value);
                    // $value = $date->format('Y-m-d H:i:s');
                }
            
                $data[] = $value;
            }
            $out .= implode(",",$data)."\n";
        }
        
        return $out;
    }
    
    public function export_daily($systemid) 
    {
        $systemid = (int) $systemid;

        if (!$appid = $this->get_app_id($systemid)) {
            die("Invalid system id");
        }
                    
        $filename = "daily.csv";
        $where = '';
        if ($appid>0) {
            $where = "WHERE id=$appid";
            $filename = "daily-$systemid.csv";
        }

        // There is no need for the browser to cache the output
        header("Cache-Control: no-cache, no-store, must-revalidate");

        // Tell the browser to handle output as a csv file to be downloaded
        header('Content-Description: File Transfer');
        header("Content-type: application/octet-stream");
        header("Content-Disposition: attachment; filename=$filename");

        header("Expires: 0");
        header("Pragma: no-cache");

        // Write to output stream
        $fh = @fopen( 'php://output', 'w' );
        
        // Print header based on system_stats_daily schema
        $header = array();
        foreach ($this->schema['system_stats_daily'] as $field => $field_schema) {
            $header[] = $field;
        }
        fputcsv($fh, $header);

        // Get data
        $result = $this->mysqli->query("SELECT * FROM myheatpump_daily_stats $where");
        while ($row = $result->fetch_object()) {
            $data = array();
            foreach ($this->schema['system_stats_daily'] as $field => $field_schema) {
                $data[] = $row->$field;
            }
            fputcsv($fh, $data);
        }
        
        fclose($fh);
        exit;
    }

    public function get_app_id($systemid) {
        $systemid = (int) $systemid;
        $result = $this->mysqli->query("SELECT app_id FROM system_meta WHERE id='$systemid'");
        if ($row = $result->fetch_object()) {
            return $row->app_id;
        }
        return false;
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

    public function combined_meta_stats_query($query) {

        // Validate stats_table name
        if (!isset($query['stats_table']) || !isset($this->schema[$query['stats_table']])) {
            return [];
        }
        // check if it exists in the schema
        $stats_table = $query['stats_table'];
        if (!isset($this->schema[$stats_table])) {
            return [];
        }


        // Derive allowlists from the loaded schema definitions so they stay in
        // sync automatically as fields are added or removed from the schema.
        // Sensitive fields are excluded: they can be neither selected nor filtered on.
        $blocked_fields = ['url', 'userid', 'app_id', 'readkey'];
        $allowed_meta_fields  = array_diff(array_keys($this->system->schema_meta), $blocked_fields);
        $allowed_stats_fields = array_diff(array_keys($this->schema['system_stats_last365_v2']), $blocked_fields);

        // --- Build meta SELECT (always include id) ---
        $meta_select_fields = array_unique(array_merge(['id'], $query['meta_fields']));
        $meta_select_fields = array_intersect($meta_select_fields, $allowed_meta_fields);
        $meta_select = implode(', ', $meta_select_fields);

        // --- Build WHERE clause (integer values only; cast with intval) ---
        // Only shared and published systems are ever returned; these filters are
        // enforced here and cannot be overridden by caller-supplied values.
        if (!isset($query['meta_filters'])) $query['meta_filters'] = [];
        $query['meta_filters']['share'] = 1;
        $query['meta_filters']['published'] = 1;

        $where_parts = [];
        foreach ($query['meta_filters'] as $field => $value) {
            if (!in_array($field, $allowed_meta_fields)) {
                continue;
            }

            $field_schema = $this->system->schema_meta[$field];
            $field_type = isset($field_schema['type']) ? strtolower($field_schema['type']) : '';

            if (strpos($field_type, 'int') !== false || strpos($field_type, 'float') !== false) {
                $where_parts[] = "`$field` = " . ((strpos($field_type, 'float') !== false) ? floatval($value) : intval($value));
            } else if (isset($field_schema['options']) && in_array($value, $field_schema['options'])) {
                $where_parts[] = "`$field` = '" . $this->mysqli->real_escape_string($value) . "'";
            }
        }
        $where_sql = $where_parts ? 'WHERE ' . implode(' AND ', $where_parts) : '';

        // --- Query system_meta ---
        $meta_result = $this->mysqli->query("SELECT $meta_select FROM system_meta $where_sql");

        $system_ids = [];
        $system_meta = [];
        while ($row = $meta_result->fetch_object()) {
            $system_ids[] = $row->id;
            $system_meta[$row->id] = $row;
        }

        if (empty($system_ids)) return [];

        // --- Build stats SELECT (always include id) ---
        $stats_select_fields = array_unique(array_merge(['id'], $query['stats_fields']));
        $stats_select_fields = array_intersect($stats_select_fields, $allowed_stats_fields);
        $stats_select = implode(', ', $stats_select_fields);

        $ids_string = implode(',', array_map('intval', $system_ids));
        $stats_result = $this->mysqli->query(
            "SELECT $stats_select FROM $stats_table WHERE id IN ($ids_string)"
        );

        // --- Merge meta + stats ---
        $systems = [];
        while ($row = $stats_result->fetch_object()) {
            if (!isset($system_meta[$row->id])) continue;
            $systems[] = (object) array_merge((array) $system_meta[$row->id], (array) $row);
        }

        // --- Sort (field must be allowlisted; null values sort last) ---
        if (isset($query['sort']['field'])) {
            $sort_field = $query['sort']['field'];
            if (in_array($sort_field, $allowed_meta_fields) || in_array($sort_field, $allowed_stats_fields)) {
                $descending = !isset($query['sort']['order']) || strtolower($query['sort']['order']) !== 'asc';
                usort($systems, function($a, $b) use ($sort_field, $descending) {
                    $a_val = $a->$sort_field ?? null;
                    $b_val = $b->$sort_field ?? null;
                    if ($a_val === null) return $b_val === null ? 0 : 1;
                    if ($b_val === null) return -1;
                    return $descending ? ($b_val <=> $a_val) : ($a_val <=> $b_val);
                });
            }
        }

        // Apply immersion heater kWh adjustment if immersion_kwh>0
        foreach ($systems as $system) {
            if (isset($system->immersion_kwh) && $system->immersion_kwh > 0) {
                $system->combined_cop = ($system->combined_heat_kwh + $system->immersion_kwh) / ($system->combined_elec_kwh + $system->immersion_kwh);
            }
        }

        return $systems;
    }

    // Comparison group for the system page's "Compared with other systems"
    // chart: public, published, MID-metered, boundary H4 air source systems
    // with no data flag, as on the system list chart, and cooling at most
    // PEER_MAX_COOLING_SHARE of heat output. Returns
    // only the fields the chart needs. Cached in redis until 7am, shortly
    // after the nightly stats update.
    //
    // For the annual periods each row also carries the system's steady
    // running level against the Arotherm+ datasheet (see steady_level.php),
    // from the steady episodes in the same window, and the make, model and
    // size for grouping like-for-like machines.
    const PEER_MIN_DAYS = array('last7' => 5, 'last30' => 24, 'last90' => 72, 'last365' => 330, 'all' => 330);
    // Many systems run a little cooling (a few hot days, or a test). Up to 2%
    // of heat output it barely moves COP or annual heat, and as combined
    // cooling kWh counts all negative heat, cooling included, defrost is that
    // less the cooling delivered. Matches PEER_MAX_COOLING_SHARE in
    // system_peer_chart.js.
    const PEER_MAX_COOLING_SHARE = 0.02;

    // Electricity used while the compressor isn't running, as % of all
    // electricity: controls, pumps, crankcase heaters. Null if the figures
    // don't allow it.
    private static function standby_share($s)
    {
        $elec = (float) $s->combined_elec_kwh;
        $running = (float) $s->running_elec_kwh;
        if (!($elec > 0) || !($running > 0) || $running > $elec * 1.001) return null;
        return round(100 * max($elec - $running, 0) / $elec, 2);
    }

    const PEER_META_FIELDS = array('location', 'hp_manufacturer', 'hp_model', 'hp_output');
    const PEER_STATS_FIELDS = array(
        'combined_cop', 'combined_data_length', 'combined_heat_kwh', 'combined_elec_kwh', 'running_elec_kwh',
        'combined_cooling_kwh', 'immersion_kwh', 'cooling_heat_kwh', 'weighted_flowT_minus_outsideT',
        'weighted_prc_carnot'
    );

    private static function peer_has_figures($s)
    {
        if (!($s->combined_cop > 0) || !($s->combined_heat_kwh > 0)) return false;
        return $s->weighted_flowT_minus_outsideT !== null && $s->weighted_flowT_minus_outsideT > 0;
    }

    // One row per system: [id, cop, flowT - outsideT, heat kWh, defrost kWh (negative heat
    // less cooling), days, label, % Carnot,
    // steady level, steady hours, make, model, kW, standby as % of electricity]
    private function peer_rows($systems, $period)
    {
        // Steady running level, annual periods only
        $levels = array();
        if ($period == 'last365' || $period == 'all') {
            require_once "Modules/system/steady_level.php";
            $qnom = array();
            foreach ($systems as $s) {
                if ((float) $s->hp_output > 0) $qnom[(int) $s->id] = (float) $s->hp_output;
            }
            $levels = SteadyLevel::levels($this->mysqli, $qnom, $period == 'last365' ? time() - 365 * 86400 : null);
        }

        $rows = array();
        foreach ($systems as $s) {
            $days = $s->combined_data_length / 86400;
            $level = isset($levels[(int) $s->id]) ? $levels[(int) $s->id] : null;
            $rows[] = array(
                (int) $s->id,
                round((float) $s->combined_cop, 4),
                round((float) $s->weighted_flowT_minus_outsideT, 2),
                round((float) $s->combined_heat_kwh, 1),
                round(max((float) $s->combined_cooling_kwh - max((float) $s->cooling_heat_kwh, 0), 0), 1),
                round($days, 1),
                $s->hp_output . " kW " . $s->hp_model . ", " . $s->location,
                $s->weighted_prc_carnot > 0 ? round((float) $s->weighted_prc_carnot, 1) : null,
                $level && $level[0] !== null ? round($level[0], 4) : null,
                $level ? round($level[1], 1) : 0,
                (string) $s->hp_manufacturer,
                (string) $s->hp_model,
                (float) $s->hp_output,
                self::standby_share($s)
            );
        }
        return $rows;
    }

    // The same row for one system whatever the group's filters (not MID
    // metered, private or unpublished, say), so the system page can place it
    // against the group for reference. Reads the system directly, not through
    // combined_meta_stats_query, which only returns public systems: the caller
    // must check read access first. Null if it lacks the figures.
    public function peer_self($system_id, $period)
    {
        if (!isset(self::PEER_MIN_DAYS[$period])) return false;
        $system_id = (int) $system_id;
        $stats_table = "system_stats_{$period}_v2";
        if (!isset($this->schema[$stats_table])) return false;

        $meta_fields = implode(', ', array_merge(array('id'), self::PEER_META_FIELDS));
        $result = $this->mysqli->query("SELECT $meta_fields FROM system_meta WHERE id = $system_id");
        if (!$result || !($meta = $result->fetch_assoc())) return null;
        $stats_fields = implode(', ', self::PEER_STATS_FIELDS);
        $result = $this->mysqli->query("SELECT $stats_fields FROM $stats_table WHERE id = $system_id");
        if (!$result || !($stats = $result->fetch_assoc())) return null;

        $s = (object) array_merge($meta, $stats);
        // As combined_meta_stats_query does
        if (isset($s->immersion_kwh) && $s->immersion_kwh > 0) {
            $s->combined_cop = ($s->combined_heat_kwh + $s->immersion_kwh) / ($s->combined_elec_kwh + $s->immersion_kwh);
        }
        if (!self::peer_has_figures($s)) return null;
        $rows = $this->peer_rows(array($s), $period);
        return $rows[0];
    }

    public function peer_group($period)
    {
        if (!isset(self::PEER_MIN_DAYS[$period])) return false;
        $min_days = self::PEER_MIN_DAYS[$period];

        $cache_key = "hpmon:peer_group:v6:$period";
        if ($this->redis) {
            $cached = $this->redis->get($cache_key);
            if ($cached) {
                $decoded = json_decode($cached, true);
                if ($decoded !== null) return $decoded;
            }
        }

        $systems = $this->combined_meta_stats_query(array(
            'meta_filters' => array(
                'mid_metering' => 1,
                'metering_boundary_code' => 4,
                'hp_type' => 'Air Source',
                'data_flag' => 0
            ),
            'meta_fields' => self::PEER_META_FIELDS,
            'stats_fields' => self::PEER_STATS_FIELDS,
            'stats_table' => "system_stats_{$period}_v2"
        ));

        $kept = array();
        foreach ($systems as $s) {
            if (!self::peer_has_figures($s)) continue;
            if ($s->cooling_heat_kwh > self::PEER_MAX_COOLING_SHARE * $s->combined_heat_kwh) continue;
            if ($s->combined_data_length / 86400 < $min_days) continue;
            $kept[] = $s;
        }

        $rows = $this->peer_rows($kept, $period);

        $result = array('period' => $period, 'min_days' => $min_days, 'updated' => time(), 'systems' => $rows);

        if ($this->redis && count($rows)) {
            $timezone = new DateTimeZone('Europe/London');
            $now = new DateTime('now', $timezone);
            $expires = new DateTime('today 07:00', $timezone);
            if ($expires <= $now) $expires->modify('+1 day');
            $this->redis->setex($cache_key, $expires->getTimestamp() - $now->getTimestamp(), json_encode($result));
        }

        return $result;
    }
}
