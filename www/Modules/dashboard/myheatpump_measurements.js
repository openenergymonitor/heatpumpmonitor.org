// Measurements card: design parameters worked out from the monitoring data,
// set against the system form, then the primary loop and heating system
// volumes, and data checks. The measurements come from system_measurements
// (nightly, scripts/measurements/system_measurements.php), the last 365 days'
// stats and the steady running episodes, loaded when the card opens. The heat
// pump's own water content is still an example value, marked Concept (see
// MEASUREMENTS_PREVIEW and analysis/performance_prediction/docs/system_page_insights.md).

// Example values for measurements not built yet, by the name they are
// expected to have in system_measurements. A real measurement of the same
// name replaces the example and its Concept mark.
var MEASUREMENTS_PREVIEW = {
    // Water inside the heat pump and meter, from the heat pump model table
    unit_water_content: { value: 2.0, unit: "L", details: { source: "datasheet" } }
};

// Fleet figures for comparison. % Carnot: heat-weighted, last 365 days of every
// system with a value between 20 and 80% (system/stats/last365, December 2026),
// 10th, 50th and 90th percentile. Level: 132 validated Arotherm+ systems
// (twins/replay_fleet.csv). To come from a nightly fleet summary
var MEASUREMENTS_FLEET = {
    prc_carnot: { p: [43.5, 48.6, 53.8], n: 844 },
    level: { p: [0.89, 0.964, 1.024], n: 132 },
    // Data checks: the range shaded as most systems, and the scale drawn.
    // Heat meter checks from scripts/feed_scan/pumponly_fleet.sh, 10th to 90th percentile
    meter_k: { fleet: [99.6, 101.2], scale: [92, 104] },     // % of 4150 / 60 (68.9 to 70.0 W per l/min per K)
    pump_only_power: { fleet: [17, 37], scale: [0, 60] },
    standby_power: { fleet: [8, 21], scale: [0, 40] }
};

// Page state for the card: pipe size for the length, whether the flow
// temperature map is shown in its tile (Explore), and the volume shown
var hp_ms_state = { pipe: 28, map_open: false, volume: "system" };

