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
    meter_k: { fleet: [99.6, 101.2], scale: [92, 104] },     // % of 4150 / 60 (68.9 to 70.0 W per L/min per K)
    pump_only_power: { fleet: [17, 37], scale: [0, 60] },
    standby_power: { fleet: [8, 21], scale: [0, 40] }
};

// Page state for the card: pipe size for the length, whether the flow
// temperature map is shown in its tile (Explore), the volume shown, and
// tiles or the design against measured table (kept between visits)
var hp_ms_state = { pipe: 28, map_open: false, volume: "system", view: "tiles" };
try { if (localStorage.getItem("hp_ms_view") == "table") hp_ms_state.view = "table"; } catch (e) {}

function measurements_card_render() {
    var m = window.system_meta;
    var el = document.getElementById("measurements-block");
    if (!m || !el) return;
    var H = hp_sys, esc = H.esc, has = H.has, num = H.num, fmt = H.fmt, period = H.period, date = H.date,
        chip_date = H.chip_date, pct = H.pct, mv = H.mv, fact_html = H.fact_html;
    var ms = window.system_measurements || {};

    var ROOM = H.ROOM_T;    // design room temperature, and assumed where there is no feed
    var DESIGN_DT = 5;      // assumed design flow - return ΔT (the form has no field)
    var CP_FLOW = H.CP_WATER;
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
    // tools: HTML at the right of the heading, e.g. a button group
    function section(title, sub, body, tools) {
        if (!body) return "";
        return '<div class="hp-ms-section"><div class="hp-ms-section-head"><span>' + esc(title) + '</span>' +
            (sub ? '<span class="hp-ms-section-sub">' + sub + '</span>' : '') + (tools || '') + '</div>' + body + '</div>';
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
            // A measured extreme (peak 4 h, coldest hour): a solid tick with a small
            // label, above the bar if it fits, else below, else on hover only
            peak: function (v, text, title) { return s.mark(v, 'hp-sys-scale-peak', title).raw('<div class="hp-sys-scale-tag is-mark is-above" style="' + at(v) + '" title="' + esc(title) + '">' + text + '</div>'); },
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
        if (!days || !days.length) return '';
        // Coldest first, whatever order the measurement lists them in
        days = days.slice().sort(function (a, b) { return a.outsideT - b.outsideT; });
        return '<div class="hp-sys-chips">' + days.map(f).join('') + '</div>';
    }
    function day_chip(d, main, sub, title, data) {
        return period(d.start, d.end, '<span class="hp-sys-badge">' + chip_date(d.start) + ' · ' + main +
            (sub ? ' · <span class="hp-sys-badge-sub">' + sub + '</span>' : '') + '</span>', title, data);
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
        // Headline: the estimate at design, as the other tiles headline their
        // measurement; the heat pump's output is labelled on the bar
        var value = meas ? fmt(meas, 1) + unit("kW estimated") : '–';
        if (!hp || (!design && !meas)) return hd_html ? tile("Sizing", value, "text-hp-heat", hd_html, "", heatdemand_state.open) : "";

        var hi = Math.max(hp, max_out || 0, design || 0, meas ? meas + meas_r : 0,
            peak_4h ? peak_4h.value : 0, cold ? cold.value : 0) * 1.12;
        hi = Math.ceil(hi);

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
        bar.tag(hp, 'Heat pump ' + fmt(hp, 1) + ' kW', false, 'Heat pump output on the form' + (max_out && max_out > hp ? '; hatched to its maximum, ' + fmt(max_out, 1) + ' kW' : ''));
        // Highest of the coldest days (kWh / 24) and highest 4 hours on them
        [[cold, "24 h", "Highest coldest day"], [peak_4h, "4 h", "Peak 4 h"]].forEach(function (p) {
            if (p[0]) bar.peak(p[0].value, p[1] + ' ' + fmt(p[0].value, 1) + ' kW', p[2] + ' ' + fmt(p[0].value, 2) + ' kW');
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

        return tile("Sizing", value, "text-hp-heat", bar.html('0', hi + ' kW') + note_html(note) + hd_html,
            about("Heat demand at the design outside temperature, against the heat pump's output.", [
                ["Estimated", meas ? how + "." : ""],
                ["On the bar", "Fill: the heat pump's output on the form" + (max_out && max_out > hp ? ", hatched to its maximum" : "") + "." +
                    (meas && meas_r ? " Shaded: the estimate's 80% range." : "") +
                    (design ? " Dashed: the design heat loss on the form." : "") +
                    (cold || peak_4h ? " Ticks: the highest day (24 h mean) and the highest 4 hours on the coldest days." : "")]
            ]), heatdemand_state.open);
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
        if (peak) bar.peak(peak.value, '4 h ' + fmt(peak.value, 1) + '°', 'Peak 4 h ' + fmt(peak.value, 1) + '°C');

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
            bar.html(lo + '°', hi + '°') + note_html(note) + map,
            about("Space heating flow temperature when it is cold, against the design flow temperature on the form.", [
                ["Measured", meas ? "The " + cold.samples + " coldest days of the last year, each weighted by space heating output. The headline is the highest of them." : ""],
                ["On the bar", (meas ? "Dot: the highest day. Shaded: the lowest to the highest day." : "") +
                    (design ? " Dashed: design on the form." : "") + (peak ? " Tick: the highest 4 hours on those days." : "")]
            ]));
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
        if (t990 !== null) bar.band(t996, t990, null, '99.6% to 99.0%').peak(t990, '99.0% ' + fmt(t990, 1) + '°', '99.0%: ' + fmt(t990, 1) + '°C');
        bar.measured(t996, '99.6% ' + fmt(t996, 1) + '°C', 'is-outside');
        if (ch) bar.peak(ch.outsideT, 'coldest ' + fmt(ch.outsideT, 1) + '°', 'Coldest hour ' + fmt(ch.outsideT, 1) + '°C');
        if (design !== null) bar.design(design, 'Design ' + fmt(design, 1) + '°C');

        var years = det.blocks && det.blocks.length ? det.blocks.length : null;
        var note = ch ? 'Coldest hour: ' + period(ch.start, ch.end, '<b>' + fmt(ch.outsideT, 1) + '°C</b>', date(ch.start, true)) + ' on ' + esc(date(ch.start, true)) : '';
        return tile("Outside design temperature", fmt(t996, 1) + unit("°C 99.6%"), "hp-ms-cold", bar.html(lo + '°', hi + '°') + note_html(note),
            about("The outside temperature the heating should be designed for, from this location's own weather.", [
                ["99.6%", "Hourly outside temperature is colder than this for <b>35 hours a year</b>." +
                    (t990 !== null ? " The 99.0% figure, <b>" + fmt(t990, 1) + "°C</b>, for 88 hours." : "")],
                ["On the bar", "Dot: 99.6%." + (t990 !== null ? " Shaded: 99.6% to 99.0%, tick at 99.0%." : "") +
                    (ch ? " Tick: the coldest hour." : "") + (design !== null ? " Dashed: design on the form." : "")],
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
        if (!cold && !typ) return tile("Room temperature", "–", "", note_html("No room temperature data in the latest year"));
        var vals = [ROOM];
        [cold, typ, pk, low].forEach(function (x) { if (x) vals.push(x.value, x.lower, x.upper); });
        vals = vals.filter(function (v) { return v !== null && v !== undefined; });
        var lo = Math.floor(Math.min.apply(null, vals) - 2), hi = Math.ceil(Math.max.apply(null, vals) + 2);
        if (hi - lo < 8) hi = lo + 8;

        // The typical range while heating shaded, its median a line; the coldest
        // days' range and mean, and their highest and lowest 4 hours; the heat
        // loss design room temperature
        var bar = scale(lo, hi, 'hp-sys-scale is-room');
        if (typ) bar.band(typ.lower, typ.upper, 'hp-ms-typical', 'While heating: ' + t1(typ.lower) + ' to ' + t1(typ.upper) + '°C, the middle 80% of space heating')
            .mark(typ.value, 'hp-ms-typical-mid', 'Median while heating ' + t1(typ.value) + '°C');
        if (cold) {
            if (cold.lower !== null && cold.upper !== null && cold.upper > cold.lower) bar.band(cold.lower, cold.upper);
            bar.measured(cold.value, 'Coldest days ' + t1(cold.value) + '°C', 'is-room');
        }
        if (pk) bar.peak(pk.value, 'high ' + t1(pk.value) + '°', 'Highest 4 h ' + t1(pk.value) + '°C');
        if (low) bar.peak(low.value, 'low ' + t1(low.value) + '°', 'Lowest 4 h ' + t1(low.value) + '°C');
        bar.design(ROOM, 'Design ' + t1(ROOM) + '°C');

        var notes = [];
        if (typ) notes.push('While heating: <b>' + t1(typ.lower) + '–' + t1(typ.upper) + '°C</b>');
        // The 4 hour windows with their times, each opening its window
        function win(x, label) {
            return x ? label + ' <b>' + peak_link(x, t1(x.value) + '°C') + '</b> ' + hhmm(x.start_time) + '–' + hhmm(x.end_time) + ' on ' + chip_date(x.start_time) : '';
        }
        var wins = [win(pk, 'Highest 4 h'), win(low, 'lowest')].filter(function (t) { return t; });
        if (wins.length) notes.push(wins.join('; '));
        if (!cold) notes.push('No room temperature data on the coldest days');
        var note = notes.join('<br>');
        return tile("Room temperature", cold ? t1(cold.value) + unit("°C coldest days") : "–", "",
            bar.html(lo + '°', hi + '°') + note_html(note),
            about("Room temperature from the room sensor: on the coldest days, and its typical range while heating.", [
                ["Coldest days", cold ? "The mean of each day's room temperature on the " + cold.samples + " coldest days of the last year, the same days as the flow temperature tile." : ""],
                ["Highest and lowest 4 h", pk || low ? "The warmest and coolest 4 hours in a row on any of those days, from hourly means. " +
                    "Sun or cooking can also set the highest." : ""],
                ["While heating", typ ? "Each day of the last year weighted by space heating, from " + typ.samples + " days." : ""],
                ["On the bar", (typ ? "Gold shading: the middle 80% while heating, line at its median. " : "") +
                    (cold ? "Dot: the coldest days' mean, grey shading their range. " : "") + (pk || low ? "Ticks: the highest and lowest 4 h. " : "") + "Dashed: design."],
                ["Design", "The heat demand estimate on the sizing bar is read off at " + ROOM + "°C inside."],
                ["Data", "Days with at least 95% room temperature data only."]
            ]));
    }

    // -- Emitter capacity: measured at ΔT50 against what the form implies ------
    function emitters() {
        // From the steady running episodes (signature/list), loaded when the card
        // opens and worked out in the browser (emitter_load)
        var em = hp_ms_data.emitter, e = em && em.e ? em.e : null;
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
        // The emitter explorer as a footer row, like the heat demand tool and the map
        var foot = '<div class="hp-ms-subhead hp-hd-head"><span>Emitter explorer<span class="hp-ms-subhead-value">' + e.samples + ' steady running periods</span></span>' +
            '<div class="btn-group app-segmented"><a class="btn" href="' + path + 'emitter?id=' + config.id + '" target="_blank" rel="noopener" title="Open the emitter explorer in a new tab">' +
            '<i class="bi bi-box-arrow-up-right"></i> <span>Open</span></a></div></div>';
        return tile("Emitter capacity", fmt(e.value, 1) + unit("kW at ΔT50"), "text-hp-heat",
            dist.html('0', x_hi + ' kW') + note_html(note) + foot,
            about("How much heat the emitters give out at a <b>50 K</b> mean water to room difference, the usual radiator rating.", [
                ["Measured", "From " + e.samples + " steady running periods, weighted by heat." +
                    (e.lower !== null ? " 80% of the heat falls within <b>" + fmt(e.lower, 1) + "–" + fmt(e.upper, 1) + " kW</b>." : "")],
                ["On the chart", "Curve: capacity across the steady running periods, weighted by heat. Line: the median. Grey bar beneath: the middle 80%." +
                    (implied ? " Dashed: the form figure." : "")],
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
        if (rmin && rmax) bar.band(rmin, rmax, 'hp-ms-rated', 'Rated ' + rmin + ' to ' + rmax + ' L/min (heat pump database)');
        if (fr.lower !== null && fr.upper !== null && fr.upper > fr.lower) bar.band(fr.lower, fr.upper);
        bar.measured(fr.value, 'Measured ' + fmt(fr.value, 1) + ' L/min', 'is-water');
        if (need) bar.design(need, 'Design ' + fmt(need, 1) + ' L/min at ' + DESIGN_DT + ' K');

        var notes = [];
        // ΔT against the assumed design ΔT; a wider ΔT lowers the mean water
        // temperature for the same flow
        var ddt = dt.value - DESIGN_DT;
        notes.push('ΔT: <b>' + fmt(dt.value, 1) + ' K</b> on the coldest days, ' +
            (Math.abs(ddt) < 0.25 ? 'about' : '<b>' + fmt(Math.abs(ddt), 1) + ' K ' + (ddt > 0 ? 'wider' : 'narrower') + '</b> than') + ' the ' + DESIGN_DT + ' K assumed for design' +
            (ddt > 0.5 ? ': mean water ' + fmt(ddt / 2, 1) + ' K lower for the same flow temperature.' : '.'));
        // The rated range is shaded on the bar: only said when outside it or at the top
        if (rmin && rmax && (fr.value < rmin || fr.value > rmax * 0.97))
            notes.push('<b>' + (fr.value < rmin ? 'Below' : 'At the top of') + ' the rated range</b> (' + rmin + '–' + rmax + ' L/min).');
        var note = notes.join('<br>') + chips(fr.details.days, function (d) {
            return day_chip(d, fmt(d.flowrate, 1) + ' L/min', fmt(d.dT, 1) + ' K',
                date(d.start) + ', ' + d.outsideT + ' °C outside. Open with the heat-weighted flow, return and heat highlighted',
                { dt: d.dT, flowrate: d.flowrate, hkw: d.heat_kw });
        });
        return tile("Flow rate and ΔT", fmt(fr.value, 1) + unit("L/min, " + fmt(dt.value, 1) + " K"), "",
            bar.html('0', hi + ' L/min') + note_html(note),
            about("Flow rate and the flow − return difference (ΔT) when it is cold.", [
                ["Measured", "The 3 coldest days, weighted by heat output (all modes, hot water included): <b>" +
                    fmt(dt.value, 1) + " K</b> flow − return" + (dt.lower !== null && dt.upper !== null && dt.upper > dt.lower ? " (days " + fmt(dt.lower, 1) + "–" + fmt(dt.upper, 1) + " K)" : "") + "."],
                ["Flow rate", "Worked out as heat ÷ (cp × ΔT) from the daily stats, both weighted by heat. Not read from the flow meter, whose units differ between systems." +
                    (separated ? " With hydraulic separation this is the heat pump side; the emitter side can differ." : "")],
                ["Design", "Form heat loss at an assumed " + DESIGN_DT + " K ΔT."],
                ["On the bar", "Dot: the coldest days, weighted by heat." +
                    (fr.lower !== null && fr.upper !== null && fr.upper > fr.lower ? " Grey: the lowest to the highest day." : "") +
                    (rmin && rmax ? " Blue: the rated range for this model, " + rmin + "–" + rmax + " L/min." : "") +
                    (need ? " Dashed: design at " + DESIGN_DT + " K." : "")]
            ]));
    }

    // -- Efficiency ------------------------------------------------------------
    // Last 365 day stats, loaded by myheatpump.js for the totals card, else
    // here (last365_load); the card is drawn again when they arrive
    function last365() {
        if (window.totals && window.totals.last365) return window.totals.last365;
        if (hp_ms_data.last365) return hp_ms_data.last365;
        last365_load();
        return null;
    }

    // A row of the % of Carnot tile: label with info,
    // note, and the value with a fleet range bar
    function eff_row(label_html, note, value_html, bar) {
        return '<div class="hp-ms-eff-row"><div>' + label_html + '<div class="hp-ms-check-note">' + note + '</div></div>' +
            '<div class="hp-ms-check-value">' + (value_html ? '<span>' + value_html + '</span>' : '') + (bar || '') + '</div></div>';
    }

    // % of Carnot, weighted by heat output, against the fleet; then the level
    // against the datasheet
    function carnot() {
        var t = last365();
        if (!t && hp_ms_data.last365_loaded) return "";
        if (!t) return tile("% of Carnot", unit("loading"), "", note_html('Loading the last 365 days'));
        var prc = num(t.weighted_prc_carnot), heat = num(t.weighted_kwh_heat_running), elec = num(t.weighted_kwh_elec_running), carnot_elec = num(t.weighted_kwh_carnot_elec);
        if (!prc || !heat || !elec || !carnot_elec) return "";
        var F = MEASUREMENTS_FLEET.prc_carnot, f = F.p, cop = heat / elec, ideal = heat / carnot_elec;
        var flowT = num(t.weighted_flowT), outT = num(t.weighted_outsideT);
        var label = '<div class="hp-ms-check-label">Against the ideal' +
            info(about('COP as a share of the ideal (Carnot) COP at the same flow and outside temperatures.', [
                ['Measured', 'Weighted by heat output, over the last 365 days.'],
                ['Ideal COP', 'Uses flow + 2 K and outside − 6 K, for the temperatures the refrigerant works at.'],
                ['On the bar', 'Shaded: the middle 80% of ' + F.n + ' systems. Line: the median.']
            ])) + '</div>';
        var rows = eff_row(label, 'COP ' + cop.toFixed(2) + ' of an ideal ' + ideal.toFixed(1) +
            (flowT !== null && outT !== null ? ' at ' + fmt(flowT, 1) + '°C flow, ' + fmt(outT, 1) + '°C outside' : ''),
            '', range_bar(prc, [f[0], f[2], f[1]], [25, 65], "%"));
        return tile("% of Carnot", prc.toFixed(1) + unit("%"), "text-hp-cop", rows + level_row());
    }

    // Level against the datasheet, from the steady running episodes (loaded
    // with the emitter tile). Other makes are measured against the Arotherm+
    // fit too, as a common benchmark like % of Carnot. Until the episodes
    // load, or when there are too few, the row says why
    function level_row() {
        var L = hp_ms_data.level, F = MEASUREMENTS_FLEET.level;
        var arotherm = /arotherm/i.test((m.hp_manufacturer || "") + " " + (m.hp_model || ""));
        var make = [m.hp_manufacturer, m.hp_model].filter(has).join(" ") || "this heat pump";
        var label = '<div class="hp-ms-check-label">Against the datasheet' +
            info(about('COP ÷ the Arotherm+ datasheet COP at the same flow and outside temperatures and output.', [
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
                ['Beside the heading', inf ? 'Line through the dots, extended to the design outside temperature.' : '']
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
            bar.mark(x.value, 'hp-sys-scale-dot is-water', 'Median ' + fmt(x.value, dp) + ' L');
            return tile(label, fmt(x.value, dp) + unit("L"), "", toggle + bar.html('0', hi + ' L') + body, info_html);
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
                    ["Accuracy", "Radiator and heat pump metal warm up too, so it is slightly above the water volume."],
                    ["On the bar", "Dots: each start (the latest 200). Shaded: the middle 80%."]
                ]), b);
        }
        {
            var d = vol.details || {}, unit_w = pv("unit_water_content");
            var pipes = { 22: 0.32, 28: 0.54, 35: 0.83 };     // L per metre
            var uw = unit_w ? unit_w.value : 0;
            var each = Math.max(0, (vol.value - uw) / pipes[hp_ms_state.pipe] / 2);
            var b = '';
            if (has(d.delay_s)) b += fact_html("Loop delay", fmt(d.delay_s, 0) + unit("s" + (has(d.flowrate) ? " at " + fmt(d.flowrate, 1) + " L/min" : "")));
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
            else if (cylinder) row("warn", "Hot water flag", "Never set", "Hot water on the form; reheats count as space heating");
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
                other.length ? esc(other.join(", ")) + ". Heat from other sources lowers the measured heat loss" : "");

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
        // Heat ÷ (flow rate × ΔT) as a % of water's 4150 J/L/K ÷ 60 (W per L/min per K)
        if (mk) {
            var k_water = CP_FLOW * 1000 / 60, mk_pct = 100 * mk.value / k_water;
            fleet_row(mk_pct, F.meter_k, "warn", "Heat meter consistency", fmt(mk_pct, 1) + unit("%"),
                "Heat ÷ (flow rate × ΔT): " + fmt(mk.value, 1) + " against " + fmt(k_water, 1) + " for water (4150 ÷ 60)" +
                (mk.details && (mk.details.flowrate_units == "m³/h" || mk.details.flowrate_units == "l/h") ? ", flow rate feed in " + mk.details.flowrate_units + " converted" : "") + ". About 100% with the meter's own sensors, 94–96% with glycol", "%");
        }
        if (pp) fleet_row(pp.value, F.pump_only_power, "info", "Pump-only power", fmt(pp.value, 0) + unit("W"),
            "Pump running, compressor off (" + fmt(pp.samples * 10 / 3600, 0) + " h in the last year)", " W");
        if (!rows.length) return "";
        return section("Metering and data checks", "Shaded: the middle 80% of systems", '<div class="hp-ms-checks">' + rows.join("") + '</div>');
    }

    // -- Design against measured, as a table ----------------------------------
    // One row per comparison: the design figure (from the form, assumed or
    // worked out from the form), the measured figure and the difference. A row
    // shows when either side is there; a missing side is a dash
    function compare_table() {
        var t = last365(), rows = [];
        var MINUS = "−";
        function signed(d, dp, u) { return (d > 0 ? "+" : d < 0 ? MINUS : "±") + Math.abs(d).toFixed(dp) + u; }
        function dK(meas, des) { return signed(meas - des, 1, " K"); }
        function dPct(meas, des) { return signed(Math.round(100 * (meas / des - 1)), 0, "%"); }
        // label, what the figures are, design [value html, basis], measured [value html, basis], difference
        // info_html: an (i) beside the label, built with about()
        function row(label, sub, des, meas, diff, info_html) {
            if (!des && !meas) return;
            function cell(x) {
                return x ? '<span class="hp-ms-cmp-v">' + x[0] + '</span>' + (x[1] ? '<span class="hp-ms-cmp-basis">' + x[1] + '</span>' : '') : '<span class="hp-ms-cmp-none">–</span>';
            }
            rows.push('<tr><th scope="row"><div class="hp-ms-check-label">' + esc(label) + info(info_html) + '</div>' + (sub ? '<div class="hp-ms-check-note">' + sub + '</div>' : '') + '</th>' +
                '<td>' + cell(des) + '</td><td>' + cell(meas) + '</td><td class="hp-ms-cmp-diff">' + (des && meas && diff ? diff : '') + '</td></tr>');
        }
        function t1(v) { return (+v).toFixed(1); }

        // Outside design temperature
        var d996 = mv("design_outsideT_996"), dtemp = has(m.design_temp) ? m.design_temp * 1 : null;
        row("Outside design temperature", "Measured: colder for 35 hours a year (99.6%), local weather",
            dtemp !== null ? [t1(dtemp) + unit("°C"), "form"] : null,
            d996 ? [t1(d996.value) + unit("°C"), d996.details && d996.details.blocks ? d996.details.blocks.length + " year" + (d996.details.blocks.length > 1 ? "s" : "") : ""] : null,
            dtemp !== null && d996 ? dK(d996.value, dtemp) : "");

        // Heat loss at the design outside temperature
        var hl = mv("heat_loss_design"), design_hl = num(m.heat_loss);
        row("Heat loss at design", "Measured: line fitted to daily heat against inside − outside temperature" + (hl && hl.details && hl.details.extrapolated ? ", extrapolated" : ""),
            design_hl ? [fmt(design_hl, 1) + unit("kW"), "form"] : null,
            hl ? [fmt(hl.value, 1) + unit("kW"), hl.lower !== null && hl.upper !== null ? "80% range " + fmt(hl.lower, 1) + "–" + fmt(hl.upper, 1) : ""] : null,
            design_hl && hl ? dPct(hl.value, design_hl) : "");

        // Heat pump output as a multiple of the heat loss
        var hp = num(m.hp_output);
        if (hp) row("Heat pump output ÷ heat loss", "Heat pump " + fmt(hp, 1) + " kW on the form",
            design_hl ? ['×' + (hp / design_hl).toFixed(2), "form heat loss"] : null,
            hl ? ['×' + (hp / hl.value).toFixed(2), "measured heat loss"] : null, "");

        // Flow temperature: the highest of the coldest days, and the line through
        // the map read off at the design outside temperature
        var ft = num(m.flow_temp), cold = mv("flowT_coldest_days"), inf = mv("flowT_design_inferred");
        var cc = cold ? cold.details || {} : {};
        row("Flow temperature, coldest days", "Measured: highest of the " + (cold ? cold.samples + " " : "") + "coldest days, weighted by space heating" +
            (has(m.design_temp) ? "; design is at " + t1(m.design_temp) + "°C outside" : ""),
            ft ? [t1(ft) + unit("°C"), "form"] : null,
            cold ? [period(cold.start_time, cold.end_time, t1(cold.value) + unit("°C"), date(cold.start_time) + ', open with the weighted flow temperature highlighted', { flowt: cold.value, outsidet: cc.outsideT }),
                has(cc.outsideT) ? "at " + t1(cc.outsideT) + "°C outside" : ""] : null,
            ft && cold ? dK(cold.value, ft) : "");
        if (inf) row("Flow temperature at design outside", "Measured: the most common flow temperature at each outside temperature, line extended to design",
            ft ? [t1(ft) + unit("°C"), "form"] : null,
            [t1(inf.value) + unit("°C"), "at " + t1((inf.details || {}).design_outsideT) + "°C outside"],
            ft ? dK(inf.value, ft) : "");

        // Flow temperature the emitters need at the measured design outside
        // temperature: the measured heat loss there (heat_loss_design_measured,
        // read off at ROOM), through the measured emitter capacity at ΔT50,
        // plus half the measured coldest days' flow - return ΔT. The range is
        // from the heat loss's 80% range only
        var em = hp_ms_data.emitter, e = em && em.e ? em.e : null;
        var dt = mv("dT_coldest_days"), hlm = mv("heat_loss_design_measured");
        function flow_need(q) { return ROOM + 50 * Math.pow(q / e.value, 1 / e.details.exponent) + dt.value / 2; }
        if (hlm && dt && (e || em)) {
            var hd = hlm.details || {}, fn = e ? flow_need(hlm.value) : null;
            var fn_lo = e && hlm.lower !== null && hlm.lower > 0 ? flow_need(hlm.lower) : null, fn_hi = e && hlm.upper !== null ? flow_need(hlm.upper) : null;
            var mwt_need = e ? fn - dt.value / 2 : null;
            row("Flow temperature needed at design", "Estimated: measured emitter capacity and heat loss at the measured design outside temperature" +
                (e ? "" : "; " + (em.message ? esc(em.message) : "loading the steady running episodes…")),
                ft ? [t1(ft) + unit("°C"), "form"] : null,
                e ? [t1(fn) + unit("°C"), "at " + t1(hd.design_outsideT) + "°C outside" + (fn_lo !== null && fn_hi !== null ? ", " + t1(fn_lo) + "–" + t1(fn_hi) : "")] : null,
                ft && e ? dK(fn, ft) : "",
                e ? about("The flow temperature these emitters would need to give out the measured heat loss on a design day.", [
                    ["Heat loss", "<b>" + fmt(hlm.value, 2) + " kW</b> at " + t1(hd.design_outsideT) + "°C outside, the measured 99.6% design temperature, and " + ROOM + "°C inside: " +
                        "the line fitted to " + (hd.days || hlm.samples) + " days of daily heat against inside − outside temperature" +
                        (hd.extrapolated ? ", extended beyond the coldest day (ΔT " + fmt(hd.max_dT, 1) + " K)" : "") + "."],
                    ["Emitters", "<b>" + fmt(e.value, 1) + " kW</b> at ΔT50, from " + e.samples + " steady running periods (exponent " + e.details.exponent + "). " +
                        "To give " + fmt(hlm.value, 2) + " kW they need a mean water temperature of " + ROOM + " + 50 × (" + fmt(hlm.value, 2) + " ÷ " + fmt(e.value, 1) + ")<sup>1/" + e.details.exponent + "</sup> = <b>" + t1(mwt_need) + "°C</b>."],
                    ["Flow", "Mean water + half the flow − return ΔT measured on the coldest days (" + fmt(dt.value, 1) + " K): <b>" + t1(fn) + "°C</b>." +
                        (fn_lo !== null && fn_hi !== null ? " " + t1(fn_lo) + "–" + t1(fn_hi) + "°C across the heat loss's 80% range." : "")],
                    ["Caveats", "Assumes the same rooms are heated as during the steady running periods, and the radiator exponent used for the emitter capacity. " +
                        "Doesn't include weather compensation offsets or any losses between the heat pump and the emitters."]
                ]) : "");
        }

        // Room temperature on the coldest days
        var rc = mv("roomT_coldest_days");
        row("Room temperature, coldest days", "Measured: mean of the coldest days, from the room sensor",
            [t1(ROOM) + unit("°C"), "assumed"],
            rc ? [t1(rc.value) + unit("°C"), rc.lower !== null && rc.upper !== null && rc.upper > rc.lower ? "days " + t1(rc.lower) + "–" + t1(rc.upper) : ""] : null,
            rc ? dK(rc.value, ROOM) : "");

        // Flow − return ΔT and flow rate on the coldest days
        var fr = mv("flowrate_coldest_days");
        row("Flow − return ΔT, coldest days", "Measured: the 3 coldest days, weighted by heat output",
            [DESIGN_DT.toFixed(1) + unit("K"), "assumed"],
            dt ? [fmt(dt.value, 1) + unit("K"), dt.lower !== null && dt.upper !== null && dt.upper > dt.lower ? "days " + fmt(dt.lower, 1) + "–" + fmt(dt.upper, 1) : ""] : null,
            dt ? signed(dt.value - DESIGN_DT, 1, " K") : "");
        var need = design_hl ? design_hl / (CP_FLOW * DESIGN_DT) * 60 : null;
        var rmin = num(m.hp_min_flowrate), rmax = num(m.hp_max_flowrate);
        row("Flow rate, coldest days", "Measured: heat ÷ (cp × ΔT)" + (rmin && rmax ? "; rated " + rmin + "–" + rmax + " L/min" : "") + (separated ? "; heat pump side" : ""),
            need ? [fmt(need, 1) + unit("L/min"), "form heat loss at " + DESIGN_DT + " K"] : null,
            fr ? [fmt(fr.value, 1) + unit("L/min"), ""] : null,
            need && fr ? dPct(fr.value, need) : "");

        // Emitter capacity at ΔT50, against what the form's heat loss and flow
        // temperature imply (as the tile)
        var implied = null;
        var mwt = ft ? ft - DESIGN_DT / 2 : null, n_exp = e ? e.details.exponent : EMITTER_PARAMS.n;
        if (design_hl && mwt && mwt > ROOM + 2) implied = design_hl / Math.pow((mwt - ROOM) / 50, n_exp);
        row("Emitter capacity at ΔT50", e ? "Measured: " + e.samples + " steady running periods, weighted by heat" : (em && em.message ? esc(em.message) : "Loading the steady running episodes…"),
            implied ? [fmt(implied, 1) + unit("kW"), "from form heat loss and flow temperature"] : null,
            e ? [fmt(e.value, 1) + unit("kW"), e.lower !== null ? "80% " + fmt(e.lower, 1) + "–" + fmt(e.upper, 1) : ""] : null,
            implied && e ? dPct(e.value, implied) : "");

        // Annual space heating and SPF, last 365 days
        if (t) {
            var epc = num(m.EPC_spaceheat_demand), space = num(t.space_heat_kwh);
            row("Space heating per year", "Measured: last 365 days, not weather corrected",
                epc ? [fmt(epc, 0) + unit("kWh"), "EPC"] : null,
                space ? [fmt(space, 0) + unit("kWh"), ""] : null,
                epc && space ? dPct(space, epc) : "");
            // Both design figures come from DesignEstimates (system/design_estimates_model.php):
            // a space heating and a hot water figure, weighted by the last 365 days'
            // measured space and water heat, so they compare efficiency only.
            // The hot water SCOP isn't stored: worked back from the blend
            var spf = num(t.combined_cop), mcs = num(m.mcs031_spf), scop = num(m.scop_spf);
            var sp_kwh = num(t.space_heat_kwh), w_kwh = num(t.water_heat_kwh);
            var split = sp_kwh && w_kwh ? "<b>" + fmt(sp_kwh, 0) + " kWh</b> space heating and <b>" + fmt(w_kwh, 0) + " kWh</b> hot water (" +
                Math.round(100 * w_kwh / (sp_kwh + w_kwh)) + "% of the heat)" : "the measured space and water heat";
            var measured_txt = "Heat ÷ electricity over the last 365 days, all modes, within this system's metering boundary" +
                (num(m.metering_boundary_code) ? " (H" + (m.metering_boundary_code * 1) + ")" : "") + ".";
            var blend_txt = "Weighted by the last 365 days' " + split + ": total heat ÷ (space heat ÷ space figure + water heat ÷ water figure). " +
                "The same heat on both sides, so this compares efficiency only, not demand.";
            var mcs_space = num(m.mcs031_space_spf), band = ft ? Math.max(35, Math.ceil(ft / 5) * 5) : null;
            var gshp = /ground/i.test(m.hp_type || "");
            row("SPF against MCS 031", "Design: MCS 031 space heating SPF and hot water at 1.9, weighted by the measured heat",
                mcs ? [mcs.toFixed(2), "MCS 031"] : null, spf ? [spf.toFixed(2), "last 365 days"] : null,
                mcs && spf ? dPct(spf, mcs) : "",
                about("The SPF the MCS 031 performance estimate gives, applied to this system's measured heat.", [
                    ["Space heating", mcs_space ? "MCS 031 Table 2, " + (gshp ? "ground" : "air") + " source, design flow " + t1(ft) + "°C on the form" +
                        " (the band up to " + band + "°C): <b>" + mcs_space.toFixed(1) + "</b>. The table depends on the flow temperature only." : ""],
                    ["Hot water", "A fixed <b>1.9</b> for any heat pump."],
                    ["Combined", blend_txt],
                    ["Measured", measured_txt],
                    ["Left out", "Immersion pasteurisation, which MCS 031 adds to its electricity estimate but not to an SPF. Needs a year of data and a hot water flag; none for hybrids."],
                    ["How it compares", "Across the systems here MCS 031 comes out well below measured SPF, a median of about 29% low: it isn't meant as a prediction of what a system will achieve."]
                ]));
            var scop_space = num(m.scop_space), water_scop = null;
            if (scop && scop_space && sp_kwh && w_kwh) {
                var w_elec = (sp_kwh + w_kwh) / scop - sp_kwh / scop_space;
                if (w_elec > 0) water_scop = w_kwh / w_elec;
            }
            var dhw_t = num(m.dhw_target_temperature), dhw_assumed = !dhw_t;
            if (dhw_assumed) dhw_t = 50;
            if (scop) row("SPF against manufacturer SCOP", "Design: declared SCOP at the design flow and hot water temperatures, weighted by the measured heat",
                [scop.toFixed(2), "manufacturer"], spf ? [spf.toFixed(2), "last 365 days"] : null,
                spf ? dPct(spf, scop) : "",
                about("The SPF the manufacturer's declared SCOP gives, applied to this system's measured heat.", [
                    ["Space heating", scop_space ? "SCOP declared to MCS for " + esc([m.hp_manufacturer, m.hp_model].filter(has).join(" ") || "this model") +
                        " at the form's " + t1(ft) + "°C design flow: <b>" + scop_space.toFixed(2) + "</b>. Interpolated between the declared temperatures; below 35°C the 35°C figure." : ""],
                    ["Hot water", "SCOP at the hot water target + 5 K: " + (dhw_t + 5) + "°C" +
                        (dhw_assumed ? " (target not on the form, 50°C assumed)" : " (target " + fmt(dhw_t, 0) + "°C on the form)") +
                        (water_scop ? ": <b>" + water_scop.toFixed(2) + "</b>" : "") + "."],
                    ["Combined", blend_txt],
                    ["Measured", measured_txt],
                    ["Caveats", "SCOP is declared for an average European climate (design −10°C) and covers the unit only. " +
                        "Across the systems here it gets the average about right, but more than 10% out for about 40% of systems: " +
                        "design flow temperatures are often higher than systems run at, and SCOP is optimistic at the temperatures they do run at."]
                ]));
        }

        if (!rows.length) return "";
        return '<div class="hp-ms-cmp-wrap"><table class="hp-ms-cmp"><thead><tr><th scope="col"></th><th scope="col">Design</th><th scope="col">Measured</th><th scope="col">Difference</th></tr></thead>' +
            '<tbody>' + rows.join("") + '</tbody></table></div>';
    }

    // -- Card ------------------------------------------------------------------
    var table_view = hp_ms_state.view == "table";
    var view_toggle = '<div class="btn-group app-segmented hp-ms-view-toggle">' + [["tiles", "grid", "Tiles"], ["table", "table", "Table"]].map(function (o) {
        var on = hp_ms_state.view == o[0];
        return '<button type="button" class="btn' + (on ? ' active' : '') + '" data-ms-view="' + o[0] + '" aria-pressed="' + on + '"><i class="bi bi-' + o[1] + '"></i> <span>' + o[2] + '</span></button>';
    }).join("") + '</div>';
    var body = section("Design and efficiency", table_view ? "Design: from the form, or assumed where it has no field" : "",
            table_view ? compare_table() || note_html("No design or measured figures yet") :
                '<div class="hp-ms-grid">' + sizing() + flow() + outside() + room() + emitters() + flowrate() + carnot() + volumes() + '</div>', view_toggle) +
        checks();

    var updated = 0;
    for (var k in ms) if (ms[k].updated > updated) updated = ms[k].updated;
    var note = '<span class="app-caption-note">' + (updated ? 'From the monitoring data, ' + esc(date(updated)) : 'From the monitoring data') + '</span>';
    hp_ms_info_close();
    H.card(el, "measurements", "Measurements", note, body, measurements_on_open);
    if (heatdemand_autoopen) heatdemand_show();
}

// Last 365 day stats for this card, when the totals card hasn't loaded them
// (myheatpump.js loads them only once the app config has loaded)
function last365_load() {
    if (hp_ms_data.last365_loading || typeof config == "undefined") return;
    hp_ms_data.last365_loading = true;
    $.ajax({
        url: path + "system/stats/last365",
        data: { id: config.id, readkey: apikey },
        dataType: "json",
        success: function (result) {
            hp_ms_data.last365 = result && result[config.id] ? result[config.id] : null;
            hp_ms_data.last365_loaded = true;
            measurements_card_render();
        },
        error: function () { hp_ms_data.last365_loaded = true; measurements_card_render(); }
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
// of episodes. Sets hp_ms_data.emitter and hp_ms_data.level
var EMITTER_PARAMS = { ratedDT: 50, n: 1.3, minDT: 5 };
function emitter_load() {
    if (hp_ms_data.emitter || hp_ms_data.emitter_loading || typeof config == "undefined" || typeof transform != "function") return;
    hp_ms_data.emitter_loading = true;
    function done(r, lv) {
        hp_ms_data.emitter = r;
        hp_ms_data.level = lv || { message: r.message };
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
            if (pts.length < 20) return done({ message: eps.length ? "Too few usable episodes (" + pts.length + ")" : "Needs heat, return and room temperature feeds" }, lv);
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
    hp_ms_place_marks();
}

// Peak tick labels: above the bar where they clear the other labels, else
// below, else hidden (the tick keeps its hover text). Needs the layout, so
// runs when the card is shown and on resize
function hp_ms_place_marks() {
    function hits(a, b) { return a.left < b.right + 4 && b.left < a.right + 4 && a.top < b.bottom && b.top < a.bottom; }
    document.querySelectorAll("#measurements-block .hp-sys-scale").forEach(function (bar) {
        var marks = bar.querySelectorAll(".hp-sys-scale-tag.is-mark");
        if (!marks.length) return;
        var box = bar.getBoundingClientRect();
        if (!box.width) return;
        var placed = [];
        bar.querySelectorAll(".hp-sys-scale-tag:not(.is-mark), .hp-sys-scale-end").forEach(function (t) { placed.push(t.getBoundingClientRect()); });
        marks.forEach(function (t) {
            t.classList.remove("is-hidden");
            var ok = ["is-above", "is-below"].some(function (row) {
                t.classList.remove("is-above", "is-below");
                t.classList.add(row);
                var r = t.getBoundingClientRect();
                if (r.left < box.left - 2 || r.right > box.right + 2) return false;
                if (placed.some(function (p) { return hits(r, p); })) return false;
                placed.push(r);
                return true;
            });
            if (!ok) t.classList.add("is-hidden");
        });
    });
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

// Tiles or table, flow temperature map Explore, volume toggle and pipe size buttons. One delegated handler,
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
        var w = e.target.closest("[data-ms-view]");
        if (w) {
            hp_ms_state.view = w.getAttribute("data-ms-view");
            try { localStorage.setItem("hp_ms_view", hp_ms_state.view); } catch (err) {}
            measurements_card_render();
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
    window.addEventListener("resize", function () { clearTimeout(timer); timer = setTimeout(function () { flowmap_draw(); heatdemand_draw(); hp_ms_place_marks(); }, 100); });
})();
