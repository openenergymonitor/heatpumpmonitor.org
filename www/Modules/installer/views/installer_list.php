<?php
defined('EMONCMS_EXEC') or die('Restricted access');
global $path; 
?>
<script src="<?php echo $path; ?>theme/vendor/vue-2.7.16/vue.min.js" integrity="sha384-YVYXhPGIH/Gmcr0W5Rin4PcpcsG1a4pcdUUod1CnbDEJut7XiUaJtSlNKeRLJBPk"></script>
<script src="<?php echo $path; ?>theme/vendor/jquery-3.6.3/jquery.min.js" integrity="sha384-Ft/vb48LwsAEtgltj7o+6vtS2esTU9PCpDqcXs4OCVQFZu5BqprHtUCZ4kjK+bpE"></script>

<style>
    #installer-app .badge {
        display: inline-block;
        width: 40px;
        height: 22px;
        border-radius: 5px;
        margin-right: 5px;
        margin-top:2px;
    }
    
    /* Mobile responsive adjustments */
    @media (max-width: 767.98px) {
        .url-column {
            display: none !important;
        }
        .table td, .table th {
            padding: 0.5rem 0.25rem;
        }
    }
</style>

<div id="installer-app">
    <div style=" background-color:#f0f0f0; padding-top:20px; padding-bottom:10px">
        <div class="container" style="max-width:1200px;">
            <div style="float:right">
                <button class="btn btn-warning me-2" @click="toggleMode" v-if="admin">
                    <i class="fas fa-exclamation-triangle" v-if="!showUnmatched"></i>
                    <i class="fas fa-list" v-else></i>
                    {{ showUnmatched ? 'Show Registered' : 'Show Unmatched' }}
                </button>
                <button class="btn btn-primary" @click="openAddModal" v-if="admin && !showUnmatched">+ Add Installer</button>
            </div>
            <h2>{{ showUnmatched ? 'Unmatched Installers' : 'Installers' }}</h2>
            <p class="text-muted" v-if="showUnmatched">Installers found in systems but not yet registered in the database.</p>
            
            <div class="row mt-3">
                <div class="col-md-6">
                    <div class="input-group" style="max-width:350px">
                        <span class="input-group-text">Filter</span>
                        <input class="form-control" v-model="filterKey" placeholder="Search installers..." @input="filterInstallers">
                    </div>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" v-model="midMeteringOnly" id="midMeteringFilter">
                        <label class="form-check-label" for="midMeteringFilter">
                            Show only installers with MID metered systems
                        </label>
                    </div>
                    <!-- Mobile: Show count below filter -->
                    <div class="d-md-none mt-2 text-muted">
                        {{ filteredInstallers.length }} installers
                    </div>
                </div>
                <!-- Desktop: Show count on right -->
                <div class="col-md-6 text-end d-none d-md-block">
                    {{ filteredInstallers.length }} installers
                </div>
            </div>
        </div>
    </div>

    <div class="container" style="max-width:1200px;">

        <table class="table mt-3">
            <thead class="table-light">
                <tr>
                    <th @click="sort('name', 'asc')" style="cursor:pointer">Name
                        <i :class="currentSortDir == 'asc' ? 'fa fa-arrow-up' : 'fa fa-arrow-down'" v-if="currentSortColumn=='name'"></i>
                    </th>
                    <th @click="sort('url', 'asc')" style="cursor:pointer" class="url-column d-none d-md-table-cell">URL
                        <i :class="currentSortDir == 'asc' ? 'fa fa-arrow-up' : 'fa fa-arrow-down'" v-if="currentSortColumn=='url'"></i>
                    </th>
                    <th>Logo</th>
                    <th @click="sort('systems', 'desc')" style="cursor:pointer">Systems
                        <i :class="currentSortDir == 'asc' ? 'fa fa-arrow-up' : 'fa fa-arrow-down'" v-if="currentSortColumn=='systems'"></i>
                    </th>
                    <th class="d-none d-sm-table-cell">Color</th>
                    <th v-if="showUnmatched">Possible match</th>
                    <th class="actions-column">
                        <span v-if="admin">Actions</span>
                        <span v-else>View</span>
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="installer in filteredInstallers" :key="installer.id || installer.name" v-if="installer.name">
                    <td>
                        <!-- Mobile: Name as link if URL exists -->
                        <div class="d-md-none">
                            <a v-if="installer.url" :href="installer.url" target="_blank" class="text-decoration-none">
                                {{ installer.name }}
                            </a>
                            <span v-else>{{ installer.name }}</span>
                        </div>
                        <!-- Desktop: Name only -->
                        <div class="d-none d-md-block">
                            {{ installer.name }}
                        </div>
                    </td>
                    <td class="url-column d-none d-md-table-cell">
                        <a v-if="installer.url" :href="installer.url" target="_blank">{{ installer.url }}</a>
                        <span v-else>-</span>
                    </td>
                    <td>
                        <a v-if="installer.logo" :href='installer.url'><img class='logo' :src="path+'theme/img/installers/'+installer.logo"/></a>
                        <span v-else>-</span>
                    </td>
                    <td>{{ midMeteringOnly ? installer.mid_systems : installer.systems }}</td>
                    <td class="d-none d-sm-table-cell">
                        <div class="badge" :style="{backgroundColor: installer.color, color: '#fff'}" :title="installer.color"></div>
                    </td>
                    <td v-if="showUnmatched">
                        <div v-for="match in installer.suggestions || []" :key="match.id" class="mb-1">
                            <button v-if="admin" class="btn btn-outline-primary btn-sm" @click="mergeInstaller(installer, match.id, match.name)" :title="'Rename these systems to ' + match.name">
                                <i class="fas fa-compress-alt"></i> {{ match.name }}
                            </button>
                            <span v-else>{{ match.name }}</span>
                            <small class="text-muted ms-1">{{ match.reason }}</small>
                        </div>
                    </td>
                    <td class="actions-column" :style="{width: admin ? '180px' : '90px'}">
                        <div class="d-flex flex-wrap gap-1">
                            <button v-if="admin && showUnmatched" class="btn btn-success btn-sm" @click="addUnmatchedInstaller(installer)" title="Add to Database">
                                <i class="fas fa-plus" style="color: #ffffff;"></i> 
                                <span class="d-none d-sm-inline">Add</span>
                            </button>
                            <button v-if="admin && showUnmatched" class="btn btn-warning btn-sm" @click="openMergeModal(installer)" title="Merge into a registered installer">
                                <i class="fas fa-compress-alt"></i>
                            </button>
                            <button v-if="admin && !showUnmatched" class="btn btn-secondary btn-sm" @click="openEditModal(installer)" title="Edit">
                                <i class="fas fa-pencil-alt" style="color: #ffffff;"></i>
                            </button>
                            <button v-if="admin && !showUnmatched" class="btn btn-danger btn-sm" @click="deleteInstaller(installer)" title="Delete">
                                <i class="fas fa-trash" style="color: #ffffff;"></i>
                            </button>
                            <a :href="path+'system/list?filter='+encodeURIComponent(installer.name)+'&period=all&minDays=0&errors=1'">
                                <button class="btn btn-primary btn-sm" :title="'View '+installer.name+' systems'">
                                    <i class="fa fa-list-alt" style="color: #ffffff;"></i>
                                </button>
                            </a>
                            <a :href="path+'map?filter='+encodeURIComponent(installer.name)+'&period=all&minDays=0&errors=1'">
                                <button class="btn btn-primary btn-sm" :title="'View '+installer.name+' map'">
                                    <i class="fa fa-map" style="color: #ffffff;"></i>
                                </button>
                            </a>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Merge Installer Modal -->
    <div class="modal fade" id="mergeModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Merge installer</h5>
                    <button type="button" class="close" @click="closeMergeModal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <p>Rename all systems with installer <b>{{ merge.from }}</b> to:</p>
                    <select class="form-select" v-model="merge.to">
                        <option :value="null" disabled>Choose a registered installer</option>
                        <option v-for="r in registeredSorted" :key="r.id" :value="r.id">{{ r.name }}</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" @click="closeMergeModal">Cancel</button>
                    <button type="button" class="btn btn-primary" :disabled="!merge.to" @click="mergeInstaller({name: merge.from}, merge.to, registeredName(merge.to))">Merge</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add/Edit Installer Modal -->
    <div class="modal fade" id="installerModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ isEdit ? 'Edit' : 'Add' }} Installer</h5>
                    <button type="button" class="close" @click="closeModal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form @submit.prevent="saveInstaller">
                        <div class="form-group">
                            <label for="name">Name</label>
                            <input type="text" class="form-control" id="name" v-model="form.name" required>
                        </div>
                        <div class="form-group">
                            <label for="url">URL</label>
                            <input type="url" class="form-control" id="url" v-model="form.url">
                        </div>

                        <div class="form-group mt-3">
                            <label for="color">Logo</label>
                            <div class="row">

                                <div class="col-4 text-center">
                                    <div style="border: 1px solid #ccc; padding: 5px; border-radius: 5px;">
                                        <img v-if="form.logo" :src="path+'theme/img/installers/'+form.logo" style="max-width: 32px; max-height: 32px;" alt="Logo preview">
                                        <span v-else class="text-muted">No logo</span>
                                    </div>  
                                </div>

                                <div class="col-8">
                                    <button type="button" class="btn btn-secondary btn-sm" @click="loadLogo" :disabled="!form.url || loadingLogo">
                                        <span v-if="loadingLogo">Loading...</span>
                                        <span v-else>Fetch Logo from URL</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="form-group mt-3">
                            <label for="color">Color</label>
                            <div class="row">
                                <div class="col-4">
                                    <input type="color" class="form-control" id="color" v-model="form.color" :title="form.color">
                                </div>
                                <div class="col-8">
                                    <button type="button" class="btn btn-secondary btn-sm" @click="getDominantColor" :disabled="!form.logo || loadingColor">
                                        <span v-if="loadingColor">Loading...</span>
                                        <span v-else>Get from Logo</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" @click="closeModal">Cancel</button>
                    <button type="button" class="btn btn-primary" @click="saveInstaller">{{ isEdit ? 'Update' : 'Add' }}</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    new Vue({
        el: '#installer-app',
        data: {
            path: "<?php echo $path; ?>",
            userid: <?php echo $userid; ?>,
            admin: <?php echo $admin; ?>,
            installers: [],
            registered: [],
            merge: { from: '', to: null },
            isEdit: false,
            form: {
                id: null,
                name: '',
                url: '',
                logo: '',
                color: '#cccccc'
            },
            loadingLogo: false,
            loadingColor: false,
            currentSortColumn: "systems",
            currentSortDir: "desc",
            filterKey: "",
            showUnmatched: false,
            midMeteringOnly: false
        },
        computed: {
            registeredSorted() {
                return this.registered.slice().sort((a, b) => a.name.localeCompare(b.name));
            },
            sortedInstallers() {
                return this.installers.slice().sort((a, b) => {
                    let modifier = 1;
                    if (this.currentSortDir == 'desc') modifier = -1;

                    let aValue = a[this.currentSortColumn];
                    let bValue = b[this.currentSortColumn];

                    // When sorting by systems and MID metering is enabled, use mid_systems
                    if (this.currentSortColumn === 'systems' && this.midMeteringOnly) {
                        aValue = a['mid_systems'];
                        bValue = b['mid_systems'];
                    }

                    // Handle null/undefined values
                    if (aValue === null || aValue === undefined) aValue = this.currentSortDir == 'desc' ? -Infinity : Infinity;
                    if (bValue === null || bValue === undefined) bValue = this.currentSortDir == 'desc' ? -Infinity : Infinity;

                    // Convert to numbers if both values are numeric
                    if (!isNaN(aValue) && !isNaN(bValue)) {
                        aValue = Number(aValue);
                        bValue = Number(bValue);
                    }

                    if (aValue < bValue) return -1 * modifier;
                    if (aValue > bValue) return 1 * modifier;
                    return 0;
                });
            },
            filteredInstallers() {
                let filtered = this.sortedInstallers;
                
                // Apply MID metering filter
                if (this.midMeteringOnly) {
                    filtered = filtered.filter(installer => (installer.mid_systems || 0) > 0);
                }
                
                // Apply search filter
                if (!this.filterKey.trim()) {
                    return filtered;
                }
                
                const filterTerms = this.filterKey
                    .split(/[\s,;]+/)
                    .map(term => term.trim().toLowerCase())
                    .filter(term => term.length > 0);
                
                if (filterTerms.length === 0) {
                    return filtered;
                }
                
                return filtered.filter(installer => {
                    return filterTerms.every(term => {
                        const searchableText = [
                            installer.name || '',
                            installer.url || ''
                        ].join(' ').toLowerCase();
                        
                        return searchableText.includes(term);
                    });
                });
            }
        },
        methods: {
            toggleMode() {
                this.showUnmatched = !this.showUnmatched;
                this.loadInstallers();
            },
            addUnmatchedInstaller(installer) {
                this.isEdit = false;
                this.form = {
                    id: null,
                    name: installer.name || '',
                    url: installer.url || '',
                    logo: installer.logo || '',
                    color: installer.color || '#cccccc'
                };
                $('#installerModal').modal('show');
            },
            openMergeModal(installer) {
                const top = (installer.suggestions || [])[0];
                this.merge = { from: installer.name, to: top ? top.id : null };
                if (!this.registered.length) {
                    $.get(this.path + 'installer/list.json').done(res => { this.registered = res; });
                }
                $('#mergeModal').modal('show');
            },
            closeMergeModal() {
                $('#mergeModal').modal('hide');
            },
            registeredName(id) {
                const r = this.registered.find(r => r.id == id);
                return r ? r.name : '';
            },
            mergeInstaller(installer, to_id, to_name) {
                if (!confirm(`Rename every system with installer "${installer.name}" to "${to_name}"?`)) return;
                $.post(this.path + 'installer/merge.json', { from: installer.name, to: to_id })
                    .done(response => {
                        if (response.success) {
                            this.closeMergeModal();
                            this.loadInstallers();
                        } else {
                            alert('Error: ' + (response.message || 'Failed to merge installer'));
                        }
                    })
                    .fail(error => {
                        alert('Error: ' + error.statusText);
                    });
            },
            openAddModal() {
                this.isEdit = false;
                this.resetForm();
                $('#installerModal').modal('show');
            },
            openEditModal(installer) {
                this.isEdit = true;
                this.form = {
                    id: installer.id,
                    name: installer.name || '',
                    url: installer.url || '',
                    logo: installer.logo || '',
                    color: installer.color || '#cccccc'
                };
                $('#installerModal').modal('show');
            },
            closeModal() {
                $('#installerModal').modal('hide');
                this.resetForm();
            },
            resetForm() {
                this.form = {
                    id: null,
                    name: '',
                    url: '',
                    logo: '',
                    color: '#cccccc'
                };
            },
            loadLogo() {
                if (!this.form.url) return;
                
                this.loadingLogo = true;
                $.post(this.path + 'installer/load_logo.json', { url: this.form.url })
                    .done(response => {
                        if (response.success) {
                            this.form.logo = response.logo;
                        } else {
                            alert('Error loading logo: ' + (response.message || 'Failed to load logo'));
                        }
                    })
                    .fail(error => {
                        alert('Error loading logo: ' + error.statusText);
                    })
                    .always(() => {
                        this.loadingLogo = false;
                    });
            },
            getDominantColor() {
                if (!this.form.logo) return;
                
                this.loadingColor = true;
                $.post(this.path + 'installer/get_dominant_color.json', { logo: this.form.logo })
                    .done(response => {
                        if (response.success) {
                            this.form.color = response.color;
                        } else {
                            alert('Error getting dominant color: ' + (response.message || 'Failed to get color'));
                        }
                    })
                    .fail(error => {
                        alert('Error getting dominant color: ' + error.statusText);
                    })
                    .always(() => {
                        this.loadingColor = false;
                    });
            },
            deleteInstaller(installer) {
                if (confirm(`Are you sure you want to delete the installer "${installer.name}"?`)) {
                    $.post(this.path + 'installer/delete.json', { id: installer.id })
                        .done(response => {
                            if (response.success) {
                                this.loadInstallers();
                            } else {
                                alert('Error: ' + (response.message || 'Failed to delete installer'));
                            }
                        })
                        .fail(error => {
                            alert('Error: ' + error.statusText);
                        });
                }
            },
            saveInstaller() {
                const url = this.isEdit ? this.path + 'installer/edit.json' : this.path + 'installer/add.json';
                
                $.post(url, this.form)
                    .done(response => {
                        if (response.success) {
                            this.closeModal();
                            this.loadInstallers();
                        } else {
                            alert('Error: ' + (response.message || 'Failed to save installer'));
                        }
                    })
                    .fail(error => {
                        alert('Error: ' + error.statusText);
                    });
            },
            loadInstallers() {
                const endpoint = this.showUnmatched ? 
                    this.path + 'installer/unmatched.json?system_count=1' : 
                    this.path + 'installer/list.json?system_count=1';
                    
                $.get(endpoint)
                    .done(res => {
                        this.installers = res;
                    });
            },
            sort(column, starting_order) {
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
            },
            filterInstallers() {
                // Filtering is handled by the computed property
                // This method exists for the @input event binding
            },
        },
        mounted() {
            this.loadInstallers();
        }
    });
</script>