function measurements_card_render() {
    var m = window.system_meta;
    var el = document.getElementById("measurements-block");
    if (!m || !el) return;
    var H = hp_sys, esc = H.esc, has = H.has, num = H.num, fmt = H.fmt, period = H.period, date = H.date,
        chip_date = H.chip_date, pct = H.pct, mv = H.mv, fact_html = H.fact_html;
    var ms = window.system_measurements || {};

    var ROOM = 20;          // assumed room temperature where there is no feed
    var DESIGN_DT = 5;      // assumed design flow - return ΔT (the form has no field)
    var CP_FLOW = 4.15;     // kJ/kg/K, for flow rates, as the measurement script
    // Hydraulic separation on the form: the measured flow rate is the heat pump side
    var separated = has(m.hydraulic_separation) && !/^(none|no)/i.test(m.hydraulic_separation);

    // Measured value, or the example value marked as a preview
    function pv(name) {
        var v = mv(name);
        if (v) return v;
        var p = MEASUREMENTS_PREVIEW[name];
        if (!p) return null;
        var c = JSON.parse(JSON.stringify(p));
        c.preview = true;
        c.details = c.details || {};
        return c;
    }
    function preview_tag(on) {
        return on ? '<span class="hp-ms-preview" title="Example values: this measurement is not built yet">Concept</span>' : '';
    }
    function unit(u) { return '<span class="hp-sys-unit">' + u + '</span>'; }
    // An (i) button whose text shows on hover, or on tap on a touch screen
    // (hp_ms_info, below the card). The text is HTML, built with about()
    function info(html) {
        return html ? '<button type="button" class="hp-ms-info" aria-label="About this" data-info="' + esc(html) + '"><i class="bi bi-info-circle"></i></button>' : '';
    }
    // Info text: a lead sentence, then sections as [heading, text] pairs;
    // a section with no text is left out. Values from the form go through esc()
    function about(lead, sections) {
        return '<p class="hp-ms-pop-lead">' + lead + '</p>' + (sections || []).map(function (s) {
            return s && s[1] ? '<h6>' + s[0] + '</h6><p>' + s[1] + '</p>' : '';
        }).join('');
    }
    // A tile: label (with an info text), headline value and the body below.
    // wide: spans the card
    function tile(label, value_html, value_class, body, info_html, wide) {
        return '<div class="hp-sys-feature' + (wide ? ' is-wide' : '') + '">' +
            '<div class="hp-sys-feature-head"><span class="app-live-label">' + esc(label) + info(info_html) + '</span>' +
            '<span class="hp-sys-feature-value ' + (value_class || '') + '">' + value_html + '</span></div>' + body + '</div>';
    }
    function note_html(note) { return '<div class="hp-sys-feature-note">' + note + '</div>'; }
    function section(title, sub, body) {
        if (!body) return "";
        return '<div class="hp-ms-section"><div class="hp-ms-section-head"><span>' + esc(title) + '</span>' +
            (sub ? '<span class="hp-ms-section-sub">' + sub + '</span>' : '') + '</div>' + body + '</div>';
    }
    // Scale bar: marks placed by value between lo and hi, in the order added.
    // cls: the bar's classes. html(lo_text, hi_text) closes it, with end labels
    // when given
    function scale(lo, hi, cls) {
        var h = '', s;
        function div(c, style, title, inner) {
            h += '<div class="' + c + '" style="' + style + '"' + (title ? ' title="' + esc(title) + '"' : '') + '>' + (inner || '') + '</div>';
            return s;
        }
        function at(v) { return 'left:' + pct(v, lo, hi) + '%'; }
        s = {
            raw: function (html) { h += html; return s; },
            // Shaded from a to b; a plain band unless c is given
            band: function (a, b, c, title) { return div(c || 'hp-sys-scale-band', at(a) + ';width:' + (pct(b, lo, hi) - pct(a, lo, hi)) + '%', title); },
            mark: function (v, c, title) { return div(c, at(v), title); },
            tag: function (v, text, below, title) { return div('hp-sys-scale-tag is-' + (below ? 'below' : 'above'), at(v), title, text); },
            // Measured: a dot, labelled below
            measured: function (v, text, dot_class) { return s.mark(v, 'hp-sys-scale-dot' + (dot_class ? ' ' + dot_class : '')).tag(v, text, true); },
            // From the form: a dashed tick, labelled above
            design: function (v, text) { return s.mark(v, 'hp-sys-scale-tick').tag(v, text); },
            html: function (lo_text, hi_text) {
                return '<div class="' + cls + '">' + h + (lo_text !== undefined ?
                    '<div class="hp-sys-scale-end is-lo">' + lo_text + '</div><div class="hp-sys-scale-end is-hi">' + hi_text + '</div>' : '') + '</div>';
            }
        };
        return s;
    }
    // Small range bar: the fleet's 10th to 90th percentile shaded, this system as a dot
    function range_bar(v, fleet, range, unit_text) {
        var lo = range[0], hi = range[1];
        return '<div class="hp-ms-range" title="This system ' + esc(fmt(v, 2) + unit_text) + '; most systems ' + esc(fmt(fleet[0], 2) + ' to ' + fmt(fleet[1], 2) + unit_text) + '">' +
            '<div class="hp-ms-range-fleet" style="left:' + pct(fleet[0], lo, hi) + '%;width:' + (pct(fleet[1], lo, hi) - pct(fleet[0], lo, hi)) + '%"></div>' +
            (fleet[2] !== undefined ? '<div class="hp-ms-range-mid" style="left:' + pct(fleet[2], lo, hi) + '%"></div>' : '') +
            '<div class="hp-ms-range-dot" style="left:' + pct(v, lo, hi) + '%"></div></div>';
    }
    // Chips for the days behind a measurement, each opening its day: the date,
    // main and a dimmer sub
    function chips(days, f) {
        return days && days.length ? '<div class="hp-sys-chips">' + days.map(f).join('') + '</div>' : '';
    }
    function day_chip(d, main, sub, title, data) {
        return period(d.start, d.end, '<span class="hp-sys-badge">' + chip_date(d.start) + ' · ' + main +
            (sub ? ' <span class="hp-sys-badge-sub">' + sub + '</span>' : '') + '</span>', title, data);
    }
    function hhmm(t) { return new Date(t * 1000).toLocaleTimeString("en-GB", { hour: "2-digit", minute: "2-digit" }); }
    // A peak 4 h window, opening it
    function peak_link(p, text) {
        return period(p.start_time, p.end_time, text,
            date(p.start_time, true) + (p.details && p.details.outsideT !== null ? ", " + p.details.outsideT + " °C outside" : ""));
    }

    // -- Sizing: heat pump output against design and measured heat loss, -----
    // then the heat demand tool (myheatpump_heatdemand.js). Explore spans the card
    function sizing() {
        var hp = num(m.hp_output), max_out = num(m.hp_max_output), design = num(m.heat_loss);
        // Estimated heat demand at the form's design temperature, from the nightly heat loss fit
        var auto = mv("heat_loss_design");
        var meas = auto ? auto.value : null, meas_r = auto && auto.upper !== null ? auto.upper - auto.value : 0;
        // Observed on the coldest days of the last year (the flow temperature card's days)
        var cold = mv("heat_coldest_days"), peak_4h = mv("heat_peak_4h");
        var hd = heatdemand_data, hd_html = hd && (hd.message || (hd.rows && hd.rows.length < 3)) ? '' : heatdemand_html();
        var value = hp ? fmt(hp, 1) + unit("kW heat pump") : '';
        if (!hp || (!design && !meas)) return hd_html ? tile("Sizing", value, "text-hp-heat", hd_html, "", heatdemand_state.open) : "";

        var hi = Math.max(hp, max_out || 0, design || 0, meas ? meas + meas_r : 0,
            peak_4h ? peak_4h.value : 0, cold ? cold.value : 0) * 1.12;

        var bar = scale(0, hi, 'hp-sys-scale').raw('<div class="hp-sys-scale-fill is-heat" style="width:' + pct(hp, 0, hi) + '%"></div>');
        if (max_out && max_out > hp) bar.band(hp, max_out, 'hp-sys-scale-fill is-heat-max');
        if (meas) {
            var a = auto.details || {};
            var how = "Line fitted to " + (a.days || auto.samples) + " days of daily heat against inside - outside temperature difference" +
                (has(a.design_dT) ? ", read off at ΔT " + fmt(a.design_dT, 1) + " K" + (has(a.design_roomT) ? " (" + fmt(a.design_roomT, 1) + " °C inside)" : "") : "") +
                (a.extrapolated ? ", beyond the coldest day" + (has(a.max_dT) ? " (ΔT " + fmt(a.max_dT, 1) + " K)" : "") : "") +
                (auto.upper !== null ? ". 80% range " + fmt(auto.lower, 1) + " to " + fmt(auto.upper, 1) + " kW" : "");
            bar.band(meas - meas_r, meas + meas_r).mark(meas, 'hp-sys-scale-dot')
                .tag(meas, 'Estimated ' + fmt(meas, 1) + ' kW' + (a.extrapolated ? ' (extrapolated)' : ''), true, how);
        }
        if (design) bar.design(design, 'Design ' + fmt(design, 1) + ' kW');
        // Highest of the coldest days (kWh / 24) and highest 4 hours on them
        [[cold, "Highest coldest day"], [peak_4h, "Peak 4 h"]].forEach(function (p) {
            if (p[0]) bar.mark(p[0].value, 'hp-sys-scale-peak', p[1] + ' ' + fmt(p[0].value, 2) + ' kW');
        });

        var note = '', day_chips = '';
        if (cold) {
            // The highest of the coldest days, with its outside temperature, opening that day
            var c = cold.details || {};
            note += 'Highest: <b>' + period(cold.start_time, cold.end_time, fmt(cold.value, 1) + ' kW',
                date(cold.start_time) + ', mean heat output over the day in all modes (' + c.heat_kwh + ' kWh / 24); open with it highlighted', { heatkw: cold.value }) + ' 24 h mean</b>' +
                (has(c.outsideT) ? ' at ' + fmt(c.outsideT, 1) + '°C outside' : '');
            day_chips = chips(c.days, function (d) {
                return day_chip(d, fmt(d.heat_kw, 1) + ' kW', fmt(d.outsideT, 1) + '° out',
                    date(d.start) + ", " + d.heat_kwh + " kWh (" + d.space_kw + " kW space heating), " + d.outsideT + " °C outside (weighted by space heating output; day mean " + d.outsideT_day + " °C)" +
                    (d.heat_4h !== null ? ", highest 4 h " + d.heat_4h + " kW" : ""), { heatkw: d.heat_kw });
            });
            note += day_chips;
        }
        // After the chips, which end the line
        if (peak_4h) note += (note && !day_chips ? '<br>' : '') + 'Peak: <b>' + peak_link(peak_4h, fmt(peak_4h.value, 1) + ' kW') +
            ' 4 h mean</b> on ' + esc(date(peak_4h.start_time, true));

        return tile("Sizing", value, "text-hp-heat", bar.html() + note_html(note) + hd_html, "", heatdemand_state.open);
    }

    // -- Flow temperature: design against measured on the coldest days --------
    function flow() {
        // Space heating flow temperature on the coldest days of the last year, worked out nightly
        var cold = mv("flowT_coldest_days"), peak = mv("flowT_peak_4h");
        var design = num(m.flow_temp);
        var meas = cold ? cold.value : null;
        var map = flowmap();
        if (!design && !meas) return map ? tile("Flow temperature", "", "text-hp-flow", map) : "";
        var c = cold ? cold.details || {} : {};

        var vals = [design, cold ? cold.lower : null, cold ? cold.upper : null, peak ? peak.value : null].filter(function (v) { return v; });
        var lo = Math.floor(Math.min(25, Math.min.apply(null, vals) - 5) / 5) * 5;
        var hi = Math.ceil(Math.max(55, Math.max.apply(null, vals) + 5) / 5) * 5;
        var dot = has(m.design_temp) ? fmt(m.design_temp, 1) + "°C" : "design";

        var bar = scale(lo, hi, 'hp-sys-scale is-flow');
        if (meas) {
            // Band from the lowest to the highest of the coldest days, dot at the highest
            if (cold.lower !== null && cold.upper !== null) bar.band(cold.lower, cold.upper, 'hp-sys-scale-band is-flow', 'Coldest days ' + fmt(cold.lower, 1) + ' to ' + fmt(cold.upper, 1) + '°C');
            bar.measured(meas, 'Measured ' + fmt(meas, 1) + '°C', 'is-flow');
        }
        if (design) bar.design(design, 'Design ' + fmt(design, 1) + '°C');
        if (peak) bar.mark(peak.value, 'hp-sys-scale-peak is-flow', 'Peak 4 h ' + fmt(peak.value, 1) + '°C');

        var note = "Design flow temperature at " + esc(dot) + " outside";
        if (meas) {
            // The highest day, with its own outside temperature, opening that day
            note = 'Highest: ' + period(cold.start_time, cold.end_time, fmt(meas, 1) + '°C', date(cold.start_time) + ', open with the weighted flow temperature highlighted', { flowt: meas, outsidet: c.outsideT }) +
                (has(c.outsideT) ? ' at ' + fmt(c.outsideT, 1) + '°C outside' : '');
            if (design) {
                var d = meas - design;
                note += ', <b>' + fmt(Math.abs(d), 1) + '°C ' + (d < 0 ? 'cooler' : 'warmer') + '</b> than designed at ' + esc(dot);
            }
            // The coldest days, coldest first, each opening its day
            note += chips(c.days, function (d) {
                return day_chip(d, fmt(d.flowT, 1) + '°', fmt(d.outsideT, 1) + '° out',
                    date(d.start) + ", " + d.outsideT + " °C outside (weighted by space heating output; day mean " + d.outsideT_day + " °C), " + d.space_kwh + " kWh space heating" +
                    (d.flowT_4h !== null ? ", highest 4 h " + d.flowT_4h + " °C" : ""), { flowt: d.flowT, outsidet: d.outsideT });
            });
            if (peak) note += 'Peak 4 h: ' + peak_link(peak, '<b>' + fmt(peak.value, 1) + '°C</b>') + ' on ' + esc(date(peak.start_time, true));
            if (!c.dhw_split) note += '<br>No hot water flag: may include cylinder reheats';
        }
        return tile("Flow temperature", fmt(meas || design, 1) + unit('°C ' + (meas ? 'measured' : 'design')), "text-hp-flow",
            bar.html(lo + '°', hi + '°') + note_html(note) + map);
    }

    // -- Outside design temperature: measured 99.6% and 99.0% against the form -
    function outside() {
        var d996 = mv("design_outsideT_996"), d990 = mv("design_outsideT_990");
        var design = has(m.design_temp) ? m.design_temp * 1 : null;
        if (!d996) return tile("Outside design temperature", design !== null ? fmt(design, 1) + unit("°C design") : "–", "text-hp-flow",
            note_html('Needs a complete year of outside temperature' + (design !== null ? '; the form\'s design temperature until then.' : '.')));
        var t996 = d996.value, t990 = d990 ? d990.value : null;
        var det = d996.details || {}, ch = det.coldest_hour;

        var vals = [t996, t990, design, ch ? ch.outsideT : null].filter(function (v) { return v !== null && v !== undefined; });
        var lo = Math.floor(Math.min.apply(null, vals) - 2), hi = Math.ceil(Math.max.apply(null, vals) + 2);
        if (hi - lo < 8) hi = lo + 8;

        var bar = scale(lo, hi, 'hp-sys-scale is-outside');
        if (t990 !== null) bar.band(t996, t990, null, '99.6% to 99.0%').mark(t990, 'hp-sys-scale-peak is-outside', '99.0%: ' + fmt(t990, 1) + '°C');
        bar.measured(t996, '99.6% ' + fmt(t996, 1) + '°C', 'is-outside');
        if (ch) bar.mark(ch.outsideT, 'hp-sys-scale-peak is-cold', 'Coldest hour ' + fmt(ch.outsideT, 1) + '°C');
        if (design !== null) bar.design(design, 'Design ' + fmt(design, 1) + '°C');

        var years = det.blocks && det.blocks.length ? det.blocks.length : null;
        var note = ch ? 'Coldest hour: ' + period(ch.start, ch.end, '<b>' + fmt(ch.outsideT, 1) + '°C</b>', date(ch.start, true)) + ' on ' + esc(date(ch.start, true)) : '';
        return tile("Outside design temperature", fmt(t996, 1) + unit("°C 99.6%"), "hp-ms-cold", bar.html(lo + '°', hi + '°') + note_html(note),
            about("The outside temperature the heating should be designed for, from this location's own weather.", [
                ["99.6%", "Hourly outside temperature is colder than this for <b>35 hours a year</b>." +
                    (t990 !== null ? " The 99.0% figure, <b>" + fmt(t990, 1) + "°C</b>, for 88 hours." : "")],
                ["Data", "From the weather service feed, not a sensor at the house" +
                    (years ? ", over " + years + " complete year" + (years > 1 ? "s" : "") : "") + "."]
            ]));
    }

    // -- Room temperature: on the coldest days, against the typical range while heating
    // From the nightly roomT_coldest_days and roomT_heating (the daily stats'
    // room temperature, days with enough room data). No room feed, no figures
    function room() {
        // Always one decimal place, so 19.0 doesn't read as 19
        function t1(v) { return (+v).toFixed(1); }
        var cold = mv("roomT_coldest_days"), typ = mv("roomT_heating"), pk = mv("roomT_peak_4h"), low = mv("roomT_low_4h");
        if (!cold && !typ) return tile("Room temperature", "–", "text-hp-heat", note_html("No room temperature data in the latest year"));
        var vals = [ROOM];
        [cold, typ, pk, low].forEach(function (x) { if (x) vals.push(x.value, x.lower, x.upper); });
        vals = vals.filter(function (v) { return v !== null && v !== undefined; });
        var lo = Math.floor(Math.min.apply(null, vals) - 2), hi = Math.ceil(Math.max.apply(null, vals) + 2);
        if (hi - lo < 8) hi = lo + 8;

        // The typical range while heating shaded, its median a line; the coldest
        // days' range and mean, and their highest and lowest 4 hours; the heat
        // loss design room temperature
        var bar = scale(lo, hi, 'hp-sys-scale is-room');
        if (typ) bar.band(typ.lower, typ.upper, 'hp-ms-typical', 'While heating: ' + t1(typ.lower) + ' to ' + t1(typ.upper) + '°C, the middle 80% of space heating heat')
            .mark(typ.value, 'hp-ms-typical-mid', 'Median while heating ' + t1(typ.value) + '°C');
        if (cold) {
            if (cold.lower !== null && cold.upper !== null && cold.upper > cold.lower) bar.band(cold.lower, cold.upper);
            bar.measured(cold.value, 'Coldest days ' + t1(cold.value) + '°C', 'is-room');
        }
        if (pk) bar.mark(pk.value, 'hp-sys-scale-peak', 'Highest 4 h ' + t1(pk.value) + '°C');
        if (low) bar.mark(low.value, 'hp-sys-scale-peak is-cold', 'Lowest 4 h ' + t1(low.value) + '°C');
        bar.design(ROOM, 'Design ' + t1(ROOM) + '°C');

        var notes = [];
        if (typ) notes.push('While heating: <b>' + t1(typ.lower) + '–' + t1(typ.upper) + '°C</b>, median ' + t1(typ.value) + '°C');
        // The 4 hour windows with their times, each opening its window
        function win(x, label) {
            return x ? label + ' <b>' + peak_link(x, t1(x.value) + '°C') + '</b> ' + hhmm(x.start_time) + '–' + hhmm(x.end_time) + ' on ' + chip_date(x.start_time) : '';
        }
        var wins = [win(pk, 'Highest 4 h'), win(low, 'lowest')].filter(function (t) { return t; });
        if (wins.length) notes.push(wins.join('; '));
        if (!cold) notes.push('No room temperature data on the coldest days');
        var note = notes.join('<br>');
        return tile("Room temperature", cold ? t1(cold.value) + unit("°C coldest days") : "–", "text-hp-heat",
            bar.html(lo + '°', hi + '°') + note_html(note),
            about("Room temperature from the room sensor: on the coldest days, and its typical range while heating.", [
                ["Coldest days", cold ? "The mean of each day's room temperature on the " + cold.samples + " coldest days of the last year, the same days as the flow temperature tile." : ""],
                ["Highest and lowest 4 h", pk || low ? "The warmest and coolest 4 hours in a row on any of those days, from hourly means. " +
                    "A sunny afternoon or cooking can set the highest as well as heating: the time shows when." : ""],
                ["While heating", typ ? "Each day of the last year weighted by its space heating heat, from " + typ.samples + " days. Shaded: the middle 80% of that heat. Line: the median." : ""],
                ["Design", "The heat demand estimate on the sizing bar is read off at " + ROOM + "°C inside."],
                ["Data", "Days with at least 95% room temperature data only. One sensor, so one room: others can differ."]
            ]));
    }

    // -- Emitter capacity: measured at ΔT50 against what the form implies ------
    function emitters() {
        // From the steady running episodes (signature/list), loaded when the card
        // opens and worked out in the browser (emitter_load)
        var em = window.hp_ms_emitter, e = em && em.e ? em.e : null;
        if (!e) return tile("Emitter capacity", "–", "text-hp-heat", note_html(em && em.message ? esc(em.message) : 'Loading the steady running episodes…'));
        var det = e.details, n = det.exponent;
        // Implied by the form: its heat loss at its design flow temperature,
        // with the assumed flow - return and room temperatures
        var implied = null, mwt = num(m.flow_temp) ? m.flow_temp - DESIGN_DT / 2 : null;
        if (num(m.heat_loss) && mwt && mwt > ROOM + 2) implied = m.heat_loss / Math.pow((mwt - ROOM) / 50, n);
        // Flow temperature these emitters need for the estimated heat loss at
        // design, at the measured coldest days' ΔT
        var hl = mv("heat_loss_design"), dt = mv("dT_coldest_days"), need = null;
        if (hl && dt) need = ROOM + 50 * Math.pow(hl.value / e.value, 1 / n) + dt.value / 2;

        // Distribution of capacity over the episodes, weighted by heat: the KDE
        // on its own grid from 0, cut at the scale's end
        var x_hi = Math.ceil(Math.max(det.x_max, (implied || 0) * 1.1));
        var pts = [], ymax = 0;
        det.curve.x.forEach(function (x, i) { if (x <= x_hi) { pts.push([x, det.curve.d[i]]); if (det.curve.d[i] > ymax) ymax = det.curve.d[i]; } });
        var dist_d = "M0,60 " + pts.map(function (p) { return "L" + fmt(300 * p[0] / x_hi, 1) + "," + fmt(60 - 54 * p[1] / ymax, 1); }).join(" ") + " L300,60 Z";
        var dist = scale(0, x_hi, 'hp-ms-dist').raw('<svg viewBox="0 0 300 60" preserveAspectRatio="none" aria-hidden="true"><path d="' + dist_d + '"/></svg>');
        if (e.lower !== null && e.upper !== null) dist.band(e.lower, e.upper, 'hp-ms-dist-band', '80% of heat: ' + fmt(e.lower, 1) + ' to ' + fmt(e.upper, 1) + ' kW');
        dist.mark(e.value, 'hp-ms-dist-line').tag(e.value, 'Measured ' + fmt(e.value, 1) + ' kW', true);
        if (implied) dist.design(implied, 'Form ' + fmt(implied, 1) + ' kW');

        var note = '';
        var minor = det.peaks.filter(function (p) { return Math.abs(p.kw - e.value) > 1; });
        if (minor.length) note += 'A second peak at ' + minor.map(function (p) { return '<b>' + fmt(p.kw, 1) + ' kW</b> (' + Math.round(100 * p.share) + '% of heat)'; }).join(", ") + ': rooms or a zone switched off.';
        if (implied) note += (note ? '<br>' : '') + 'Form: ' + fmt(m.heat_loss, 1) + ' kW at ' + fmt(m.flow_temp, 0) + '°C flow implies <b>' + fmt(implied, 1) + ' kW</b>.';
        if (need) {
            var cold = mv("flowT_coldest_days");
            note += '<br>For ' + fmt(hl.value, 1) + ' kW at design they need about <b>' + fmt(need, 1) + '°C</b> flow' +
                (cold ? ' (coldest days: ' + fmt(cold.value, 1) + '°C)' : '') + '.';
        }
        note += ' <a href="' + path + 'emitter?id=' + config.id + '" target="_blank" rel="noopener">Emitter explorer</a>';
        return tile("Emitter capacity", fmt(e.value, 1) + unit("kW at ΔT50"), "text-hp-heat",
            dist.html('0', x_hi + ' kW') + note_html(note),
            about("How much heat the emitters give out at a <b>50 K</b> mean water to room difference, the usual radiator rating.", [
                ["Measured", "From " + e.samples + " steady running periods, weighted by heat." +
                    (e.lower !== null ? " 80% of the heat falls within <b>" + fmt(e.lower, 1) + "–" + fmt(e.upper, 1) + " kW</b>." : "")],
                ["Assumed", "Exponent " + n + " (radiators; underfloor heating is nearer 1.1)."],
                ["Form figure", "Worked out from the form's design heat and flow temperature, with " + DESIGN_DT + " K flow − return and a " + ROOM + "°C room."]
            ]));
    }

    // -- Flow rate and flow - return ΔT: measured on the coldest days against design
    // From the nightly dT_coldest_days and flowrate_coldest_days (the daily
    // stats, heat-weighted). Flow rate is implied: heat / (cp × ΔT), so it
    // doesn't depend on the flow meter's units
    function flowrate() {
        var fr = mv("flowrate_coldest_days"), dt = mv("dT_coldest_days");
        if (!fr || !dt) return "";
        var rmin = num(m.hp_min_flowrate), rmax = num(m.hp_max_flowrate);
        // Flow rate the form's heat loss needs at the assumed design ΔT
        var need = num(m.heat_loss) ? m.heat_loss / (CP_FLOW * DESIGN_DT) * 60 : null;

        // Rated range shaded, measured dot and day range, flow rate needed at design ΔT
        var hi = Math.ceil(Math.max(fr.upper || fr.value, rmax || 0, need || 0) * 1.15 / 5) * 5;
        var bar = scale(0, hi, 'hp-sys-scale is-flowrate');
        if (rmin && rmax) bar.band(rmin, rmax, 'hp-ms-rated', 'Rated ' + rmin + ' to ' + rmax + ' l/min (heat pump database)');
        if (fr.lower !== null && fr.upper !== null && fr.upper > fr.lower) bar.band(fr.lower, fr.upper);
        bar.measured(fr.value, 'Measured ' + fmt(fr.value, 1) + ' l/min', 'is-flowrate');
        if (need) bar.design(need, 'Design ' + fmt(need, 1) + ' l/min at ' + DESIGN_DT + ' K');

        var notes = [];
        // A wider ΔT than designed lowers the mean water temperature for the same flow
        if (dt.value > DESIGN_DT + 0.5) notes.push('The wider ΔT puts mean water ' + fmt((dt.value - DESIGN_DT) / 2, 1) + ' K lower for the same flow temperature.');
        // The rated range is shaded on the bar: only said when outside it or at the top
        if (rmin && rmax && (fr.value < rmin || fr.value > rmax * 0.97))
            notes.push('<b>' + (fr.value < rmin ? 'Below' : 'At the top of') + ' the rated range</b> (' + rmin + '–' + rmax + ' l/min).');
        var note = notes.join('<br>') + chips(fr.details.days, function (d) {
            return day_chip(d, fmt(d.flowrate, 1) + ' l/min · ' + fmt(d.dT, 1) + ' K', '',
                date(d.start) + ', ' + d.outsideT + ' °C outside. Open with the heat-weighted flow, return and heat highlighted',
                { dt: d.dT, flowrate: d.flowrate, hkw: d.heat_kw });
        });
        return tile("Flow rate and ΔT", fmt(fr.value, 1) + unit("l/min, " + fmt(dt.value, 1) + " K"), "text-hp-flow",
            bar.html('0', hi + ' l/min') + note_html(note),
            about("Flow rate and the flow − return difference (ΔT) when it is cold.", [
                ["Measured", "The 3 coldest days, weighted by heat output (all modes, hot water included): <b>" +
                    fmt(dt.value, 1) + " K</b> flow − return" + (dt.lower !== null && dt.upper !== null && dt.upper > dt.lower ? " (days " + fmt(dt.lower, 1) + "–" + fmt(dt.upper, 1) + " K)" : "") + "."],
                ["Flow rate", "Worked out as heat ÷ (cp × ΔT) from the daily stats, both weighted by heat. Not read from the flow meter, whose units differ between systems." +
                    (separated ? " With hydraulic separation this is the heat pump side; the emitter side can differ." : "")],
                ["Design", "The form's heat loss at " + DESIGN_DT + " K: the form has no design ΔT, so it is assumed."],
                ["On the bar", rmin && rmax ? "Shaded: the rated range for this model, " + rmin + "–" + rmax + " l/min." : ""]
            ]));
    }

    // -- Efficiency ------------------------------------------------------------
    // Last 365 day stats, loaded by myheatpump.js for the totals card, else
    // here (last365_load); the card is drawn again when they arrive
    function last365() {
        if (window.totals && window.totals.last365) return window.totals.last365;
        if (window.hp_ms_last365) return window.hp_ms_last365;
        last365_load();
        return null;
    }

    // A row of the % of Carnot tile: label with info,
    // note, and the value with a fleet range bar
    function eff_row(label_html, note, value_html, bar) {
        return '<div class="hp-ms-eff-row"><div>' + label_html + '<div class="hp-ms-check-note">' + note + '</div></div>' +
            '<div class="hp-ms-check-value"><span>' + value_html + '</span>' + (bar || '') + '</div></div>';
    }

    // % of Carnot, weighted by heat output, against the fleet; then the level
    // against the datasheet
    function carnot() {
        var t = last365();
        if (!t && window.hp_last365_loaded) return "";
        if (!t) return tile("% of Carnot", unit("loading"), "", note_html('Loading the last 365 days'));
        var prc = num(t.weighted_prc_carnot), heat = num(t.weighted_kwh_heat_running), elec = num(t.weighted_kwh_elec_running), carnot_elec = num(t.weighted_kwh_carnot_elec);
        if (!prc || !heat || !elec || !carnot_elec) return "";
        var F = MEASUREMENTS_FLEET.prc_carnot, f = F.p, cop = heat / elec, ideal = heat / carnot_elec;
        var flowT = num(t.weighted_flowT), outT = num(t.weighted_outsideT);
        var label = '<div class="hp-ms-check-label">Against the ideal' +
            info(about('COP as a share of the ideal (Carnot) COP at the same flow and outside temperatures. ' +
                'Taking the temperatures out shows how well the heat pump turns lift into heat.', [
                ['Measured', 'Weighted by heat output, over the last 365 days.'],
                ['Ideal COP', 'Uses flow + 2 K and outside − 6 K, for the temperatures the refrigerant works at.'],
                ['On the bar', 'Shaded: the middle 80% of ' + F.n + ' systems. Line: the median.']
            ])) + '</div>';
        var rows = eff_row(label, 'COP ' + cop.toFixed(2) + ' of an ideal ' + ideal.toFixed(1) +
            (flowT !== null && outT !== null ? ' at ' + fmt(flowT, 1) + '°C flow, ' + fmt(outT, 1) + '°C outside' : ''),
            prc.toFixed(1) + unit("%"), range_bar(prc, [f[0], f[2], f[1]], [25, 65], "%"));
        return tile("% of Carnot", prc.toFixed(1) + unit("%"), "text-hp-cop", rows + level_row());
    }

    // Level against the datasheet, from the steady running episodes (loaded
    // with the emitter tile). Other makes are measured against the Arotherm+
    // fit too, as a common benchmark like % of Carnot. Until the episodes
    // load, or when there are too few, the row says why
    function level_row() {
        var L = window.hp_ms_level, F = MEASUREMENTS_FLEET.level;
        var arotherm = /arotherm/i.test((m.hp_manufacturer || "") + " " + (m.hp_model || ""));
        var make = [m.hp_manufacturer, m.hp_model].filter(has).join(" ") || "this heat pump";
        var label = '<div class="hp-ms-check-label">Against the datasheet' +
            info(about('COP ÷ the Arotherm+ datasheet COP at the same flow and outside temperatures and output. It shows the gap, not its cause.', [
                ['Measured', 'Steady space heating only: 30–70 rps, flow 25–45°C.'],
                ['Other makes', !arotherm ? 'For ' + esc(make) + ' the Arotherm+ datasheet is a common benchmark, like % of Carnot.' : ''],
                ['On the bar', 'Shaded: the middle 80% of ' + F.n + ' Arotherm+ systems. Line: the median.']
            ])) + '</div>';
        if (!(L && L.value)) return eff_row(label, L && L.message ? esc(L.message) : 'Loading the steady running episodes…', '–');
        var fl = F.p, v = L.value;
        var gap = Math.abs(Math.round(100 * (1 / v - 1))) + '% ' + (v < 1 ? 'more' : 'less') + ' electricity for the same heat';
        return eff_row(label, gap + ', ' + fmt(L.hours, 0) + ' h steady running', v.toFixed(2), range_bar(v, [fl[0], fl[2], fl[1]], [0.7, 1.1], ""));
    }

    // -- Flow temperature against outside temperature, weighted by heat --------
    // The map, in the Flow temperature tile under the coldest days: a heading
    // with the inferred design flow temperature and Explore, which opens the map
    function flowmap() {
        var map = flowmap_build(mv);
        if (!map) return "";
        // With more than one band run in the cold, the value is the highest: listed on hover
        var inf = mv("flowT_design_inferred"), inf_html = "";
        if (inf) {
            var idt = inf.details || {}, bands = idt.bands || [];
            inf_html = '<span class="hp-ms-subhead-value"' + (bands.length > 1 ? ' title="Highest of ' + bands.map(function (b) { return fmt(b.flowT, 1) + '°'; }).join(', ') + ' run in the cold"' : '') + '>' +
                '<b>' + fmt(inf.value, 1) + '°C</b> at ' + fmt(idt.design_outsideT, 1) + '°C</span>';
        }
        var open = hp_ms_state.map_open;
        var head = '<div class="hp-ms-subhead hp-hd-head"><span>Flow temperature map' +
            info(about('Space heating delivered at each flow and outside temperature.', [
                ['Data', '10 s data below ' + FLOWMAP_MAX_OUTSIDE + '°C outside, ' + map.n + ' days in the last year.'],
                ['Reading the map', 'Colour is scaled within each outside temperature; the bars above show the heat at each. ' +
                    'Dots: the most common flow temperature at each outside temperature.'],
                ['Beside the heading', inf ? 'The design flow temperature the dots point to: followed along a line through them to the design outside temperature.' : '']
            ])) +
            inf_html + '</span><div class="btn-group app-segmented"><button type="button" class="btn' + (open ? ' active' : '') + '" data-ms-map-toggle aria-expanded="' + open + '" title="' +
            (open ? 'Close the map' : 'Show the map of flow against outside temperature') + '"><i class="bi bi-arrows-angle-' + (open ? 'contract' : 'expand') + '"></i> <span>' +
            (open ? 'Close' : 'Explore') + '</span></button></div></div>';
        if (!open) return '<div class="hp-ms-map-block is-closed">' + head + '</div>';
        return '<div class="hp-ms-map-block">' + head + '<div class="hp-ms-map-top">' +
            '<div class="hp-ms-map-legend"><span>Less</span><span class="hp-ms-map-ramp"></span><span>More heat at each outside temperature</span></div></div>' +
            '<div id="hp-ms-map" class="hp-ms-map"><canvas role="img" aria-label="Space heating delivered at each flow and outside temperature"></canvas><div class="hp-ms-tip" hidden></div></div></div>';
    }

    // -- Volume: the heating system or the primary loop, one tile with a toggle
    // From the nightly scan: system_volume from the warm-up after space heating
    // starts, loop_volume from sharp return temperature falls (mostly hot water
    // switch-overs). Each a bar from 0: a faint dot per event (the latest, up
    // to 200; any beyond the scale at its end), the middle 80% shaded, the median a dot
    function volumes() {
        var sv = mv("system_volume"), vol = mv("loop_volume");
        if (!sv && !vol) return "";
        // Heating system or primary loop, whichever is measured if only one is
        var show = !vol ? "system" : !sv ? "loop" : hp_ms_state.volume;
        // Each button with its figure, so both read at once
        var toggle = sv && vol ? '<div class="btn-group app-segmented hp-ms-vol-toggle">' + [["system", "Heating system", sv, 0], ["loop", "Primary loop", vol, 1]].map(function (o) {
            return '<button type="button" class="btn' + (show == o[0] ? ' active' : '') + '" data-ms-vol="' + o[0] + '">' + o[1] + ' <b>' + fmt(o[2].value, o[3]) + ' L</b></button>';
        }).join("") + '</div>' : '';
        // x: the measurement, dp: decimals, col: the events' volume column
        function part(label, x, dp, col, info_html, body) {
            var top = Math.max(x.upper !== null ? x.upper : x.value, x.value) * 1.25;
            var step = top > 50 ? 50 : top > 10 ? 5 : 1, hi = Math.ceil(top / step) * step;
            var bar = scale(0, hi, 'hp-sys-scale is-vol');
            ((x.details || {}).events || []).forEach(function (e) { bar.mark(e[col], 'hp-ms-event'); });
            if (x.lower !== null && x.upper !== null) bar.band(x.lower, x.upper).tag((x.lower + x.upper) / 2, 'Middle 80% ' + fmt(x.lower, dp) + '–' + fmt(x.upper, dp) + ' L', true);
            bar.mark(x.value, 'hp-sys-scale-dot is-flow', 'Median ' + fmt(x.value, dp) + ' L');
            return tile(label, fmt(x.value, dp) + unit("L"), "text-hp-flow", toggle + bar.html('0', hi + ' L') + body, info_html);
        }

        if (show == "system") {
            var sd = sv.details || {}, b = '';
            if (num(m.hp_output)) b += fact_html("Per kW of heat pump", fmt(sv.value / m.hp_output, 0) + unit("L/kW"));
            if (m.volumiser) b += fact_html("Volumiser", "Yes");
            return part("Heating system volume", sv, 0, 1,
                about("The water in the heating system, from how quickly it warms when heating starts.", [
                    ["Method", "The heat that went into warming the water in the first half hour of " + sv.samples + " space heating starts in the last year, " +
                        "less the emitters' output (fitted from steady running" + (sd.room == "assumed" ? ", room " + sd.assumed_roomT + "°C assumed" :
                            sd.room == "mixed" ? ", room " + sd.assumed_roomT + "°C assumed on " + (sd.scanned_days - sd.room_feed_days) + " of " + sd.scanned_days + " days without the room feed" : "") + "), " +
                        "÷ the rise in mean water temperature."],
                    ["Accuracy", "Radiator and heat pump metal warm up too, so it reads a little above the water volume."],
                    ["On the bar", "Dots: each start (the latest 200). Shaded: the middle 80%."]
                ]), b);
        }
        {
            var d = vol.details || {}, unit_w = pv("unit_water_content");
            var pipes = { 22: 0.32, 28: 0.54, 35: 0.83 };     // L per metre
            var uw = unit_w ? unit_w.value : 0;
            var each = Math.max(0, (vol.value - uw) / pipes[hp_ms_state.pipe] / 2);
            var b = '';
            if (has(d.delay_s)) b += fact_html("Loop delay", fmt(d.delay_s, 0) + unit("s" + (has(d.flowrate) ? " at " + fmt(d.flowrate, 1) + " l/min" : "")));
            if (unit_w) b += '<div class="hp-sys-fact' + (unit_w.preview ? ' hp-ms-fact-concept' : '') + '"><div class="hp-sys-fact-label">Heat pump and meter water' + preview_tag(unit_w.preview) + '</div>' +
                '<div class="hp-sys-fact-value">' + fmt(uw, 1) + unit("L" + (unit_w.preview ? ", example" : ", " + (unit_w.details.source || ""))) + '</div></div>';
            b += '<div class="hp-ms-pipe-row"><span class="hp-sys-fact-label">Primaries, each way</span>' +
                '<div class="btn-group app-segmented">' + Object.keys(pipes).map(function (p) {
                    return '<button class="btn hp-ms-pipe' + (hp_ms_state.pipe == p ? ' active' : '') + '" data-pipe="' + p + '" title="' + pipes[p] + ' L per metre">' + p + ' mm</button>';
                }).join("") + '</div><b class="hp-ms-pipe-len">' + fmt(each, 1) + unit("m") + '</b></div>';
            if (separated) b += '<div class="hp-sys-flag"><i class="bi bi-info-circle"></i>Hydraulic separation on the form (' + esc(m.hydraulic_separation) + '): included if it is between the meter and the heat pump</div>';
            return part("Primary loop volume", vol, 1, 3,
                about("The water between the heat meter's return and flow sensors, through the heat pump.", [
                    ["Method", "The time " + vol.samples + " sharp falls in return temperature in the last year (mostly hot water switch-overs) took to reach the flow sensor, × the flow rate."],
                    ["Accuracy", "Agrees with known meter positions to about ±1 L."],
                    ["Pipe length", "The volume includes the heat pump's own water, so the length depends on that and the pipe size."],
                    ["On the bar", "Dots: each event. Shaded: the middle 80%."]
                ]), b);
        }
    }

    // -- Metering and data checks ----------------------------------------------
    // Rows from the last 365 days' stats, the feed list, the form and the
    // nightly scan
    function checks() {
        var t = last365(), F = MEASUREMENTS_FLEET;
        var rows = [];
        var icon = { good: "check-circle-fill", warn: "exclamation-triangle-fill", info: "info-circle-fill" };
        var word = { good: "OK", warn: "Check", info: "Note" };
        function row(status, label, value, note, extra) {
            rows.push('<div class="hp-ms-check is-' + status + '"><i class="bi bi-' + icon[status] + '" title="' + word[status] + '" aria-label="' + word[status] + '"></i>' +
                '<div class="hp-ms-check-text"><div class="hp-ms-check-label">' + esc(label) + '</div>' + (note ? '<div class="hp-ms-check-note">' + note + '</div>' : '') + '</div>' +
                '<div class="hp-ms-check-value"><span>' + value + '</span>' + (extra || '') + '</div></div>');
        }
        // A row with a fleet range bar: good within the range, status_off outside it
        function fleet_row(v, f, status_off, label, value, note, u) {
            row(v >= f.fleet[0] && v <= f.fleet[1] ? "good" : status_off, label, value, note, range_bar(v, f.fleet, f.scale, u));
        }

        if (t) {
            var days = (t.combined_data_length || 0) / 86400;
            // Coverage: heat meter data, with any other feed below 95% named
            var q = { "Heat": t.quality_heat, "Electricity": t.quality_elec, "Flow temperature": t.quality_flowT, "Return temperature": t.quality_returnT, "Outside temperature": t.quality_outsideT };
            var low = [];
            for (var k in q) if (has(q[k]) && q[k] < 95) low.push(k.toLowerCase() + " " + fmt(q[k], 1) + "%");
            if (has(t.quality_heat)) row(t.quality_heat >= 95 && !low.length ? "good" : "warn", "Data coverage", fmt(t.quality_heat, 1) + unit("%"),
                "Share of the last 365 days with heat meter data" + (low.length ? ": " + esc(low.join(", ")) : ""));

            // Hot water flag: set at all in the last year
            var cylinder = has(m.dhw_method) && !/^none/i.test(m.dhw_method);
            if (t.water_data_length > 0) row("good", "Hot water flag", "Set", fmt(t.water_heat_kwh, 0) + " kWh of hot water heat in the last 365 days");
            else if (cylinder) row("warn", "Hot water flag", "Never set", "The form lists hot water, but no hot water heat was recorded: reheats count as space heating");
            else if (has(m.dhw_method)) row("info", "Hot water flag", "No hot water", "No hot water on the form");

            // Room temperature feed
            var rq = num(t.quality_roomT);
            row(rq ? "good" : "warn", "Room temperature feed", rq ? "Present" : "Missing",
                rq ? "Used for heat loss and emitter capacity (" + fmt(rq, 1) + "% of the year)" : ROOM + "°C assumed for heat loss and emitter capacity");
        }
        // Flow rate feed, from the feed list
        if (typeof feeds == "object" && feeds && Object.keys(feeds).length) {
            var has_fr = feeds["heatpump_flowrate"] !== undefined;
            row(has_fr ? "good" : "info", "Flow rate feed", has_fr ? "Present" : "Missing", has_fr ? "" : "Flow rate is worked out from heat and ΔT instead");
        }
        if (t) {
            // Other heat sources: metered immersion and boiler heat, and the form
            var other = [];
            if (t.immersion_kwh > 0) other.push("immersion " + fmt(t.immersion_kwh, 0) + " kWh");
            if (t.boiler_kwh > 0) other.push("boiler " + fmt(t.boiler_kwh, 0) + " kWh");
            if (m.hp_hybrid) other.push("hybrid boiler (form)");
            if (m.uses_backup_heater) other.push("backup heater (form)");
            row(other.length ? (t.boiler_kwh > 0 || m.hp_hybrid ? "warn" : "info") : "good", "Other heat sources", other.length ? "Yes" : "None recorded",
                other.length ? esc(other.join(", ")) + ". Heat from other sources lowers the measured heat loss" : "Heat from other sources would lower the measured heat loss");

            // Heat meter air errors
            if (has(t.error_air_kwh)) row(t.error_air_kwh > 0 ? "warn" : "good", "Heat meter air errors", t.error_air_kwh > 0 ? fmt(t.error_air_kwh, 1) + unit("kWh") : "None",
                t.error_air_kwh > 0 ? "Electricity used while the heat meter reported air in the system" : "No periods with the heat meter reporting air");

            // Standby: electricity while not running (below the starting power), off and pump overrun
            var off_s = (t.combined_data_length || 0) - (t.running_data_length || 0);
            if (off_s > 86400 && has(t.combined_elec_kwh) && has(t.running_elec_kwh)) {
                var sb = (t.combined_elec_kwh - t.running_elec_kwh) * 1000 / (off_s / 3600);
                fleet_row(sb, F.standby_power, "info", "Standby power", fmt(sb, 0) + unit("W"), "Mean while not running, including pump overrun", " W");
            }
            // Starts per day
            if (has(t.combined_starts) && days > 1) row("info", "Starts per day", fmt(t.combined_starts / days, 1), "Compressor starts, last 365 days");
        }
        if (m.data_flag) row("warn", "Flagged", "Yes", esc(has(m.data_flag_note) ? m.data_flag_note : "Data issue flagged"));

        // Heat meter checks from the nightly scan's pump-only and running samples
        var mk = mv("meter_k"), pp = mv("pump_only_power");
        // Heat ÷ (flow rate × ΔT) as a % of water's 4150 J/L/K ÷ 60 (W per l/min per K)
        if (mk) {
            var k_water = CP_FLOW * 1000 / 60, mk_pct = 100 * mk.value / k_water;
            fleet_row(mk_pct, F.meter_k, "warn", "Heat meter consistency", fmt(mk_pct, 1) + unit("%"),
                "Heat ÷ (flow rate × ΔT): " + fmt(mk.value, 1) + " against " + fmt(k_water, 1) + " for water (4150 ÷ 60)" +
                (mk.details && mk.details.flowrate_units == "m³/h" ? ", m³/h converted" : "") + ". Near 100%: the feeds are the meter's own sensors; 94–96% suggests glycol", "%");
        }
        if (pp) fleet_row(pp.value, F.pump_only_power, "info", "Pump-only power", fmt(pp.value, 0) + unit("W"),
            "Pump running, compressor off (" + fmt(pp.samples * 10 / 3600, 0) + " h in the last year)", " W");
        if (!rows.length) return "";
        return section("Metering and data checks", "The figures above depend on these. Shaded: the middle 80% of systems", '<div class="hp-ms-checks">' + rows.join("") + '</div>');
    }

    // -- Card ------------------------------------------------------------------
    var body = section("Design and efficiency", "What the monitoring data shows, against the system form where it has a figure",
            '<div class="hp-ms-grid">' + sizing() + flow() + outside() + room() + emitters() + flowrate() + carnot() + volumes() + '</div>') +
        checks();

    var updated = 0;
    for (var k in ms) if (ms[k].updated > updated) updated = ms[k].updated;
    var note = '<span class="app-caption-note">' + (updated ? 'From the monitoring data, ' + esc(date(updated)) : 'From the monitoring data') + '</span>';
    hp_ms_info_close();
    H.card(el, "measurements", "Measurements", note, body, measurements_on_open);
    if (heatdemand_autoopen) heatdemand_show();
}

