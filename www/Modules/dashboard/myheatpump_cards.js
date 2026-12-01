// System and Measurements cards below the totals: shared helpers, the card
// shell and the Measurements card's loaded data. Loaded before the files that
// draw them: myheatpump_heatdemand.js, myheatpump_measurements.js,
// myheatpump_flowmap.js and myheatpump_system.js. Both cards read globals set
// by myheatpump.php: system_meta (the system form) and system_measurements
// (the nightly measurements); any field may be missing or empty.

// Shared helpers and constants for both cards
var hp_sys = (function () {
    // Constants shared with the nightly measurement script (system_measurements.php)
    var ROOM_T = 20;        // °C: design room temperature, and the room temperature assumed with no room feed (ROOM_T)
    var CP_WATER = 4.15;    // kJ/kg/K, for flow rates (CP_WATER)

    function esc(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
        });
    }
    function has(v) { return v !== null && v !== undefined && v !== "" && !(typeof v === "number" && isNaN(v)); }
    function num(v) { return has(v) && isFinite(v) && v * 1 !== 0 ? v * 1 : null; }
    function fmt(v, dp) { return (Math.round(v * Math.pow(10, dp)) / Math.pow(10, dp)).toString(); }
    function safe_url(u) { return has(u) && /^https?:\/\//i.test(u) ? u : null; }
    function link(u, text) {
        u = safe_url(u);
        return u ? '<a href="' + esc(u) + '" target="_blank" rel="noopener">' + text + '</a>' : text;
    }

    // Label and value pair; nothing when the value is empty
    function fact(label, value, unit) {
        if (!has(value)) return "";
        return '<div class="hp-sys-fact"><div class="hp-sys-fact-label">' + esc(label) + '</div>' +
            '<div class="hp-sys-fact-value">' + esc(value) +
            (unit ? '<span class="hp-sys-unit">' + esc(unit) + '</span>' : '') + '</div></div>';
    }
    // On or off chip, for the tick boxes of the form
    function chip(label, on, icon) {
        return '<span class="hp-sys-chip' + (on ? ' is-on' : '') + '">' +
            '<i class="bi bi-' + (icon || (on ? 'check-lg' : 'dash')) + '"></i>' + esc(label) + '</span>';
    }
    function group(icon, title, body, extra_class) {
        if (!body) return "";
        return '<div class="hp-sys-group' + (extra_class ? ' ' + extra_class : '') + '">' +
            '<div class="hp-sys-group-head">' + icon + '<span>' + esc(title) + '</span></div>' + body + '</div>';
    }

    // Measured design parameters (system_measurements), by name. Null when not measured
    function mv(name) { var ms = window.system_measurements || {}; return ms[name] && ms[name].value !== null ? ms[name] : null; }

    // Link that opens the power view for a period, unix s. data: measured values
    // to highlight in the stats, as data- attributes ({ flowt, outsidet } or { heatkw })
    function period(start, end, text, title, data) {
        if (!start || !end) return text;
        var attrs = "";
        for (var k in (data || {})) if (has(data[k])) attrs += ' data-' + k + '="' + esc(data[k]) + '"';
        return '<a href="#" class="hp-sys-period" data-start="' + (start * 1000) + '" data-end="' + (end * 1000) + '"' + attrs +
            (title ? ' title="' + esc(title) + '"' : '') + '>' + text + '</a>';
    }
    function chip_date(t) { return esc(date(t).replace(/ \d{4}$/, "")); }
    function date(t, with_time) {
        var opts = { day: "numeric", month: "short", year: "numeric" };
        if (with_time) { opts.hour = "2-digit"; opts.minute = "2-digit"; }
        return new Date(t * 1000).toLocaleString("en-GB", opts);
    }
    // Label and value pair where the value is already HTML
    function fact_html(label, html) {
        return '<div class="hp-sys-fact"><div class="hp-sys-fact-label">' + esc(label) + '</div>' +
            '<div class="hp-sys-fact-value">' + html + '</div></div>';
    }

    // Marker on a scale bar: position in % of the scale
    function pct(v, lo, hi) { return Math.max(0, Math.min(100, 100 * (v - lo) / (hi - lo))); }


    // Card caption with a Hide/Show button above a body. Draws into el, keeping
    // the body open or minimised as it was (minimised on the first draw).
    // on_open: called each time the body is shown, e.g. to size a chart
    function card(el, key, label, note_html, body_html, on_open) {
        var prev = document.getElementById(key + "-body");
        var start_open = prev ? !prev.hidden : false;
        el.innerHTML = '<div class="app-card-caption hp-sys-caption"><span class="app-section-label">' + esc(label) + '</span>' + (note_html || '') +
            '<div class="btn-group app-segmented ms-auto"><button class="btn" id="' + key + '-toggle" aria-expanded="true" aria-controls="' + key + '-body">' +
            '<i class="bi bi-chevron-up"></i> <span>Hide</span></button></div></div>' +
            '<div id="' + key + '-body">' + body_html + '</div>';
        el.style.display = "";
        var body = document.getElementById(key + "-body");
        var btn = document.getElementById(key + "-toggle");
        var what = label.toLowerCase();
        function set_open(open) {
            body.hidden = !open;
            el.classList.toggle("is-collapsed", !open);
            btn.setAttribute("aria-expanded", open ? "true" : "false");
            btn.title = (open ? "Hide" : "Show") + " the " + what;
            btn.querySelector("i").className = "bi bi-chevron-" + (open ? "up" : "down");
            btn.querySelector("span").textContent = open ? "Hide" : "Show";
            if (open && on_open) on_open();
        }
        btn.addEventListener("click", function () { set_open(body.hidden); });
        set_open(start_open);
    }

    return { ROOM_T: ROOM_T, CP_WATER: CP_WATER, esc: esc, has: has, num: num, fmt: fmt, safe_url: safe_url, link: link, fact: fact, chip: chip, group: group,
        mv: mv, period: period, chip_date: chip_date, date: date, fact_html: fact_html, pct: pct, card: card };
})();

