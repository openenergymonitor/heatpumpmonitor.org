// "Compared with other systems" chart on the system page.
//
// Fits SPF (or COP) across the comparison group from system/peers with
// ordinary least squares on weighted flow minus outside temperature, and
// optionally ln(annual heat) and defrost share, then shows where this system
// sits against the fit. See analysis/performance_prediction/docs/README.md
// (sections 1-2) and measurement_card_metrics.md (section 6) for the models.
//
// With more than one term the chart keeps flow minus outside on the x axis and
// moves each point to what it would be at the group's median annual heat and
// defrost share: y - sum(b_j * (x_j - median_j)). The vertical gap to the line
// is then exactly the system's residual from the full model.

var PEER_MODELS = {
    dT: { label: 'Flow − outside', terms: ['dT'] },
    dT_heat: { label: '+ annual heat', terms: ['dT', 'ln_heat'] },
    dT_heat_defrost: { label: '+ annual heat + defrost', terms: ['dT', 'ln_heat', 'defrost'] }
};

var PEER_COLORS = {
    no_carnot: 'rgba(150, 150, 150, 0.6)',
    line: '#1f77b4',
    band_line: 'rgba(31, 119, 180, 0.35)',
    band_fill: 'rgba(31, 119, 180, 0.08)',
    self: '#e41a1c'
};

// The system list chart's colour scale: Plotly's 10-stop Viridis, points
// coloured by % Carnot and auto-ranged across the group as the list does
var PEER_VIRIDIS = ['#440154','#482878','#3e4989','#31688e','#26828e','#1f9e89','#35b779','#6ece58','#b5de2b','#fde725'];

function peer_viridis(t, alpha) {
    t = Math.min(Math.max(isFinite(t) ? t : 0, 0), 1);
    var pos = t * (PEER_VIRIDIS.length - 1);
    var i = Math.min(Math.floor(pos), PEER_VIRIDIS.length - 2);
    var f = pos - i;
    var hex = function (h, k) { return parseInt(h.substr(1 + 2 * k, 2), 16); };
    var c = [0, 1, 2].map(function (k) {
        return Math.round(hex(PEER_VIRIDIS[i], k) + (hex(PEER_VIRIDIS[i + 1], k) - hex(PEER_VIRIDIS[i], k)) * f);
    });
    return 'rgba(' + c.join(',') + ',' + (alpha == null ? 1 : alpha) + ')';
}

// % Carnot range across the group, for the colour scale and its legend
function peer_carnot_range(rows) {
    var v = rows.map(function (f) { return f.prc_carnot; }).filter(function (x) { return x > 0; });
    if (!v.length) return null;
    return { min: Math.min.apply(null, v), max: Math.max.apply(null, v) };
}

var peer_chart = null;

// Features from period totals. Heat is annualised so that 330 and 365 day
// periods, and the all-time period, compare like for like.
function peer_features(cop, dT, heat_kwh, defrost_kwh, days) {
    var f = { cop: cop, dT: dT, ln_heat: null, defrost: null, heat_mwh: null };
    if (heat_kwh > 0 && days > 0) {
        f.heat_mwh = heat_kwh * 365.25 / days / 1000;
        f.ln_heat = Math.log(f.heat_mwh);
        if (defrost_kwh != null && defrost_kwh >= 0) f.defrost = 100 * defrost_kwh / heat_kwh;
    }
    return f;
}

function peer_median(values) {
    var a = values.slice().sort(function (x, y) { return x - y; });
    var m = Math.floor(a.length / 2);
    return a.length % 2 ? a[m] : (a[m - 1] + a[m]) / 2;
}

// Gauss-Jordan inverse of a small square matrix, null if singular
function peer_invert(m) {
    var n = m.length, a = [];
    for (var i = 0; i < n; i++) {
        a.push(m[i].slice());
        for (var j = 0; j < n; j++) a[i].push(i == j ? 1 : 0);
    }
    for (var c = 0; c < n; c++) {
        var p = c;
        for (var r = c + 1; r < n; r++) if (Math.abs(a[r][c]) > Math.abs(a[p][c])) p = r;
        if (Math.abs(a[p][c]) < 1e-12) return null;
        var tmp = a[c]; a[c] = a[p]; a[p] = tmp;
        var d = a[c][c];
        for (var k = 0; k < 2 * n; k++) a[c][k] /= d;
        for (var r2 = 0; r2 < n; r2++) {
            if (r2 == c) continue;
            var f = a[r2][c];
            if (f == 0) continue;
            for (var k2 = 0; k2 < 2 * n; k2++) a[r2][k2] -= f * a[c][k2];
        }
    }
    return a.map(function (row) { return row.slice(n); });
}

function peer_row_vector(f, terms) {
    var x = [1];
    for (var i = 0; i < terms.length; i++) x.push(f[terms[i]]);
    return x;
}