// Flow temperature map data: space heating (kWh) in bins of outside (x) and flow (y)
// temperature, below FLOWMAP_MAX_OUTSIDE outside, and the peak flow temperature at
// each 1 K of outside, from the nightly scan's flowT_map. The grid is [i][j], i from x0
// in steps of xs, j from y0 in steps of ys. Null until the PNG has decoded, or with no flowT_map
var FLOWMAP_MAX_OUTSIDE = 15;   // °C, as the measurement script's FLOWMAP_MAX_OUTSIDE
var FLOWMAP_RIDGE_K = 5;        // K: the map shows flow this far either side of the lowest and highest peak dots
var FLOWMAP_GAMMA = 2;          // colour = (heat / column max) ^ this: above 1 fades the weaker cells and leaves the peaks
var FLOWMAP_FLOOR = 0.03;       // opacity of the red for no heat, so the plot area reads as continuous
function flowmap_build(mv) {
    var fm = mv("flowT_map");
    return fm && fm.details && fm.details.png ? flowmap_from_png(fm) : null;
}

// From the nightly flowT_map: an 8 bit greyscale PNG of space heating rows,
// highest flow first; a pixel v > 0 is
// exp((v - 1) / 254 × ln(max_wh)) Wh. Decoded once (asynchronously: returns
// null until then, and draws the card again when done)
function flowmap_from_png(fm) {
    var c = window.hp_ms_png;
    if (c && c.updated == fm.updated) return c.data;
    if (c && c.loading == fm.updated) return null;
    window.hp_ms_png = { loading: fm.updated };
    var dt = fm.details, img = new Image();
    img.onload = function () {
        var cv = document.createElement("canvas");
        cv.width = dt.nx; cv.height = dt.ny;
        var cx = cv.getContext("2d");
        cx.drawImage(img, 0, 0);
        var px = cx.getImageData(0, 0, dt.nx, dt.ny).data;
        var nx = dt.nx, space = [], ln = Math.log(Math.max(dt.max_wh, 1.001)), total = 0;
        for (var i = 0; i < nx; i++) {
            var col = [];
            for (var j = 0; j < dt.ny; j++) {
                var v = px[4 * ((dt.ny - 1 - j) * dt.nx + i)], kwh = v > 0 ? Math.exp((v - 1) / 254 * ln) / 1000 : 0;
                col.push(kwh); total += kwh;
            }
            space.push(col);
        }
        // Peak flow temperature in each 1 K of outside temperature, from the nightly fit
        var f = dt.fit, peaks = f && f.peaks && f.peaks.length ? f.peaks.map(function (p) { return { x: p[0], y: p[1] }; }) : null;
        var data = { x0: dt.x0, xs: dt.x_step, nx: nx, y0: dt.y0, ys: dt.y_step, ny: dt.ny,
            space: space, total: total, n: fm.samples, peaks: peaks };
        window.hp_ms_png = { updated: fm.updated, data: data };
        measurements_card_render();
    };
    img.onerror = function () { window.hp_ms_png = { updated: fm.updated, data: null }; };
    img.src = "data:image/png;base64," + dt.png;
    return null;
}

