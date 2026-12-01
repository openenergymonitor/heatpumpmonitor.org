// Flow temperature map for the Measurements card's Flow temperature tile:
// decoded from the nightly flowT_map PNG, then drawn on a canvas with the peak
// flow temperature at each outside temperature and the inferred design point.
// flowmap_build() gives the card the decoded data (drawing the card again once
// the PNG has decoded); flowmap_draw() draws it when the card opens and on resize.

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
    var c = hp_ms_data.png;
    if (c && c.updated == fm.updated) return c.data;
    if (c && c.loading == fm.updated) return null;
    hp_ms_data.png = { loading: fm.updated };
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
        hp_ms_data.png = { updated: fm.updated, data: data };
        measurements_card_render();
    };
    img.onerror = function () { hp_ms_data.png = { updated: fm.updated, data: null }; };
    img.src = "data:image/png;base64," + dt.png;
    return null;
}

// Draws the map to fit its box; called when the card opens and on resize
function flowmap_draw() {
    var wrap = document.getElementById("hp-ms-map"), d = hp_ms_data.png ? hp_ms_data.png.data : null;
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