// Ordinary least squares of cop on the given terms
function peer_fit(rows, terms) {
    var p = terms.length + 1, n = rows.length;
    if (n < p + 5) return null;
    var xtx = [], xty = [];
    for (var i = 0; i < p; i++) { xtx.push(new Array(p).fill(0)); xty.push(0); }
    rows.forEach(function (f) {
        var x = peer_row_vector(f, terms);
        for (var i = 0; i < p; i++) {
            xty[i] += x[i] * f.cop;
            for (var j = 0; j < p; j++) xtx[i][j] += x[i] * x[j];
        }
    });
    var inv = peer_invert(xtx);
    if (!inv) return null;
    var coef = inv.map(function (row) {
        return row.reduce(function (s, v, j) { return s + v * xty[j]; }, 0);
    });

    var mean = rows.reduce(function (s, f) { return s + f.cop; }, 0) / n;
    var ss_res = 0, ss_tot = 0, abs_res = [];
    rows.forEach(function (f) {
        var r = f.cop - peer_dot(coef, peer_row_vector(f, terms));
        f.residual = r;
        ss_res += r * r;
        ss_tot += (f.cop - mean) * (f.cop - mean);
        abs_res.push(Math.abs(r));
    });
    abs_res.sort(function (a, b) { return a - b; });
    var df = n - p;
    // Student t 95th percentile (two-sided 90%), Cornish-Fisher style correction to the normal
    var z = 1.6449, t90 = z + (z * z * z + z) / (4 * df);

    return {
        terms: terms, coef: coef, inv: inv, n: n, df: df, t90: t90,
        s: Math.sqrt(ss_res / df),
        r2: 1 - ss_res / ss_tot,
        within90: abs_res[Math.min(n - 1, Math.floor(0.9 * n))]
    };
}

function peer_dot(a, b) {
    var s = 0;
    for (var i = 0; i < a.length; i++) s += a[i] * b[i];
    return s;
}

// 90% prediction interval half-width for a new system with this feature vector
function peer_interval(fit, x) {
    var q = 0;
    for (var i = 0; i < x.length; i++)
        for (var j = 0; j < x.length; j++) q += x[i] * fit.inv[i][j] * x[j];
    return fit.t90 * fit.s * Math.sqrt(1 + q);
}

// Fit one model and place this system against it. self_features may be
// null (missing terms), in which case only the group is described.
function peer_analyse(peer_rows, self_id, self_features, model_key) {
    var terms = PEER_MODELS[model_key].terms;
    var rows = peer_rows.filter(function (f) {
        return terms.every(function (t) { return f[t] != null && isFinite(f[t]); });
    }).map(function (f) { return Object.assign({}, f); });
    var fit = peer_fit(rows, terms);
    if (!fit) return null;

    // Medians of the terms other than flow minus outside, for the adjusted view
    var medians = {};
    terms.slice(1).forEach(function (t) {
        medians[t] = peer_median(rows.map(function (f) { return f[t]; }));
    });
    var adjust = function (f) {
        var y = f.cop;
        terms.forEach(function (t, i) {
            if (t != 'dT') y -= fit.coef[i + 1] * (f[t] - medians[t]);
        });
        return y;
    };
    var line_x = function (dT) {
        var f = { dT: dT };
        terms.forEach(function (t) { if (t != 'dT') f[t] = medians[t]; });
        return peer_row_vector(f, terms);
    };
    rows.forEach(function (f) { f.adjusted = adjust(f); });

    var result = { model: model_key, fit: fit, rows: rows, medians: medians, line_x: line_x, self: null };

    if (self_features && terms.every(function (t) { return self_features[t] != null && isFinite(self_features[t]); })) {
        var x = peer_row_vector(self_features, terms);
        var predicted = peer_dot(fit.coef, x);
        var gap = self_features.cop - predicted;
        var others = rows.filter(function (f) { return f.id != self_id; });
        var below = others.filter(function (f) { return f.residual < gap; }).length;
        result.self = {
            features: self_features,
            predicted: predicted,
            gap: gap,
            gap_prc: 100 * gap / predicted,
            adjusted: adjust(self_features),
            interval: peer_interval(fit, x),
            percentile: others.length ? 100 * below / others.length : null
        };
    }
    return result;
}

