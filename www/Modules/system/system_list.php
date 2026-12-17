<?php
// no direct access
defined('EMONCMS_EXEC') or die('Restricted access');

?>

<link href="<?php echo $path; ?>theme/vendor/bootstrap-5.3.0/css/bootstrap.min.css" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" rel="stylesheet">
<link href="<?php echo $path; ?>theme/vendor/vue-select-3.20.4/vue-select.css" integrity="sha384-d47t1X+T2AtAlhF0RnmMrSByfjJtWLX62A/zYSFLWF5hnjIryfT2GX3zaNCXjL/2" rel="stylesheet">
<script src="<?php echo $path; ?>theme/vendor/vue-2.7.16/vue.min.js" integrity="sha384-YVYXhPGIH/Gmcr0W5Rin4PcpcsG1a4pcdUUod1CnbDEJut7XiUaJtSlNKeRLJBPk"></script>
<script src="<?php echo $path; ?>theme/vendor/vue-select-3.20.4/vue-select.js" integrity="sha384-XG89Coh+Sc6fdYDtm9AqhAGIOt2HUo8+NiTs2v5kx26XYaffyPvPdr7+cn/qpEE6"></script>
<script src="<?php echo $path; ?>theme/vendor/axios-1.4.0/axios.min.js" integrity="sha384-I4Qw/vWb/sK/7VwepTtkaq636YLYClbEgEwKp3ueUCvjiLFrcoKUFAY5mOl40Fj3"></script>
<script src="<?php echo $path; ?>theme/vendor/chart.js-4.4.1/chart.umd.js" integrity="sha384-dug+JxfBvklEQdJ4AYuBBAIScUz0bVN73xpy273gcAwHjb3qI0fXmuYNaNfdyYJG"></script>
<script src="<?php echo $path; ?>Lib/clipboard.js"></script>
<script src="<?php echo $path; ?>Modules/system/system_list_chart.js?v=43"></script>

<link rel="stylesheet" href="<?php echo $path; ?>Lib/autocomplete.css?v=4">
<script src="<?php echo $path; ?>Lib/autocomplete.js?v=8"></script>
<link rel="stylesheet" href="<?php echo $path; ?>Modules/system/system_view.css?v=6">
<script src="<?php echo $path; ?>Modules/system/photo_utils.js?v=1"></script>
<script src="<?php echo $path; ?>Modules/system/photo_lightbox.js?v=5"></script>