// Last 365 day stats for this card, when the totals card hasn't loaded them
// (myheatpump.js loads them only once the app config has loaded)
function last365_load() {
    if (window.hp_ms_last365_loading || typeof config == "undefined") return;
    window.hp_ms_last365_loading = true;
    $.ajax({
        url: path + "system/stats/last365",
        data: { id: config.id, readkey: apikey },
        dataType: "json",
        success: function (result) {
            window.hp_ms_last365 = result && result[config.id] ? result[config.id] : null;
            window.hp_last365_loaded = true;
            measurements_card_render();
        },
        error: function () { window.hp_last365_loaded = true; measurements_card_render(); }
    });
}

// Vaillant Arotherm+ generic v2 datasheet COP fit, ported from
// scripts/feed_scan/arotherm_model.php (the machine replay's model). Pre-defrost
var AROTHERM_FIT = {
    // Heat output per rps as a share of nominal capacity, to infer speed
    volcap: function (f, o) { return Math.max((1.070e-2 + 2.889e-4 * o + 6.495e-7 * o * o) * (1 - 9.330e-3 * (f - 50)), 1e-4); },
    speed: function (q, f, o, kw) { return kw / (q * AROTHERM_FIT.volcap(f, o)); },
    cop: function (q, f, o, kw) {
        var p = [0.24930, 0.74153, -0.48742, 0.66656, -1.05159, 0.32990, -0.03477, -0.00303];
        var qh = kw / q, s = Math.min(Math.max(AROTHERM_FIT.speed(q, f, o, kw), 30), 120) / 100;
        var Tc = f + 273.15 + 4 * qh, Te = o + 273.15 - 7 * qh, L = Math.max(Tc - Te, 5), z = (L - 45) / 45, w = (f - 50) / 15;
        var eta = (p[0] + p[1] * s + p[2] * s * s + p[3] * s * z) * (1 + p[4] * z + p[5] * z * z + p[6] * z * z * z) * (1 + p[7] * w);
        return eta * Tc / L;
    }
};