// Draws the gap value beside this system's gap line
var peer_gap_label_plugin = {
    id: 'peer_gap_label',
    afterDatasetsDraw: function (chart) {
        var opt = chart.options.plugins.peer_gap_label;
        if (!opt || !opt.text) return;
        var meta = chart.getDatasetMeta(opt.dataset_index);
        if (!meta || !meta.data || meta.data.length < 2) return;
        var a = meta.data[0], b = meta.data[1];
        var ctx = chart.ctx;
        ctx.save();
        ctx.textBaseline = 'middle';
        ctx.font = 'bold 13px sans-serif';
        var w = Math.max(ctx.measureText(opt.text).width, opt.subtext ? ctx.measureText(opt.subtext).width : 0);
        var x = a.x + 14, align = 'left';
        if (x + w > chart.chartArea.right) { align = 'right'; x = a.x - 14; }
        ctx.textAlign = align;
        var y = a.y;
        // White halo so the labels stay readable over the points
        ctx.strokeStyle = 'rgba(255,255,255,0.9)';
        ctx.lineWidth = 4;
        ctx.lineJoin = 'round';
        var text = function (t, tx, ty) { ctx.strokeText(t, tx, ty); ctx.fillText(t, tx, ty); };
        ctx.fillStyle = opt.color;
        text(opt.text, x, y - 8);
        if (opt.subtext) {
            ctx.font = '11px sans-serif';
            text(opt.subtext, x, y + 8);
        }
        // Fit value beside the blue dot on the line
        if (opt.fit_text && Math.abs(b.y - a.y) > 30) {
            ctx.font = '11px sans-serif';
            ctx.fillStyle = '#1f77b4';
            text(opt.fit_text, x, b.y);
        }
        ctx.restore();
    }
};