<style>
    .sticky {
        position: sticky;
        top: 20px;
    }
    .H4 {
        font-size:14px;
        color:green;
    }

    .H3 {
        font-size:14px;
        color:orange;
    }

    .H2 {
        font-size:14px;
        color:orange;
    }
    
    .H1 {
        font-size:14px;
        color:red;
    }

    .btn-xs {
        padding: 0.25rem 0.5rem;
        font-size: 0.8rem;
        line-height: 1;
        border-radius: 0.2rem;
    }

    .category {
        font-size: 12px;
        color: #555;
    }
    
    .column {
        font-size: 15px;
        color: #000;
    }

    .custom-select .vs__dropdown-toggle {
        font-size: 0.875rem; /* match the font size of .form-control-sm */
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        height: 34px; /* stop the box from expanding vertically */
    }

    .custom-select .vs__dropdown-menu {
        font-size: 0.875rem; /* match the font size of .form-control-sm */
        width: auto; /* allow the dropdown to expand */
        min-width: 100%; /* ensure it's at least as wide as the input */
        position: absolute; /* ensure it's positioned outside the normal flow */
        z-index: 1000; /* ensure it's above other elements */
        box-shadow: 0 3px 6px rgba(0,0,0,0.16), 0 3px 6px rgba(0,0,0,0.23); /* add a shadow */
    }

    .custom-select .vs__search {
        font-size: 0.875rem; /* match the font size of .form-control-sm */
    }

    .custom-select .vs__selected-options {
        font-size: 0.875rem; /* match the font size of .form-control-sm */
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .d-flex {
        display: flex;
    }

    .flex-grow-1 {
        flex-grow: 1;
    }

    .mb-2 {
        margin-bottom: 0.5rem;
    }

    .me-2 {
        margin-right: 0.5rem;
    }

    .align-items-center {
        align-items: center;
    }

    /* allow the searchable dropdown to overflow the "Columns" card,
       the selected columns list scrolls internally instead */
    .add-fields-card {
        overflow: visible !important;
    }

    .selected-columns-list {
        max-height: 480px;
        overflow-y: auto;
    }

    .selected-columns-list .list-group-item {
        padding: 6px 12px;
    }

    .card-title-text {
        font-size: 18px;
        white-space: nowrap;
    }

    /* below xl the sidebar cards sit side by side when collapsed */
    @media (max-width: 1199.98px) {
        .card-header.compact-header {
            padding: 6px 8px;
        }

        .card-header.compact-header .card-title-text {
            font-size: 16px;
            margin-right: 4px;
        }
    }

    .add-filters-card {
        overflow: visible !important;
        max-height: 780px;
    }

    /* Prevent flash of unstyled content before Vue initializes */
    [v-cloak] {
        display: none;
    }

    .data-status-circle {
        display: inline-block;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        cursor: pointer;
    }

    .data-status-very-fresh {
        background-color: #28a745;
    }

    .data-status-fresh {
        background-color: #e0d616ff;
    }

    .data-status-stale {
        background-color: #fd7e14;
    }

    .data-status-very-stale {
        background-color: #dc3545;
    }

    .data-status-unknown {
        background-color: #6c757d;
    }

</style>

<div id="app" class="bg-light" v-cloak>
    <div style=" background-color:#f0f0f0; padding-top:20px; padding-bottom:10px">
        <div class="container-fluid">

            <div class="row">
                <div class="col-12 col-sm-12 col-md-6 col-lg-6 col-xl-8">

                    <div v-if="mode!='public'" class="d-flex justify-content-between align-items-center mb-2">
                        <h3 class="mb-0">{{ mode=='admin' ? 'Admin Systems' : 'My Systems' }}</h3>
                        <button class="btn btn-primary d-md-none" @click="create"><i class="fa fa-plus"></i> Add new system</button>
                    </div>

                    <p v-if="mode=='user'">Add, edit and view systems associated with your account and sub-accounts.</p>
                    <p v-if="mode=='admin'">Add, edit and view all systems</p>
                    
                    <button v-if="mode!='public'" class="btn btn-primary d-none d-md-inline-block" @click="create">Add new system</button>

                    <p v-if="mode=='public' && showContent">If you're monitoring a heat pump with <a href="https://shop.openenergymonitor.com/level-3-heat-pump-monitoring-bundle-emonhp/">OpenEnergyMonitor</a> login to add your system.</p>
                    <p v-if="mode=='public' && showContent">Join the discussion on the <a href="https://community.openenergymonitor.org/c/hardware/heatpump/47">Forum</a> and read more about our <a href="https://docs.openenergymonitor.org/heatpumpmonitor">findings so far</a>.</p>
                </div>

                        
                <div class="col-12 col-sm-12 col-md-6 col-lg-6 col-xl-auto ms-auto">
                    <div class="input-group">
                        <span class="input-group-text">Stats time period</span>

                        <select class="form-control" v-model="stats_time_start" @change="stats_time_start_change" style="width:130px">
                            <option value="all">All</option>
                            <option value="last7">Last 7 days</option>
                            <option value="last30">Last 30 days</option>
                            <option value="last90">Last 90 days</option>
                            <option value="last365">Last 365 days</option>
                            <option value="custom">Custom (Nov 24 to Nov 25)</option>
                            <option v-for="month in available_months_start">{{ month }}</option>
                        </select>
                        
                        <span class="input-group-text" v-if="stats_time_end!='only'">to</span>

                        <select class="form-control" v-model="stats_time_end" v-if="stats_time_start!='all' && stats_time_start!='last7' && stats_time_start!='last30' && stats_time_start!='last90' && stats_time_start!='last365' && stats_time_start!='custom'" @change="stats_time_end_change" style="width:120px">
                            <option value="only">Only</option>
                            <option v-for="month in available_months_end">{{ month }}</option>
                        </select>
                        <button class="btn btn-primary" @click="toggle_chart"><i class="fa fa-chart-bar"></i></button>
                    </div>

                    <div class="input-group" style="margin-top: 12px">
                        <div class="input-group-text">Filter</div>
                        <input class="form-control" name="query" v-model="filterKey" style="width:100px" @change="filter_systems">

                        <div class="input-group-text">Min days</div>
                        <input class="form-control" name="query" v-model="minDays" style="width:100px" @change="filter_systems">
                    </div>
                    
      
            </div>

        </div>


    </div>

    <div class="container-fluid">
        <div class="row">
            <!-- Side bar with field selection -->
            <div class="col-12 col-sm-12 col-md-12 col-lg-12 col-xl-2">


                <div class="sticky-top">

                    <div class="btn-group w-100 mt-3 d-xl-none" role="group">
                        <button type="button" :class="['btn', selected_template=='topofthescops' ? 'btn-primary' : 'bg-white text-dark']" @click="template_view('topofthescops')"><i class="fa fa-trophy"></i> SCOP</button>
                        <button type="button" :class="['btn border-start', selected_template=='heatpumpfabric' ? 'btn-primary' : 'bg-white text-dark']" @click="template_view('heatpumpfabric')"><i class="fas fa-house-damage"></i> Fabric</button>
                        <button type="button" :class="['btn border-start', selected_template=='costs' ? 'btn-primary' : 'bg-white text-dark']" @click="template_view('costs')"><i class="fas fa-pound-sign"></i> Costs</button>
                    </div>

                    <ul class="list-group mt-3 d-none d-xl-block">
                        <li @click="template_view('topofthescops')" :class="'list-group-item list-group-item-action '+(selected_template=='topofthescops'?'active':'')" style="cursor:pointer"><i class="fa fa-trophy" style="margin: 0px 10px 0px 5px"></i> Top of the SCOPs</li>
                        <li @click="template_view('heatpumpfabric')" :class="'list-group-item list-group-item-action '+(selected_template=='heatpumpfabric'?'active':'')" style="cursor:pointer"><i class="fas fa-house-damage" style="margin: 0px 10px 0px 5px"></i> Fabric</li>
                        <li @click="template_view('costs')" :class="'list-group-item list-group-item-action '+(selected_template=='costs'?'active':'')" style="cursor:pointer"><i class="fas fa-pound-sign" style="margin: 0px 15px 0px 8px"></i> Costs</li>
                    </ul>
                    
                    <!-- Columns, Filters and Show systems with: share a single line on narrower screens while all are collapsed -->
                    <div class="row g-2 mt-1">
                    <div :class="compact_cards ? 'col-4 col-xl-12' : 'col-12'">
                    <div class="card add-fields-card">
                        <div :class="['card-header d-flex justify-content-between align-items-center', {'compact-header': compact_cards}]">
                            <div class="card-title-text">Columns</div>
                            <button class="btn btn-sm btn-secondary" @click="show_field_selector = !show_field_selector">
                                <i :class="{'fas fa-minus': show_field_selector, 'fas fa-plus': !show_field_selector}"></i>
                            </button>
                        </div>
                        <div class="collapse show" :class="{ 'd-none': !show_field_selector, 'd-md-block': show_field_selector }">
                            <div style="padding:10px">
                                <v-select :options="addFieldOptions" v-model="column_to_add" placeholder="Add column" class="custom-select" :reduce="option => option.value" @input="add_column"></v-select>
                            </div>
                            <ul class="list-group list-group-flush selected-columns-list">
                                <li v-for="key in selected_columns" v-if="columns[key]" class="list-group-item d-flex justify-content-between align-items-center">
                                    <div v-if="editing_heading!=key">
                                        <div class="category">{{ columns[key].group }}</div>
                                        <div class="column">{{ columns[key].name }}<span v-if="custom_headings[key]" class="text-muted"> &rarr; {{ custom_headings[key] }}</span></div>
                                    </div>
                                    <div v-else class="d-flex w-100 flex-column">
                                        <div class="category">{{ columns[key].name }}</div>
                                        <input type="text" v-model="heading_edit_value" class="form-control form-control-sm mb-2" placeholder="Custom column title" @keyup.enter="save_heading(key)">
                                        <div class="btn-group">
                                            <button class="btn btn-xs btn-success me-2" @click="save_heading(key)" title="Apply custom title"><i class="fa fa-check"></i></button>
                                            <button class="btn btn-xs btn-secondary" @click="editing_heading=null" title="Cancel"><i class="fa fa-times"></i></button>
                                        </div>
                                    </div>
                                    <div v-if="editing_heading!=key" class="btn-group" style="margin-left:auto">
                                        <button class="btn btn-xs btn-warning" @click="edit_heading(key)" title="Set a custom column title"><i class="fa fa-edit"></i></button>
                                        <button class="btn btn-xs btn-danger" @click="select_column(key)" title="Remove column"><i class="fa fa-times"></i></button>
                                    </div>
                                </li>
                            </ul>
                            <div v-if="mode=='user'" style="padding:10px; border-top:1px solid #dee2e6">
                                <button class="btn btn-sm btn-primary" @click="save_default" :disabled="saving_default">Save as my default</button>
                                <button class="btn btn-sm btn-outline-secondary" @click="clear_default" v-if="has_saved_default">Clear</button>
                                <div v-if="default_saved_message" class="text-success mt-1" style="font-size:13px">{{ default_saved_message }}</div>
                            </div>
                        </div>
                    </div>
                    </div>

                    <div :class="compact_cards ? 'col-4 col-xl-12' : 'col-12'">
                    <div class="card add-filters-card">
                        <div :class="['card-header d-flex justify-content-between align-items-center', {'compact-header': compact_cards}]">
                            <div class="card-title-text">Filters</div>
                            <button class="btn btn-sm btn-secondary" @click="addFilterPart">
                                <i class="fa fa-plus"></i>
                                <i class="fa fa-filter"></i>
                            </button>
                        </div>
                        <div>
                            <ul class="list-group list-group-flush">
                                <li v-for="(part, index) in filter_query_parts" class="list-group-item d-flex justify-content-between align-items-center" style="background-color:#f7f7f7;">
                                    <div v-if="!part.editing" class="form-check">
                                        <input class="form-check-input" type="checkbox" v-model="part.enabled" :id="'filter_' + part.field + '_' + part.operator + '_' + part.value" @change="saveFilterPart(index)">
                                        <label class="form-check-label" :for="'filter_' + part.field + '_' + part.operator + '_' + part.value" style="font-size:15px">
                                            <div><span class="category">{{ part.category }}</span></div>                                            
                                            <div><span class="column">{{ part.column }}</span> {{ part.operatorSign }} <span v-html="part.formattedValue"></span></div>
                                        </label>
                                    </div>
                                    <div v-else class="d-flex w-100 flex-column">
                                        <v-select v-model="part.field" :options="columnOptions" placeholder="select column" @input="updatePossibleValues(part.field, index)" class="custom-select" :reduce="option => option.value"></v-select>
                                        <select v-model="part.operator" class="form-control form-control-sm" style="width: auto;">
                                            <option value="eq" v-if="!part.allNumerical">contains</option>
                                            <option value="ne" v-if="!part.allNumerical">does not contain</option>
                                            <option value="eq" v-if="part.allNumerical">=</option>
                                            <option value="ne" v-if="part.allNumerical">!=</option>
                                            <option value="gt" v-if="part.allNumerical">></option>
                                            <option value="lt" v-if="part.allNumerical"><</option>
                                            <option value="gte" v-if="part.allNumerical">>=</option>
                                            <option value="lte" v-if="part.allNumerical"><=</option>
                                        </select>
                                        <input type="text" v-model="part.value" class="form-control form-control-sm mb-2" placeholder="enter value" list="possibleValues" style="width:auto;">
                                        <datalist id="possibleValues">
                                            <option v-for="value in possibleValues" :value="value"></option>
                                        </datalist>
                                        <div class="btn-group">
                                            <button class="btn btn-xs btn-success me-2" @click="saveFilterPart(index)" :disabled="!part.field || part.value === null || part.value === undefined">
                                                <i class="fa fa-check"></i>
                                            </button>
                                            <button class="btn btn-xs btn-danger" @click="removeFilterPart(index)">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div v-if="!part.editing" class="btn-group" style="margin-left: auto;">
                                        <button class="btn btn-xs btn-warning" @click="editFilterPart(index)" >
                                            <i class="fa fa-edit"></i>
                                        </button>                                        
                                        <button class="btn btn-xs btn-danger" @click="removeFilterPart(index)">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                    </div>

                    <div :class="compact_cards ? 'col-4 col-xl-12' : 'col-12'">
                    <div class="card">
                        <div :class="['card-header d-flex justify-content-between align-items-center', {'compact-header': compact_cards}]">
                            <div class="card-title-text"><span v-if="compact_cards" class="d-xl-none">Show</span><span :class="{'d-none d-xl-inline': compact_cards}">Show systems with</span></div>
                            <button class="btn btn-sm btn-secondary" @click="show_system_types = !show_system_types">
                                <i :class="show_system_types ? 'fas fa-minus' : 'fas fa-plus'"></i>
                            </button>
                        </div>
                        <ul class="list-group list-group-flush" v-show="show_system_types">
                      <li class="list-group-item">
                        <div style="color:#666; float:right"> (<span v-html="num_mid"></span>)</div>
                        <input class="form-check-input me-1" type="checkbox" value="" id="show_mid_id" v-model="show_mid" @change="filter_systems">
                        <label class="form-check-label stretched-link" for="show_mid_id">Full MID metering</label>
                      </li>
                      <li class="list-group-item">
                        <div style="color:#666; float:right"> (<span v-html="num_other"></span>)</div>
                        <input class="form-check-input me-1" type="checkbox" value="" id="show_other_id" v-model="show_other" @change="filter_systems">
                        <label class="form-check-label stretched-link" for="show_other_id">Other metering</label>
                      </li>
                      <li class="list-group-item">
                        <div style="color:#666; float:right"> (<span v-html="num_hpint"></span>)</div>
                        <input class="form-check-input me-1" type="checkbox" value="" id="show_hpint_id" v-model="show_hpint" @change="filter_systems">
                        <label class="form-check-label stretched-link" for="show_hpint_id">Heatpump integration</label>
                      </li>
                      <li class="list-group-item">
                        <div style="color:#666; float:right"> (<span v-html="num_flagged"></span>)</div>
                        <input class="form-check-input me-1" type="checkbox" value="" id="show_flagged_id" v-model="show_errors" @change="filter_systems">
                        <label class="form-check-label stretched-link" for="show_flagged_id">Metering errors </label>
                      </li>
                        </ul>
                    </div>
                    </div>
                    </div>

                </div>
            </div>
            <div class="col-12 col-sm-12 col-md-12 col-lg-12 col-xl-10 mt-3">

                <div class="btn-group" role="group" aria-label="Basic example" v-if="mode=='admin'" style="float:right">
                    <button type="button" class="btn btn-primary" @click="toggle_restricted_list">
                        <i :class="admin_restricted_list?'fa fa-eye':'fa fa-eye-slash'"></i> {{ admin_restricted_list?'Show all systems':'Show restricted' }}
                    </button>
                </div>

                <!-- add button group -->
                <!-- Last 365 days, Last 90 days, Last 30 days, Last 7 days, All -->
                
                <div class="btn-group" role="group" aria-label="Basic example">
                    <button type="button" :class="['btn', stats_time_start === 'last365' ? 'btn-primary' : 'btn-outline-primary']" @click="stats_time_start='last365'; stats_time_start_change()">Last 365 days</button>
                    <button type="button" :class="['btn', stats_time_start === 'last90' ? 'btn-primary' : 'btn-outline-primary']" @click="stats_time_start='last90'; stats_time_start_change()">90 days</button>
                    <button type="button" :class="['btn', stats_time_start === 'last30' ? 'btn-primary' : 'btn-outline-primary']" @click="stats_time_start='last30'; stats_time_start_change()">30 days</button>
                    <button type="button" :class="['btn', stats_time_start === 'last7' ? 'btn-primary' : 'btn-outline-primary']" @click="stats_time_start='last7'; stats_time_start_change()">7 days</button>
                    <button type="button" :class="['btn', stats_time_start === 'all' ? 'btn-primary' : 'btn-outline-primary']" @click="stats_time_start='all'; stats_time_start_change()">All</button>
                </div>
                                
                <div class="input-group mt-3" v-if="selected_template=='costs'">
                    <span class="input-group-text">Tariff</span>
                    <select class="form-select" style="max-width:230px" v-model="tariff_mode" @change="tariff_mode_changed">
                        <option value="flat">Price cap</option>
                        <option value="ovohp">OVO Heat Pump Plus</option>
                        <option value="agile">Octopus Agile</option>
                        <option value="cosy">Octopus Cosy</option>
                        <option value="go">Octopus GO</option>
                        <option value="eon_next_pumped_v2">E.ON Next Pumped v2</option>
                        <!--<option value="user">User entered</option>-->
                    </select>
                </div>

                <div class="card mt-3" v-show="chart_enable">
                    <h5 class="card-header">Data explorer</h5>
                    <div class="card-body">

                        <!-- row with x and y axis selection -->
                        <div class="row">

                            <!-- X-axis grouped by group -->
                            <div class="col-lg-3">
                                <div class="input-group mb-3">
                                    <span class="input-group-text">X-axis</span>
                                    <select class="form-control" v-model="selected_xaxis" @change="draw_scatter">
                                        <optgroup v-for="(group, group_name) in column_groups" :label="group_name">
                                            <option v-for="row in group" :value="row.key" v-if="row.name">{{ row.name }}</option>
                                        </optgroup>
                                    </select>
                                </div>
                            </div>

                            <!-- Y-axis grouped by group -->
                            <div class="col-lg-3">
                                <div class="input-group mb-3">
                                    <span class="input-group-text">Y-axis</span>
                                    <select class="form-control" v-model="selected_yaxis" @change="draw_scatter">
                                        <optgroup v-for="(group, group_name) in column_groups" :label="group_name">
                                            <option v-for="row in group" :value="row.key" v-if="row.name">{{ row.name }}</option>
                                        </optgroup>
                                    </select>
                                </div>
                            </div>

                            <!-- Colour map -->
                            <div class="col-lg-3">
                                <div class="input-group mb-3">
                                    <span class="input-group-text">Colour map</span>
                                    <select class="form-control" v-model="selected_color" @change="draw_scatter">
                                        <optgroup v-for="(group, group_name) in column_groups" :label="group_name">
                                            <option v-for="row in group" :value="row.key" v-if="row.name">{{ row.name }}</option>
                                        </optgroup>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Select between no linear regression, OLS and Orthogonal -->
                            <div class="col-lg-3">
                                <div class="input-group mb-3">
                                    <span class="input-group-text">Best fit</span>
                                    <select class="form-control" v-model="line_best_fit_type" @change="draw_scatter">
                                        <option value="none">None</option>
                                        <option value="ols">Ordinary Least Squares (OLS)</option>
                                        <option value="tls">Orthogonal Regression (TLS)</option>
                                    </select>
                                </div>
                            </div>

                        </div>
                        <p v-if="line_best_fit_type!='none'">{{ chart_info }}</p>
                        <div id="chart_wrap" style="position:relative; height:400px"><canvas id="chart"></canvas></div>
                    </div>
                </div>

                <div v-if="loading" class="text-center p-4">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2">Loading systems...</p>
                </div>

                <table v-else id="custom" class="table table-striped table-sm mt-3">
                    <tr>
                        <th v-if="showContent" style="width:40px"></th>
                        <th v-if="mode!='public' && !(mode=='user' && !showContent)" @click="sort('id', 'asc')" style="cursor:pointer">ID</th>
                        <th v-if="mode=='admin' || mode=='user'" @click="sort('name', 'asc')" style="cursor:pointer">User
                            <i :class="currentSortDir == 'asc' ? 'fa fa-arrow-up' : 'fa fa-arrow-down'" v-if="currentSortColumn=='name'"></i>
                        </th>
                        <th v-for="column in selected_columns" @click="sort(column, 'desc')" style="cursor:pointer" :title="columns[column].helper"><span v-html="columns[column].heading"></span>
                            <i :class="currentSortDir == 'asc' ? 'fa fa-arrow-up' : 'fa fa-arrow-down'" v-if="currentSortColumn==column"></i>
                        </th>
                        <th v-if="mode!='public' && public_mode_enabled && !showContent" @click="sort('published', 'desc')" style="cursor:pointer"><i class="fas fa-globe" title="Status"></i>
                            <i :class="currentSortDir == 'asc' ? 'fa fa-arrow-up' : 'fa fa-arrow-down'" v-if="currentSortColumn=='published'"></i>
                        </th>
                        <th v-if="mode!='public' && public_mode_enabled && showContent" @click="sort('share', 'desc')" style="cursor:pointer">Share
                            <i :class="currentSortDir == 'asc' ? 'fa fa-arrow-up' : 'fa fa-arrow-down'" v-if="currentSortColumn=='share'"></i>
                        </th>
                        <th v-if="mode!='public' && public_mode_enabled && showContent" @click="sort('published', 'desc')" style="cursor:pointer">Published
                            <i :class="currentSortDir == 'asc' ? 'fa fa-arrow-up' : 'fa fa-arrow-down'" v-if="currentSortColumn=='published'"></i>
                        </th>
                        <th v-if="mode=='public'" :style="(showContent)?'width:80px':'width:20px'">View</th>
                        <th v-if="mode!='public'" :style="(showContent)?'width:120px':'width:20px'"></th>

                    </tr>
                    <tr v-for="(system,index) in fSystems" :class="{ 'align-middle': !showContent }">
                        <td v-if="showContent">{{ index + 1 }}</td>
                        <td v-if="mode!='public' && !(mode=='user' && !showContent)">{{ system.id }}</td>
                        <td v-if="mode=='admin' || mode=='user'"><span style="color:#888">{{ system.username }}</span></td>
                        <td v-for="column in selected_columns" v-html="column_format(system,column)" v-bind:class="sinceClass(system,column)" style=""></td>
                        <td v-if="mode!='public' && public_mode_enabled && !showContent">
                            <i v-if="system.share && system.published" class="fas fa-globe text-success" style="font-size:1.2em" title="Public"></i>
                            <i v-if="!system.share" class="fas fa-lock text-danger" style="font-size:1.2em" title="Private"></i>
                            <i v-if="system.share && !system.published && !system.data_flag" class="fas fa-hourglass-half text-warning" style="font-size:1.2em" title="Waiting for review"></i>
                            <i v-if="system.share && !system.published && system.data_flag" class="fas fa-eye-slash text-secondary" style="font-size:1.2em" title="Not published"></i>
                        </td>
                        <td v-if="mode!='public' && public_mode_enabled && showContent">
                            <span v-if="system.share" class="badge bg-success">Shared</span>
                            <span v-if="!system.share" class="badge bg-danger">Private</span>
                        </td>
                        <td v-if="mode!='public' && public_mode_enabled && showContent">
                            <span v-if="system.published" class="badge bg-success">Published</span>
                            <span v-if="system.share && !system.published && !system.data_flag" class="badge bg-warning">Waiting for review</span>
                            <span v-if="system.share && !system.published && system.data_flag" class="badge bg-secondary">Not published</span>
                        </td>
                        <td style="white-space:nowrap">
                            <!--View button-->
                            <a :href="'<?php echo $path;?>system/view?id='+system.id" v-if="mode=='public'">
                                <button class="btn btn-primary btn-sm" title="Summary"><i class="fa fa-list-alt" style="color: #ffffff;"></i></button>
                            </a>

                            <!--Dashboard-->
                            <a :href="'<?php echo $path;?>dashboard?id='+system.id+((!system.share || !system.published) && system.readkey ? '&readkey='+system.readkey : '')" target="_blank" v-if="showContent || mode!='public'">
                                <button class="btn btn-secondary btn-sm" title="Dashboard"><i class="fa fa-chart-bar" style="color: #ffffff;"></i></button>
                            </a>

                            <!--Edit button-->
                            <a :href="'<?php echo $path;?>system/edit?id='+system.id" v-if="mode!='public'">
                                <button class="btn btn-warning btn-sm" title="Edit"><i class="fa fa-edit" style="color: #ffffff;"></i></button>
                            </a>

                            <!--Delete button-->
                            <button v-if="mode!='public' && showContent" class="btn btn-danger btn-sm" @click="remove(system.id)" title="Delete"><i class="fa fa-trash" style="color: #ffffff;"></i></button>


                        </td>
                    </tr>
                </table>
                
                <div class="card" v-if="!loading">
                  <h5 class="card-header">Totals</h5>
                  <div class="card-body">
                    <p class="card-text">Number of systems in selection: <b>{{ totals.listed_system_count }}</b></p>
                    <p class="card-text">Average of individual system {{ stats_time_start === 'last365' ? 'SPF' : 'COP' }} values: <b>{{ totals.average_cop | toFixed(2) }}</b></p>
                    <p class="card-text">Average {{ stats_time_start === 'last365' ? 'SPF' : 'COP' }} based on total sum of heat and electric values: <b>{{ totals.average_cop_kwh | toFixed(2) }}</p>
                    <!-- csv export button copy table data to clipboard -->
                    <button class="btn btn-primary" @click="export_csv">Copy table data to clipboard</button>
                    <!-- csv download of all meta and stats fields -->
                    <button class="btn btn-primary" @click="download_all_csv">Download all fields</button>
                  </div>
                </div>                
            </div>
        </div>

    </div>
    
    <!-- Photo Lightbox - Using shared template -->
    <?php include "Modules/system/photo_lightbox_template.html"; ?>
</div>

<script>
    // public, admin, user
    var mode = "<?php echo $mode; ?>";

    // column_format() output is rendered with v-html: escape user editable fields
    function escape_html(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function(m) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
        });
    }

    // Wrap html in a link if url is http(s), otherwise return the html unlinked
    function safe_link(url, html, css_class) {
        if (!/^https?:\/\//i.test(url == null ? '' : url)) return html;
        return "<a" + (css_class ? " class='" + css_class + "'" : "") + " href='" + escape_html(url) + "'>" + html + "</a>";
    }

    var default_settings = {
        mode: 'topofthescops',
        period: 'last365',
        minDays: 330,
        add: '',
        rm: '',
        filter: '',
        tariff: 'flat',
        mid: 1,
        other: 0,
        hpint: 0,
        errors: 0,
        chart: 0,
        selected_xaxis: 'weighted_flowT_minus_outsideT',
        selected_yaxis: 'combined_cop',
        selected_color: 'weighted_prc_carnot',
    };

    if (mode != 'public') {
        default_settings.mid = 1;
        default_settings.other = 1;
        default_settings.hpint = 1;
        default_settings.errors = 1;
        default_settings.minDays = 0;
    }

    var page_settings = JSON.parse(JSON.stringify(default_settings));

    // Apply these again
    var selected_template = default_settings.mode;
    var stats_time_start = default_settings.period;
    var minDays = default_settings.minDays;
    var filterKey = default_settings.filter;
    // not yet added
    var currentSortColumn = 'combined_cop';
    var currentSortDir = 'desc';
    
    if (mode == 'admin') {
        currentSortColumn = 'id';
    }

    var periods_available = ['last365','last90','last30','last7','all','custom'];

    var default_minDays = {
        'last365': 330,
        'last90': 72,
        'last30': 24,
        'last7': 5,
        'all': 0,
        'custom':330
    };

    // Get URL parameters
    var urlParams = new URLSearchParams(window.location.search);
    for (var key in default_settings) {
        if (urlParams.has(key)) {
            page_settings[key] = urlParams.get(key);
            // Trim string values to handle Safari's trailing space issue
            if (key === 'filter' && typeof page_settings[key] === 'string') {
                page_settings[key] = page_settings[key].trim();
            }
        }
    }

    // Map these across to the main variables
    var added_columns = [];
    if (page_settings.add) added_columns = page_settings.add.split(',');
    var removed_columns = [];
    if (page_settings.rm) removed_columns = page_settings.rm.split(',');
    var filterKey = page_settings.filter;

    // Validate and apply period
    if (periods_available.includes(page_settings.period)) {
        stats_time_start = page_settings.period;
        minDays = default_minDays[page_settings.period];
    }

    minDays = parseInt(page_settings.minDays);
    if (minDays < 0) minDays = 0;

    // validate mid, other, hpint, errors boolean
    var metering = ['mid','other','hpint','errors'];
    for (var i in metering) {
        if (page_settings[metering[i]] == '1') page_settings[metering[i]] = 1;
        else page_settings[metering[i]] = 0;
    }

    
    if (page_settings.mode =='costs') {
        selected_template = 'costs';
        currentSortColumn = 'combined_heat_unit_cost';
        currentSortDir = 'asc';
    }
    else if (page_settings.mode =='heatpumpfabric') {
        selected_template = 'heatpumpfabric';
        currentSortColumn = 'combined_elec_kwh_per_m2';
        currentSortDir = 'asc';
    }

    var tariff_mode = 'flat';
    var options = ['flat','agile','cosy','go','ovohp','eon_next_pumped_v2'];
    if (options.includes(page_settings.tariff)) {
        tariff_mode = page_settings.tariff;
    }

    var show_errors = false;
    if (page_settings.errors == 1) show_errors = true;

    var show_mid = false;
    if (page_settings.mid == 1) show_mid = true;

    var show_other = false;
    if (page_settings.other == 1) show_other = true;

    var show_hpint = false;
    if (page_settings.hpint == 1) show_hpint = true;

    var show_chart = false;
    if (page_settings.chart == 1) show_chart = true;
    
    var columns = <?php echo json_encode($columns); ?>;
    var stats_columns = <?php echo json_encode($stats_columns); ?>;
    var systems = <?php echo json_encode($systems); ?>;

    // Per-user saved column configuration (user mode only)
    var user_list_config = <?php echo json_encode(isset($user_config) ? $user_config : false); ?>;

    columns['hp_type'].name = "Source";
    columns['hp_manufacturer'].name = "Manufacturer";
    columns['hp_model'].name = "Model";
    columns['hp_output'].name = "Rating";
    // columns['heatgeek'].name = "Training";
    
    // custom columns
    columns['training'] = { name: "Combined", heading: "Training", group: "Training", helper: "Training" };
    columns['learnmore'] = { name: "Combined", heading: "", group: "Learn more" };
    columns['photos'] = { name: "Photos", heading: "", group: "Learn more" };
    columns['metering_boundary_code'] = { name: "Boundary", heading: "Hx", group: "Metering" };
    columns['data_flag'].heading = "";

    columns['hp_make_model'] = {
        name: "Make & Model",
        heading: "Make & Model",
        group: "Heat pump",
        helper: "Heat pump make and model"
    };

    // Calculate oversizing factor
    columns['oversizing_factor'] = {
        name: 'Oversizing Factor',
        heading: 'Oversizing',
        group: 'Heat pump',
        helper: 'Tested max output (or datasheet max output) over the measured heat demand at design'
    };

    columns['heatpump_max_age'] = { name: "Live Data", heading: "Live", group: "Data Status", helper: "Data freshness status" };
    
    // remove stats_columns id & timestmap
    delete stats_columns.id;
    delete stats_columns.timestamp;

    stats_columns['selected_unit_rate'] = {
        name: "Elec p/kWh",
        heading: "Elec<br>p/kWh",
        group: "Unit rates",
        helper: "Selected electricity unit rate",
        unit: "p/kWh",
        dp: 1
    };

    // post process columns
    var categories = ['combined','running','space','water'];
    var category_names = {
        'combined': 'Combined',
        'running': 'When Running',
        'space': 'Space heating',
        'water': 'Water heating'
    }
    for (var z in categories) {
        let category = categories[z];
        
        stats_columns[category+'_elec_kwh_per_m2'] = {
            name: "Electric kWh/m²",
            heading: "Elec kWh/m²",
            group: "Stats: "+category_names[category],
            helper: "Electricity consumption per m²",
            unit: "kWh/m²",
            dp: 1
        };
        
        stats_columns[category+'_heat_kwh_per_m2'] = {
            name: "Heat kWh/m²",
            heading: "Heat kWh/m²",
            group: "Stats: "+category_names[category],
            helper: "Electricity consumption per m²",
            unit: "kWh/m²",
            dp: 1
        };
        
        stats_columns[category+'_cost'] = {
            name: "Cost",
            heading: "Cost",
            group: "Stats: "+category_names[category],
            helper: "Electricity cost",
            unit: "",
            prepend: "£",
            dp: 0
        };
        
        stats_columns[category+'_heat_unit_cost'] = {
            name: "Heat p/kWh",
            heading: "Heat<br>p/kWh",
            group: "Stats: "+category_names[category],
            helper: "Heat unit cost",
            unit: "p/kWh",
            dp: 2
        };
    }

    // Measured design parameters (scripts/measurements/system_measurements.php).
    // Kept with the stats columns so they format, export and filter the same way.
    var measurement_columns = <?php echo json_encode(isset($measurement_columns) ? $measurement_columns : array(), JSON_UNESCAPED_UNICODE); ?>;
    for (var key in measurement_columns) {
        stats_columns[key] = measurement_columns[key];
    }

    // add stats_columns to columns
    for (var key in stats_columns) {
        columns[key] = stats_columns[key];
    }

    // Calculate % demand hot water
    columns['prc_demand_hot_water'] = {
        name: '% Demand Hot Water',
        heading: '%DHW',
        group: 'Stats: Water heating',
        helper: 'Percentage of demand for hot water'
    };
    
    columns['combined_cop'].heading = 'SPF';
    columns['space_cop'].heading = 'CH';

    for (var key in columns) {
        if (columns[key].heading === undefined) {
            columns[key].heading = columns[key].name;
        }
    }

    // convert to column groups
    var column_groups = {};

    for (var key in columns) {
        var column = columns[key];
        if (column_groups[column.group] == undefined) column_groups[column.group] = [];
        column_groups[column.group].push({key: key, name: column.name, helper: column.helper});
    }

    columns['installer_logo'].heading = "";
    columns['mid_metering'].heading = "MID";
    columns['mcs031_space_spf'].heading = "MCS 031<br>SH SPF";
    columns['mcs031_spf'].heading = "MCS 031<br>SPF";
    columns['mcs031_spf_ratio'].heading = "SPF ÷<br>MCS 031";
    columns['scop_space'].heading = "SCOP<br>SH";
    columns['scop_spf'].heading = "SCOP<br>SPF";
    columns['scop_spf_ratio'].heading = "SPF ÷<br>SCOP";
    columns['projected_spf'].heading = "Projected<br>SPF";
    columns['projected_spf_low'].heading = "Projected<br>SPF low";
    columns['projected_spf_high'].heading = "Projected<br>SPF high";
    columns['projected_spf_within10'].heading = "Projection<br>±10%";
    columns['projected_spf_days'].heading = "Projection<br>days";
    // columns['electricity_tariff_unit_rate_all'].heading = "Elec<br>p/kWh";

    // snapshot of the standard headings, used to restore when a custom title is removed
    var original_headings = {};
    for (var key in columns) {
        original_headings[key] = columns[key].heading;
    }
    
    // Template views
    var template_views = {}
    template_views['topofthescops'] = {}
    template_views['topofthescops']['wide'] = ['location', 'installer_logo', 'installer_name', 'training', 'hp_type', 'hp_make_model', 'hp_output', 'data_flag', 'combined_cop', 'space_cop', 'water_cop', 'metering_boundary_code' , 'mid_metering', 'learnmore', 'photos'];
    template_views['topofthescops']['narrow'] = ['installer_logo', 'training', 'hp_make_model', 'hp_output', 'combined_cop', 'learnmore', 'photos'];

    template_views['heatpumpfabric'] = {}
    template_views['heatpumpfabric']['wide'] = ['installer_logo', 'location', 'property', 'insulation', 'age', 'floor_area', 'hp_type', 'hp_model', 'hp_output', 'combined_cop', 'combined_elec_kwh_per_m2', 'combined_heat_kwh_per_m2'];
    template_views['heatpumpfabric']['narrow'] = ['installer_logo', 'hp_make_model', 'hp_output', 'combined_elec_kwh_per_m2'];

    template_views['costs'] = {}
    template_views['costs']['wide'] = ['installer_logo', 'training', 'location' , 'hp_type', 'hp_make_model', 'hp_output', 'electricity_tariff', 'selected_unit_rate', 'combined_cop', 'combined_heat_unit_cost', 'combined_cost', 'learnmore', 'photos'];
    template_views['costs']['narrow'] = ['installer_logo', 'training', 'hp_make_model', 'hp_output', 'combined_heat_unit_cost', 'learnmore', 'photos'];

    // Filter out installer columns for user mode
    if (mode == 'user') {
        for (var template in template_views) {
            for (var view in template_views[template]) {
                // Remove installer_logo and installer_name from all views
                template_views[template][view] = template_views[template][view].filter(function(column) {
                    return column !== 'installer_name';
                });
            }
        }
    }

    // User mode: append live data status column to the wide template views
    // (previously pushed on each resize, done once here so selected_columns can
    //  share the template_views array reference like the other modes)
    if (mode == 'user') {
        for (var template in template_views) {
            if (!template_views[template]['wide'].includes('heatpump_max_age')) {
                template_views[template]['wide'].push('heatpump_max_age');
            }
        }
    }

    // Apply per-user saved column configuration (user mode only)
    var custom_headings = {};
    var has_saved_default = false;
    if (mode == 'user' && user_list_config) {
        if (user_list_config.columns && user_list_config.columns.length > 0) {
            has_saved_default = true;
            var user_template = user_list_config.template;
            if (template_views[user_template] == undefined) user_template = 'topofthescops';

            // The saved columns become the wide view of the saved template
            template_views[user_template]['wide'] = user_list_config.columns.filter(function(key) {
                return columns[key] != undefined;
            });

            // Open on the saved template unless overridden by URL
            if (!urlParams.has('mode')) {
                selected_template = user_template;
                if (user_template == 'costs') {
                    currentSortColumn = 'combined_heat_unit_cost';
                    currentSortDir = 'asc';
                } else if (user_template == 'heatpumpfabric') {
                    currentSortColumn = 'combined_elec_kwh_per_m2';
                    currentSortDir = 'asc';
                }
            }
        }
        if (user_list_config.headings) {
            for (var key in user_list_config.headings) {
                if (columns[key] != undefined) custom_headings[key] = user_list_config.headings[key];
            }
        }
    }

    // add to template views
    for (var key in template_views) {
        for (var view in template_views[key]) {
            for (var i in added_columns) {
                if (template_views[key][view].includes(added_columns[i])) continue;
                if (added_columns[i] == 'id') {
                    template_views[key][view].unshift('id');
                } else {
                    template_views[key][view].push(added_columns[i]);
                }
            }
            for (var i in removed_columns) {
                var index = template_views[key][view].indexOf(removed_columns[i]);
                if (index > -1) {
                    template_views[key][view].splice(index, 1);
                }
            }
        }
    }

    // Available months
    // Aug 2023, Jul 2023, Jun 2023 etc for 12 months
    var months = [];
    var d = new Date();
    for (var i = 0; i < 12; i++) {
        months.push(d.toLocaleString('default', { month: 'short' }) + ' ' + d.getFullYear());
        d.setMonth(d.getMonth() - 1);
    }

    for (var z in systems) {
        let system = systems[z];

        // Filled in when the measurements load (oversizing_factor)
        systems[z]['oversizing_factor'] = null;

        // Add computed hp_make_model field for sorting
        systems[z]['hp_make_model'] = (system['hp_manufacturer'] || '') + ' ' + (system['hp_model'] || '');
        
        // Add computed training field for sorting (count of training badges)
        let training_count = 0;
        if (system['heatgeek'] == 1) training_count++;
        if (system['ultimaterenewables'] == 1) training_count++;
        if (system['heatingacademy'] == 1) training_count++;
        if (system['guild'] == 1) training_count++;
        systems[z]['training'] = training_count;
    }

    // if not 365 days column heading is COP
    if (stats_time_start != 'last365') {
        columns['combined_cop'].name = 'COP';
        columns['combined_cop'].heading = 'COP';
    }


    // maps deprecated filter fields/values from old shared URLs onto their current equivalents
    function remapDeprecatedFilterField(field, value) {
        if (field === 'boundary') {
            return { field: 'metering_boundary_code', value: String(value).replace(/^H/i, '') };
        }
        return { field: field, value: value };
    }

    var app = new Vue({
        el: '#app',
        mixins: [PhotoLightboxMixin],
        data: {
            systems: systems,
            fSystems: [],
            loading: true,
            mode: "<?php echo $mode; ?>",
            chart_enable: show_chart,
            columns: columns,
            column_groups: column_groups,
            selected_columns: [],
            currentSortColumn: currentSortColumn,
            currentSortDir: currentSortDir,
            // stats time selection
            stats_time_start: stats_time_start,
            stats_time_end: "only",
            stats_time_range: false,
            available_months_start: months,
            available_months_end: months,
            filterKey: filterKey,
            filter_query_parts: [],
            possibleValues: [],
            columnOptions: [],
            minDays: minDays,
            showContent: true,
            show_system_types: false,
            show_field_selector: false,
            column_to_add: null,
            custom_headings: custom_headings,
            editing_heading: null,
            heading_edit_value: '',
            has_saved_default: has_saved_default,
            saving_default: false,
            default_saved_message: '',
            public_mode_enabled: public_mode_enabled,
            selected_template: selected_template,

            show_mid: show_mid,
            show_other: show_other,
            show_hpint: show_hpint,
            show_errors: show_errors,

            num_flagged: 0,
            num_mid: 0,
            num_other: 0,
            num_hpint: 0,
            num_class2_heat: 0,
            num_class1_elec: 0,
            num_other_metering: 0,
            tariff_mode: tariff_mode,
            selected_xaxis: page_settings.selected_xaxis,
            selected_yaxis: page_settings.selected_yaxis,
            selected_color: page_settings.selected_color,
            chart_info: '',
            admin_restricted_list: true,
            line_best_fit_type: 'ols',
            
            // Photo lightbox
            lightboxOpen: false,
            currentPhotoIndex: 0,
            system_photos: [],
            loadingPhotos: false
        },
        methods: {
            tariff_mode_changed: function() {
                this.tariff_calc();
                // sort by heat unit cost
                app.currentSortDir = 'asc';
                app.currentSortColumn = 'combined_heat_unit_cost';
                app.sort_only('combined_heat_unit_cost');

                app.url_update();
            },
 
            tariff_calc: function() {

                for (var i = 0; i < app.systems.length; i++) {
                    if (this.tariff_mode == 'flat') {
                        app.systems[i].selected_unit_rate = 26.11;
                        // remove electricity_tariff from selected columns
                        if (app.selected_template == 'costs') {
                            if (app.selected_columns.includes('electricity_tariff')) {
                                app.selected_columns.splice(app.selected_columns.indexOf('electricity_tariff'), 1);
                            }
                        }
                    } else if (this.tariff_mode == 'agile') {
                        app.systems[i].selected_unit_rate = app.systems[i].unit_rate_agile;
                        // remove electricity_tariff from selected columns
                        if (app.selected_template == 'costs') {
                            if (app.selected_columns.includes('electricity_tariff')) {
                                app.selected_columns.splice(app.selected_columns.indexOf('electricity_tariff'), 1);
                            }
                        }
                    } else if (this.tariff_mode == 'cosy') {
                        app.systems[i].selected_unit_rate = app.systems[i].unit_rate_cosy;
                        // remove electricity_tariff from selected columns
                        if (app.selected_template == 'costs') {
                            if (app.selected_columns.includes('electricity_tariff')) {
                                app.selected_columns.splice(app.selected_columns.indexOf('electricity_tariff'), 1);
                            }
                        }
                    } else if (this.tariff_mode == 'go') {
                        app.systems[i].selected_unit_rate = app.systems[i].unit_rate_go;
                        // remove electricity_tariff from selected columns
                        if (app.selected_template == 'costs') {
                            if (app.selected_columns.includes('electricity_tariff')) {
                                app.selected_columns.splice(app.selected_columns.indexOf('electricity_tariff'), 1);
                            }
                        }
                    } else if (this.tariff_mode == 'ovohp') {
                        app.systems[i].selected_unit_rate = 15.0;
                        // remove electricity_tariff from selected columns
                        if (app.selected_template == 'costs') {
                            if (app.selected_columns.includes('electricity_tariff')) {
                                app.selected_columns.splice(app.selected_columns.indexOf('electricity_tariff'), 1);
                            }
                        }
                    } else if (this.tariff_mode == 'eon_next_pumped_v2') {
                        app.systems[i].selected_unit_rate = app.systems[i].unit_rate_eon_next_pumped_v2;
                        // remove electricity_tariff from selected columns
                        if (app.selected_template == 'costs') {
                            if (app.selected_columns.includes('electricity_tariff')) {
                                app.selected_columns.splice(app.selected_columns.indexOf('electricity_tariff'), 1);
                            }
                        }
                    }
                    /*
                    } else if (this.tariff_mode == 'user') {
                        app.systems[i].selected_unit_rate = app.systems[i].electricity_tariff_unit_rate_all;
                        // add electricity_tariff to selected columns if not already there
                        if (app.selected_template == 'costs') {
                            if (!app.selected_columns.includes('electricity_tariff')) {
                                // add after hp_model
                                app.selected_columns.splice(app.selected_columns.indexOf('hp_model')+1, 0, 'electricity_tariff');
                            }
                        }
                    }*/

                    // recalculate costs
                    // for each category
                    let categories = ['combined','running','space','water'];
                    for (var z in categories) {
                        let category = categories[z];

                        // cost
                        if (app.systems[i].selected_unit_rate==0 || app.systems[i].selected_unit_rate==null) {
                            app.systems[i].selected_unit_rate = null;
                        }
                        let cost = app.systems[i][category+"_elec_kwh"] * app.systems[i].selected_unit_rate * 0.01;
                        cost = cost.toFixed(columns[category+'_cost']['dp'])*1;
                        if (cost === 0) cost = null;
                        app.systems[i][category+"_cost"] = cost;

                        // unitcost
                        if (app.systems[i][category+"_cop"]>0) {
                            let unitcost = app.systems[i].selected_unit_rate / app.systems[i][category+"_cop"];
                            unitcost = unitcost.toFixed(columns[category+'_heat_unit_cost']['dp'])*1;
                            if (unitcost === 0) unitcost = null;
                            app.systems[i][category+"_heat_unit_cost"] = unitcost;
                        } else {
                            app.systems[i][category+"_heat_unit_cost"] = null;
                        }
                    }
                }
            },
            template_view: function(template) {
                this.selected_template = template;
                if (template == 'topofthescops') {
                    app.currentSortDir = 'desc'
                    app.sort_only('combined_cop');
                    app.columns['combined_cop'].dp = 1;
                } else if (template == 'heatpumpfabric') {
                    // app.stats_time_start = "last365";
                    app.currentSortDir = 'asc';
                    app.currentSortColumn = 'combined_elec_kwh_per_m2';
                    app.stats_time_start_change();

                } else if (template == 'costs') {
                    // app.stats_time_start = "last365";
                    app.currentSortDir = 'asc'
                    app.currentSortColumn = 'combined_heat_unit_cost';
                    app.columns['combined_cop'].dp = 2;
                    app.stats_time_start_change();
                }

                app.url_update();

                resize();
            },
            create: function() {
                window.location = path+"system/new";
            },
            view: function(index) {
                // window.location = this.systems[index].url;
                let systemid = this.systems[index].id;
                window.location = path+"system/view?id=" + systemid;
            },
            remove: function(systemid) {

                // find system
                var index = this.systems.findIndex(x => x.id === systemid);

                if (confirm("Are you sure you want to delete system: " + systemid + " "+ this.systems[index].location + "?")) {
                    // axios delete
                    axios.get(path+'system/delete?id=' + systemid)
                        .then(response => {
                            if (response.data.success) {
                                this.systems.splice(index, 1);
                                this.filter_systems(); // Refresh the filtered systems list
                            } else {
                                alert("Error deleting system: " + response.data.message);
                            }
                        })
                        .catch(error => {
                            alert("Error deleting system: " + error);
                        });
                }
            },
            select_column: function(column) {
                console.log('select column: ' + column);

                if (this.selected_columns.includes(column)) {
                    this.selected_columns.splice(this.selected_columns.indexOf(column), 1);

                    // remove from added_columns if present
                    // else add to removed_columns
                    if (added_columns.includes(column)) {
                        added_columns.splice(added_columns.indexOf(column), 1);
                    } else {
                        removed_columns.push(column);
                    }

                } else {
                    // ADD column (add to start if id)
                    if (column == 'id') {
                        this.selected_columns.unshift(column);
                    } else {
                        this.selected_columns.push(column);
                    }

                    // remove from removed_columns if present
                    // else add to added_columns
                    if (removed_columns.includes(column)) {
                        removed_columns.splice(removed_columns.indexOf(column), 1);
                    } else {
                        added_columns.push(column);
                    }
                }

                app.url_update();
            },
            add_column: function(key) {
                if (!key) return;
                if (!this.selected_columns.includes(key)) {
                    this.select_column(key);
                }
                // clear the dropdown ready for the next selection
                var self = this;
                this.$nextTick(function() { self.column_to_add = null; });
            },
            edit_heading: function(key) {
                this.editing_heading = key;
                this.heading_edit_value = this.custom_headings[key] || '';
            },
            save_heading: function(key) {
                var value = this.heading_edit_value.trim();
                if (value == '') {
                    // remove the custom title, restore the standard heading
                    this.$delete(this.custom_headings, key);
                    this.columns[key].heading = original_headings[key];
                    if (key == 'combined_cop') {
                        var spf = (this.stats_time_start=='last365' || this.stats_time_start=='custom');
                        this.columns[key].heading = spf ? 'SPF' : 'COP';
                    }
                } else {
                    this.$set(this.custom_headings, key, value);
                    this.columns[key].heading = escape_html(value);
                }
                this.editing_heading = null;
            },
            // custom titles override the standard headings, re-applied after
            // anything that resets headings (period change, resize)
            apply_custom_headings: function() {
                for (var key in this.custom_headings) {
                    if (this.columns[key] != undefined) {
                        this.columns[key].heading = escape_html(this.custom_headings[key]);
                    }
                }
            },
            save_default: function() {
                var self = this;
                this.saving_default = true;
                axios.post(path+'system/listconfig/save', {
                    template: this.selected_template,
                    columns: template_views[this.selected_template]['wide'],
                    headings: this.custom_headings
                }).then(function(response) {
                    self.saving_default = false;
                    if (response.data.success) {
                        self.has_saved_default = true;
                        self.default_saved_message = 'Saved as your default view';
                        // the saved columns are now the default, clear the add/rm url overrides
                        added_columns = [];
                        removed_columns = [];
                        self.url_update();
                        setTimeout(function() { self.default_saved_message = ''; }, 3000);
                    } else {
                        alert('Error saving default: ' + response.data.message);
                    }
                }).catch(function(error) {
                    self.saving_default = false;
                    alert('Error saving default: ' + error);
                });
            },
            clear_default: function() {
                if (!confirm('Clear your saved default view and return to the standard columns?')) return;
                axios.get(path+'system/listconfig/delete').then(function(response) {
                    if (response.data.success) {
                        // reload with the standard view
                        var url = new URL(window.location.href);
                        url.searchParams.delete('add');
                        url.searchParams.delete('rm');
                        window.location = url.toString();
                    } else {
                        alert('Error clearing default: ' + response.data.message);
                    }
                }).catch(function(error) {
                    alert('Error clearing default: ' + error);
                });
            },
            sort: function(column, starting_order) {

                if (this.currentSortColumn != column) {
                    this.currentSortDir = starting_order;
                    this.currentSortColumn = column;
                } else {
                    if (this.currentSortDir == 'desc') {
                        this.currentSortDir = 'asc';
                    } else {
                        this.currentSortDir = 'desc';
                    }
                }
                this.sort_only(column);
                this.filter_systems();
            },
            sort_only: function(column) {
                this.systems.sort((a, b) => {
                    let modifier = 1;
                    if (this.currentSortDir == 'desc') modifier = -1;

                    let aValue = a[column];
                    let bValue = b[column];

                    if (aValue === null || aValue === undefined) aValue = this.currentSortDir == 'desc' ? -Infinity : Infinity;
                    if (bValue === null || bValue === undefined) bValue = this.currentSortDir == 'desc' ? -Infinity : Infinity;

                    if (aValue < bValue) return -1 * modifier;
                    if (aValue > bValue) return 1 * modifier;
                    return 0;
                });
            },
            export_csv: function() {
                console.log('export csv');
                // copy table data to clipboard as csv
                

                var csv = [];

                var header = [];
                for (var i = 0; i < this.selected_columns.length; i++) {
                    // filter out logo, training, learnmore
                    if (this.selected_columns[i]=='installer_logo') continue;
                    if (this.selected_columns[i]=='training') continue;
                    if (this.selected_columns[i]=='learnmore') continue;
                    header.push('"'+this.columns[this.selected_columns[i]].name+'"');
                }
                csv.push(header.join(","));

                for (var i = 0; i < this.fSystems.length; i++) {
                    var row = [];
                    for (var j = 0; j < this.selected_columns.length; j++) {
                        // filter out logo, training, learnmore
                        if (this.selected_columns[j]=='installer_logo') continue;
                        if (this.selected_columns[j]=='training') continue;
                        if (this.selected_columns[j]=='learnmore') continue;

                        var column = this.selected_columns[j];

                        var value = this.fSystems[i][column];
                        if (value==null) value = '';

                        // if float 3dp
                        if (stats_columns[column]!=undefined) {
                            if (stats_columns[column]['dp']!=undefined && value != null && value != '') {
                                value = value.toFixed(stats_columns[column]['dp']+1);
                            }
                        }
                        row.push('"'+value+'"');
                    }
                    csv.push(row.join(","));
                }
                var csv_string = csv.join("\n");
                copy_text_to_clipboard(csv_string, 'CSV data copied to clipboard');
            },
            download_all_csv: function() {
                // download all meta & stats fields for the current selection as a csv file

                // internal client-side bookkeeping fields, not meaningful data
                var exclude = ['dynamic_data_flag', 'data_flag_static', 'data_flag_note_static'];

                // union of all field keys across systems, preserving first-seen order
                // (systems without stats for the selected period have fewer keys)
                var fields = [];
                for (var i = 0; i < this.fSystems.length; i++) {
                    for (var key in this.fSystems[i]) {
                        if (exclude.indexOf(key) !== -1) continue;
                        if (fields.indexOf(key) === -1) fields.push(key);
                    }
                }

                // escape quotes and wrap, so notes with commas, quotes or newlines stay intact
                function csv_escape(value) {
                    if (value == null) return '';
                    return '"' + String(value).replace(/"/g, '""') + '"';
                }

                var csv = [];
                csv.push(fields.map(csv_escape).join(","));
                for (var i = 0; i < this.fSystems.length; i++) {
                    var row = [];
                    for (var j = 0; j < fields.length; j++) {
                        row.push(csv_escape(this.fSystems[i][fields[j]]));
                    }
                    csv.push(row.join(","));
                }
                var csv_string = csv.join("\n");

                var period = this.stats_time_start.replace(/[^a-zA-Z0-9]/g, '');
                var filename = 'heatpumpmonitor_all_fields_' + period + '_' + new Date().toISOString().slice(0,10) + '.csv';

                var blob = new Blob([csv_string], {type: 'text/csv;charset=utf-8;'});
                var link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                URL.revokeObjectURL(link.href);
            },
            stats_time_start_change: function () {
                // change available_months_end to only show months after start
                if (this.stats_time_start=='last7' || this.stats_time_start=='last30' || this.stats_time_start=='last90' || this.stats_time_start=='last365' || this.stats_time_start=='all' || this.stats_time_start=='custom') {
                    this.stats_time_end = 'only';
                } else {
                    let start_index = this.available_months_start.indexOf(this.stats_time_start);
                    this.available_months_end = this.available_months_start.slice(0,start_index);

                    if (this.stats_time_end!='only') {
                        this.stats_time_end = this.available_months_end[0];
                    }
                }
                
                if (this.stats_time_start=='last365') {
                    if (this.mode == 'public') this.minDays = default_minDays['last365'];
                    columns['combined_cop'].name = 'SPF';
                    columns['combined_cop'].heading = 'SPF';
                } else if (this.stats_time_start=='last90') {
                    if (this.mode == 'public') this.minDays = default_minDays['last90'];
                    columns['combined_cop'].name = 'COP';
                    columns['combined_cop'].heading = 'COP';
                } else if (this.stats_time_start=='last30') {
                    if (this.mode == 'public') this.minDays = default_minDays['last30'];
                    columns['combined_cop'].name = 'COP';
                    columns['combined_cop'].heading = 'COP';
                } else if (this.stats_time_start=='last7') {
                    if (this.mode == 'public') this.minDays = default_minDays['last7'];
                    columns['combined_cop'].name = 'COP';
                    columns['combined_cop'].heading = 'COP';
                } else if (this.stats_time_start=='custom') {
                    if (this.mode == 'public') this.minDays = default_minDays['custom'];
                    columns['combined_cop'].name = 'SPF';
                    columns['combined_cop'].heading = 'SPF';
                } else {
                    if (this.mode == 'public') this.minDays = default_minDays['all'];
                    columns['combined_cop'].name = 'COP';
                    columns['combined_cop'].heading = 'COP';
                }

                this.apply_custom_headings();
                this.load_system_stats();
                this.url_update();
            },
            stats_time_end_change: function () {
                this.load_system_stats();
            },
            // Measured design parameters. They don't depend on the stats period, so load once.
            // Vue.set so the new keys are reactive, then re-sort and filter as the stats load does.
            load_measurements: function () {
                var params = {};
                if (mode == "user" || mode == "admin") params.mode = mode;
                axios.get(path + 'measurement/list.json', { params: params })
                    .then(response => {
                        var values = response.data;
                        if (!values || typeof values !== 'object') return;
                        for (var i = 0; i < app.systems.length; i++) {
                            var m = values[app.systems[i].id] || {};
                            for (var key in measurement_columns) {
                                Vue.set(app.systems[i], key, m[key] !== undefined ? m[key] : null);
                            }

                            // Oversizing: tested max output, else datasheet max, over the measured heat demand at design
                            var s = app.systems[i], demand = s['m_heat_loss_design'];
                            var max_output = s['hp_max_output_test'] > 0 ? s['hp_max_output_test'] : s['hp_max_output'];
                            s['oversizing_factor'] = demand > 0 && max_output > 0 ? (max_output / demand).toFixed(1) * 1 : null;
                        }
                        app.sort_only(app.currentSortColumn);
                        app.filter_systems();
                    })
                    .catch(error => {
                        console.log("Error loading measurements: " + error);
                    });
            },
            load_system_stats: function () {

                // Start
                let start = this.stats_time_start;
                if (start!='last7' && start!='last30' && start!='last90' && start!='last365' && start!='all' && start!='custom') {
                    // Convert e.g Mar 2023 to 2023-03-01
                    let months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sept','Oct','Nov','Dec'];
                    let month = start.split(' ')[0];
                    let year = start.split(' ')[1];
                    start = year + '-' + (months.indexOf(month)+1) + '-01';
                }

                // End
                let end = this.stats_time_end;
                if (end!='only') {
                    // Convert e.g Mar 2023 to 2023-03-01
                    let months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sept','Oct','Nov','Dec'];
                    let month = end.split(' ')[0];
                    let year = end.split(' ')[1];
                    end = year + '-' + (months.indexOf(month)+1) + '-01';
                } else {
                    end = start;
                }

                var url = path+'system/stats';
                var params = {
                    start: start,
                    end: end
                };

                if (start == 'last7' || start == 'last30' || start == 'last90' || start == 'last365' || start == 'all' || start == 'custom') {
                    
                    url = path+'system/stats/'+start;
                    params = {};
                }

                if (mode == "user") {
                    params.mode = "user";
                } else if (mode == "admin") {
                    params.mode = "admin";
                }

                // Load system/stats data
                axios.get(url, {
                        params: params
                    })
                    .then(response => {
                        var stats = response.data;
                        for (var i = 0; i < app.systems.length; i++) {
                            let id = app.systems[i].id;
                            if (stats[id]) {
                                // copy stats data to system
                                for (var key in stats[id]) {
                                    app.systems[i][key] = stats[id][key];
                                }

                                // for each category
                                let categories = ['combined','running','space','water'];
                                for (var z in categories) {
                                    let category = categories[z];

                                    
                                    if (app.systems[i].floor_area!=null && app.systems[i].floor_area>0) {
                                        // elec kwh/m2
                                        let elec_kwh_per_m2 = 1*app.systems[i][category+"_elec_kwh"] / app.systems[i].floor_area;
                                        elec_kwh_per_m2 = elec_kwh_per_m2.toFixed(columns[category+'_elec_kwh_per_m2']['dp'])*1;
                                        if (elec_kwh_per_m2===0) elec_kwh_per_m2 = null;
                                        app.systems[i][category+"_elec_kwh_per_m2"] = elec_kwh_per_m2;

                                        // heat kwh/m2
                                        let heat_kwh_per_m2 = 1*app.systems[i][category+"_heat_kwh"] / app.systems[i].floor_area;
                                        heat_kwh_per_m2 = heat_kwh_per_m2.toFixed(columns[category+'_elec_kwh_per_m2']['dp'])*1;
                                        if (heat_kwh_per_m2===0) heat_kwh_per_m2 = null;
                                        app.systems[i][category+"_heat_kwh_per_m2"] = heat_kwh_per_m2;
                                    } else {
                                        app.systems[i][category+"_elec_kwh_per_m2"] = null;
                                        app.systems[i][category+"_heat_kwh_per_m2"] = null;
                                    }
                                }

                                // Auto flag air errors if error_air_kwh / combined_elec_kwh > 0.1
                                if (app.systems[i].error_air_kwh!=null && app.systems[i].error_air_kwh>0) {
                                    if (app.systems[i].combined_elec_kwh!=null && app.systems[i].combined_elec_kwh>0) {

                                        let prc = (app.systems[i].error_air_kwh / app.systems[i].combined_elec_kwh * 100).toFixed(1);

                                        let electric_not_including_air_error = app.systems[i].combined_elec_kwh - app.systems[i].error_air_kwh;
                                        let cop_not_including_air_error = 0;
                                        if (electric_not_including_air_error>0) {
                                            cop_not_including_air_error = app.systems[i].combined_heat_kwh / electric_not_including_air_error;
                                        }
                                        let difference = app.systems[i].combined_cop - cop_not_including_air_error;
                                        // abs difference
                                        let abs_difference = Math.abs(difference);

                                        if (abs_difference > 0.2) {

                                            let note = 'Heat meter air error\n';
                                            note += (app.systems[i].error_air / 3600).toFixed(0) + " hours, ";
                                            note += (app.systems[i].error_air_kwh).toFixed(0) + " kWh electric\n";
                                            note += "% of electric consumption: " + prc + "%\n";
                                            note += "COP listed: " + app.systems[i].combined_cop.toFixed(2) + "\n";
                                            note += "COP not including air error: " + cop_not_including_air_error.toFixed(2)+"\n";
                                            note += "Difference: " + difference.toFixed(2);

                                            // Save existing static node if it exists
                                            if (app.systems[i].dynamic_data_flag == undefined || app.systems[i].dynamic_data_flag == 0) {
                                                app.systems[i].data_flag_static = app.systems[i].data_flag;
                                                app.systems[i].data_flag_note_static = app.systems[i].data_flag_note;
                                            }

                                            app.systems[i].dynamic_data_flag = 1;
                                            app.systems[i].data_flag = 1;
                                            app.systems[i].data_flag_note = note;

                                        }
                                    }
                                } else {
                                    if (app.systems[i].dynamic_data_flag != undefined && app.systems[i].dynamic_data_flag == 1) {
                                        // If dynamic data flag is set, reset it
                                        app.systems[i].dynamic_data_flag = 0;
                                        app.systems[i].data_flag = app.systems[i].data_flag_static;
                                        app.systems[i].data_flag_note = app.systems[i].data_flag_note_static;

                                    }
                                }

                                let prc_demand_hot_water = null;
                                if (app.systems[i]['water_heat_kwh']>0 && app.systems[i]['space_heat_kwh']>0) {
                                    prc_demand_hot_water = app.systems[i]['water_heat_kwh'] / (app.systems[i]['water_heat_kwh'] + app.systems[i]['space_heat_kwh']) * 100;
                                }
                                app.systems[i]['prc_demand_hot_water'] = prc_demand_hot_water;      

                            } else {
                                // for (var col in stats_columns) {
                                //    app.systems[i][stats_columns[col]] = 0;
                                // }
                                app.systems[i]['combined_cop'] = 0;
                                app.systems[i]['combined_data_length'] = 0;
                            }
                        }

                        app.tariff_calc();

                        // sort
                        app.sort_only(app.currentSortColumn);

                        app.filter_systems();
                        app.loading = false;
                        
                    })
                    .catch(error => {
                        app.loading = false;
                        alert("Error loading data: " + error);
                    });
            },
            toggle_chart: function() {
                this.chart_enable = !this.chart_enable;

                app.url_update();
                
                if (this.chart_enable) {
                    setTimeout(function() {
                        draw_scatter();
                    }, 200);
                }
            },
            column_format: function (system,key) {
                var val = system[key];

                if (key=='heatpump_max_age') {
                    var elec_ago = system['heatpump_elec_ago'];
                    var heat_ago = system['heatpump_heat_ago'];
                    var max_age = system['heatpump_max_age'];
 
                    if (max_age == 876000) {
                        return "<span class='data-status-circle data-status-unknown' title='Data status unknown'></span>";
                    }
                    
                    // Determine worst status (both must be fresh for green)
                    var status_class = '';
                    var status_text = '';
                    var status_detail = '';

                    if (max_age < 1) {
                        status_class = 'data-status-very-fresh';
                        status_text = 'Live data (last update < 1h ago)';
                        status_detail = 'Electric: ' + (elec_ago ? Math.round(elec_ago*3600) + ' seconds ago' : 'N/A') + 
                                        '\nHeat: ' + (heat_ago ? Math.round(heat_ago*3600) + ' seconds ago' : 'N/A');
                    } else if (max_age < 24) {
                        status_class = 'data-status-fresh';
                        status_text = 'Last update < 24h ago';
                        status_detail = 'Electric: ' + (elec_ago ? Math.round(elec_ago) + ' hours ago' : 'N/A') + 
                                        '\nHeat: ' + (heat_ago ? Math.round(heat_ago) + ' hours ago' : 'N/A');
                    } else if (max_age < 168) {
                        status_class = 'data-status-stale';
                        status_text = 'Last update ' + Math.round(max_age) + 'h ago';
                        status_detail = 'Electric: ' + (elec_ago ? Math.round(elec_ago/24) + ' days ago' : 'N/A') + 
                                        '\nHeat: ' + (heat_ago ? Math.round(heat_ago/24) + ' days ago' : 'N/A');
                    } else {
                        status_class = 'data-status-very-stale';
                        status_text = 'Last update ' + Math.round(max_age/24) + ' days ago';
                        status_detail = 'Electric: ' + (elec_ago ? Math.round(elec_ago/24) + ' days ago' : 'N/A') + 
                                        '\nHeat: ' + (heat_ago ? Math.round(heat_ago/24) + ' days ago' : 'N/A');
                    }
                    
                    
                    return "<span class='data-status-circle " + status_class + "' title='" + status_text + "\n" + status_detail + "'></span>";
                }

                if (key=='hp_make_model') {
                    // HTML-escape user-editable fields to prevent XSS
                    var manufacturer = system['hp_manufacturer'] ? String(system['hp_manufacturer']).replace(/[&<>"']/g, function(m) {
                        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
                    }) : '';
                    var model = system['hp_model'] ? String(system['hp_model']).replace(/[&<>"']/g, function(m) {
                        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
                    }) : '';
                    // On mobile in user mode show just the model to save space
                    var makeModel = (this.mode=='user' && !this.showContent) ? model : manufacturer + ' ' + model;
                    // If we have a heatpump_url, make it a link
                    if (system['heatpump_url']) {
                        return '<a href="' + system['heatpump_url'] + '">' + makeModel + '</a>';
                    }
                    return makeModel;
                }
                
                if (key=='last_updated' || key=='data_start') {
                    return time_ago(val,' ago');
                }
                if (key=='since') {
                    return time_ago(val);
                }
                if (key=='combined_data_length') {
                    // Calculate as % of period
                    if (val==null) return '';
                    /*
                    let dp = 0;
                    let append_prc = "<span style='font-size:14px'>%</span>";
                    if (this.stats_time_start=='last7') return (100*val/(7*24*3600)).toFixed(dp) + append_prc;
                    else if (this.stats_time_start=='last30') return (100*val/(30*24*3600)).toFixed(dp) + append_prc;
                    else if (this.stats_time_start=='last90') return (100*val/(90*24*3600)).toFixed(dp) + append_prc;
                    else if (this.stats_time_start=='last365') return (100*val/(365*24*3600)).toFixed(dp) + append_prc;
                    */
                    return (val/(24*3600)).toFixed(0)+" days";
                }

                if (key=='data_flag') {

                    var flag = "";
                    if (system['data_flag']) {


                        var note = system.data_flag_note;
                        // trim and to lower case
                        if (note == null) {
                          note = "";
                        }
                        note = note.trim().toLowerCase();

                        var color = "#FFD43B";
                        if (note.indexOf('heat meter air error') > -1) {
                            // blue
                            color = "#4f8baa"; 
                        } else if (note == 'temperature sensor offset error') {
                            // orange
                            color = "#FFA500";
                        } else if (note == 'invalid url') {
                            // grey
                            color = "#808080";
                        } else if (note == 'no heat data' || note == 'no electric data') {
                            // red
                            color = "#ff0000";
                        }

                        flag = "<i class='fas fa-exclamation-circle' style='color: "+color+"; margin-left:10px; cursor:pointer' title='"+escape_html(system['data_flag_note'])+"'></i>";
                    }
                    return flag;
                }

                if (key=='installer_logo') {
                    if (val!=null && val!='') {
                        var installer_logo = '';
                        if (system['installer_logo']) {
                            installer_logo = safe_link(system['installer_url'], "<img class='logo' src='"+path+"theme/img/installers/"+escape_html(val)+"'/>");
                        }
                        return installer_logo;
                    } else {
                        return '';
                    }
                }                   
                if (key=='installer_name') {
                    if (val!=null && val!='') {
                        return safe_link(system['installer_url'], escape_html(val), 'installer_link');
                    } else {
                        return '';
                    }
                }
                if (key=='training') {
                    var training = "";
                    if (system['heatgeek']==1) {
                        training += "<a href='https://www.heatgeek.com'><img class='heatgeeklogo' src='"+path+"theme/img/HeatGeekLogo.png' title='HeatGeek Mastery'/></a>";
                    }
                    if (system['ultimaterenewables']==1) {
                        training += "<a href='https://www.ultimatetrainingandtechnical.co.uk'><img class='ultimatelogo' src='"+path+"theme/img/ultimate.png' title='Ultimate Pro'/></a>";
                    }
                    if (system['heatingacademy']==1) {
                        training += "<a href='https://heatingacademynorthampton.co.uk'><img class='heatingacademylogo' src='"+path+"theme/img/HA2.png' title='Heating Academy Hydronics'/></a>";
                    }
                    if (system['guild']==1) {
                        training += "<a href='https://www.betateach.co.uk/c/guild'><img class='guildlogo' src='"+path+"theme/img/guild.svg' title='Guild of Heating Engineers'/></a>";
                    }
                    return training;
                }
                
                if (key=='heatgeek') {
                    if (val==1) {
                        return "<img class='heatgeeklogo' src='"+path+"theme/img/HeatGeekLogo.png' title='HeatGeek Mastery'/>";
                    } else {
                        return "";
                    }
                }
                if (key=='learnmore') {
                    var learnmore = "";
                    if (system['youtube']!=null && system['youtube']!="" && system['youtube']!='0') {
                        learnmore += safe_link(system['youtube'], "<img class='betateachlogo' src='"+path+"theme/img/youtube.png' title='Learn more about this system on YouTube'/>");
                    }
                    if (system['betateach']!=null && system['betateach']!="" && system['betateach']!='0') {
                        learnmore += safe_link(system['betateach'], "<img class='betateachlogo' src='"+path+"theme/img/beta-teach.jpg' title='Learn more on the BetaTalk Podcast'/>");
                    }

                    return learnmore;
                }
                if (key=='photos') {
                    var photos = "";
                    if (system['photo_count'] && system['photo_count'] > 0) {
                        photos += "<a href='javascript:void(0)' onclick='app.openSystemPhotos(" + system['id'] + ")' style='color: #0d6efd; font-size: 1.2em; line-height: 1; text-decoration: none;' title='View system photos (" + system['photo_count'] + ")'><i class='fas fa-camera'></i></a>";
                    }
                    return photos;
                }
                if (key=='hp_type') {

                    let hybrid_str = "";
                    if (system['hp_hybrid'] == 1) {
                        hybrid_str = " <span class='text-muted' style='font-size:0.8em'>(HYBRID)</span>";
                    }

                    if (val=="Air Source") {
                        val = "<span style='color:#4f8baa'>Air</span>";
                    }
                    if (val=="Ground Source") {
                        val = "<span style='color:#938e03'>Ground</span>";
                    }

                    return val + hybrid_str;
                }
                if (key=='hp_output') {
                    if (val==null || val==0) return '';
                    return val + ' kW';
                }
                if (key=='floor_area') {
                    return val + ' m2';
                }
                if (key=='mid_metering') {
                    if (val==1) {
                        return '<input type="checkbox" disabled checked title="This system has class 1 electric and class 2 heat metering">';
                    } else {
                        return '';
                    }
                }


                if (key=='metering_boundary_code') {
                    return metering_boundary_helper(system);
                }
                
                /*
                if (key=='electricity_tariff_unit_rate_all') {
                    if (val==null) return '';
                    return val + ' p/kWh';
                }
                */

                if (key=='error_air') {
                    // convert seconds to hours
                    if (val==null) return '';
                    return (val/3600).toFixed(0) + ' hrs';
                }
                
                if (key=='installation_Cost') {
                    if (val==null) return '';
                    if (val==0) return '';
                    return "£"+val;
                }
                
                if (stats_columns[key]!=undefined) {
                    if (isNaN(val) || val == null) {
                        return val;
                    }
                    
                    let unit = '';
                    if (stats_columns[key]['unit']!=undefined) {
                        unit = ' '+stats_columns[key]['unit'];
                    }

                    let prepend = '';
                    if (stats_columns[key]['prepend']!=undefined) {
                        prepend = stats_columns[key]['prepend'];
                    }
                
                    if (stats_columns[key]['dp']!=undefined) {
                        return "<span title='"+val.toFixed(stats_columns[key]['dp']+1)+"'>"+prepend+val.toFixed(stats_columns[key]['dp'])+unit+"</span>";
                    }
                }

                if (key == 'weighted_average_flow_minus_outside') {
                    if (val == null || val == 0 ) return '';
                    return val.toFixed(1);
                }

                if (key == 'prc_demand_hot_water') {
                    if (val == null || val == 0 ) return '';
                    return val.toFixed(0) + '%';
                }

                // Design estimates: 0 where the method doesn't apply to the system
                if (key == 'mcs031_space_spf' || key == 'mcs031_spf' || key == 'mcs031_spf_ratio'
                    || key == 'scop_space' || key == 'scop_spf' || key == 'scop_spf_ratio') {
                    if (val == null || val == 0) return '';
                    return val.toFixed(key == 'mcs031_space_spf' ? 1 : 2);
                }

                // Projected annual SPF: empty until the system has a projection
                if (key == 'projected_spf' || key == 'projected_spf_low' || key == 'projected_spf_high') {
                    if (val == null || val == 0) return '';
                    return val.toFixed(2);
                }
                if (key == 'projected_spf_within10') {
                    if (val == null || val == 0) return '';
                    return (100 * val).toFixed(0) + '%';
                }
                
                return val;
            },
            // grey if start date is less that 1 year ago
            sinceClass: function(system,column) {
                // return node.since > 0 ? 'partial ' : '';
                // node.since is unix time in seconds
                if (column=='combined_cop' || column=='since' || column=='combined_data_length' || 
                    column=='quality_elec' || column=='water_cop' || column=='prc_demand_hot_water' ||
                    column=='space_cop' || column=='running_cop')
                {
                    if (system.metering_boundary_code!=4) {
                        return 'partial';
                    }
                    
                    if (system.mid_metering==0) {
                        return 'partial';
                    }
                
                    var days = system.combined_data_length / (24 * 3600)
                    if (system.combined_cop==0) {
                        return 'partial ';
                    }
                    if (this.stats_time_start=='last365' || this.stats_time_start=='all' || this.stats_time_start=='custom') {
                        return (days<=330) ? 'partial ' : '';
                    } else if (this.stats_time_start=='last90') {
                        return (days<=72) ? 'partial ' : '';
                    } else if (this.stats_time_start=='last30') {
                        return (days<=27) ? 'partial ' : '';
                    } else if (this.stats_time_start=='last7') {
                        return (days<=5) ? 'partial ' : '';
                    }
                }
    
                return '';
            },

            // ensure the column options in the "Filters" are listed with the same grouping and ordering as in the "Add fields"
            populateColumnOptions() {
                this.columnOptions = [];
                for (const group_name in this.column_groups) {
                    const group = this.column_groups[group_name];
                    group.forEach(column => {
                        this.columnOptions.push({
                            label: `${group_name}: ${column.name}`,
                            value: column.key
                        });
                    });
                }
            },

            // adds a filter part to the UI and stored array
            addFilterPart() {                
                // if one has been already added, don't add another one
                if (this.filter_query_parts.length == 0 || (!this.filter_query_parts[0].editing && !this.filter_query_parts[0].field == '')) {
                    // insert new filter part at the start of the array
                    this.filter_query_parts.unshift({
                        field: '',
                        operator: 'eq',
                        value: '',
                        operatorSign: '=',
                        column: '',
                        category: '',
                        enabled: true,
                        editing: true,
                        allNumerical: false
                    });
                }
            },

            // sets the specific filter part to edit mode
            editFilterPart(index) {
                this.$set(this.filter_query_parts[index], 'editing', true);

                // update possible values when editing
                this.updatePossibleValues(this.filter_query_parts[index].field, index);
            },

            reconstructFilterKey() {
                // reconstruct the filterKey from the filter_query_parts array
                const queryParts = this.filter_query_parts.map(part => `${part.field}:${part.value}:${part.operator}:${part.enabled ? 't' : 'f'}`);
                if (queryParts.length == 0) {
                    this.filterKey = '';
                } else {
                    this.filterKey = `query:${queryParts.join(',')}`;
                }
            },

            deriveColumnValues(part) {
                // convert part.value to a number if it is a numeric string
                if (!isNaN(part.value)) {
                    part.value = Number(part.value);
                }

                part.column = this.columns[part.field] ? this.columns[part.field].name : part.field;
                part.category = this.columns[part.field] ? this.columns[part.field].group : '';
                part.operatorSign = this.getOperatorSign(part.operator);

                // don't have the installer URL and icons don't look great in filter display, so ignore the formatting
                if (part.field == 'installer_name' || (this.columns[part.field] && this.columns[part.field].group == 'Training')) {
                    part.formattedValue = part.value;
                } else {
                    part.formattedValue = this.column_format({ [part.field]: part.value }, part.field);
                }

                return part;
            },

            // saves the filter part after editing
            saveFilterPart(index) {
                // populate derived values before saving
                const part = this.filter_query_parts[index];
                this.deriveColumnValues(part);        
                part.editing = false;

                // reconstruct the filterKey after editing
                this.reconstructFilterKey();

                // reapply the filters after editing
                this.filter_systems(); 
            },

            removeFilterPart(index) {
                // remove the filter part from the array
                const removedPart = this.filter_query_parts.splice(index, 1)[0];

                // reconstruct the filterKey without the removed part
                this.reconstructFilterKey();

                // reapply the filters after removing a part
                this.filter_systems();
            },

            // map operator to its sign
            getOperatorSign(operator) {
                const operatorMap = {
                    'eq': '=',
                    'ne': '!=',
                    'gt': '>',
                    'lt': '<',
                    'gte': '>=',
                    'lte': '<='
                };
                return operatorMap[operator] || operator; // return the operator itself if not found in the map
            },

            updatePossibleValues(field, index) {
                const values = [...new Set(this.systems.map(system => system[field]).filter(value => value !== null && value !== undefined))];
                
                // check if all values are numerical
                const allNumerical = values.every(value => !isNaN(value));

                // set the allNumerical flag for the current filter part
                this.$set(this.filter_query_parts[index], 'allNumerical', allNumerical);
                
                if (allNumerical) {
                    // sort numerically
                    this.possibleValues = values.sort((a, b) => a - b);
                } else {
                    // sort alphabetically
                    this.possibleValues = values.sort();
                }
            },
 
            filterNodes(row) {

                // empty the array storing filter query parts before parsing
                this.filter_query_parts = []; 

                if (this.filterKey != '') {
                    if (this.filterKey === 'MID') {
                        return row.mid_metering === 1;
                    } else if (this.filterKey === 'HG' || this.filterKey === 'HeatGeek') {
                        return row.heatgeek === 1;
                    } else if (this.filterKey === 'NHG') {
                        return row.heatgeek === 0;
                    } else if (this.filterKey === 'UR') {
                        return row.ultimaterenewables === 1;
                    } else if (this.filterKey === 'HA') {
                        return row.heatingacademy === 1;
                    } else if (this.filterKey === 'GUILD') {
                        return row.guild === 1;
                    } else if (this.filterKey === 'HG4') {
                        return row.heatgeek === 1 && row.combined_cop > 4; // Special filter
                    } else {

                        // if first part of this.filterKey is 'query' then format is query:field_name:value,field_name:value
                        if (this.filterKey.indexOf('query') === 0) {
                            // remove 'query:' from start
                            var query = this.filterKey.substring(6);
                            var query_parts = query.split(',');

                            var result = true;

                            for (var i = 0; i < query_parts.length; i++) {
                                var query_part = query_parts[i].split(':');
                                var mapped_part = remapDeprecatedFilterField(query_part[0], query_part[1]);
                                var field = mapped_part.field;
                                var value = mapped_part.value;
                                var operator = query_part[2] || 'eq'; // default to 'eq' if no operator is provided
                                var enabled = query_part[3] || 't'; // default to 't' if no status is provided

                                // store the parsed query string
                                this.filter_query_parts.push(this.deriveColumnValues({
                                    field: field, 
                                    value: value, 
                                    operator: operator,
                                    enabled: enabled === 't' ? true : false,
                                }));

                                if (enabled === 'f') {
                                    continue;
                                }

                                // if numeric check for exact match otherwise check for partial match
                                if (!isNaN(value)) {                                    
                                    // optional - select operator (e.g. gt, lt, gte, lte, ne), default is 'equals'
                                    // the additional benefit of 'greater'/'less than' operators is that they can be used for specifying ranges of values
                                    switch (operator) {
                                        case 'gt':
                                            if (!(row[field] > value)) {
                                                result = false;
                                            }
                                            break;
                                        case 'lt':
                                            if (!(row[field] < value)) {
                                                result = false;
                                            }
                                            break;
                                        case 'gte':
                                            if (!(row[field] >= value)) {
                                                result = false;
                                            }
                                            break;
                                        case 'lte':
                                            if (!(row[field] <= value)) {
                                                result = false;
                                            }
                                            break;
                                        case 'ne':
                                            if (!(row[field] != value)) {
                                                result = false;
                                            }
                                            break;
                                        default:
                                            // the default operator is 'equals', which is the original behaviour before adding support for other operators
                                            if (row[field] != value) {
                                                result = false;
                                            }
                                    }          
                                // if not numeric check for partial match                                                          
                                } else {
                                    // default operator 'eq' means "contains", whereas 'ne' means "does not contain"
                                    switch (operator) {
                                        case 'ne':
                                            if (String(row[field]).toLowerCase().indexOf(value.toLowerCase()) != -1) {
                                                result = false;
                                            }
                                            break;
                                        default:
                                            if (String(row[field]).toLowerCase().indexOf(value.toLowerCase()) == -1) {
                                                result = false;
                                            }
                                    }                                    
                                }
                            }
                            return result;
                        // search all fields and check if any contains the searched value (filterKey)
                        } else {
                            return Object.keys(row).some((key) => {
                                return String(row[key]).toLowerCase().indexOf(this.filterKey.toLowerCase()) > -1
                            })
                        }
                    }
                }
                return true;
            },

            // Filter systems with combined_cop <= 0
            filterCop(row) {
                return row.combined_cop > 0;
            },

            filterDays(row) {
                if (this.minDays==null || this.minDays=='' || isNaN(this.minDays)) this.minDays = 0;
                this.minDays = parseInt(this.minDays);
                let minDays = this.minDays-1;
                if (minDays<0) minDays = 0;
                return (row.combined_data_length/ (24 * 3600)) >= minDays;
            },
            
            filterMetering(row) {
            
                var show = false;
                
                if (this.show_mid && row.mid_metering) {
                    show = true;
                }
                if (this.show_other && !row.mid_metering && row.heat_meter != 'Heat pump integration') {
                    show = true;
                }
                if (this.show_hpint && !row.mid_metering && row.heat_meter == 'Heat pump integration') {
                    show = true;
                }

                
                if (this.show_errors && row.data_flag) {
                    show = true;
                } else {
                    if (row.data_flag) {
                        show = false;
                    }
                }
                return show;
            },

            filterPublicData(row) {
                return this.mode != 'public' || row.combined_data_length != 0;
            },
            
            system_count(systems) {
                // Count flagged systems
                this.num_flagged = 0
                this.num_mid = 0
                this.num_other = 0
                this.num_hpint = 0
                this.num_class2_heat = 0
                this.num_class1_elec = 0
                this.num_other_metering = 0
                
                for (var i = 0; i < systems.length; i++) {
                
                    if (systems[i].data_flag) {
                        this.num_flagged ++;
                    } else {
                        if (systems[i].mid_metering) {
                            this.num_mid ++;
                        } else {
                            if (systems[i].heat_meter == 'Heat pump integration') {
                                this.num_hpint ++;
                            } else {
                                this.num_other ++;
                            }
                        }
                        
                        /*
                        if (systems[i].heat_meter_class2) {
                            this.num_class2_heat++;
                        }

                        if (systems[i].elec_meter_class1) {
                            this.num_class1_elec++;
                        }
                        
                        if (!systems[i].elec_meter_class1 && !systems[i].heat_meter_class2) {
                            this.num_other_metering++;
                        }
                        */
                    }
                }
            },

            filter_systems: function() {
            
                var filtered_nodes_days = this.systems.filter(this.filterNodes).filter(this.filterDays);

                if (app.mode == 'admin' && app.admin_restricted_list) {
                    // Only show systems that are awaiting approval or have error flag
                    filtered_nodes_days = filtered_nodes_days.filter(function(row) {
                        // if (row.share == 0) return true;
                        if (row.share == 1 && row.published == 0) return true;
                        if  (row.data_flag) return true;
                        return false;
                    });
                }
                
                this.system_count(filtered_nodes_days);
            
                this.fSystems = filtered_nodes_days.filter(this.filterMetering).filter(this.filterPublicData)

                if (this.chart_enable) {
                    draw_scatter();
                }

                this.url_update();
            },
            url_update(field_keys) {

                // Supported url params
                //
                // - mode       (app.selected_template)
                // - period     (app.stats_time_start)
                // - minDays    (app.minDays)
                // - add        (added_columns)
                // - rm         (removed_columns)
                // - filter     (app.filterKey)
                // - tariff     (app.tariff_mode)
                // - mid        (app.show_mid)
                // - other      (app.show_other)
                // - hpint      (app.show_hpint)
                // - errors     (app.show_errors)

                var settings = {
                    mode: this.selected_template,
                    period: this.stats_time_start,
                    minDays: this.minDays,
                    add: added_columns.join(','),
                    rm: removed_columns.join(','),
                    filter: this.filterKey,
                    tariff: this.tariff_mode,
                    mid: 1*this.show_mid,
                    other: 1*this.show_other,
                    hpint: 1*this.show_hpint,
                    errors: 1*this.show_errors,
                    chart: 1*this.chart_enable,
                    selected_xaxis: this.selected_xaxis,
                    selected_yaxis: this.selected_yaxis,
                    selected_color: this.selected_color,
                };

                if (settings.mode != 'costs') {
                    settings.tariff = default_settings.tariff;
                }

                let is_default = true;
                var url = new URL(window.location.href);
                for (var key in settings) {
                    if (settings[key] != default_settings[key]) {
                        url.searchParams.set(key, settings[key]);
                        is_default = false;
                    } else {
                        url.searchParams.delete(key);
                    }
                }
                // Only unescape ':' and ',' so the address stays readable; any other escape (a literal '+' as %2B, '&', '#', '%') must stay encoded or it changes meaning when the URL is read back.
                var decodedUrl = url.toString().replace(/%3A/gi, ':').replace(/%2C/gi, ',');
                window.history.pushState({}, '', decodedUrl);

                // Update #map-link href with filter and minDays
                if (!is_default) {
                    var mapLink = document.getElementById('map-link');
                    if (mapLink) {
                        var mapUrl = new URL(mapLink.href);
                        mapUrl.searchParams.set('filter', this.filterKey);
                        mapUrl.searchParams.set('period', this.stats_time_start);
                        mapUrl.searchParams.set('minDays', this.minDays);
                        mapLink.href = mapUrl.toString();
                    }
                }

            },
            toggle_restricted_list: function() {
                this.admin_restricted_list = !this.admin_restricted_list;
                this.filter_systems();
            },
        },
        filters: {
            toFixed: function(val, dp) {
                if (isNaN(val) || val == null) {
                    return val;
                } else {
                    return val.toFixed(dp)
                }
            },
            time_ago: function(val) {
                return time_ago(val);
            }
        },

        computed: {
            // Columns, Filters and Show systems with cards share one line when all are collapsed
            compact_cards: function () {
                return !this.show_field_selector && !this.show_system_types && this.filter_query_parts.length == 0;
            },
            // options for the "Add column" searchable dropdown, grouped and ordered
            // the same as the filter column dropdown, minus already selected columns
            addFieldOptions: function () {
                var options = [];
                for (var group_name in this.column_groups) {
                    var group = this.column_groups[group_name];
                    for (var i = 0; i < group.length; i++) {
                        if (this.selected_columns.includes(group[i].key)) continue;
                        options.push({
                            label: group_name + ': ' + group[i].name,
                            value: group[i].key
                        });
                    }
                }
                return options;
            },
            /*
            fSystems: function () {
            
                var filtered_nodes_days = this.systems.filter(this.filterNodes).filter(this.filterDays);

                // if public mode only show systems with data
                if (this.mode=='public') {
                    //filtered_nodes_days = filtered_nodes_days.filter(this.filterCop);
                }
                
                this.system_count(filtered_nodes_days);
            
            
                return filtered_nodes_days.filter(this.filterMetering)
            },*/
            // calculate total scop of fSystems
            totals: function () {
                var totals = {
                    average_cop: 0,
                    elec_kwh: 0,
                    heat_kwh: 0,
                    average_cop_kwh: 0,
                    count: 0,
                    listed_system_count: 0
                };
                var count = 0;
                for (var i = 0; i < this.fSystems.length; i++) {
                    if (this.fSystems[i].combined_elec_kwh>0 && this.fSystems[i].combined_heat_kwh>0 && this.fSystems[i].combined_heat_kwh>this.fSystems[i].combined_elec_kwh) {
                        totals.average_cop += this.fSystems[i].combined_cop*1;
                        totals.elec_kwh += this.fSystems[i].combined_elec_kwh;
                        totals.heat_kwh += this.fSystems[i].combined_heat_kwh;
                        totals.count++;
                    }
                    totals.listed_system_count++;
                }
                totals.average_cop = totals.average_cop / totals.count;
                totals.average_cop_kwh = totals.heat_kwh / totals.elec_kwh;

                return totals;
            }
        }
    });
   
   
    for (var i = 0; i < app.systems.length; i++) {
        let heat_meter = app.systems[i].heat_meter;
        let elec_meter = app.systems[i].electric_meter;
        
        if (heat_meter!=null && heat_meter.indexOf("class 2")!=-1) {
            app.systems[i].heat_meter_class2 = true;
        } else {
            app.systems[i].heat_meter_class2 = false;
        }
        
        if (elec_meter!=null && elec_meter.indexOf("class 1")!=-1) {
            app.systems[i].elec_meter_class1 = true;
        } else {
            app.systems[i].elec_meter_class1 = false;
        }
    }

    Vue.component('v-select', VueSelect.VueSelect);
        
    app.load_system_stats();
    app.load_measurements();
    app.sort_only('combined_cop');
    app.populateColumnOptions();
    resize(true);

    // custom column titles are rendered with v-html in the table header, escape them
    function escape_html(str) {
        return String(str).replace(/[&<>"']/g, function(m) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
        });
    }

    function time_ago(val,ago='') {
        if (val == null || val == 0) {
            return '';
        }
        // convert timestamp to date time
        let date = new Date(val * 1000);
        // format date time
        let year = date.getFullYear();
        let month = date.getMonth() + 1;
        let day = date.getDate();
        let hour = date.getHours();
        let min = date.getMinutes();
        let sec = date.getSeconds();
        // add leading zeros
        month = (month < 10) ? "0" + month : month;
        day = (day < 10) ? "0" + day : day;
        hour = (hour < 10) ? "0" + hour : hour;
        min = (min < 10) ? "0" + min : min;
        sec = (sec < 10) ? "0" + sec : sec;
        // return formatted date time

        let months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];


        // work out as 10 days ago
        let now = new Date();
        let diff = now - date;
        let days = Math.floor(diff / (1000 * 60 * 60 * 24));

        return days + " days"+ago;

        // return day + " " + months[month-1] + " " + year;
    }

    window.addEventListener('resize', function(event) {
        resize();
    }, true);
    
    function resize(first = false) {
        var width = window.innerWidth || document.documentElement.clientWidth || document.body.clientWidth;

        // Public mode
        if (app.mode == 'public') {
            if (width<800) {
                app.selected_columns = template_views[app.selected_template]['narrow'];
                app.showContent = false;
                if (first) app.show_field_selector = false;
                app.columns['training'].heading = "";
                
            } else {
                app.selected_columns = template_views[app.selected_template]['wide'];
                app.showContent = true;
                app.columns['training'].heading = "Training";
            }
        // User mode
        } else if (app.mode == 'user') {
            if (width<800) {
                app.selected_columns = template_views[app.selected_template]['narrow'].filter(function(c) {
                    return c!='installer_logo' && c!='training' && c!='learnmore';
                });
                app.columns['hp_make_model'].heading = "Model";
                app.showContent = false;
                if (first) app.show_field_selector = false;
                app.columns['training'].heading = "";

            } else {
                app.selected_columns = template_views[app.selected_template]['wide'];
                app.showContent = true;
                app.columns['training'].heading = "Training";
                app.columns['hp_make_model'].heading = "Make & Model";
            }
        // Admin mode
        } else {
            if (width<800) {
                app.selected_columns = ['hp_model', 'hp_output', 'combined_cop'];
                app.showContent = false;
                if (first) app.show_field_selector = false;
            } else {
                app.selected_columns = ['location', 'hp_type', 'hp_model', 'hp_output', 'data_flag', 'combined_cop', 'space_cop', 'metering_boundary_code', 'heatpump_max_age'];
                app.showContent = true;
            }
        }

        app.apply_custom_headings();
    }


    // event listener for change of URL params
    window.addEventListener('popstate', function(event) {
        // reload page
        // apply changes here directly in future
        location.reload();
    }); 

    function metering_boundary_helper(system) {
        const value = (key, fallback) => system[key] ?? fallback;
        const enabled = (key) => {
            const raw = value(key, 0);
            return raw === true || raw === 1 || raw === '1';
        };
        const escape_attr = (s) => String(s).replace(/[&<>"']/g, (c) => (
            { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
        ));

        const type = value('hp_type', '');
        const is_ground_or_water = type === 'Ground Source' || type === 'Water Source';
        const is_air_to_air = type === 'Air-to-Air';
        const has_hydraulic_separation = value('hydraulic_separation', 'None') !== 'None';

        const lines = [];

        // Air-to-air never gets helper text.
        if (!is_air_to_air) {
            lines.push(is_ground_or_water
            ? '- Compressor metered'
            : '- Compressor and fan metered');

            if (has_hydraulic_separation) {
            lines.push(enabled('metering_inc_secondary_heating_pumps')
                ? '- Hydraulic separation used and secondary pumps/fans metered'
                : '- Hydraulic separation used but secondary pumps/fans not metered');
            }

            lines.push(enabled('metering_inc_central_heating_pumps')
            ? '- Primary pump metered'
            : '- Primary pump not metered');

            lines.push(
            !enabled('legionella_immersion') ? '- Immersion heater not installed or used'
            : enabled('metering_inc_immersion') ? '- Immersion heater used and metered'
            : '- Immersion heater used but not metered');

            lines.push(
            !enabled('uses_backup_heater') ? '- Backup heater not installed or used'
            : enabled('metering_inc_boost') ? '- Backup heater used and metered'
            : '- Backup heater used but not metered');

            if (is_ground_or_water) {
            lines.push(enabled('metering_inc_brine_pumps')
                ? '- Brine pump used and metered'
                : '- Brine pump used but not metered');
            }
        }

        const code = value('metering_boundary_code', '');
        const helper = lines.length ? lines.join('\n') + '\n' : '';
        const title = escape_attr(`System boundary H${code}\n${helper}`);
        const safe_code = escape_attr(code);

        return `<span class="H${safe_code}" title="${title}">H${safe_code}</span>`;
    }


</script>