// Level against the datasheet from the steady running episodes: datasheet
// electricity for the same heat / measured electricity, over episodes at
// 30-70 rps (the replay's level band). Space heating only (flow 25-45 °C) and
// at least 15 K of lift: below that the fit, whose data starts at 35 °C flow,
// gives far too much credit. Checked against the replay on 13 Arotherm+
// systems: r 0.98, a median 0.008 higher, at most 0.046 apart
var LEVEL_MIN_HOURS = 20;
function level_from_episodes(rows, qnom) {
    var model_e = 0, e = 0, hours = 0, n = 0, all = 0;
    rows.forEach(function (r) {
        var h = +r.heat, el = +r.elec, f = +r.flowT, o = +r.outsideT, d = +r.duration;
        if (!(h > 0 && el > 0 && d > 0) || isNaN(f) || isNaN(o)) return;
        all++;
        if (f < 25 || f > 45 || f - o < 15) return;
        var kw = h / 1000, rps = AROTHERM_FIT.speed(qnom, f, o, kw);
        if (rps < 30 || rps > 70) return;
        model_e += h / AROTHERM_FIT.cop(qnom, f, o, kw) * d; e += el * d; hours += d / 3600; n++;
    });
    if (hours < LEVEL_MIN_HOURS) return { message: "Too few steady hours at 30–70 rps in the datasheet's range (" + Math.round(hours) + " h, " + LEVEL_MIN_HOURS + " needed)" };
    return { value: model_e / e, hours: hours, samples: n, of: all };
}