function draw_peer_chart(canvas, result, opts) {
    if (peer_chart) { peer_chart.destroy(); peer_chart = null; }
    if (!result) return;

    var fit = result.fit, self = result.self, multi = fit.terms.length > 1;
    var self_id = opts.self_id;
    var dp = 2;

    var carnot = peer_carnot_range(result.rows);
    var peer_points = [], peer_colors = [];
    result.rows.forEach(function (f) {
        if (f.id == self_id) return;
        peer_points.push({ x: f.dT, y: multi ? f.adjusted : f.cop, row: f });
        peer_colors.push(carnot && f.prc_carnot > 0 && carnot.max > carnot.min
            ? peer_viridis((f.prc_carnot - carnot.min) / (carnot.max - carnot.min), 0.75)
            : PEER_COLORS.no_carnot);
    });

    var xs = result.rows.map(function (f) { return f.dT; });
    if (self) xs.push(self.features.dT);
    // Axis rounded out to whole 5 K steps, with the line and band drawn edge to edge
    var min_x = Math.floor(Math.min.apply(null, xs) / 5) * 5;
    var max_x = Math.ceil(Math.max.apply(null, xs) / 5) * 5;
    if (max_x == min_x) max_x += 5;

    var line = [], upper = [], lower = [];
    for (var i = 0; i <= 40; i++) {
        var dT = min_x + (max_x - min_x) * i / 40;
        var x = result.line_x(dT);
        var y = peer_dot(fit.coef, x);
        var h = peer_interval(fit, x);
        line.push({ x: dT, y: y });
        upper.push({ x: dT, y: y + h });
        lower.push({ x: dT, y: y - h });
    }

    var datasets = [
        { type: 'scatter', label: 'peers', data: peer_points, backgroundColor: peer_colors, borderColor: peer_colors, pointRadius: 4, pointHoverRadius: 6, order: 3 },
        { type: 'line', label: 'fit', data: line, borderColor: PEER_COLORS.line, borderWidth: 2, pointRadius: 0, pointHitRadius: 0, fill: false, order: 2 },
        { type: 'line', label: 'band', data: upper, borderColor: PEER_COLORS.band_line, borderWidth: 1, borderDash: [6, 4], pointRadius: 0, pointHitRadius: 0, backgroundColor: PEER_COLORS.band_fill, fill: '+1', order: 2 },
        { type: 'line', label: 'band', data: lower, borderColor: PEER_COLORS.band_line, borderWidth: 1, borderDash: [6, 4], pointRadius: 0, pointHitRadius: 0, fill: false, order: 2 }
    ];

    var gap_index = null;
    if (self) {
        // As in the system reports: red dot with a dashed ring, and a dashed
        // red line down or up to the fit, marked by a small blue dot
        var sy = multi ? self.adjusted : self.features.cop;
        gap_index = datasets.length;
        datasets.push({
            type: 'line', label: 'gap',
            data: [{ x: self.features.dT, y: sy }, { x: self.features.dT, y: sy - self.gap }],
            borderColor: PEER_COLORS.self, borderWidth: 1.5, borderDash: [4, 3],
            pointRadius: [0, 5], pointBackgroundColor: PEER_COLORS.line, pointBorderColor: '#fff', pointBorderWidth: 1.5,
            pointHitRadius: 0, fill: false, order: 1
        });
        // Where the measured value sits before adjustment, when that differs visibly
        if (multi && Math.abs(self.adjusted - self.features.cop) > 0.03) {
            datasets.push({
                type: 'scatter', label: 'self_measured',
                data: [{ x: self.features.dT, y: self.features.cop }],
                backgroundColor: 'rgba(0,0,0,0)', borderColor: PEER_COLORS.self, borderWidth: 1.5,
                pointRadius: 5, pointHoverRadius: 6, order: 0
            });
        }
        datasets.push({
            type: 'scatter', label: 'self_ring',
            data: [{ x: self.features.dT, y: sy }],
            backgroundColor: 'rgba(0,0,0,0)', borderColor: PEER_COLORS.self, borderWidth: 1.5, borderDash: [4, 3],
            pointRadius: 9, pointHoverRadius: 9, pointHitRadius: 0, order: 0
        });
        datasets.push({
            type: 'scatter', label: 'self',
            data: [{ x: self.features.dT, y: sy }],
            backgroundColor: PEER_COLORS.self, borderColor: PEER_COLORS.self, borderWidth: 1,
            pointRadius: 4, pointHoverRadius: 6, order: 0
        });
    }

    var fmt = function (v, d) { return v == null || !isFinite(v) ? '–' : v.toFixed(d); };
    var signed = function (v) { return (v >= 0 ? '+' : '−') + Math.abs(v).toFixed(dp); };
    var describe = function (f, label) {
        var lines = [label];
        lines.push(opts.cop_label + ' ' + fmt(f.cop, 2) + (multi ? ' (adjusted ' + fmt(f.adjusted, 2) + ')' : ''));
        lines.push('Flow − outside ' + fmt(f.dT, 1) + ' K');
        if (f.prc_carnot > 0) lines.push('% Carnot ' + fmt(f.prc_carnot, 1));
        if (f.heat_mwh != null) lines.push('Annual heat ' + fmt(f.heat_mwh, 1) + ' MWh');
        if (fit.terms.indexOf('defrost') != -1) lines.push('Defrost ' + fmt(f.defrost, 1) + '% of heat');
        return lines;
    };

    var y_title = opts.cop_label;
    if (multi) {
        var parts = [Math.exp(result.medians.ln_heat).toFixed(1) + ' MWh/year'];
        if (result.medians.defrost != null) parts.push(result.medians.defrost.toFixed(1) + '% defrost');
        y_title += ' adjusted to ' + parts.join(', ');
    }

    peer_chart = new Chart(canvas, {
        type: 'scatter',
        data: { datasets: datasets },
        plugins: [peer_gap_label_plugin],
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            layout: { padding: { top: 10, right: 10 } },
            interaction: { mode: 'nearest', intersect: true },
            onClick: function (e, items) {
                for (var i = 0; i < items.length; i++) {
                    var raw = items[i].element && items[i].element.$context ? items[i].element.$context.raw : null;
                    if (raw && raw.row) { window.location = opts.path + 'system/view?id=' + raw.row.id; return; }
                }
            },
            onHover: function (e, items) {
                var link = items.some(function (it) { return it.element && it.element.$context && it.element.$context.raw && it.element.$context.raw.row; });
                e.native.target.style.cursor = link ? 'pointer' : 'default';
            },
            plugins: {
                legend: { display: false },
                peer_gap_label: self ? {
                    text: opts.cop_label + ' ' + fmt(self.features.cop, 2) + (multi ? ' (adj. ' + fmt(self.adjusted, 2) + ')' : ''),
                    subtext: signed(self.gap) + ' from the line',
                    fit_text: 'line: ' + fmt(sy - self.gap, 2),
                    color: PEER_COLORS.self, dataset_index: gap_index
                } : null,
                tooltip: {
                    filter: function (item) { return ['peers', 'self', 'self_measured'].indexOf(item.dataset.label) != -1; },
                    callbacks: {
                        title: function () { return ''; },
                        label: function (ctx) {
                            if (ctx.dataset.label == 'peers') {
                                var f = ctx.raw.row;
                                var lines = describe(f, 'System ' + f.id + ': ' + f.name);
                                lines.push('Gap from line ' + signed(f.residual));
                                lines.push('Click to open');
                                return lines;
                            }
                            if (ctx.dataset.label == 'self_measured') {
                                return ['This system, measured ' + opts.cop_label + ' ' + fmt(self.features.cop, 2), 'before adjusting'];
                            }
                            // Same details as the other systems
                            var s = Object.assign({ adjusted: self.adjusted }, self.features);
                            var lines2 = describe(s, 'System ' + self_id + (opts.self_name ? ': ' + opts.self_name : '') + ' (this system)');
                            lines2.push('Gap from line ' + signed(self.gap));
                            return lines2;
                        }
                    }
                }
            },
            scales: {
                x: { type: 'linear', min: min_x, max: max_x, title: { display: true, text: 'Heat-weighted flow − outside temperature (K)' }, grid: { color: '#eee' } },
                y: { type: 'linear', title: { display: true, text: y_title }, grid: { color: '#eee' } }
            }
        }
    });
}
