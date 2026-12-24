<?php
// no direct access
defined('EMONCMS_EXEC') or die('Restricted access');
global $settings, $session, $path;
?>
<script src="<?php echo $path; ?>theme/vendor/vue-2.7.16/vue.min.js" integrity="sha384-YVYXhPGIH/Gmcr0W5Rin4PcpcsG1a4pcdUUod1CnbDEJut7XiUaJtSlNKeRLJBPk"></script>
<script src="<?php echo $path; ?>theme/vendor/axios-1.4.0/axios.min.js" integrity="sha384-I4Qw/vWb/sK/7VwepTtkaq636YLYClbEgEwKp3ueUCvjiLFrcoKUFAY5mOl40Fj3"></script>
<script src="<?php echo $path; ?>theme/vendor/jquery-3.6.3/jquery.min.js" integrity="sha384-Ft/vb48LwsAEtgltj7o+6vtS2esTU9PCpDqcXs4OCVQFZu5BqprHtUCZ4kjK+bpE"></script>

<link rel="stylesheet" href="<?php echo $path; ?>Lib/autocomplete.css?v=4">
<link rel="stylesheet" href="<?php echo $path; ?>Modules/system/system_view.css?v=7">

<script src="<?php echo $path; ?>Lib/autocomplete.js?v=10"></script>
<script src="<?php echo $path; ?>Modules/system/photo_utils.js?v=1"></script>
<script src="<?php echo $path; ?>Modules/system/photo_lightbox.js?v=5"></script>
<script src="<?php echo $path; ?>Modules/system/photo_upload.js?v=1"></script>
<script src="<?php echo $path; ?>theme/vendor/chart.js-4.4.1/chart.umd.js" integrity="sha384-dug+JxfBvklEQdJ4AYuBBAIScUz0bVN73xpy273gcAwHjb3qI0fXmuYNaNfdyYJG"></script>
<script src="<?php echo $path; ?>Modules/system/system_peer_chart.js?v=9"></script>

<!-- Icons from Modules/dashboard/svg_icons.svg -->
<svg aria-hidden="true" style="position:absolute; width:0; height:0; overflow:hidden" version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">
    <defs>
        <symbol id="icon-radiator" viewBox="0 0 1200 1200">
            <path d="m328.68 886.68c0 32.426-26.281 58.715-58.691 58.715-32.426 0-58.703-26.281-58.703-58.715v-537.34c0-32.426 26.281-58.703 58.703-58.703 32.41 0 58.691 26.281 58.691 58.703z"/>
            <path d="m493.48 886.68c0 32.426-26.281 58.715-58.703 58.715-32.426 0-58.703-26.281-58.703-58.715l-0.003906-537.34c0-32.426 26.27-58.703 58.703-58.703 32.426 0 58.703 26.281 58.703 58.703z"/>
            <path d="m658.82 886.68c0 32.426-26.293 58.715-58.703 58.715-32.426 0-58.703-26.281-58.703-58.715l-0.003907-537.34c0-32.426 26.281-58.703 58.703-58.703 32.398 0 58.703 26.281 58.703 58.703z"/>
            <path d="m823.33 886.68c0 32.426-26.27 58.715-58.691 58.715-32.438 0-58.715-26.281-58.715-58.715v-537.34c0-32.426 26.27-58.703 58.715-58.703 32.41 0 58.691 26.281 58.691 58.703z"/>
            <path d="m988.71 886.68c0 32.426-26.27 58.715-58.691 58.715-32.438 0-58.703-26.281-58.703-58.715v-537.34c0-32.426 26.258-58.703 58.703-58.703 32.41 0 58.691 26.281 58.691 58.703z"/>
            <path d="m84.121 822.68h28.859c0.81641 6.4336 6.3242 11.398 12.984 11.398h19.008c6.6602 0 12.156-4.9688 12.984-11.398h38.594v24.938c0 3.8633 3.1211 6.9961 6.9961 7.0195h11.41c0.44531 0 0.875-0.19141 1.1875-0.49219 0.3125-0.3125 0.49219-0.74219 0.49219-1.1875v-91.285c0-0.43359-0.17969-0.875-0.49219-1.1875s-0.74219-0.50391-1.1875-0.50391h-11.41c-3.875 0-6.9961 3.168-6.9961 7.0195v24.938h-38.594c-0.74219-5.8906-5.4258-10.547-11.293-11.305v-27.168h28.754c5.9766 0 10.801-4.8594 10.801-10.812 0-5.9648-4.8359-10.801-10.801-10.801h-79.887c-5.9648 0-10.812 4.8359-10.812 10.801 0 5.9766 4.8477 10.812 10.812 10.812h28.754v27.18c-5.8789 0.74219-10.547 5.4258-11.293 11.293h-28.871z"/>
            <path d="m175.39 395.18h843.93v60.254h-843.93z"/>
            <path d="m204.2 774.41h910.25v60.254h-910.25z"/>
            <path d="m1008.7 755.79h85.465v101.02h-85.465z"/>
        </symbol>
        <symbol id="icon-shower" viewBox="0 0 512 512"><!--!Font Awesome Free 6.6.0 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M64 131.9C64 112.1 80.1 96 99.9 96c9.5 0 18.6 3.8 25.4 10.5l16.2 16.2c-21 38.9-17.4 87.5 10.9 123L151 247c-9.4 9.4-9.4 24.6 0 33.9s24.6 9.4 33.9 0L345 121c9.4-9.4 9.4-24.6 0-33.9s-24.6-9.4-33.9 0l-1.3 1.3c-35.5-28.3-84.2-31.9-123-10.9L170.5 61.3C151.8 42.5 126.4 32 99.9 32C44.7 32 0 76.7 0 131.9L0 448c0 17.7 14.3 32 32 32s32-14.3 32-32l0-316.1zM256 352a32 32 0 1 0 0-64 32 32 0 1 0 0 64zm64 64a32 32 0 1 0 -64 0 32 32 0 1 0 64 0zm0-128a32 32 0 1 0 0-64 32 32 0 1 0 0 64zm64 64a32 32 0 1 0 -64 0 32 32 0 1 0 64 0zm0-128a32 32 0 1 0 0-64 32 32 0 1 0 0 64zm64 64a32 32 0 1 0 -64 0 32 32 0 1 0 64 0zm32-32a32 32 0 1 0 0-64 32 32 0 1 0 0 64z"/></symbol>
        <symbol id="icon-snowflake" viewBox="0 0 448 512"><!--!Font Awesome Free 6.6.0 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M224 0c13.3 0 24 10.7 24 24l0 46.1 23-23c9.4-9.4 24.6-9.4 33.9 0s9.4 24.6 0 33.9l-57 57 0 76.5 66.2-38.2 20.9-77.8c3.4-12.8 16.6-20.4 29.4-17s20.4 16.6 17 29.4L373 142.2l37.1-21.4c11.5-6.6 26.2-2.7 32.8 8.8s2.7 26.2-8.8 32.8L397 183.8l31.5 8.4c12.8 3.4 20.4 16.6 17 29.4s-16.6 20.4-29.4 17l-77.8-20.9L272 256l66.2 38.2 77.8-20.9c12.8-3.4 26 4.2 29.4 17s-4.2 26-17 29.4L397 328.2l37.1 21.4c11.5 6.6 15.4 21.3 8.8 32.8s-21.3 15.4-32.8 8.8L373 369.8l8.4 31.5c3.4 12.8-4.2 26-17 29.4s-26-4.2-29.4-17l-20.9-77.8L248 297.6l0 76.5 57 57c9.4 9.4 9.4 24.6 0 33.9s-24.6 9.4-33.9 0l-23-23 0 46.1c0 13.3-10.7 24-24 24s-24-10.7-24-24l0-46.1-23 23c-9.4 9.4-24.6 9.4-33.9 0s-9.4-24.6 0-33.9l57-57 0-76.5-66.2 38.2-20.9 77.8c-3.4 12.8-16.6 20.4-29.4 17s-20.4-16.6-17-29.4L75 369.8 37.9 391.2c-11.5 6.6-26.2 2.7-32.8-8.8s-2.7-26.2 8.8-32.8L51 328.2l-31.5-8.4c-12.8-3.4-20.4-16.6-17-29.4s16.6-20.4 29.4-17l77.8 20.9L176 256l-66.2-38.2L31.9 238.6c-12.8 3.4-26-4.2-29.4-17s4.2-26 17-29.4L51 183.8 13.9 162.4c-11.5-6.6-15.4-21.3-8.8-32.8s21.3-15.4 32.8-8.8L75 142.2l-8.4-31.5c-3.4-12.8 4.2-26 17-29.4s26 4.2 29.4 17l20.9 77.8L200 214.4l0-76.5L143 81c-9.4-9.4-9.4-24.6 0-33.9s24.6-9.4 33.9 0l23 23L200 24c0-13.3 10.7-24 24-24z"/></symbol>
    </defs>
</svg>