// Emitter capacity from the steady running episodes (signature_episodes), with
// the emitter explorer's method (emitter_stats.js): rated output at ΔT50 with
// exponent 1.3, episodes with mean water at least 5 K above room, weighted by
// heat. Loaded once, when the card first opens: a system can have 1 MB or more
// of episodes. Sets window.hp_ms_emitter to { e } or { message }
var EMITTER_PARAMS = { ratedDT: 50, n: 1.3, minDT: 5 };
function emitter_load() {
    if (window.hp_ms_emitter || window.hp_ms_emitter_loading || typeof config == "undefined" || typeof transform != "function") return;
    window.hp_ms_emitter_loading = true;
    function done(r, lv) {
        window.hp_ms_emitter = r;
        window.hp_ms_level = lv || { message: r.message };
        measurements_card_render();
    }
    $.ajax({
        url: path + "signature/list",
        data: { id: config.id },
        dataType: "json",
        success: function (rows) {
            if (!rows || rows.error || !rows.length) return done({ message: rows && rows.error ? rows.error : "No steady running episodes for this system yet" });
            // Level against the datasheet, from the same episodes
            var qnom = window.system_meta ? parseFloat(window.system_meta.hp_output) : NaN;
            var lv = qnom > 0 ? level_from_episodes(rows, qnom) : { message: "Needs the heat pump's output on the form" };
            var eps = transform(rows), pts = [];
            eps.forEach(function (ep) {
                var kw = ratedKw(ep, EMITTER_PARAMS);
                if (!isNaN(kw)) pts.push({ kw: kw, kwh: ep.kwh });
            });
            if (pts.length < 20) return done({ message: eps.length ? "Too few usable episodes (" + pts.length + ")" : "The episodes need heat, return and room temperature" }, lv);
            var kwh = pts.reduce(function (a, q) { return a + q.kwh; }, 0);
            var x_max = weightedPercentile(pts, 0.99) * 1.1;
            var bw = autoBandwidth(pts, 0.5);
            var pk = findPeaks(pts, bw, x_max);
            var curve = kdeCurve(pts, bw, x_max, 160);
            done({ e: {
                value: weightedMedian(pts), lower: weightedPercentile(pts, 0.1), upper: weightedPercentile(pts, 0.9),
                samples: pts.length, unit: "kW",
                details: { exponent: EMITTER_PARAMS.n, x_max: x_max, curve: curve,
                    peaks: pk.peaks.map(function (p) { return { kw: p.kw, share: p.kwh / kwh }; }) }
            } }, lv);
        },
        error: function () { done({ message: "Could not load the steady running episodes" }); }
    });
}