// Data the Measurements card loads, null until it arrives:
//   last365: the last 365 days' stats, when the totals card hasn't loaded them
//     (last365_loading while requested; last365_loaded once either has answered)
//   emitter: { e } or { message }, emitter capacity from the steady running episodes
//   level: { value, hours, ... } or { message }, level against the datasheet, from the same episodes
//   png: { updated, data } or { loading }, the decoded flow temperature map
var hp_ms_data = { last365: null, last365_loading: false, last365_loaded: false, emitter: null, emitter_loading: false, level: null, png: null };

// Measured periods open the power view for that day or window. One delegated
// handler, since the card's content is redrawn.
["measurements-block", "system-block"].forEach(function (id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.addEventListener("click", function (e) {
        var a = e.target.closest(".hp-sys-period");
        if (!a || typeof hp_open_power != "function") return;
        e.preventDefault();
        var start = parseInt(a.getAttribute("data-start")), end = parseInt(a.getAttribute("data-end"));
        // Days behind the measured flow temperature open with it highlighted in the stats
        if (a.hasAttribute("data-flowt") && typeof hp_open_measured_flowT == "function") hp_open_measured_flowT(start, end, parseFloat(a.getAttribute("data-flowt")),
            a.hasAttribute("data-outsidet") ? parseFloat(a.getAttribute("data-outsidet")) : null);
        else if (a.hasAttribute("data-heatkw") && typeof hp_open_measured_heat == "function") hp_open_measured_heat(start, end, parseFloat(a.getAttribute("data-heatkw")));
        else if (a.hasAttribute("data-dt") && typeof hp_open_measured_hydraulics == "function") hp_open_measured_hydraulics(start, end, parseFloat(a.getAttribute("data-dt")),
            parseFloat(a.getAttribute("data-flowrate")), parseFloat(a.getAttribute("data-hkw")));
        else hp_open_power(start, end);
        window.scrollTo(0, 0);
    });
});