<div id="app" class="bg-light">
    <div style=" background-color:#f0f0f0; padding-top:20px; padding-bottom:10px">
        <div class="container" style="max-width:800px;">
            <div style="float:right" v-if="admin && system.id"><a :href="path+'system/log?id='+system.id" class="btn btn-light">Change log</a></div>
            <div style="float:right; margin-right:10px;" v-if="admin && system.id">
                <?php
                // Static href, not :href — Vue evaluates a :href value as a JS
                // expression, so a quote in the email used to break out and run
                // as script. Fixed for the page's life, so it needs no binding.
                $email_href = 'https://mail.google.com/mail/?view=cm&amp;fs=1&amp;to='.rawurlencode($email);
                ?>
                <a href="<?php echo $email_href; ?>" target="_blank" class="btn btn-dark">
                    <i class="fa fa-envelope" style="color: #ffffff;"></i> Email
                </a>
            </div>
            <?php if (isset($session['admin']) && $session['admin'] == 1) { ?>
            <div style="float:right; margin-right:10px;" v-if="admin && system.id">
                <a :href="'https://emoncms.org/admin/setuser?id='+system.userid" target="_blank" class="btn btn-dark">
                     CMS <i class="fa fa-sign-in-alt" style="color: #ffffff;"></i>
                </a>
            </div>
            <?php } ?>

            <div v-if="!system.share" class="badge bg-danger ms-2 float-end">
                <i class="fas fa-lock"></i> Private
            </div>

            <div v-if="system.hp_model!=''">
                <h3>{{ system.hp_output }} kW, {{ system.hp_manufacturer }} {{ system.hp_model }}</h3>
                <p>{{ system.location }}, <span v-if="system.installer_name"><a :href="system.installer_url">{{ system.installer_name }}</a></span></p>
            </div>
            <div v-else>
                <h3 v-if="system.id">
                    System: {{ system.id }} 
                </h3>
            </div>
            <a v-if="system.id" :href="path+'dashboard?id='+system.id"><button class="btn btn-primary mb-3"><span class="d-none d-lg-inline-block">Emoncms</span> Dashboard</button></a>
            <a v-if="system.id" :href="path+'dashboard?id='+system.id+'&heatdemand=1'"><button class="btn btn-secondary mb-3">Heat demand</button></a>
            <a v-if="system.id" :href="path+'monthly?id='+system.id"><button class="btn btn-secondary mb-3">Monthly</button></a>
            <a v-if="system.id" :href="path+'daily?id='+system.id"><button class="btn btn-secondary mb-3">Daily</button></a>
            <a v-if="system.id" :href="path+'compare?id='+system.id"><button class="btn btn-secondary mb-3">Compare</button></a>              
            <a v-if="system.id" :href="path+'histogram?id='+system.id"><button class="btn btn-secondary mb-3">Histogram</button></a>
            <button class="btn btn-warning mb-3" style="margin-left:10px" v-if="admin && mode=='view'" @click="switch_mode('edit')">Edit</button>

            <h3 v-if="!system.id">Add New System</h3>
        </div>
    </div>
    <br>

    <div class="container mt-3" style="max-width:800px" v-if="system.url!='' && all!=undefined">


        <div class="card mt-3" v-if="all.combined_data_length">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="mb-0">Performance</h5>
                <div class="btn-group btn-group-sm">
                    <button v-for="period in stats_periods" type="button" class="btn" :class="stats_period==period.key ? 'btn-primary' : 'btn-outline-secondary'" @click="select_period(period.key)">{{ period.label }}</button>
                </div>
            </div>
            <div class="card-body">
                <div v-if="stats_loading" class="text-center">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
                <div v-else-if="current_stats && current_stats.combined_data_length">
                    <div class="row" style="text-align:center">
                        <div class="col">
                            <h5>Electric</h5>
                            <h4>{{ current_stats.combined_elec_kwh | toFixed(0) }} kWh</h4>
                        </div>

                        <div class="col">
                            <h5>Heat Output</h5>
                            <h4>{{ current_stats.combined_heat_kwh | toFixed(0) }} kWh</h4>
                        </div>

                        <div class="col" v-if="current_stats.immersion_kwh>0">
                            <h5>Immersion</h5>
                            <h4>{{ current_stats.immersion_kwh | toFixed(0) }} kWh</h4>
                        </div>

                        <div class="col" v-if="current_stats.boiler_kwh>0">
                            <h5>Boiler</h5>
                            <h4>{{ current_stats.boiler_kwh | toFixed(0) }} kWh</h4>
                        </div>

                        <div class="col">
                            <h5 :title="cop_label=='SPF' ? 'Seasonal performance factor' : 'Coefficient of performance'">{{ cop_label }}</h5>
                            <h4>{{ current_stats.combined_cop | toFixed(1) }} <span v-if="current_stats.immersion_kwh>0">*</span></h4>
                        </div>

                        <div class="col">
                            <h5 title="Data coverage">Data</h5>
                            <h4>{{ current_stats.combined_data_length | formatDays }} days</h4>
                        </div>
                    </div>

                    <p v-if="current_stats.immersion_kwh>0" style="margin-top:10px; font-size:14px; color:#666">* {{ cop_label }} calculated including immersion kWh for H4 boundary. {{ cop_label }} without immersion kWh (H2): {{ current_stats.combined_heat_kwh / current_stats.combined_elec_kwh | toFixed(1) }}</p>

                    <div v-if="has_split">
                        <hr>
                        <div class="row align-items-center" style="text-align:center; color:#e8730e">
                            <div class="col-auto" style="width:70px; font-size:36px" title="Space heating">
                                <svg style="display:inline-block; width:1em; height:1em; fill:currentColor"><use xlink:href="#icon-radiator"></use></svg>
                            </div>

                            <div class="col">
                                <h5>Electric</h5>
                                <h4>{{ current_stats.space_elec_kwh | toFixed(0) }} kWh</h4>
                            </div>

                            <div class="col">
                                <h5>Heat Output</h5>
                                <h4>{{ current_stats.space_heat_kwh | toFixed(0) }} kWh</h4>
                            </div>

                            <div class="col">
                                <h5>{{ cop_label }}</h5>
                                <h4>{{ current_stats.space_cop | toFixed(1) }}</h4>
                            </div>

                            <div class="col">
                                <h5 title="Share of total output">Share</h5>
                                <h4>{{ 100 * current_stats.space_heat_kwh / split_heat_total | toFixed(0) }}%</h4>
                            </div>
                        </div>

                        <hr>
                        <div class="row align-items-center" style="text-align:center; color:#3a87ad">
                            <div class="col-auto" style="width:70px; font-size:28px" title="Hot water">
                                <svg style="display:inline-block; width:1em; height:1em; fill:currentColor"><use xlink:href="#icon-shower"></use></svg>
                            </div>

                            <div class="col">
                                <h5>Electric</h5>
                                <h4>{{ current_stats.water_elec_kwh | toFixed(0) }} kWh</h4>
                            </div>

                            <div class="col">
                                <h5>Heat Output</h5>
                                <h4>{{ current_stats.water_heat_kwh | toFixed(0) }} kWh</h4>
                            </div>

                            <div class="col">
                                <h5>{{ cop_label }}</h5>
                                <h4>{{ current_stats.water_cop | toFixed(1) }}</h4>
                            </div>

                            <div class="col">
                                <h5 title="Share of total output">Share</h5>
                                <h4>{{ 100 * current_stats.water_heat_kwh / split_heat_total | toFixed(0) }}%</h4>
                            </div>
                        </div>
                    </div>

                    <div v-if="has_cooling">
                        <hr>
                        <div class="row align-items-center" style="text-align:center; color:#4a90d9">
                            <div class="col-auto" style="width:70px; font-size:28px" title="Cooling">
                                <svg style="display:inline-block; width:1em; height:1em; fill:currentColor"><use xlink:href="#icon-snowflake"></use></svg>
                            </div>

                            <div class="col">
                                <h5>Electric</h5>
                                <h4>{{ current_stats.cooling_elec_kwh | toFixed(0) }} kWh</h4>
                            </div>

                            <div class="col">
                                <h5>Cooling</h5>
                                <h4>{{ current_stats.cooling_heat_kwh | toFixed(0) }} kWh</h4>
                            </div>

                            <div class="col">
                                <h5>COP</h5>
                                <h4>{{ current_stats.cooling_cop | toFixed(1) }}</h4>
                            </div>

                            <div class="col">
                                <h5 title="Share of total output">Share</h5>
                                <h4>{{ 100 * current_stats.cooling_heat_kwh / split_heat_total | toFixed(0) }}%</h4>
                            </div>
                        </div>
                    </div>
                </div>
                <p v-else class="mb-0" style="text-align:center">No data available for this period</p>
            </div>
        </div>

        <!-- Projected annual SPF for systems with less than a year of data, see scripts/projected_spf.php -->
        <!-- Comparison with other systems: see system_peer_chart.js and SystemStats::peer_group -->
        <div class="card mt-3" v-if="show_peers">
            <h5 class="card-header" style="cursor:pointer" @click="toggle_peers">Can we explain this system's performance? <i :class="'bi bi-' + (peers_expanded ? 'dash' : 'plus') + '-lg float-end'"></i></h5>
            <div class="card-body" v-if="peers_expanded">
                <h6 class="mb-1" style="font-weight:600">1. Operating conditions</h6>
                <p class="mb-2">
                    {{ cop_label }} against heat-weighted flow minus outside temperature, {{ peer_period_label }}, for public MID-metered air source systems
                    (H4 boundary, cooling no more than 2% of heat output<span v-if="peer_group">, at least {{ peer_group.min_days }} days of data</span>).
                </p>
                <div class="d-flex align-items-center flex-wrap gap-2 mb-2">
                    <span style="font-size:14px; color:#666">Line fitted to:</span>
                    <div class="btn-group btn-group-sm">
                        <button v-for="(m, key) in peer_models" type="button" class="btn" :class="peer_model_shown==key ? 'btn-primary' : 'btn-outline-secondary'"
                            :disabled="key!='dT' && !peer_annual" @click="peer_model=key">{{ m.label }}</button>
                    </div>
                </div>
                <p v-if="!peer_annual" style="font-size:14px; color:#666">Annual heat and defrost share need a full year: choose 365 days or All in the Performance card above.</p>

                <div v-if="peers_loading" class="text-center my-4">
                    <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>
                </div>
                <p v-else-if="peer_error" class="text-danger">{{ peer_error }}</p>
                <div v-show="!peers_loading && peer_result" class="d-flex flex-wrap gap-3 mb-1" style="font-size:13px; color:#444">
                    <span><span style="display:inline-block; width:11px; height:11px; border-radius:50%; background:#e41a1c; vertical-align:-1px"></span> This system</span>
                    <span><span style="display:inline-block; width:18px; height:0; border-top:2px dashed #e41a1c; vertical-align:3px"></span> Gap to the line</span>
                    <span><span style="display:inline-block; width:18px; height:2px; background:#1f77b4; vertical-align:3px"></span> Line of best fit</span>
                    <span><span style="display:inline-block; width:18px; height:10px; background:rgba(31,119,180,0.12); border:1px dashed rgba(31,119,180,0.5); vertical-align:-1px"></span> 90% of systems expected inside</span>
                </div>
                <div v-if="!peers_loading && peer_carnot" class="d-flex align-items-center flex-wrap gap-3 my-2 px-3 py-2" style="background:#f6f7f9; border-radius:6px">
                    <div style="min-width:170px">
                        <div style="font-weight:600">Colour: % Carnot</div>
                        <div style="font-size:12px; color:#666">How close each heat pump gets to the theoretical maximum efficiency</div>
                    </div>
                    <div style="position:relative; flex:1; min-width:240px; max-width:420px; padding-top:20px">
                        <div v-if="peer_carnot_self != null" :style="{position:'absolute', top:'0', left: Math.min(Math.max(peer_carnot_self_pos, 12), 88) + '%', transform:'translateX(-50%)', whiteSpace:'nowrap', fontSize:'13px', fontWeight:'600', color:'#e41a1c'}">This system {{ peer_carnot_self | toFixed(1) }}%</div>
                        <div style="position:relative; height:14px; border-radius:7px; background:linear-gradient(to right,#440154,#482878,#3e4989,#31688e,#26828e,#1f9e89,#35b779,#6ece58,#b5de2b,#fde725)">
                            <div v-if="peer_carnot_self != null" :style="{position:'absolute', left:'calc(' + peer_carnot_self_pos + '% - 2px)', top:'-4px', width:'4px', height:'22px', borderRadius:'2px', background:'#e41a1c', boxShadow:'0 0 0 1.5px #fff'}"></div>
                        </div>
                        <div class="d-flex justify-content-between" style="font-size:12px; color:#555; margin-top:4px">
                            <span>{{ peer_carnot.min | toFixed(0) }}% (lowest)</span><span>{{ peer_carnot.max | toFixed(0) }}% (highest)</span>
                        </div>
                    </div>
                </div>
                <div v-show="!peers_loading && peer_result" style="position:relative; height:420px">
                    <canvas id="peer_chart"></canvas>
                </div>

                <template v-if="!peers_loading && peer_result">
                    <p class="mt-3 mb-2" v-if="peer_result.self">
                        This system's {{ cop_label }} of <b>{{ peer_result.self.features.cop | toFixed(2) }}</b> is
                        <b>{{ Math.abs(peer_result.self.gap) | toFixed(2) }} ({{ Math.abs(peer_result.self.gap_prc) | toFixed(0) }}%) {{ peer_result.self.gap >= 0 ? 'above' : 'below' }}</b> the line.
                    </p>
                    <p class="mt-3 mb-2" v-else>This fit needs figures this system doesn't have for the {{ peer_period_label }}, so only the other systems are shown.</p>
                    <p class="mb-2" style="font-size:14px; color:#666" v-if="peer_self_excluded.length">
                        This system isn't one of the fitted systems ({{ peer_self_excluded.join('; ') }}), so it's shown against them for reference only.
                    </p>
                    <p class="mb-2" style="font-size:14px; color:#666" v-if="peer_result.fit.terms.length>1">
                        With annual heat<span v-if="peer_result.fit.terms.indexOf('defrost')!=-1"> and defrost</span> in the fit, each point is moved up or down to where it would sit at the group's typical values (this system's measured {{ cop_label }} is the small red ring), so the gap to the line allows for all of them.
                    </p>

                    <table class="table table-sm mb-2" style="text-align:center; font-size:14px">
                        <tr>
                            <th style="text-align:left">Line fitted to</th>
                            <th title="Share of the spread between systems explained by the fit">R²</th>
                            <th>90% of systems within</th>
                            <th>This system</th>
                        </tr>
                        <tr v-for="(r, key) in peer_results" :style="key==peer_model_shown ? 'font-weight:bold' : ''">
                            <td style="text-align:left">{{ peer_model_names[key] }} <span style="color:#666; font-weight:normal">({{ r.fit.n }} systems)</span></td>
                            <td>{{ r.fit.r2 | toFixed(2) }}</td>
                            <td>±{{ r.fit.within90 | toFixed(2) }}</td>
                            <td><span v-if="r.self">{{ r.self.gap >= 0 ? '+' : '−' }}{{ Math.abs(r.self.gap) | toFixed(2) }}</span><span v-else>–</span></td>
                        </tr>
                    </table>
                    <p class="mb-0" style="font-size:14px; color:#666">
                        There are lots of reasons a system can sit above or below the line, and not all of them are clear yet.
                        <span v-if="peer_annual">Systems with a bigger annual heat demand tend to do a bit better, and those that defrost more a bit worse.</span>
                        Click on any point to see that system.
                    </p>
                </template>

                <!-- Parts 2 and 3: steady running against the datasheet, and how much is explained -->
                <template v-if="!peers_loading && peer_group && peer_annual">
                    <hr class="my-4">
                    <h6 class="mb-1" style="font-weight:600">2. Steady running against the datasheet</h6>
                    <p class="mb-2">
                        Electricity used in steady space heating against the Vaillant Arotherm+ datasheet for the same heat and temperatures:
                        1.05 means 5% less than the datasheet. We use the Vaillant Arotherm+ datasheet here as a common yardstick, like % Carnot.
                    </p>
                    <template v-if="peer_level_result">
                        <div class="d-flex align-items-center flex-wrap gap-2 mb-2">
                            <span style="font-size:14px; color:#666">Highlight:</span>
                            <div class="btn-group btn-group-sm">
                                <button v-for="g in peer_level_groups" type="button" class="btn" :class="peer_level_group_shown==g.key ? 'btn-primary' : 'btn-outline-secondary'"
                                    :disabled="!g.enabled" :title="g.enabled ? '' : 'Needs at least 3 other systems'" @click="peer_level_group=g.key">{{ g.label }} ({{ g.n }})</button>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-3 mb-1" style="font-size:13px; color:#444">
                            <span><span style="display:inline-block; width:11px; height:11px; border-radius:50%; background:#e41a1c; vertical-align:-1px"></span> This system</span>
                            <span><span style="display:inline-block; width:11px; height:11px; border-radius:50%; background:rgba(31,158,137,0.8); vertical-align:-1px"></span> {{ peer_level_group_label }}</span>
                            <span v-if="peer_level_group_shown!='all'"><span style="display:inline-block; width:11px; height:11px; border-radius:50%; background:rgba(160,160,160,0.5); vertical-align:-1px"></span> Other systems</span>
                            <span><span style="display:inline-block; width:18px; height:2px; background:#1f77b4; vertical-align:3px"></span> Line of best fit</span>
                            <span><span style="display:inline-block; width:18px; height:0; border-top:2px dashed #e41a1c; vertical-align:3px"></span> Not explained</span>
                        </div>
                        <div style="position:relative; height:400px">
                            <canvas id="peer_level_chart"></canvas>
                        </div>
                        <p class="mt-2 mb-2" style="font-size:14px; color:#666">
                            Points are adjusted to typical flow − outside temperature, annual heat and defrost, so the line shows the effect of steady running alone.
                        </p>
                        <table class="table table-sm mb-2" style="text-align:center; font-size:14px">
                            <tr>
                                <th style="text-align:left">Group</th>
                                <th>Systems</th>
                                <th>Median vs datasheet</th>
                                <th title="Gap from the line once flow − outside, annual heat, defrost and steady running are allowed for">Median not explained</th>
                                <th>This system</th>
                            </tr>
                            <tr v-for="g in peer_level_groups" v-if="g.stats" :style="g.key==peer_level_group_shown ? 'font-weight:bold' : ''">
                                <td style="text-align:left">{{ g.long_label }}</td>
                                <td>{{ g.stats.n }}</td>
                                <td>{{ g.stats.level | toFixed(3) }}</td>
                                <td>{{ g.stats.gap >= 0 ? '+' : '−' }}{{ Math.abs(g.stats.gap) | toFixed(2) }}</td>
                                <td><span v-if="g.stats.level_rank != null && g.n > 1">better than {{ g.stats.level_rank | toFixed(0) }}%</span><span v-else>–</span></td>
                            </tr>
                        </table>
                        <p class="mb-0" style="font-size:14px; color:#666" v-if="peer_level_result.self">
                            This system: <b>{{ peer_level_result.self.level | toFixed(3) }}</b> of the datasheet over {{ peer_level_result.self.level_hours | toFixed(0) }} hours,
                            <span v-if="Math.round(100 * (1 / peer_level_result.self.level - 1)) == 0">using about the same electricity.</span>
                            <span v-else>using {{ Math.abs(Math.round(100 * (1 / peer_level_result.self.level - 1))) }}% {{ peer_level_result.self.level >= 1 ? 'less' : 'more' }} electricity.</span>
                        </p>
                        <p class="mb-0" style="font-size:14px; color:#666" v-else>{{ peer_level_missing }}</p>
                        <p class="mt-2 mb-0" style="font-size:14px; color:#666" v-if="peer_self_outside">
                            This system isn't one of the fitted systems ({{ peer_self_excluded.join('; ') }}), so it's shown against them for reference only.
                        </p>
                    </template>
                    <p v-else style="font-size:14px; color:#666">Not enough systems with steady running episodes for this period.</p>

                    <hr class="my-4">
                    <h6 class="mb-1" style="font-weight:600">3. How much can we explain?</h6>
                    <template v-if="peer_explain_result">
                        <p class="mb-2">
                            Each step adds one factor to the fit. The first five are explanations, based on linear regression and the typical
                            level of matching models. The rest is the remaining gap, which we can't yet explain.
                        </p>
                        <table class="table table-sm mb-3" style="text-align:center; font-size:14px">
                            <tr>
                                <th style="text-align:left">Fitted to</th>
                                <th title="Share of the spread between systems explained by the fit">Explains (R²)</th>
                                <th>90% of systems within</th>
                                <th>This system's gap</th>
                            </tr>
                            <tr v-for="(st, i) in peer_explain_result.steps" :style="st.explains ? '' : 'color:#777; font-style:italic'">
                                <td style="text-align:left"><span v-if="i>0">+ </span>{{ st.label }}<span v-if="!st.explains" style="font-size:12px"> (where, not why)</span></td>
                                <td>{{ (100 * st.r2) | toFixed(0) }}%</td>
                                <td>±{{ st.within90 | toFixed(2) }}</td>
                                <td><span v-if="st.gap != null">{{ st.gap >= 0 ? '+' : '−' }}{{ Math.abs(st.gap) | toFixed(2) }}</span><span v-else>–</span></td>
                            </tr>
                        </table>

                        <template v-if="peer_explain_result.self">
                            <div class="mb-2" style="font-weight:600">This system's {{ cop_label }}, step by step</div>
                            <div class="mb-3" ref="peer_wf" style="position:relative">
                                <!-- Dotted connectors carry each running total from one bar to the next. Each is
                                     one element, placed by layout_peer_wf, so the dots stay evenly spaced -->
                                <div v-for="l in peer_wf_lines" :style="{position:'absolute', left:l.x + 'px', top:l.y + 'px', height:l.h + 'px', borderLeft:'2px dotted #555', marginLeft:'-1px', pointerEvents:'none'}"></div>
                                <template v-for="(b, i) in peer_waterfall.bars">
                                <div v-if="b.heading" class="d-flex" style="font-size:12px; color:#666; text-transform:uppercase; letter-spacing:0.04em">
                                    <div style="width:40%; min-width:180px; padding-top:8px">{{ b.heading }}</div>
                                    <div style="flex:1; border-left:1px solid #ddd"></div>
                                    <div style="width:70px"></div>
                                </div>
                                <div class="d-flex align-items-center" style="font-size:14px; min-height:28px">
                                    <div style="width:40%; min-width:180px; padding-right:10px" :style="b.total ? 'font-weight:600' : ''">{{ b.label }}<div v-if="b.sub" style="font-size:12px; color:#777; line-height:1.2">{{ b.sub }}</div></div>
                                    <div class="peer-wf-track" style="flex:1; position:relative; align-self:stretch; min-height:28px; border-left:1px solid #ddd">
                                        <div v-if="b.total" :style="{position:'absolute', zIndex:1, left:'calc(' + b.to + '% - 6px)', top:'calc(50% - 6px)', width:'12px', height:'12px', borderRadius:'50%', background:b.color}"></div>
                                        <div v-else :style="{position:'absolute', zIndex:1, left:Math.min(b.from, b.to) + '%', width:Math.max(Math.abs(b.to - b.from), 0.4) + '%', top:'calc(50% - 7px)', height:'14px', background:b.color, borderRadius:'2px', backgroundImage:b.hatch ? 'repeating-linear-gradient(' + b.hatch + 'deg, rgba(255,255,255,0.65) 0 3px, transparent 3px 6px)' : 'none'}"></div>
                                    </div>
                                    <div style="width:70px; text-align:right" :style="{color: b.total ? '#222' : (b.hatch ? '#555' : b.color), fontWeight: b.total ? 600 : 400}">{{ b.text }}</div>
                                </div>
                                </template>
                                <div class="d-flex" style="font-size:11px; color:#888">
                                    <div style="width:40%; min-width:180px"></div>
                                    <div style="flex:1" class="d-flex justify-content-between"><span>{{ peer_waterfall.min | toFixed(1) }}</span><span>{{ peer_waterfall.max | toFixed(1) }}</span></div>
                                    <div style="width:70px"></div>
                                </div>
                            </div>
                            <p class="mb-2">
                                <span v-html="peer_explain_summary"></span>
                            </p>
                        </template>
                        <p class="mb-2" v-else style="font-size:14px; color:#666">{{ peer_level_missing || 'This system is not one of the fitted systems.' }}</p>
                        <p class="mb-2" v-if="peer_explain_result.self && peer_self_outside" style="font-size:14px; color:#666">
                            This system isn't one of the fitted systems ({{ peer_self_excluded.join('; ') }}):
                            its gaps are worked out from their fits, for reference only<span v-if="!peer_explain_result.self.has_level">,
                            and with no steady running figure of its own (see part 2) the part not explained can't be split between steady running and the rest</span>.
                        </p>
                        <p class="mb-2" v-else-if="peer_explain_result.self && !peer_explain_result.self.has_level" style="font-size:14px; color:#666">
                            This system has no steady running figure of its own (see part 2), so it isn't one of the fitted systems:
                            its gaps are worked out from their fits, and the part not explained can't be split between steady running and the rest.
                        </p>
                        <p class="mb-0" style="font-size:14px; color:#666">
                            <b>In steady running:</b> the unit itself or how it's installed.
                            <b>In the rest of the running:</b> cycling, hot water, running below minimum speed, and anything the fits miss.
                            <b>Metering, in both:</b> on a correctly installed system we expect the measured {{ cop_label }} to be accurate to about ±0.10,
                            but it could be more: the meter standard allows up to about ±0.29, and glycol, a very small flow − return difference
                            or a poor sensor install can add error. A heat meter reading a few percent low looks the same as a heat pump running below its datasheet.
                        </p>
                    </template>
                    <p v-else style="font-size:14px; color:#666">Not enough systems with all the figures for this period.</p>
                </template>
            </div>
        </div>

        <div class="card mt-3" v-if="mode == 'view' && system.projected_spf_days > 0">
            <h5 class="card-header">Projected annual SPF</h5>
            <div class="card-body">
                <template v-if="system.projected_spf > 0">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <h4 class="mb-0">{{ system.projected_spf | toFixed(1) }}</h4>
                        </div>
                        <div class="col">
                            likely range {{ system.projected_spf_low | toFixed(1) }} – {{ system.projected_spf_high | toFixed(1) }}
                        </div>
                    </div>
                    <p class="mt-2 mb-0" style="font-size:14px; color:#666">
                        Projected from the first {{ system.projected_spf_days }} days of data, allowing for the time of year using systems on HeatpumpMonitor.org with a full year of data.
                        In testing, {{ 100 * system.projected_spf_within10 | toFixed(0) }}% of systems ended within ±10% of a projection made at the same point in the year, and 8 in 10 ended inside the range.
                        Settings changes after this point won't be reflected.
                    </p>
                </template>
                <p v-else class="mb-0">
                    This system has {{ system.projected_spf_days }} days of data. A projection of its annual SPF will appear once there's enough heating season data to make one within about ±10%, usually after 1–2 weeks of heating between November and March. Summer data is mostly hot water, so it says little about space heating performance.
                </p>
            </div>
        </div>

        <!-- Design-stage estimates: last 365 days only, see design_estimates_model.php -->
        <div class="card mt-3" v-if="show_estimates">
            <h5 class="card-header" style="cursor:pointer" @click="estimates_expanded = !estimates_expanded">Measured vs Design-stage estimate <i :class="'bi bi-' + (estimates_expanded ? 'dash' : 'plus') + '-lg float-end'"></i></h5>
            <div class="card-body" v-if="estimates_expanded">
                <p class="mb-2">How good are design-stage performance estimates at predicting real world system performance?</p>
                <table class="table table-sm mb-2" style="text-align:center" v-if="mcs031.combined_spf">
                    <tr>
                        <th></th>
                        <th style="color:#e8730e"><svg style="display:inline-block; width:1em; height:1em; fill:currentColor; vertical-align:-0.125em"><use xlink:href="#icon-radiator"></use></svg> Space heating</th>
                        <th style="color:#3a87ad"><svg style="display:inline-block; width:1em; height:1em; fill:currentColor; vertical-align:-0.125em"><use xlink:href="#icon-shower"></use></svg> Hot water</th>
                        <th>Combined</th>
                    </tr>
                    <tr style="font-weight:bold">
                        <td style="text-align:left">Measured (last 365 days<span v-if="system.measured_mean_flow_temp_coldest_day > 0">, {{ system.measured_mean_flow_temp_coldest_day | toFixed(1) }} °C <a v-if="coldest_day_url" :href="coldest_day_url" target="_blank">coldest day</a><template v-else>coldest day</template> flow</span>)</td>
                        <td style="color:#e8730e">{{ current_stats.space_cop | toFixed(1) }}</td>
                        <td style="color:#3a87ad">{{ current_stats.water_cop | toFixed(1) }}</td>
                        <td>{{ current_stats.combined_cop | toFixed(1) }}</td>
                    </tr>
                    <tr>
                        <td style="text-align:left">MCS 031 estimate <span v-tooltip tabindex="0" style="color:#666; cursor:pointer" :title="mcs031_note"><i class="bi bi-info-circle"></i></span> ({{ mcs031.design_flow }} °C design flow)</td>
                        <td style="color:#e8730e">{{ mcs031.space_spf | toFixed(1) }}</td>
                        <td style="color:#3a87ad">{{ mcs031.water_spf | toFixed(1) }}</td>
                        <td>{{ mcs031.combined_spf | toFixed(1) }}</td>
                    </tr>
                    <tr v-if="scop">
                        <td style="text-align:left"><a :href="path + 'heatpump/view?id=' + scop.model_id" title="SCOP table for this heat pump model">Manufacturer SCOP estimate</a> <span v-tooltip tabindex="0" style="color:#666; cursor:pointer" :title="scop_note"><i class="bi bi-info-circle"></i></span> ({{ scop.design_flow }} °C design flow)</td>
                        <td style="color:#e8730e">{{ scop.space_scop | toFixed(1) }}</td>
                        <td style="color:#3a87ad"><span v-if="scop.water_scop">{{ scop.water_scop | toFixed(1) }}<span v-if="scop.dhw_target_assumed">*</span></span><span v-else>–</span></td>
                        <td><span v-if="scop.combined_spf">{{ scop.combined_spf | toFixed(1) }}</span><span v-else>–</span></td>
                    </tr>
                </table>
                <p class="mb-2" v-if="!mcs031.combined_spf">
                    MCS 031 <span v-tooltip tabindex="0" style="color:#666; cursor:pointer" :title="mcs031_note"><i class="bi bi-info-circle"></i></span> space heating SPF at the {{ mcs031.design_flow }} °C design flow temperature: <b>{{ mcs031.space_spf | toFixed(1) }}</b>. Hot water isn't metered separately on this system, so there is no combined comparison.
                </p>
                <p class="mb-2" v-if="!mcs031.combined_spf && scop">
                    <a :href="path + 'heatpump/view?id=' + scop.model_id" title="SCOP table for this heat pump model">Manufacturer SCOP</a> <span v-tooltip tabindex="0" style="color:#666; cursor:pointer" :title="scop_note"><i class="bi bi-info-circle"></i></span> at the {{ scop.design_flow }} °C design flow temperature: <b>{{ scop.space_scop | toFixed(1) }}</b>.
                </p>
                <p class="mb-2" style="font-size:14px; color:#666" v-if="mcs031.combined_spf && scop && scop.water_scop && scop.dhw_target_assumed">
                    * Hot water target not recorded, {{ scop.dhw_target }} °C assumed.
                </p>
                <p class="mb-2" style="font-size:14px; color:#666" v-if="mcs031.existing_radiators">
                    With existing radiators MCS 031 defaults to a 60 °C flow temperature (SPF {{ mcs031.space_spf_default_flow | toFixed(1) }}) unless a room-by-room heat loss justifies lower.
                </p>
                <p class="mb-0" style="font-size:14px; color:#666" v-if="mcs031_fleet">
                    Fleet ({{ mcs031_fleet.n }} MID-metered {{ mcs031.source.toLowerCase() }} systems): measured {{ mcs031_fleet.mean_measured | toFixed(1) }} vs MCS 031 {{ mcs031_fleet.mean_estimated | toFixed(1) }}.
                </p>
                <p class="mb-0" style="font-size:14px; color:#666" v-if="scop && scop_fleet">
                    Fleet ({{ scop_fleet.n }} MID-metered systems with a manufacturer SCOP): measured {{ scop_fleet.mean_measured | toFixed(1) }} vs manufacturer SCOP {{ scop_fleet.mean_estimated | toFixed(1) }}.
                </p>
            </div>
        </div>

        <div class="card mt-3">
            <h5 class="card-header">Data Coverage</h5>
            <div class="card-body">
                <p>100% is full data coverage, 0% is no data</p>
                <div class="quality-bound">
                <table class="quality">
                    <tr>
                        <td></td>
                        <td v-for="month in monthly">
                        {{ month.timestamp | monthName }}
                        </td>
                    </tr>
                    <tr>
                        <td>Elec</td>
                        <td v-for="month in monthly" :style="{ backgroundColor: qualityColor(month.quality_elec), color: qualityColorText(month.quality_elec) }">
                        {{ month.quality_elec | toFixed(0) }}
                        </td>
                    </tr>
                    <tr>
                        <td>Heat</td>
                        <td v-for="month in monthly" :style="{ backgroundColor: qualityColor(month.quality_heat), color: qualityColorText(month.quality_heat) }">
                            {{ month.quality_heat | toFixed(0) }}
                        </td>
                    </tr>
                    <tr>
                        <td>Flow</td>
                        <td v-for="month in monthly" :style="{ backgroundColor: qualityColor(month.quality_flowT), color: qualityColorText(month.quality_flowT) }">
                            {{ month.quality_flowT | toFixed(0) }}
                        </td>
                    </tr>
                    <tr>
                        <td>Return</td>
                        <td v-for="month in monthly" :style="{ backgroundColor: qualityColor(month.quality_returnT), color: qualityColorText(month.quality_returnT) }">
                            {{ month.quality_returnT | toFixed(0) }}
                        </td>
                    </tr>
                    <tr>
                        <td>Outside</td>
                        <td v-for="month in monthly" :style="{ backgroundColor: qualityColor(month.quality_outsideT), color: qualityColorText(month.quality_outsideT) }">
                            {{ month.quality_outsideT | toFixed(0) }}
                        </td>
                    </tr>
                </tr>
                </table>
            </div>
            </div>
        </div>
    </div>

    <div class="container mt-3" style="max-width:800px">
        <div class="card mt-3" v-if="mode=='edit' && system.id">
            <h5 class="card-header">Reload system data</h5>
            <div class="card-body">
                <p>Manually reload system data from Emoncms dashboard</p>
                <button type="button" class="btn btn-primary" @click="loadstats('recent')" :disabled="disable_loadstats">Load recent</button>
                <button type="button" class="btn btn-warning" @click="loadstats('all')" :disabled="disable_loadstats">Reload all</button>

                <pre id="reload_log" style="display:none; background-color:#300a24; color:#fff; padding:10px; margin-top:20px; border-radius: 5px;"></pre>
            </div>
        </div>
    </div>

    <div class="container mt-3" style="max-width:800px" v-if="mode=='edit' && (session_userid==system.userid || !system.userid)">
        <div class="card mt-3">
            <h5 class="card-header">Select Emoncms.org dashboard</h5>
            <div class="card-body">
                <div v-if="loading_available_apps" class="text-center">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2">Loading available dashboards...</p>
                </div>
                <select v-else class="form-select"  style="width:100%" v-model="new_app_selection" @change="load_app">
                    <option value="">PLEASE SELECT</option>
                    <option v-for="(app,index) in available_apps" :value="app.id" :disabled="app.in_use==1 && app.id!=system.app_id">{{ app.username }}: {{ app.name }} {{ app.in_use_msg }}</option>
                </select>
                <div v-if="readkey_mismatch" class="alert alert-warning mt-3 mb-0">
                    <b>Read API key has changed on Emoncms.org.</b> The key stored here for this app no longer matches the Emoncms.org account. Data loading will fail until it is updated.
                    <div class="mt-2">
                        <button class="btn btn-warning btn-sm" @click="refresh_readkey">Refresh API key</button>
                        <span class="ms-2">then click <b>Save</b> below.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container mt-3" style="max-width:800px" v-if="mode=='edit'">
        <div class="card mt-3">
            <h5 class="card-header">Emoncms.org MyHeatpump app</h5>
            <div class="card-body">
                <p>Each system is linked to an Emoncms.org MyHeatpump app. The app ID, read key, and URL shown here are for configuration validation and admin purposes only, they are not shared publicly.</p>
                <div class="row">
                    <div class="col-4">
                        <div class="input-group mt-3">
                            <span class="input-group-text">App ID</span>
                            <input type="text" class="form-control" v-model="system.app_id" placeholder="App ID" disabled>
                        </div>
                    </div>
                    <div class="col">
                        <div class="input-group mt-3">
                            <span class="input-group-text">Read API Key</span>
                            <input type="text" class="form-control" v-model="system.readkey" placeholder="Read API Key" disabled>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col">
                        <div class="input-group mt-3">
                            <span class="input-group-text">URL</span>
                            <input type="text" class="form-control" v-model="system.url" placeholder="Full app URL" disabled>
                            <a :href="system.url" target="_blank" class="btn btn-primary" v-if="system.url">Open</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- System Photos - View Mode -->
    <div class="container mt-3" style="max-width:800px" v-if="mode=='view' && hasPhotos">
        <div class="card mt-3">
            <h5 class="card-header">System Photos</h5>
            <div class="card-body">
                <div class="photo-gallery">
                    <!-- Outdoor Unit Photo -->
                    <div v-if="getPhotoByType('outdoor_unit')" class="photo-type-section mb-4">
                        <h6 class="photo-section-title">Outdoor Unit</h6>
                        <div class="photo-thumbnail-item" @click="openLightbox(getPhotoIndexByType('outdoor_unit'))">
                            <img :src="selectThumbnail(getPhotoByType('outdoor_unit'), '150')" alt="Outdoor unit" class="gallery-thumbnail">
                            <div class="thumbnail-overlay">
                                <i class="fas fa-expand-alt"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Plant Room Photo -->
                    <div v-if="getPhotoByType('plant_room')" class="photo-type-section mb-4">
                        <h6 class="photo-section-title">Plant Room/Cylinder Cupboard</h6>
                        <div class="photo-thumbnail-item" @click="openLightbox(getPhotoIndexByType('plant_room'))">
                            <img :src="selectThumbnail(getPhotoByType('plant_room'), '150')" alt="Plant room" class="gallery-thumbnail">
                            <div class="thumbnail-overlay">
                                <i class="fas fa-expand-alt"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Other Photos -->
                    <div v-if="getPhotosByType('other').length > 0" class="photo-type-section mb-4">
                        <h6 class="photo-section-title">Other Photos</h6>
                        <div class="photo-thumbnail-grid">
                            <div 
                                class="photo-thumbnail-item" 
                                v-for="(photo, index) in getPhotosByType('other')" 
                                :key="photo.id"
                                @click="openLightbox(getPhotoIndexById(photo.id))"
                            >
                                <img :src="selectThumbnail(photo, '150')" :alt="photo.name" class="gallery-thumbnail">
                                <div class="thumbnail-overlay">
                                    <i class="fas fa-expand-alt"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container" style="max-width:800px" v-if="system.id">
        <div class="row" v-if="system.url!=''">
            <p v-if="mode=='view'">Information about this system.</p>
            <div v-if="mode=='edit'">
                <div class="row align-items-stretch">
                    <div class="col-12 col-sm-6 mt-3">
                        <div class="alert alert-info h-100" role="alert">
                            <h5 class="alert-heading">Making this system public?</h5>
                            <p>Please complete this form to help others interpret the monitored data and enable richer analysis.</p>
                            <p>While we encourage filling out the entire form for comprehensive understanding, you can use the 'Basic & Required' option if time is limited or information is unavailable.</p>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 mt-3">
                        <div class="alert alert-danger h-100" role="alert">
                            <h5 class="alert-heading">Private only?</h5>
                            <p>HeatpumpMonitor can also be used for private systems, fill out as much or as little of the form as you like.</p>
                            <p>The information you provide may still be useful for your own reference and for any support or troubleshooting in the future.</p>
                        </div>    
                    </div>
                </div>


                <hr>
                <div class="row">
                    <div class="col">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" v-model="form_type" value="basic" @change="filter_schema_groups">
                            <label>Basic and required fields</label>
                        </div>
                    </div>
                    <div class="col">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" v-model="form_type" value="full" @change="filter_schema_groups">
                            <label>Full form</label>
                        </div>
                    </div>
                </div>
                
                <hr class="mt-3">
            </div>

            <table class="table mt-3">
                <tbody>
                    <tr>
                        <th style="background-color:#f0f0f0;">Heat pump</th>
                        <td style="background-color:#f0f0f0;"></td>
                        <td style="background-color:#f0f0f0;"></td>
                    </tr>
                    <tr>
                        <td>
                            <span>Manufacturer</span> <span v-if="mode=='edit'" style="color:#aa0000">*</span>
                        </td>
                        <td></td>
                        <td>
                            <div class="input-group" v-if="mode=='edit'">
                                <input id="heatpumpManufacturer" v-model="system.hp_manufacturer" class="form-control" type="text" placeholder="Manufacturer name" required>
                            </div>
                            <span v-if="mode=='view'">{{ system.hp_manufacturer }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <span>Model</span> <span v-if="mode=='edit'" style="color:#aa0000">*</span>
                        </td>
                        <td></td>
                        <td>
                            <div class="input-group" v-if="mode=='edit'">
                                <input id="heatpumpModel" v-model="system.hp_model" class="form-control" type="text" placeholder="Model name" required>
                            </div>
                            <span v-if="mode=='view'">{{ system.hp_model }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <span>Refrigerant</span>
                        </td>
                        <td></td>
                        <td>
                            <select class="form-control" v-if="mode=='edit'" v-model="system.refrigerant">
                                <option value="" v-if="refrigerants.length>1">Select refrigerant...</option>
                                <option v-for="refrigerant in refrigerants" :value="refrigerant">
                                    {{ refrigerant }}
                                </option>
                            </select>
                            <span v-if="mode=='view'">{{ system.refrigerant }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <span>Type</span>
                        </td>
                        <td></td>
                        <td>
                            <select class="form-select" v-if="mode=='edit'" v-model="system.hp_type">
                                <option value="" v-if="types.length>1">Select type...</option>
                                <option v-for="type in types">{{ type }}</option>
                            </select>
                            <span v-if="mode=='view'">{{ system.hp_type }}</span>
                        </td>
                    </tr>        
                    <tr>
                        <td>
                            <span>Badge Capacity (kW)</span> <span v-if="mode=='edit'" style="color:#aa0000">*</span>
                        </td>
                        <td></td>
                        <td>
                            <div class="input-group" v-if="mode=='edit'">
                                <input v-model="system.hp_output" class="form-control" type="number" step="0.1" placeholder="e.g. 5.0" required>
                                <span class="input-group-text">kW</span>
                            </div>
                            <span v-if="mode=='view'">{{ system.hp_output }}</span> <span v-if="mode=='view'" style="color:#666; font-size:14px">kW</span>
                        </td>
                    </tr>
                    <tr>
                        <td><span>Heat pump has backup heater installed and in use</span> <!----></td> 
                        <td><span data-bs-toggle="tooltip" data-bs-placement="top" title="This is an inline electric element that can top up the heat pump output mostly for space heating"><i class="fas fa-question-circle"></i></span></td>
                        <td><span><input type="checkbox" v-model="system.uses_backup_heater"></span> <!----></td>
                    </tr>

                    <tr>
                        <td><span>Hybrid heat pump system (boiler installed and used)</span> <!----></td> 
                        <td><span data-bs-toggle="tooltip" data-bs-placement="top" title="A hybrid system is one that includes a non-electric heating system such as a gas boiler"><i class="fas fa-question-circle"></i></span></td>
                        <td><span><input type="checkbox" v-model="system.hp_hybrid"></span> <!----></td>
                    </tr>        
                </tbody>

                <tbody v-for="group,group_name in filtered_schema_groups">
                    <tr>
                        <th style="background-color:#f0f0f0;">{{ group_name }}</th>
                        <td style="background-color:#f0f0f0;"></td>
                        <td style="background-color:#f0f0f0;"></td>
                    </tr>
                    <tr v-for="(field,key) in group">
                        <td>
                            <span>{{ field.name }}</span> <span v-if="!field.optional && mode=='edit'" style="color:#aa0000">*</span>
                        </td>
                        <td>
                            <span v-if="field.helper" data-bs-toggle="tooltip" data-bs-placement="top" :title="field.helper">
                                <i class="fas fa-question-circle"></i>
                            </span>
                        </td>
                        <td>
                            <span v-if="field.type=='tinyint(1)'">
                                <input type="checkbox" v-model="system[key]" :disabled="mode=='view' || field.disabled" @change="filter_schema_groups">
                            </span>
                            <span v-if="field.type!='tinyint(1)'">
                                <!-- Edit mode text input -->
                                <div class="input-group" v-if="mode=='edit' && !field.options">
                                    <input class="form-control" type="text" v-model="system[key]" @change="filter_schema_groups" :disabled="field.disabled">
                                    <span class="input-group-text" v-if="field.unit">{{ field.unit }}</span>
                                </div>
                                <!-- View mode select input -->
                                <select class="form-control" v-if="mode=='edit' && field.options" v-model="system[key]" @change="filter_schema_groups">
                                    <option v-for="option in field.options">{{ option }}</option>
                                </select>
                                <!-- View mode text -->
                                <span v-if="mode=='view'">{{ system[key] }}</span> <span v-if="mode=='view'" style="color:#666; font-size:14px">{{ field.unit }}</span>
                            </span>
                        </td>
                    </tr>
                </tbody>

            </table>

        </div>
    </div>


    <!-- Photo Lightbox - Using shared template -->
    <?php include "Modules/system/photo_lightbox_template.html"; ?>

    <!-- System Photos - Edit Mode -->
    <div class="container mt-3" style="max-width:800px" v-if="mode=='edit' && system.id">
        <div class="card mt-3">
            <h5 class="card-header">System Photos</h5>
            <div class="card-body">
                <p>Add photos of your heat pump system (maximum 4 images, up to 5MB each). Supported formats: JPG, PNG, WebP.</p>
                
                <!-- Specific Photo Type Boxes -->
                <div class="photo-types-container">
                    <!-- Outdoor Unit Photo -->
                    <div class="photo-type-box" 
                         :class="{ 'has-photo': getPhotoByType('outdoor_unit'), 'drag-active': isDragActiveType === 'outdoor_unit' && !getPhotoByType('outdoor_unit') }"
                         @dragover.prevent="!getPhotoByType('outdoor_unit') && handleTypeDragOver('outdoor_unit')"
                         @dragleave.prevent="!getPhotoByType('outdoor_unit') && handleTypeDragLeave('outdoor_unit')"
                         @drop.prevent="!getPhotoByType('outdoor_unit') && handleTypeDrop('outdoor_unit', $event)"
                         @click="!getPhotoByType('outdoor_unit') && triggerFileSelectForType('outdoor_unit')"
                         :style="{ cursor: getPhotoByType('outdoor_unit') ? 'default' : 'pointer' }">
                        <div v-if="getPhotoByType('outdoor_unit')" class="photo-preview-container">
                            <img :src="selectThumbnail(getPhotoByType('outdoor_unit'), '300')" 
                                 alt="Outdoor unit" 
                                 class="photo-preview-image">
                            <div class="photo-overlay">
                                <button type="button" 
                                        class="btn btn-sm btn-danger photo-remove-btn" 
                                        @click.stop="removePhoto(getPhotoIndexByType('outdoor_unit'))"
                                        title="Remove photo">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                            <div class="photo-label">Outdoor Unit</div>
                        </div>
                        <div v-else class="photo-placeholder">
                            <i class="fas fa-plus fa-2x mb-2"></i>
                            <div class="placeholder-text">Outdoor unit</div>
                            <small class="text-muted">Click or drag photo here</small>
                        </div>
                    </div>

                    <!-- Plant Room Photo -->
                    <div class="photo-type-box" 
                         :class="{ 'has-photo': getPhotoByType('plant_room'), 'drag-active': isDragActiveType === 'plant_room' && !getPhotoByType('plant_room') }"
                         @dragover.prevent="!getPhotoByType('plant_room') && handleTypeDragOver('plant_room')"
                         @dragleave.prevent="!getPhotoByType('plant_room') && handleTypeDragLeave('plant_room')"
                         @drop.prevent="!getPhotoByType('plant_room') && handleTypeDrop('plant_room', $event)"
                         @click="!getPhotoByType('plant_room') && triggerFileSelectForType('plant_room')"
                         :style="{ cursor: getPhotoByType('plant_room') ? 'default' : 'pointer' }">
                        <div v-if="getPhotoByType('plant_room')" class="photo-preview-container">
                            <img :src="selectThumbnail(getPhotoByType('plant_room'), '300')" 
                                 alt="Plant room/cylinder cupboard" 
                                 class="photo-preview-image">
                            <div class="photo-overlay">
                                <button type="button" 
                                        class="btn btn-sm btn-danger photo-remove-btn" 
                                        @click.stop="removePhoto(getPhotoIndexByType('plant_room'))"
                                        title="Remove photo">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                            <div class="photo-label">Plant Room</div>
                        </div>
                        <div v-else class="photo-placeholder">
                            <i class="fas fa-plus fa-2x mb-2"></i>
                            <div class="placeholder-text">Plant room/cylinder cupboard</div>
                            <small class="text-muted">Click or drag photo here</small>
                        </div>
                    </div>
                </div>

                <!-- Other Photos Section -->
                <div class="other-photos-section mt-4">
                    <h6>Other Photos</h6>
                    <div class="other-photos-grid">
                        <!-- Existing Other Photos -->
                        <div class="photo-item" v-for="(photo, index) in getPhotosByType('other')" :key="photo.id">
                            <div class="photo-preview">
                                <img :src="selectThumbnail(photo, '150')" :alt="'Other photo ' + (index + 1)" class="photo-thumbnail">
                                <div class="photo-overlay">
                                    <button type="button" 
                                            class="btn btn-sm btn-danger photo-remove-btn" 
                                            @click="removePhoto(getPhotoIndexById(photo.id))"
                                            title="Remove photo">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="photo-info">
                                <small class="text-muted">{{ photo.name }}</small>
                                <div class="upload-progress" v-if="photo.uploading">
                                    <div class="progress">
                                        <div class="progress-bar" :style="{ width: photo.progress + '%' }"></div>
                                    </div>
                                </div>
                                <div class="upload-status" v-if="photo.uploaded">
                                    <small class="text-success"><i class="fas fa-check"></i> Uploaded</small>
                                </div>
                                <div class="upload-status" v-if="photo.error">
                                    <small class="text-danger"><i class="fas fa-exclamation-triangle"></i> {{ photo.error }}</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Add Other Photos Button/Drop Zone -->
                    <div class="add-other-photos">
                        <button type="button" 
                                class="btn btn-outline-secondary" 
                                @click="show_other_photo_upload = true"
                                v-if="!show_other_photo_upload && system_photos.length < 4">
                            <i class="fas fa-plus"></i> Add Other Photos
                        </button>

                        <!-- Other Photos Drop Zone -->
                        <div class="photo-drop-zone-other" 
                             @dragover.prevent="handleDragOver"
                             @dragleave.prevent="handleDragLeave"
                             @drop.prevent="handleOtherDrop"
                             :class="{ 'drag-active': isDragActive }"
                             v-if="show_other_photo_upload && system_photos.length < 4">
                            <div class="drop-zone-content">
                                <i class="fas fa-cloud-upload-alt fa-2x mb-2" style="color: #6c757d;"></i>
                                <h6>Drag and drop other photos here</h6>
                                <p class="text-muted">or</p>
                                <button type="button" class="btn btn-outline-primary" @click="triggerFileSelectForType('other')">
                                    <i class="fas fa-folder-open"></i> Select Photos
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Hidden file inputs for each type -->
                <input type="file" 
                       ref="outdoorUnitInput" 
                       @change="handleFileSelectForType('outdoor_unit', $event)" 
                       accept="image/jpeg,image/jpg,image/png,image/webp,image/heic,image/heif"
                       style="display: none;">
                <input type="file" 
                       ref="plantRoomInput" 
                       @change="handleFileSelectForType('plant_room', $event)" 
                       accept="image/jpeg,image/jpg,image/png,image/webp,image/heic,image/heif"
                       style="display: none;">
                <input type="file" 
                       ref="otherInput" 
                       @change="handleFileSelectForType('other', $event)" 
                       multiple 
                       accept="image/jpeg,image/jpg,image/png,image/webp,image/heic,image/heif"
                       style="display: none;">

                <div class="alert alert-danger" role="alert" v-if="show_photo_error" v-html="photo_message"></div>
            </div>
        </div>
    </div>


    <br>
    <div style=" background-color:#eee; padding-top:20px; padding-bottom:10px" v-if="mode=='edit' && system.url!=''">
        <div class="container" style="max-width:800px;">
            <?php if ($settings['public_mode_enabled']) { ?>
            <div class="row" v-if="system.id">
                <div class="col">
                    <p><b>Do you want to share this system publicly?</b></p>
                    <p class="text-muted small"><b>Leave unchecked to keep your system private</b>. You can change this setting at any time.</p>
                </div>
                <div class="col">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" v-model="system.share">
                        <label>Yes</label>
                    </div>
                </div>
            </div>
            <div class="row" v-if="admin">
                <div class="col">
                    <p><b>Publish system (Admin only)</b></p>
                </div>
                <div class="col">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" v-model="system.published">
                        <label>Yes</label>
                    </div>
                </div>
            </div>
            <?php } ?>

            <button type="button" class="btn btn-primary" @click="save" :disabled="saving">
                <span v-if="saving">
                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                    Saving...
                </span>
                <span v-if="!saving && system.id">Save</span>
                <span v-if="!saving && !system.id">Get started</span>
            </button>
            <button type="button" class="btn btn-light" @click="cancel" style="margin-left:10px" :disabled="saving">Cancel</button>
            <br><br>

            <div class="alert alert-danger" role="alert" v-if="show_error" v-html="message"></div>
            <div class="alert alert-success" role="alert" v-if="show_success">
                <span v-html="message"></span>
                <button type="button" class="btn btn-light" @click="goToMySystems" v-if="show_success">Back to system list</button>
            </div>
        </div>
    </div>
</div>
<script>

    // set page background color bg-light
    document.body.style.backgroundColor = "#f8f9fa";

    var schema = <?php echo json_encode($schema); ?>;
    // arrange by group
    var schema_groups = {};
    for (var key in schema) {
        if (schema[key].group && schema[key].editable) {
            if (!schema_groups[schema[key].group]) {
                schema_groups[schema[key].group] = {};
            }
            schema_groups[schema[key].group][key] = schema[key];
        }
    }

    let system_stats_monthly = <?php echo json_encode($system_stats_monthly); ?>;
    // covert to by group
    let system_stats_monthly_by_group = {};
    for (var key in system_stats_monthly) {
        let row = system_stats_monthly[key];
        if (row.group) {
            if (system_stats_monthly_by_group[row.group]==undefined) {
                system_stats_monthly_by_group[row.group] = {};
            }
            system_stats_monthly_by_group[row.group][key] = row;
        }
    }

    var reload_interval = null;

    var system = <?php echo json_encode($system_data); ?>;

    var form_type = 'basic';
    if (system.id) {
        form_type = 'full';
    }

    // Reset to these values if model is not set
    var all_refrigerants = ["R290", "R32", "CO2", "R410A", "R210A", "R134A", "R407C", "R454B", "R454C", "R452B"];
    var all_types = ["Air Source", "Ground Source", "Water Source", "Air-to-Air", "Other"];

    var app = new Vue({
        el: '#app',
        mixins: [PhotoLightboxMixin, PhotoUploadMixin],
        data: {
            session_userid: <?php echo $session['userid']; ?>,
            form_type: form_type,
            new_app_selection: '',
            available_apps: [],
            loading_available_apps: false,
            path: path,
            mode: "<?php echo $mode; ?>", // edit, view
            system: system,
            monthly: [],
            all: [],
            stats_period: 'last365',
            stats_periods: [
                {key: 'all', label: 'All'},
                {key: 'last7', label: '7 days'},
                {key: 'last30', label: '30 days'},
                {key: 'last90', label: '90 days'},
                {key: 'last365', label: '365 days'}
            ],
            period_stats: {},
            stats_loading: false,
            estimates: null,
            estimates_expanded: false,
            schema_groups: schema_groups,
            filtered_schema_groups: {},

            show_error: false,
            show_success: false,
            message: '',
            admin: <?php echo $admin ? 'true' : 'false'; ?>,
            saving: false,

            chart_yaxis: 'combined_cop',

            // Compared with other systems
            peers_expanded: true,
            peers_loading: false,
            peer_error: '',
            peer_data: {},
            peer_model: 'dT',
            peer_level_group: null,
            peer_wf_lines: [],
            peer_models: PEER_MODELS,
            peer_model_names: {
                dT: 'Flow − outside',
                dT_heat: 'Flow − outside + annual heat',
                dT_heat_defrost: 'Flow − outside + annual heat + defrost'
            },
            system_stats_monthly_by_group: system_stats_monthly_by_group,
            disable_loadstats: false,

            manufacturers: [],
            heatpump_models: [],
            hp_refrigerant: '',
            hp_type: '',
            hp_capacity: '',
            refrigerants: all_refrigerants,
            types: all_types

        },
        computed: {
            // The entry in available_apps matching the app currently linked to this system
            linked_app() {
                if (!this.system.app_id) return null;
                for (var appx in this.available_apps) {
                    if (this.available_apps[appx].id == this.system.app_id) {
                        return this.available_apps[appx];
                    }
                }
                return null;
            },
            // True when the readkey stored on heatpumpmonitor differs from the
            // current read API key of the emoncms.org account that owns the app
            readkey_mismatch() {
                if (!this.linked_app) return false;
                return this.system.readkey != this.linked_app.readkey;
            },
            current_stats() {
                if (this.stats_period == 'all') return this.all;
                return this.period_stats[this.stats_period];
            },
            has_split() {
                let stats = this.current_stats;
                if (!stats) return false;
                return stats.space_heat_kwh > 0 && stats.water_heat_kwh > 0;
            },
            has_cooling() {
                let stats = this.current_stats;
                if (!stats) return false;
                // Same threshold as the home page: at least 1 kWh of cooling delivered and a valid COP
                return stats.cooling_heat_kwh >= 1 && stats.cooling_cop > 0;
            },
            // Total output across the split rows shown, used for the % share column
            split_heat_total() {
                let stats = this.current_stats;
                if (!stats) return 0;
                let total = 0;
                if (stats.space_heat_kwh > 0) total += stats.space_heat_kwh;
                if (stats.water_heat_kwh > 0) total += stats.water_heat_kwh;
                if (this.has_cooling) total += stats.cooling_heat_kwh;
                return total;
            },
            mcs031() {
                return this.estimates ? this.estimates.mcs031 : null;
            },
            mcs031_note() {
                if (!this.mcs031) return '';
                return 'MCS 031 is a performance estimate method developed by MCS (' + this.mcs031.method + '). '
                    + 'It looks up a seasonal performance factor from the design flow temperature and heat pump type, the same for every make and model, '
                    + 'and divides hot water demand by ' + this.mcs031.water_spf + '. '
                    + 'Fleet figures are averages over public MID-metered systems of the same type with a year of data and metered hot water, updated daily. '
                    + 'Measured figures use the H4 boundary.';
            },
            // Fleet comparison for this system's heat pump type, once there are enough systems to quote
            mcs031_fleet() {
                if (!this.mcs031 || !this.estimates.mcs031_fleet) return null;
                let fleet = this.estimates.mcs031_fleet.by_source[this.mcs031.source];
                return fleet && fleet.n >= 10 ? fleet : null;
            },
            scop() {
                return this.estimates ? this.estimates.scop : null;
            },
            // Dashboard power graph for the coldest day the measured flow temperature comes from
            coldest_day_url() {
                let start = this.system.measured_coldest_day_timestamp;
                if (!(start > 0)) return null;
                return this.path + 'dashboard?id=' + this.system.id + '&mode=power&start=' + start + '&end=' + (start + 86400);
            },
            scop_note() {
                let e = this.scop;
                if (!e) return '';
                let note = 'SCOP declared to MCS for this heat pump model (' + e.model_number + ', ' + e.certification_number + '), average climate. '
                    + 'Space heating is read at the ' + e.design_flow + ' °C design flow temperature, '
                    + 'hot water at the ' + e.dhw_target + ' °C hot water target + 5 K. ';
                if (e.dhw_target_assumed) note += 'The hot water target isn\'t recorded for this system, so ' + e.dhw_target + ' °C is assumed. ';
                note += 'Values are interpolated between the declared temperatures (' + e.scop_min_flow + ' to ' + e.scop_max_flow + ' °C), '
                    + 'with no estimate above ' + e.scop_max_flow + ' °C. '
                    + 'Fleet figures are averages over public MID-metered systems with a year of data and metered hot water, updated daily. '
                    + 'Measured figures use the H4 boundary.';
                return note;
            },
            scop_fleet() {
                let fleet = this.estimates ? this.estimates.scop_fleet : null;
                return fleet && fleet.n >= 10 ? fleet : null;
            },
            // Annual estimates, so only alongside the last 365 days when that period is a full SPF
            show_estimates() {
                return this.mode == 'view' && this.stats_period == 'last365' && this.mcs031
                    && this.current_stats && this.cop_label == 'SPF';
            },
            // Compared with other systems: air source only, as the fits are
            show_peers() {
                return this.mode == 'view' && this.system.id && this.system.hp_type == 'Air Source';
            },
            // Annual heat and defrost share only mean something over a year
            peer_annual() {
                return this.stats_period == 'last365' || this.stats_period == 'all';
            },
            peer_model_shown() {
                return this.peer_annual ? this.peer_model : 'dT';
            },
            peer_period_label() {
                if (this.stats_period == 'all') return 'all data';
                for (var i = 0; i < this.stats_periods.length; i++) {
                    if (this.stats_periods[i].key == this.stats_period) return 'last ' + this.stats_periods[i].label;
                }
                return '';
            },
            peer_group() {
                return this.peer_data[this.stats_period] || null;
            },
            peer_self_features() {
                let s = this.current_stats;
                if (!s || !(s.combined_cop > 0) || !(s.weighted_flowT_minus_outsideT > 0)) return null;
                // Combined cooling kWh is all negative heat: defrost plus any cooling
                let cooling = s.cooling_heat_kwh > 0 ? s.cooling_heat_kwh : 0;
                let defrost = s.combined_cooling_kwh != null ? Math.max(s.combined_cooling_kwh - cooling, 0) : null;
                let f = peer_features(s.combined_cop, s.weighted_flowT_minus_outsideT, s.combined_heat_kwh,
                    defrost, s.combined_data_length / 86400);
                // With more cooling the defrost figure isn't comparable
                if (cooling > PEER_MAX_COOLING_SHARE * s.combined_heat_kwh) f.defrost = null;
                f.id = this.system.id;
                if (s.weighted_prc_carnot > 0) f.prc_carnot = s.weighted_prc_carnot;
                return f;
            },
            // Why this system isn't in the fitted group, if it isn't
            peer_self_excluded() {
                let group = this.peer_group;
                if (!group) return [];
                let reasons = [];
                let sys = this.system, s = this.current_stats;
                if (sys.share === 0 || sys.share === false || sys.published === 0 || sys.published === false) reasons.push('not public');
                if (!sys.mid_metering) reasons.push('not MID metered');
                if (sys.metering_boundary_code != 4) reasons.push(sys.metering_boundary_code ? 'H' + sys.metering_boundary_code + ' metering boundary' : 'no metering boundary set');
                if (sys.data_flag) reasons.push('data issue flag');
                if (s && s.cooling_heat_kwh > PEER_MAX_COOLING_SHARE * s.combined_heat_kwh) reasons.push('cooling more than ' + Math.round(100 * PEER_MAX_COOLING_SHARE) + '% of heat output');
                if (s && s.combined_data_length / 86400 < group.min_days) reasons.push('fewer than ' + group.min_days + ' days of data');
                if (!reasons.length && !group.rows.some(r => r.id == sys.id)) reasons.push('missing figures for this period');
                return reasons;
            },
            peer_results() {
                let group = this.peer_group;
                if (!group) return {};
                let keys = this.peer_annual ? Object.keys(PEER_MODELS) : ['dT'];
                let results = {};
                keys.forEach(key => {
                    let r = peer_analyse(group.rows, this.system.id, this.peer_self_features, key);
                    if (r) results[key] = r;
                });
                return results;
            },
            peer_carnot() {
                return this.peer_result ? peer_carnot_range(this.peer_result.rows) : null;
            },
            // This system's % Carnot, marked on the colour key
            peer_carnot_self() {
                let f = this.peer_self_features;
                return f && f.prc_carnot > 0 ? f.prc_carnot : null;
            },
            peer_carnot_self_pos() {
                let c = this.peer_carnot, v = this.peer_carnot_self;
                if (!c || v == null || !(c.max > c.min)) return 50;
                return Math.min(Math.max(100 * (v - c.min) / (c.max - c.min), 0), 100);
            },
            peer_result() {
                return this.peer_results[this.peer_model_shown] || null;
            },
            // Parts 2 and 3: steady running level and the step by step explanation
            peer_self_row() {
                let g = this.peer_group;
                if (!g) return null;
                return g.rows.find(r => r.id == this.system.id) || g.self_row || null;
            },
            // Outside the group (not MID metered, say), but placed against it from its own row
            peer_self_outside() {
                let g = this.peer_group;
                return !!(g && g.self_row && this.peer_self_excluded.length);
            },
            peer_level_result() {
                let g = this.peer_group;
                if (!g || !this.peer_annual) return null;
                return peer_level_analyse(g.rows, this.system.id, g.self_row);
            },
            peer_level_missing() {
                if (!this.peer_self_row) return 'Not in the fitted group' + (this.peer_self_excluded.length ? ' (' + this.peer_self_excluded.join('; ') + ')' : '') + '.';
                let r = this.peer_self_row;
                if (r.level == null) {
                    let sys = this.system;
                    // steady_episodes_fleet.php only scans public systems
                    if (!r.level_hours && (!sys.share || !sys.published)) {
                        return 'No steady running figure: steady running episodes are only worked out for public systems.';
                    }
                    let h = r.level_hours || 0;
                    let found = h < 0.05 ? 'none' : (h < 1 ? 'under an hour' : (h < 1.5 ? 'about an hour' : 'about ' + Math.round(h) + ' hours'));
                    return 'No steady running figure: this needs 20 hours of steady space heating within the datasheet\'s range, ' +
                        'where flow temperature holds within about 0.05 °C for at least 10 minutes, and we found ' + found + ' over the ' + this.peer_period_label + '. ' +
                        'Some heat pumps adjust all the time and seldom settle like that.';
                }
                if (r.defrost == null) return 'No defrost figure for this period.';
                if (r.standby == null) return 'No standby figure for this period.';
                return '';
            },
            // Highlight groups: all, same make and model, same make, model and size
            peer_level_groups() {
                let res = this.peer_level_result;
                if (!res) return [];
                let sys = this.system;
                let me = { make: sys.hp_manufacturer, model: sys.hp_model, kw: sys.hp_output };
                let mk = peer_group_key(me, false), mks = peer_group_key(me, true);
                let name = [sys.hp_manufacturer, sys.hp_model].filter(x => x).join(' ');
                let self = res.self;
                let defs = [
                    { key: 'all', label: 'All systems', long_label: 'All systems', filter: f => true },
                    { key: 'model', label: 'All ' + name, long_label: name + ', all sizes', filter: f => peer_group_key(f, false) == mk },
                    { key: 'model_kw', label: (+sys.hp_output) + ' kW ' + name, long_label: (+sys.hp_output) + ' kW ' + name, filter: f => peer_group_key(f, true) == mks }
                ];
                return defs.map(d => {
                    let stats = peer_level_group_stats(res.rows, self, d.filter);
                    let n = stats ? stats.n : 0;
                    let others = n - (self && !self.outside && d.filter(self) ? 1 : 0);
                    return Object.assign(d, { n: n, stats: stats, enabled: d.key == 'all' || others >= 3 });
                });
            },
            peer_level_group_shown() {
                let groups = this.peer_level_groups;
                let pick = this.peer_level_group;
                let g = groups.find(x => x.key == pick && x.enabled);
                if (g) return g.key;
                // Default: the narrowest group with enough systems
                for (let i = groups.length - 1; i >= 0; i--) if (groups[i].enabled) return groups[i].key;
                return 'all';
            },
            peer_level_group_label() {
                let g = this.peer_level_groups.find(x => x.key == this.peer_level_group_shown);
                return g ? (g.key == 'all' ? 'Other systems' : 'Other ' + g.long_label) : '';
            },
            peer_explain_result() {
                let g = this.peer_group;
                if (!g || !this.peer_annual) return null;
                return peer_explain(g.rows, this.system.id, g.self_row);
            },
            // Waterfall bars on a common scale, as % of its width: what's explained
            // (solid), then the two parts not explained (hatched grey)
            peer_explain_model_name() {
                let sys = this.system;
                return (+sys.hp_output) + ' kW ' + [sys.hp_manufacturer, sys.hp_model].filter(x => x).join(' ');
            },
            peer_waterfall() {
                let r = this.peer_explain_result;
                if (!r || !r.self) return null;
                let s = r.self, bars = [], v = s.expected;
                let pos = '#2a9d5c', neg = '#d9822b';
                let fmt = x => (x >= 0 ? '+' : '−') + Math.abs(x).toFixed(2);
                let add = (b, value) => { b.from = v; b.value = v + value; b.text = Math.abs(value) < 0.005 ? '0.00' : fmt(value); if (!b.color) b.color = Math.abs(value) < 0.005 ? '#999' : (value >= 0 ? pos : neg); bars.push(b); v += value; };
                let others = s.model_others;
                bars.push({ label: 'Expected from flow − outside temperature', total: true, value: v, color: '#1f77b4', text: v.toFixed(2) });
                add({ label: 'Standby', heading: 'Explained',
                      sub: s.standby_share.toFixed(1) + '% of electricity used with the compressor off' }, s.standby);
                add({ label: 'Annual heat demand' }, s.heat);
                add({ label: 'Defrost' }, s.defrost);
                add({ label: 'Typical of a ' + this.peer_explain_model_name,
                      sub: others ? 'the other ' + others + ' run at ' + s.model_level.toFixed(3) + ' of the datasheet' + (others < 5 ? ' (few, so pulled towards the fleet)' : '')
                                  : 'no others of this make, model and size' }, s.model);
                if (s.has_level) {
                    add({ label: 'In steady running', heading: 'Not explained', color: '#8a8a8a', hatch: 45,
                          sub: s.level.toFixed(3) + ' of the datasheet, against ' + s.model_level.toFixed(3) + ' typical' }, s.steady);
                    add({ label: 'In the rest of the running', color: '#b0b0b0', hatch: -45,
                          sub: 'cycling, hot water, low load' }, s.rest);
                } else {
                    add({ label: 'Not explained', heading: 'Not explained', color: '#8a8a8a', hatch: 45,
                          sub: 'no steady running figure, so it can\'t be split' }, s.unexplained);
                }
                bars.push({ label: 'Measured ' + this.cop_label, total: true, value: s.cop, color: '#e41a1c', text: s.cop.toFixed(2) });
                let vals = [];
                bars.forEach(b => { vals.push(b.value); if (b.from != null) vals.push(b.from); });
                let min = Math.floor((Math.min.apply(null, vals) - 0.1) * 10) / 10, max = Math.ceil((Math.max.apply(null, vals) + 0.1) * 10) / 10;
                let p = x => 100 * (x - min) / (max - min);
                bars.forEach(b => { b.to = p(b.value); if (b.from != null) b.from = p(b.from); });
                return { bars: bars, min: min, max: max };
            },
            peer_explain_summary() {
                let r = this.peer_explain_result;
                if (!r || !r.self) return '';
                let s = r.self;
                let step = key => r.steps.find(x => x.key == key);
                let pct = x => Math.round(100 * x) + '%';
                let sg = x => (x >= 0 ? '+' : '−') + Math.abs(x).toFixed(2);
                let explained = s.standby + s.heat + s.defrost + s.model;
                let txt = 'Flow − outside explains <b>' + pct(step('dT').r2) + '</b> of the spread in ' + this.cop_label +
                    ' across ' + r.n + ' systems; with standby, heat demand, defrost and model <b>' + pct(step('model_level').r2) + '</b>, and with each system\'s steady running ' + pct(step('level').r2) + '. ';
                txt += 'This system is <b>' + sg(s.gap) + '</b> from the line: <b>' + sg(explained) + '</b> explained';
                if (s.explained_share != null && s.explained_share > 0 && s.explained_share <= 1) txt += ' (about ' + pct(s.explained_share) + ')';
                txt += ', <b>' + sg(s.unexplained) + '</b> not' + (s.has_level ? ' (' + sg(s.steady) + ' in steady running, ' + sg(s.rest) + ' elsewhere)' : '');
                txt += s.unexplained_rank != null ? ', a larger unexplained part than ' + Math.round(s.unexplained_rank) + '% of systems.' : '.';
                return txt;
            },
            // Show SPF rather than COP when viewing a period long enough to span a full season
            cop_label() {
                if (this.stats_period != 'all' && this.stats_period != 'last365') return 'COP';
                let stats = this.current_stats;
                if (stats && (stats.combined_data_length / 86400) > 290) return 'SPF';
                return 'COP';
            },
            qualityColor() {
                return function(score) {
                    const hue = (score / 100) * 120; // Map score to hue value (0-120)
                    // if score = 0 grey
                    if (score == 0) return '#ccc';
                    return `hsl(${hue}, 100%, 50%)`; // Convert hue value to HSL color
                }
            },
            qualityColorText() {
                return function(score) {
                    if (score == 0) return '#000'; // Black text for grey background (#ccc has ~80% lightness)
                    
                    // Calculate perceived brightness of the HSL color
                    const hue = (score / 100) * 120; // Same calculation as qualityColor
                    const saturation = 100;
                    const lightness = 50;
                    
                    // Convert HSL to RGB for luminance calculation
                    const c = (1 - Math.abs(2 * lightness/100 - 1)) * saturation/100;
                    const x = c * (1 - Math.abs((hue / 60) % 2 - 1));
                    const m = lightness/100 - c/2;
                    
                    let r, g, b;
                    if (hue >= 0 && hue < 60) {
                        r = c; g = x; b = 0;
                    } else if (hue >= 60 && hue < 120) {
                        r = x; g = c; b = 0;
                    } else if (hue >= 120 && hue < 180) {
                        r = 0; g = c; b = x;
                    } else if (hue >= 180 && hue < 240) {
                        r = 0; g = x; b = c;
                    } else if (hue >= 240 && hue < 300) {
                        r = x; g = 0; b = c;
                    } else {
                        r = c; g = 0; b = x;
                    }
                    
                    r = (r + m) * 255;
                    g = (g + m) * 255;
                    b = (b + m) * 255;
                    
                    // Calculate relative luminance using WCAG formula
                    const luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
                    
                    // Use white text for dark backgrounds (luminance < 0.5), black for light
                    return luminance < 0.5 ? '#fff' : '#000';
                }
            }
        },
        directives: {
            // Bootstrap tooltip for elements Vue adds after page load (opens on hover, or tap via focus)
            tooltip: {
                inserted: function(el) {
                    new bootstrap.Tooltip(el, {placement: 'bottom', customClass: 'tooltip-wide'});
                },
                unbind: function(el) {
                    let tooltip = bootstrap.Tooltip.getInstance(el);
                    if (tooltip) tooltip.dispose();
                }
            }
        },
        filters: {
            monthName: function(timestamp) {
                var date = new Date(timestamp * 1000);
                var month = date.toLocaleString('default', { month: 'short' });
                return month;
            },
            formatDays: function(data_length) {
                // days ago
                var days = data_length / (3600 * 24);
                return Math.round(days);
            },
            toFixed: function(value, decimals) {
                if (value == undefined) return '';
                value = parseFloat(value);
                return value.toFixed(decimals);
            }
        },
        mounted: function() {
            window.addEventListener('resize', () => this.layout_peer_wf());
        },
        // The waterfall's connectors depend on the rendered row positions
        updated: function() {
            this.layout_peer_wf();
        },
        watch: {
            // Redraw the comparison chart when the period, fit or this system's stats change
            peer_result: function() {
                if (this.peers_expanded) this.draw_peers();
            },
            peer_level_group_shown: function() {
                if (this.peers_expanded) this.draw_peer_level();
            },
            stats_period: function() {
                if (this.peers_expanded) this.load_peers();
            }
        },
        methods: {
            // One connector per step, from the centre of a bar's row to the centre of the next,
            // at the running total between them. Only sets the data when it changes, as
            // setting it triggers another update
            layout_peer_wf: function() {
                let el = this.$refs.peer_wf, wf = this.peer_waterfall, lines = [];
                if (el && wf) {
                    let base = el.getBoundingClientRect();
                    let tracks = el.querySelectorAll('.peer-wf-track');
                    for (let i = 0; i + 1 < tracks.length && i + 1 < wf.bars.length; i++) {
                        let a = tracks[i].getBoundingClientRect(), b = tracks[i + 1].getBoundingClientRect();
                        let y1 = a.top + a.height / 2 - base.top, y2 = b.top + b.height / 2 - base.top;
                        lines.push({ x: Math.round(a.left - base.left + a.width * wf.bars[i].to / 100), y: Math.round(y1), h: Math.round(y2 - y1) });
                    }
                }
                if (JSON.stringify(lines) != JSON.stringify(this.peer_wf_lines)) this.peer_wf_lines = lines;
            },
            toggle_peers: function() {
                this.peers_expanded = !this.peers_expanded;
                if (this.peers_expanded) this.load_peers();
            },
            // Comparison group for the current period, fetched once per period
            load_peers: function() {
                let period = this.stats_period;
                if (this.peer_data[period]) { this.draw_peers(); return; }
                this.peers_loading = true;
                this.peer_error = '';
                let to_features = r => {
                    let f = peer_features(r[1], r[2], r[3], r[4], r[5]);
                    f.id = r[0];
                    f.name = r[6];
                    f.prc_carnot = r[7];
                    f.level = r[8] != null ? r[8] : null;
                    f.level_hours = r[9];
                    f.make = r[10];
                    f.model = r[11];
                    f.kw = r[12];
                    f.standby = r[13] != null ? r[13] : null;
                    return Object.freeze(f);
                };
                // This system's own row too, for when it isn't in the group (not MID metered, say)
                let self_req = axios.get(path + 'system/peer_self.json', { params: { id: this.system.id, period: period } })
                    .then(response => response.data && response.data.system ? to_features(response.data.system) : null)
                    .catch(() => null);
                Promise.all([axios.get(path + 'system/peers.json', { params: { period: period } }), self_req])
                    .then(([response, self_row]) => {
                        let d = response.data;
                        if (!d || !d.systems) throw new Error(d && d.message ? d.message : 'No data');
                        let rows = d.systems.map(to_features);
                        if (rows.some(f => f.id == this.system.id)) self_row = null;
                        this.$set(this.peer_data, period, Object.freeze({ min_days: d.min_days, rows: rows, self_row: self_row }));
                        this.peers_loading = false;
                        this.draw_peers();
                    })
                    .catch((error) => {
                        console.log(error);
                        this.peer_error = 'Could not load the other systems.';
                        this.peers_loading = false;
                    });
            },
            draw_peers: function() {
                this.$nextTick(() => {
                    let canvas = document.getElementById('peer_chart');
                    if (!canvas || !this.peers_expanded) return;
                    let sys = this.system;
                    let self_name = sys.hp_output + ' kW ' + sys.hp_model + ', ' + sys.location;
                    draw_peer_chart(canvas, this.peer_result, { self_id: sys.id, self_name: self_name, cop_label: this.cop_label, path: path });
                    this.draw_peer_level();
                });
            },
            draw_peer_level: function() {
                this.$nextTick(() => {
                    let canvas = document.getElementById('peer_level_chart');
                    if (!canvas || !this.peers_expanded) return;
                    let g = this.peer_level_groups.find(x => x.key == this.peer_level_group_shown);
                    draw_peer_level_chart(canvas, this.peer_level_result, {
                        in_group: g ? g.filter : (f => true), cop_label: this.cop_label, path: path
                    });
                });
            },
            select_period: function(period) {
                this.stats_period = period;
                if (period == 'all' || this.period_stats[period] != undefined) return;

                this.stats_loading = true;
                axios.get(path + 'system/stats/' + period + '?id=' + this.system.id)
                    .then((response) => {
                        // Cache result (Vue.set for reactivity on new object keys)
                        this.$set(this.period_stats, period, response.data[this.system.id] || false);
                        this.stats_loading = false;
                    })
                    .catch((error) => {
                        console.log(error);
                        this.stats_loading = false;
                    });
            },
            switch_mode: function(mode) {
                this.mode = mode;
                if (mode == 'edit') {
                    this.$nextTick(() => {
                        this.init_autocomplete();
                    });
                }
            },
            save: function() {
                // Prevent multiple simultaneous saves
                if (this.saving) return;
                
                this.saving = true;
                this.show_error = false;
                this.show_success = false;
                
                // Send data to server using axios, check response for success
                axios.post('save', {
                        id: this.$data.system.id,
                        data: this.$data.system
                    })
                    .then(function(response) {
                        app.saving = false;
                        
                        if (response.data.success) {
                            app.show_success = true;
                            app.show_error = false;
                            app.message = response.data.message;

                            var list_items = "";

                            if (response.data.change_log != undefined) {
                                let change_log = response.data.change_log;
                                // Loop through change log add as list
                                for (var i = 0; i < change_log.length; i++) {
                                    list_items += "<li><b>" + change_log[i]['key'] + "</b> changed from <b>" + change_log[i]['old'] + "</b> to <b>" + change_log[i]['new'] + "</b></li>";
                                }
                            }

                            if (response.data.warning_log != undefined) {
                                let warning_log = response.data.warning_log;
                                // Loop through change log add as list
                                for (var i = 0; i < warning_log.length; i++) {
                                    list_items += "<li>" + warning_log[i]['message'] + "</li>";
                                }
                            }

                            if (list_items) {
                                app.message = "<br><ul>" + list_items + "</ul>";
                            }

                            if (response.data.new_system != undefined && response.data.new_system) {
                                window.location.href = 'edit?id=' + response.data.new_system;
                            }
                        } else {
                            app.show_error = true;
                            app.show_success = false;
                            app.message = response.data.message;

                            if (response.data.error_log != undefined) {
                                let error_log = response.data.error_log;
                                app.message = 'Could not save form data<br><br><ul>';
                                // Loop through change log add as list
                                for (var i = 0; i < error_log.length; i++) {
                                    app.message += "<li><b>" + error_log[i]['key'] + "</b>: " + error_log[i]['message'] + "</li>";
                                }
                                app.message += '</ul>';
                            }
                        }
                    })
                    .catch(function(error) {
                        app.saving = false;
                        app.show_error = true;
                        app.show_success = false;
                        app.message = 'An error occurred while saving. Please try again.';
                        console.error('Save error:', error);
                    });
            },
            cancel: function() {
                window.location.href = path + 'system/list/public';
            },
            goToMySystems: function() {
                window.location.href = path + 'system/list/user';
            },
            loadstats: function(load_mode, show_alert=true) {
                app.disable_loadstats = true;
                axios.get(path + 'system/loadstats?id=' + app.system.id + '&mode=' + load_mode)
                    .then(function(response) {
                        if (show_alert) {
                            alert(response.data.message);
                        }
                        app.disable_loadstats = false;

                        // start periodic check for reload log
                        app.reloadlog();
                        reload_interval = setInterval(function() {
                            app.reloadlog();
                        }, 1000);
                    });
            },
            reloadlog: function() {
                axios.get(path + 'system/reloadlog?id=' + app.system.id)
                    .then(function(response) {
                        if (response.data) {
                            document.getElementById('reload_log').innerHTML = response.data;
                            document.getElementById('reload_log').style.display = 'block';

                            // check for string 'processed monthly systems' in log to stop
                            if (response.data.indexOf('processed monthly systems') > -1) {
                                clearInterval(reload_interval);

                                // stats/all
                                load_monthly_and_all_stats();

                            }
                        }
                    });
            },
            load_app: function() {
                var app_id = app.new_app_selection;
                console.log('Loading app', app_id);

                var selected_app = null;
                for (var appx in app.available_apps) {
                    if (app.available_apps[appx].id == app_id) {
                        selected_app = app.available_apps[appx];
                        app.system.url = selected_app.url;
                        app.system.app_id = selected_app.id;
                        app.system.readkey = selected_app.readkey;
                    }
                }

                this.$nextTick(() => {
                    this.init_autocomplete();
                });

            },

            // Reload app_id, readkey and url for the currently linked app from
            // the available apps list (fetched live from emoncms.org). Used when
            // the user has regenerated their read API key on emoncms.org.
            refresh_readkey: function() {
                if (!this.linked_app) return;
                this.new_app_selection = this.linked_app.id;
                this.load_app();
            },

            init_autocomplete: function() {

                // Initialize autocomplete for heatpump manufacturer
                autocomplete(
                    document.getElementById("heatpumpManufacturer"), 
                    this.manufacturers.map(m => m.name),
                    function(manufacturer) {
                        app.system.hp_manufacturer = manufacturer;
                        app.filter_by_manufacturer();
                    }
                );

                let uniqueHeatpumpNames = [...new Set(this.heatpump_models.map(h => h.name))];

                // Initialize autocomplete for heatpump model
                autocomplete(
                    document.getElementById("heatpumpModel"), 
                    uniqueHeatpumpNames, 
                    function(model) {
                        app.system.hp_model = model;
                        app.filter_refrigerant_and_type();
                    }
                );
            },

            filter_by_manufacturer: function() {
                let uniqueHeatpumpNames = [];
                for (let i = 0; i < this.heatpump_models.length; i++) {
                    if (this.heatpump_models[i].manufacturer_name == this.system.hp_manufacturer) {
                        uniqueHeatpumpNames.push(this.heatpump_models[i].name);
                    }
                }
                uniqueHeatpumpNames = [...new Set(uniqueHeatpumpNames)]; // Remove duplicates
                autocomplete(
                    document.getElementById("heatpumpModel"), 
                    uniqueHeatpumpNames,
                    function(model) {
                        app.system.hp_model = model;
                        app.filter_refrigerant_and_type();
                    }
                );
            },

            filter_refrigerant_and_type: function() {

                // If no model selected, reset refrigerants and type
                if (this.system.hp_model == '') {
                    this.refrigerants = all_refrigerants;
                    this.types = all_types;
                    this.system.refrigerant = '';
                    this.system.hp_type = '';
                    return;
                }

                // Filter refrigerants based on model
                let refrigerants = [];
                let types = [];
                for (let i = 0; i < this.heatpump_models.length; i++) {
                    if (this.heatpump_models[i].name == this.system.hp_model) {
                        refrigerants.push(this.heatpump_models[i].refrigerant);
                        types.push(this.heatpump_models[i].type);
                    }
                }
                refrigerants = [...new Set(refrigerants)];  // Remove duplicates
                types = [...new Set(types)];                // Remove duplicates
                this.refrigerants = refrigerants;
                this.types = types;

                // Set refrigerant and source based on single option or empty
                this.system.refrigerant = refrigerants.length == 1 ? refrigerants[0] : '';
                this.system.hp_type = types.length == 1 ? types[0] : '';
            },

            rules: function() {

                // Only show brine pumps for ground source and water source
                this.schema_groups['Metering']['metering_inc_brine_pumps'].show = (app.system.hp_type == 'Ground Source' || app.system.hp_type == 'Water Source') ? true : false;

		this.schema_groups['Hot water']['dhw_make_model'].show = true;

                switch (app.system.dhw_method) {
                    case 'None':
                        this.schema_groups['Hot water']['dhw_make_model'].show = false;
                    case 'Other':
                    case '':
                        this.schema_groups['Hot water']['cylinder_volume'].show = false;
                        this.schema_groups['Hot water']['legionella_frequency'].show = false;
                        this.system.legionella_frequency = '';
                        break;
                    case "Cylinder with coil":
                        this.schema_groups['Hot water']['cylinder_volume'].show = true;
                        this.schema_groups['Hot water']['legionella_frequency'].show = true;
                        break;
                    case "Cylinder with plate heat exchanger":
                        this.schema_groups['Hot water']['cylinder_volume'].show = true;
                        this.schema_groups['Hot water']['legionella_frequency'].show = true;
                        break;
                    case "Thermal store (heat exchanger on output)":
                        this.schema_groups['Hot water']['cylinder_volume'].show = true;
                        this.schema_groups['Hot water']['legionella_frequency'].show = false;
                        this.system.legionella_frequency = '';
                        break;
                    case "Phase change store": 
                        this.schema_groups['Hot water']['cylinder_volume'].show = false;
                        this.schema_groups['Hot water']['legionella_frequency'].show = false;
                        this.system.legionella_frequency = '';
                        break;
                }

                this.schema_groups['Hot water']['legionella_immersion'].show = (app.system.legionella_frequency != 'Disabled' && app.system.legionella_frequency !='') ? true : false;
                this.schema_groups['Metering']['metering_inc_immersion'].show = (app.system.legionella_immersion) ? true : false;

                // if 'class 1' string in electric meter type
                if (app.system.electric_meter.indexOf('class 1') > -1 && app.system.heat_meter.indexOf('class 2') > -1) {
                    app.system.mid_metering = true;
                } else {
                    app.system.mid_metering = false;
                }

                // If uses_backup_heater, show metering_inc_boost
                this.schema_groups['Metering']['metering_inc_boost'].show = (app.system.uses_backup_heater) ? true : false;

                // If hydraulic seperation, show metering_inc_secondary_heating_pumps
                this.schema_groups['Metering']['metering_inc_secondary_heating_pumps'].show = (app.system.hydraulic_separation!='None' && app.system.hydraulic_separation!='') ? true : false;

                // If heat pump type is Air-to-Air
                if (app.system.hp_type == 'Air-to-Air') {
                    this.schema_groups['Metering']['metering_inc_central_heating_pumps'].show = false;
                    this.schema_groups['Misc']['freeze'].show = false;
                    this.schema_groups['Heat pump']['uses_backup_heater'].show = false;
                    app.system.freeze = 'Not applicable';
                }
                // If hp_type is Ground Source or Water Source, hide freeze
                else if (app.system.hp_type == 'Ground Source' || app.system.hp_type == 'Water Source') {
                    this.schema_groups['Misc']['freeze'].show = false;
                    app.system.freeze = 'Not applicable';
                }
                // If hp_type is Air-to-Water
                else {
                    this.schema_groups['Metering']['metering_inc_central_heating_pumps'].show = true;
                    this.schema_groups['Misc']['freeze'].show = true;
                }
                
                // If Passivhaus insulation then show the Certification selection
                if (app.system.insulation == 'Passivhaus') {
                    this.schema_groups['Property']['passivhaus_certification'].show = true;
                } else {
                    this.schema_groups['Property']['passivhaus_certification'].show = false;
                    app.system.passivhaus_certification = '';
                }

                // IF admin
                if (app.admin) {
                    this.schema_groups['Measurements']['measured_mean_flow_temp_coldest_day'].show = true;
                    this.schema_groups['Measurements']['measured_outside_temp_coldest_day'].show = true;
                }

                // Determine metering boundary code and keep detailed metering info
                app.system.metering_boundary_code = calculate_boundary(app.system);

            },

            filter_schema_groups: function() {

                this.rules();

                var filtered_schema_groups = {};
                for (var group in this.schema_groups) {
                    var group_schema = this.schema_groups[group];
                    var filtered_group_schema = {};
                    var field_count = 0;
                    for (var key in group_schema) {
                        var field = group_schema[key];

                        if (field.show == undefined) field.show = true;

                        if (field.editable && field.show && (this.form_type == 'full' || !field.optional || field.basic)) {
                            filtered_group_schema[key] = field;
                            field_count++;
                        }
                    }
                    if (field_count > 0) {
                        filtered_schema_groups[group] = filtered_group_schema;
                    }
                }
                this.filtered_schema_groups = filtered_schema_groups;
            },

            load_manufacturers: function() {
                $.get(this.path+'manufacturer/list')
                    .done(response => {
                        // Order manufacturers by name alphabetically
                        response.sort((a, b) => a.name.localeCompare(b.name));
                        this.manufacturers = response;

                        app.load_heatpumps();
                    });
            },

            load_heatpumps: function() {
                $.get(this.path+'heatpump/list')
                    .done(response => {
                        app.heatpump_models = response;

                        if (app.mode == 'edit') {
                            app.init_autocomplete();
                        }
                    });
            },

            // Photo upload methods
            triggerFileSelect: function() {
                this.$refs.fileInput.click();
            },

            triggerFileSelectForType: function(photo_type) {
                switch(photo_type) {
                    case 'outdoor_unit':
                        this.$refs.outdoorUnitInput.click();
                        break;
                    case 'plant_room':
                        this.$refs.plantRoomInput.click();
                        break;
                    case 'other':
                        this.$refs.otherInput.click();
                        break;
                }
            },

            // Get photo by type
            getPhotoByType: function(photo_type) {
                return this.system_photos.find(photo => photo.photo_type === photo_type);
            },

            // Get photos by type (for 'other' which can have multiple)
            getPhotosByType: function(photo_type) {
                return this.system_photos.filter(photo => photo.photo_type === photo_type);
            },

            // Get photo index by type
            getPhotoIndexByType: function(photo_type) {
                return this.system_photos.findIndex(photo => photo.photo_type === photo_type);
            },

            // Get photo index by ID
            getPhotoIndexById: function(photo_id) {
                return this.system_photos.findIndex(photo => photo.id === photo_id);
            },

            // Type-specific drag handlers
            handleTypeDragOver: function(photo_type) {
                this.isDragActiveType = photo_type;
            },

            handleTypeDragLeave: function(photo_type) {
                this.isDragActiveType = null;
            },

            handleTypeDrop: function(photo_type, event) {
                this.isDragActiveType = null;
                const files = Array.from(event.dataTransfer.files);
                
                // For specific types (outdoor_unit, plant_room), only allow one file
                if ((photo_type === 'outdoor_unit' || photo_type === 'plant_room') && files.length > 1) {
                    this.showFileError('Please select only one photo for ' + (photo_type === 'outdoor_unit' ? 'outdoor unit' : 'plant room'));
                    return;
                }

                // Check if this type already has a photo (for outdoor_unit and plant_room)
                if ((photo_type === 'outdoor_unit' || photo_type === 'plant_room') && this.getPhotoByType(photo_type)) {
                    this.showFileError('This photo type already has an image. Please remove it first.');
                    return;
                }

                this.processFilesForType(files, photo_type);
            },

            handleOtherDrop: function(event) {
                this.isDragActive = false;
                const files = Array.from(event.dataTransfer.files);
                this.processFilesForType(files, 'other');
            },

            handleFileSelectForType: function(photo_type, event) {
                const files = Array.from(event.target.files);
                this.processFilesForType(files, photo_type);
                // Clear the input
                event.target.value = '';
            },

            processFilesForType: function(files, photo_type) {
                // Filter valid image files
                const validFiles = files.filter(file => {
                    // Check file type
                    if (!this.allowed_types.includes(file.type)) {
                        this.showFileError(`"${file.name}" is not a supported image format.`);
                        return false;
                    }
                    // Check file size
                    if (file.size > this.max_file_size) {
                        this.showFileError(`"${file.name}" is too large. Maximum size is 5MB.`);
                        return false;
                    }
                    return true;
                });

                // For specific types, only allow one file and check if already exists
                if ((photo_type === 'outdoor_unit' || photo_type === 'plant_room')) {
                    if (validFiles.length > 1) {
                        this.showFileError('Please select only one photo for ' + (photo_type === 'outdoor_unit' ? 'outdoor unit' : 'plant room'));
                        return;
                    }
                    if (this.getPhotoByType(photo_type)) {
                        this.showFileError('This photo type already has an image. Please remove it first.');
                        return;
                    }
                }

                // Check if we would exceed max photos
                const totalPhotos = this.system_photos.length + validFiles.length;
                if (totalPhotos > this.max_photos) {
                    const allowedFiles = this.max_photos - this.system_photos.length;
                    this.showFileError(`You can only upload ${allowedFiles} more photo(s). Maximum is ${this.max_photos} photos.`);
                    return;
                }

                // Hide upload area for other photos after selection
                if (photo_type === 'other') {
                    this.show_other_photo_upload = false;
                }

                // Process each valid file
                validFiles.forEach(file => {
                    this.addPhotoWithType(file, photo_type);
                });
            },

            addPhotoWithType: function(file, photo_type) {
                // Create file reader for preview
                const reader = new FileReader();
                reader.onload = (e) => {
                    const photo = {
                        id: Date.now() + Math.random(),
                        file: file,
                        name: file.name,
                        size: file.size,
                        photo_type: photo_type,
                        preview: e.target.result,
                        uploading: false,
                        uploaded: false,
                        progress: 0,
                        error: null
                    };
                    
                    this.system_photos.push(photo);
                    // Auto-upload the photo
                    this.uploadPhoto(photo);
                };
                reader.readAsDataURL(file);
            },

            // Use shared thumbnail selection utility
            selectThumbnail: function(photo, desired_size = '150') {
                return PhotoUtils.selectThumbnail(photo, desired_size, this.path);
            },

            // General drag handlers for other photos drop zone
            handleDragOver: function(event) {
                event.preventDefault();
                this.isDragActive = true;
            },

            handleDragLeave: function(event) {
                event.preventDefault();
                this.isDragActive = false;
            },

            removePhoto: function(index) {
                const photo = this.system_photos[index];
                
                // If photo has an ID, it's been uploaded to server, so delete it
                if (photo.id) {
                    if (confirm('Are you sure you want to delete this photo?')) {
                        axios.post(this.path + 'system/delete-photo?photo_id=' + photo.id)
                            .then(response => {
                                if (response.data.success) {
                                    this.system_photos.splice(index, 1);
                                } else {
                                    alert('Failed to delete photo: ' + response.data.message);
                                }
                            })
                            .catch(error => {
                                alert('Failed to delete photo: ' + (error.response?.data?.message || 'Unknown error'));
                            });
                    }
                } else {
                    // Photo is still being uploaded or failed, just remove from array
                    this.system_photos.splice(index, 1);
                }
            },

            uploadPhoto: function(photo) {
                photo.uploading = true;
                photo.progress = 0;

                // Create FormData for upload
                const formData = new FormData();
                formData.append('photo', photo.file);
                formData.append('system_id', this.system.id);
                formData.append('photo_type', photo.photo_type);

                // Upload to server
                axios.post(this.path + 'system/upload-photo', formData, {
                    headers: {
                        'Content-Type': 'multipart/form-data'
                    },
                    onUploadProgress: (progressEvent) => {
                        photo.progress = Math.round((progressEvent.loaded / progressEvent.total) * 100);
                    }
                })
                .then(response => {
                    photo.uploading = false;
                    if (response.data.success) {
                        photo.uploaded = true;
                        photo.url = response.data.url; // Store relative path
                        photo.id = response.data.image_id; // Store image ID for deletion
                        photo.thumbnails = response.data.thumbnails || []; // Store thumbnail paths
                        
                        // Debug thumbnail generation status
                        if (response.data.thumbnail_generation) {
                            const tg = response.data.thumbnail_generation;
                            console.log(`Thumbnail generation: ${tg.success ? 'SUCCESS' : 'FAILED'}, Count: ${tg.count}`);
                            if (tg.errors) {
                                console.error('Thumbnail errors:', tg.errors);
                            }
                        }
                    } else {
                        photo.error = response.data.message || 'Upload failed. Please try again.';
                    }
                })
                .catch(error => {
                    photo.uploading = false;
                    photo.error = error.response?.data?.message || 'Upload failed. Please try again.';
                }); 
            },

            showFileError: function(message) {
                this.show_photo_error = true;
                this.photo_message = message;
                // Auto-hide error after 5 seconds
                setTimeout(() => {
                    this.show_photo_error = false;
                }, 5000);
            }
        }
    });

    app.filter_schema_groups();
    app.load_manufacturers();

    let first_loadstats = true;
    load_monthly_and_all_stats();
    if (app.show_peers) app.load_peers();

    function load_monthly_and_all_stats() {
        // Invalidate period stats cache, refetch current period if not 'all'
        app.period_stats = {};
        if (app.stats_period != 'all') app.select_period(app.stats_period);

        axios.get(path + 'system/stats/monthly?id=' + app.system.id)
            .then(function(response) {
                app.monthly = response.data;
                // draw_chart();

                // Scroll data coverage table to show newest data (rightmost) by default
                app.$nextTick(() => {
                    const qualityBound = document.querySelector('.quality-bound');
                    if (qualityBound) {
                        qualityBound.scrollLeft = qualityBound.scrollWidth;
                    }
                });
            })
            .catch(function(error) {
                console.log(error);
            });

        if (app.system.id) axios.get(path + 'system/estimates?id=' + app.system.id)
            .then(function(response) {
                app.estimates = response.data.success ? response.data : null;
            })
            .catch(function(error) {
                console.log(error);
            });

        axios.get(path + 'system/stats/all?id=' + app.system.id)
            .then(function(response) {

                // if empty array, loadstats recent
                if (response.data.length == 0 && first_loadstats) {
                    first_loadstats = false;
                    app.loadstats('recent', false);
                }

                app.all = response.data[app.system.id];
            })
            .catch(function(error) {
                console.log(error);
            });
    }

    // Load existing photos for this system
    if (app.system.id) {
        axios.get(path + 'system/photos?id=' + app.system.id)
            .then(function(response) {
                if (response.data.success) {
                    app.system_photos = response.data.photos.map(photo => {
                        return {
                            id: photo.id,
                            photo_type: photo.photo_type || 'other',
                            name: photo.original_filename,
                            url: photo.url, // Store relative path
                            thumbnails: photo.thumbnails || [], // Store thumbnail paths
                            uploading: false,
                            uploaded: true, // Already uploaded
                            progress: 100,
                            error: null,
                            width: photo.width,
                            height: photo.height,
                            file_size: photo.file_size,
                            date_uploaded: photo.date_uploaded
                        };
                    });
                }
                app.show_other_photo_upload = false;
            })
            .catch(function(error) {
                console.log('Error loading photos:', error);
                app.show_other_photo_upload = false;
            });
    } else {
        app.show_other_photo_upload = false;
    }
    
    // Load available apps
    if (app.mode == 'edit') {
        app.loading_available_apps = true;
        axios.get(path + 'system/available')
            .then(function(response) {
                // Add in_use_msg
                for (var appx in response.data) {
                    if (app.system.app_id == response.data[appx].id) {
                        app.new_app_selection = response.data[appx].id;
                        if (app.system.readkey != response.data[appx].readkey) {
                            response.data[appx].in_use_msg = ' (current - API key changed)';
                        } else {
                            response.data[appx].in_use_msg = ' (current)';
                        }
                        continue;
                    }

                    if (response.data[appx].in_use == 1) {
                        response.data[appx].in_use_msg = ' (in use)';
                    } else {
                        response.data[appx].in_use_msg = '';
                    }
                }

                app.available_apps = response.data;
                app.loading_available_apps = false;
                console.log(app.available_apps);
            })
            .catch(function(error) {
                console.log(error);
                app.loading_available_apps = false;
            });
    }

    /**
     * Calculate monitoring boundary (H1-H4) based on system configuration
     * 
     * Based on SEPEMO (Seasonal Performance factor and Monitoring) definitions:
     * H1: Only includes the energy input to the heat pump compressor
     * H2: Includes compressor and source fan(s) or brine pump(s)
     * H3: Includes all energy inputs from H2 plus additional auxiliary energy (backup/immersion heaters)
     * H4: Covers all energy inputs from H3, plus building circulation pump(s) or fans
     * 
     * @param object $system System metadata object
     * @return int Boundary code (1-4)
     */
    function calculate_boundary(system) {
        const value = (key, fallback) => system[key] ?? fallback;
        const enabled = (key) => {
            const v = value(key, 0);
            return v === true || v === 1 || v === '1';
        };

        const type = value('hp_type', '');
        const is_ground_or_water = (type === 'Ground Source' || type === 'Water Source');
        const is_air_to_air = (type === 'Air-to-Air');

        const hydraulic_separation = value('hydraulic_separation', 'None');
        const has_hydraulic_separation = hydraulic_separation !== 'None';

        const brine_pump_metered = is_ground_or_water ? enabled('metering_inc_brine_pumps') : null;
        const primary_pump_metered = enabled('metering_inc_central_heating_pumps');
        const secondary_pumps_metered = has_hydraulic_separation ? enabled('metering_inc_secondary_heating_pumps') : null;

        const immersion_heater_used = enabled('legionella_immersion');
        const immersion_heater_metered = immersion_heater_used ? enabled('metering_inc_immersion') : null;

        const backup_heater_used = enabled('uses_backup_heater');
        const backup_heater_metered = backup_heater_used ? enabled('metering_inc_boost') : null;

        let boundary_code = 4;
        if (has_hydraulic_separation && secondary_pumps_metered === false) boundary_code = 3;
        if (!primary_pump_metered) boundary_code = 3;
        if (immersion_heater_used && immersion_heater_metered === false) boundary_code = 2;
        if (backup_heater_used && backup_heater_metered === false) boundary_code = 2;
        if (is_ground_or_water && brine_pump_metered === false) boundary_code = 1;
        if (is_air_to_air) boundary_code = 2;

        return boundary_code;
     }

</script>