// Runs when the card opens: the episodes for the emitter tile, the daily data
// for the heat demand tool, the map and the heat demand chart
function measurements_on_open() {
    emitter_load();
    heatdemand_load();
    flowmap_draw();
    heatdemand_draw();
}

// Draws the map to fit its box; called when the card opens and on resize
function flowmap_draw() {
    var wrap = document.getElementById("hp-ms-map"), d = window.hp_ms_png ? window.hp_ms_png.data : null;
    if (!wrap || !d || wrap.offsetParent === null) return;
    var canvas = wrap.querySelector("canvas"), tip = wrap.querySelector(".hp-ms-tip");
    var W = wrap.clientWidth, Ht = W < 500 ? 285 : 350;
    var dpr = window.devicePixelRatio || 1;
    canvas.width = Math.round(W * dpr); canvas.height = Math.round(Ht * dpr);
    canvas.style.height = Ht + "px";
    var ctx = canvas.getContext("2d");
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, W, Ht);

    var cs = getComputedStyle(wrap);
    var ink_rgb = (cs.getPropertyValue("--bs-body-color-rgb") || "34,34,34").trim();
    var ink = "rgb(" + ink_rgb + ")", faint = "rgba(" + ink_rgb + ",0.09)", muted = "rgba(" + ink_rgb + ",0.65)";
    // Strip above the map: each outside temperature column's heat
    var SH = 22, L = 38, R = 10, T = 10 + SH + 6, B = 34, pw = W - L - R, ph = Ht - T - B;

    // Space heating. Both axes are cropped to the cells that hold the
    // heat: stray cells at either end with 0.5% of the heat between them are
    // left out and 1 K is added each side. Flow is then cropped to
    // FLOWMAP_RIDGE_K either side of the peak dots, leaving out the long tail
    // of warm-up heat below the curve; the inferred design point is kept in
    var grid = d.space, total = 0, colsum = [], colmax = [], rowsum = [];
    for (var j = 0; j < d.ny; j++) rowsum.push(0);
    for (var i = 0; i < d.nx; i++) {
        var sum = 0, cm = 0;
        for (var j = 0; j < d.ny; j++) { var v = grid[i][j]; sum += v; rowsum[j] += v; if (v > cm) cm = v; }
        colsum.push(sum); colmax.push(cm); total += sum;
    }
    // First and last bin once more than `tail` of the heat has been passed from each end
    function span(sums, tail) {
        var a = 0, b = sums.length - 1, acc = 0;
        while (a < b && acc + sums[a] <= tail) acc += sums[a++];
        acc = 0;
        while (b > a && acc + sums[b] <= tail) acc += sums[b--];
        return [a, b + 1];
    }
    // In bins: [i0, i1) outside, [j0, j1) flow
    var tail = 0.005 * total;
    var sx = total > 0 ? span(colsum, tail) : [0, d.nx], sy = total > 0 ? span(rowsum, tail) : [0, d.ny];
    var i0 = sx[0], i1 = sx[1], j0 = sy[0], j1 = sy[1];
    var pi = Math.round(1 / d.xs), pj = Math.round(1 / d.ys), mj = Math.round(6 / d.ys);
    i0 = Math.max(0, i0 - pi); i1 = Math.min(d.nx, i1 + pi);
    j0 = Math.max(0, j0 - pj); j1 = Math.min(d.ny, j1 + pj);
    // Flow bin of a temperature
    function fj(t) { return Math.floor((t - d.y0) / d.ys); }
    if (d.peaks) {
        var pys = d.peaks.map(function (p) { return p.y; });
        j0 = Math.max(j0, fj(Math.min.apply(null, pys) - FLOWMAP_RIDGE_K));
        j1 = Math.min(j1, fj(Math.max.apply(null, pys) + FLOWMAP_RIDGE_K) + 1);
    }
    var inf = hp_sys.mv("flowT_design_inferred"), inf_x = inf && inf.details ? inf.details.design_outsideT : null;
    if (!hp_sys.has(inf_x)) inf = null;
    if (inf) {
        var ii = Math.floor((inf_x - d.x0) / d.xs), ij = fj(inf.value);
        // It can be colder than any of the data (the design outside temperature):
        // the axes then go beyond the grid, with no heat there
        i0 = Math.min(i0, ii - pi); i1 = Math.max(i1, ii + 1 + pi);
        j0 = Math.min(j0, ij - pj); j1 = Math.max(j1, ij + 1 + pj);
    }
    if (j1 - j0 < mj) { j0 = Math.floor((j0 + j1 - mj) / 2); j1 = j0 + mj; }
    var nx = i1 - i0, ny = j1 - j0;
    var xlo = d.x0 + i0 * d.xs, xhi = d.x0 + i1 * d.xs, lo = d.y0 + j0 * d.ys, hi = d.y0 + j1 * d.ys;

    var colsum_max = Math.max.apply(null, colsum.slice(Math.max(0, i0), Math.max(0, i1)));

    var cw = pw / nx, ch = ph / ny;
    function X(t) { return L + (t - xlo) / (xhi - xlo) * pw; }
    function Y(t) { return T + ph - (t - lo) / (hi - lo) * ph; }

    // Grid and axes
    ctx.font = "11px " + cs.fontFamily;
    ctx.lineWidth = 1;
    ctx.fillStyle = muted;
    ctx.textAlign = "center"; ctx.textBaseline = "top";
    for (var t = Math.ceil(xlo / 5) * 5; t <= xhi; t += 5) {
        ctx.strokeStyle = faint; ctx.beginPath(); ctx.moveTo(Math.round(X(t)) + 0.5, T); ctx.lineTo(Math.round(X(t)) + 0.5, T + ph); ctx.stroke();
        ctx.fillText(t + "°", X(t), T + ph + 5);
    }
    ctx.textAlign = "right"; ctx.textBaseline = "middle";
    for (var t = Math.ceil(lo / 5) * 5; t <= hi; t += 5) {
        ctx.strokeStyle = faint; ctx.beginPath(); ctx.moveTo(L, Math.round(Y(t)) + 0.5); ctx.lineTo(L + pw, Math.round(Y(t)) + 0.5); ctx.stroke();
        ctx.fillText(t + "°", L - 6, Y(t));
    }
    ctx.textAlign = "center"; ctx.textBaseline = "bottom";
    ctx.fillText("Outside temperature", L + pw / 2, Ht - 1);
    ctx.save(); ctx.translate(10, T + ph / 2); ctx.rotate(-Math.PI / 2); ctx.textBaseline = "middle"; ctx.fillText("Flow temperature", 0, 0); ctx.restore();

    // Column heat strip
    ctx.fillStyle = "rgba(201,54,47,0.45)";
    for (var i = i0; i < i0 + nx; i++) {
        if (!(colsum[i] > 0)) continue;
        var bh = Math.max(1, SH * colsum[i] / colsum_max);
        ctx.fillRect(L + (i - i0) * cw, 10 + SH - bh, cw + 0.3, bh);
    }

    // Cells as one image, a pixel per cell scaled up without smoothing. Colour is
    // scaled within each column, so the spread at cold and mild outside
    // temperatures shows as clearly as in the common ones; no heat is the
    // faintest tint, so the area reads as continuous
    var img = ctx.createImageData(nx, ny), px = img.data;
    for (var i = i0; i < i0 + nx; i++) for (var j = j0; j < j0 + ny; j++) {
        var v = grid[i] && grid[i][j] || 0, o = 4 * ((j1 - 1 - j) * nx + (i - i0));
        var a = v > 0 && colmax[i] > 0 ? FLOWMAP_FLOOR + (1 - FLOWMAP_FLOOR) * Math.pow(Math.min(1, v / colmax[i]), FLOWMAP_GAMMA) : FLOWMAP_FLOOR;
        px[o] = 201; px[o + 1] = 54; px[o + 2] = 47; px[o + 3] = Math.round(255 * a);
    }
    var off = document.createElement("canvas");
    off.width = nx; off.height = ny;
    off.getContext("2d").putImageData(img, 0, 0);
    ctx.save(); ctx.imageSmoothingEnabled = false;
    ctx.drawImage(off, L, T, pw, ph);
    ctx.restore();

    // Page colour, for the ring round the inferred and highlighted dots
    var bg = getComputedStyle(document.body).backgroundColor || "rgb(255,255,255)";

    // Peak flow temperature in each 1 K of outside temperature
    if (d.peaks) {
        ctx.save(); ctx.beginPath(); ctx.rect(L, T, pw, ph); ctx.clip();
        ctx.fillStyle = ink;
        d.peaks.forEach(function (p) { ctx.beginPath(); ctx.arc(X(p.x), Y(p.y), 2, 0, 2 * Math.PI); ctx.fill(); });
        ctx.restore();
    }
    // Inferred design flow temperature, unlabelled: hover for it
    if (inf) {
        ctx.fillStyle = ink; ctx.strokeStyle = bg; ctx.lineWidth = 2;
        ctx.beginPath(); ctx.arc(X(inf_x), Y(inf.value), 5, 0, 2 * Math.PI); ctx.fill(); ctx.stroke();
    }

    // Hover: the peak dot under the pointer, enlarged, with its 1 K outside band's
    // heat and how much of that is within ±0.5 K of the peak; or the inferred
    // design point, with its value. The drawn map is
    // kept so the highlight can be moved without drawing it all again
    var drawn = ctx.getImageData(0, 0, canvas.width, canvas.height), lit = null;
    function highlight(p) {
        if (p === lit) return;
        lit = p;
        ctx.putImageData(drawn, 0, 0);
        if (!p || p.inferred) return;
        ctx.fillStyle = ink; ctx.strokeStyle = bg; ctx.lineWidth = 2;
        ctx.beginPath(); ctx.arc(X(p.x), Y(p.y), 5, 0, 2 * Math.PI); ctx.fill(); ctx.stroke();
    }
    canvas.onmousemove = function (e) {
        var r = canvas.getBoundingClientRect(), px = e.clientX - r.left, py = e.clientY - r.top, hit = null;
        if (d.peaks) d.peaks.forEach(function (p) {
            var dist = Math.hypot(X(p.x) - px, Y(p.y) - py);
            if (dist <= 8 && (!hit || dist < hit.dist)) hit = { p: p, dist: dist };
        });
        if (inf) {
            var dist = Math.hypot(X(inf_x) - px, Y(inf.value) - py);
            if (dist <= 8 && (!hit || dist < hit.dist)) hit = { p: { inferred: true }, dist: dist };
        }
        canvas.style.cursor = hit ? "pointer" : "";
        highlight(hit ? hit.p : null);
        if (!hit) { tip.hidden = true; return; }
        if (hit.p.inferred) tip.innerHTML = 'Inferred design: <b>' + inf.value.toFixed(1) + '°C</b> at ' + inf_x + '°C outside';
        else {
            var p = hit.p, band = 0, near = 0;
            for (var i = 0; i < d.nx; i++) for (var j = 0; j < d.ny; j++) {
                var v = d.space[i][j];
                if (Math.abs(d.x0 + (i + 0.5) * d.xs - p.x) >= 0.5) continue;
                band += v;
                if (Math.abs(d.y0 + (j + 0.5) * d.ys - p.y) <= 0.5) near += v;
            }
            tip.innerHTML = (p.x - 0.5) + '–' + (p.x + 0.5) + '°C outside: mostly <b>' + p.y.toFixed(1) + '°C</b> flow<br>' +
                Math.round(100 * near / band) + '% within ±0.5 K, ' + band.toFixed(0) + ' kWh (' + (100 * band / d.total).toFixed(0) + '% of the year)';
        }
        tip.hidden = false;
        var left = px + 12, tw = tip.offsetWidth;
        if (left + tw > W) left = px - tw - 12;
        tip.style.left = Math.max(0, left) + "px";
        tip.style.top = Math.max(0, py - tip.offsetHeight - 8) + "px";
    };
    canvas.onmouseleave = function () { tip.hidden = true; canvas.style.cursor = ""; highlight(null); };
}

// Info buttons: Bootstrap popovers, shown while a mouse hovers and toggled by
// a tap or click (held open), closed by a tap elsewhere or Escape. Hover is
// by pointer type, so a touch screen laptop gets both.
// Delegated, since the card's content is redrawn
function hp_ms_info_popover(b) {
    if (typeof bootstrap == "undefined" || !bootstrap.Popover) return null;
    return bootstrap.Popover.getOrCreateInstance(b, { trigger: "manual", container: "body", placement: "top",
        customClass: "hp-ms-popover", html: true, content: b.getAttribute("data-info") });
}
function hp_ms_info_close(except) {
    document.querySelectorAll(".hp-ms-info").forEach(function (b) {
        if (b === except) return;
        var p = typeof bootstrap != "undefined" && bootstrap.Popover ? bootstrap.Popover.getInstance(b) : null;
        if (p) p.dispose();
        b.classList.remove("is-open");
    });
}
(function () {
    document.addEventListener("click", function (e) {
        var b = e.target.closest(".hp-ms-info");
        if (!b) { if (!e.target.closest(".hp-ms-popover")) hp_ms_info_close(); return; }
        e.preventDefault();
        hp_ms_info_close(b);
        var p = hp_ms_info_popover(b);
        if (!p) return;
        // A click on one shown by hover holds it open; another click closes it
        if (b.classList.contains("is-hover")) b.classList.remove("is-hover");
        else if (b.classList.contains("is-open")) { p.dispose(); b.classList.remove("is-open"); }
        else { p.show(); b.classList.add("is-open"); }
    });
    document.addEventListener("keydown", function (e) { if (e.key == "Escape") hp_ms_info_close(); });
    document.addEventListener("pointerover", function (e) {
        var b = e.target.closest(".hp-ms-info");
        if (e.pointerType != "mouse" || !b || b.classList.contains("is-open")) return;
        hp_ms_info_close();
        var p = hp_ms_info_popover(b);
        if (p) { p.show(); b.classList.add("is-open", "is-hover"); }
    });
    document.addEventListener("pointerout", function (e) {
        var b = e.target.closest(".hp-ms-info");
        if (e.pointerType != "mouse" || !b || b.contains(e.relatedTarget) || !b.classList.contains("is-hover")) return;
        var p = bootstrap.Popover.getInstance(b);
        if (p) p.dispose();
        b.classList.remove("is-open", "is-hover");
    });
})();

// Flow temperature map Explore, volume toggle and pipe size buttons. One delegated handler,
// since the card's content is redrawn. Resize draws the map and chart again
(function () {
    var el = document.getElementById("measurements-block");
    if (!el) return;
    el.addEventListener("click", function (e) {
        var t = e.target.closest("[data-ms-map-toggle]");
        if (t) {
            hp_ms_state.map_open = !hp_ms_state.map_open;
            measurements_card_render();
            var m = document.querySelector("#measurements-block [data-ms-map-toggle]");
            if (m) m.closest(".hp-sys-feature").scrollIntoView({ block: "nearest" });
            return;
        }
        var v = e.target.closest("[data-ms-vol]");
        if (v) {
            hp_ms_state.volume = v.getAttribute("data-ms-vol");
            measurements_card_render();
            return;
        }
        var b = e.target.closest("[data-pipe]");
        if (!b) return;
        hp_ms_state.pipe = parseInt(b.getAttribute("data-pipe"));
        measurements_card_render();
    });
    var timer = null;
    window.addEventListener("resize", function () { clearTimeout(timer); timer = setTimeout(function () { flowmap_draw(); heatdemand_draw(); }, 100); });
})();
