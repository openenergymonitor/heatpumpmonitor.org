// System card: the system form (system_meta) below the totals. Any field may
// be missing or empty, and a group with nothing to show is left out. Helpers
// and the card shell are in myheatpump_cards.js.

function system_meta_render() {
    var m = window.system_meta;
    var el = document.getElementById("system-block");
    if (!m || !el) return;
    var H = hp_sys, esc = H.esc, has = H.has, num = H.num, fmt = H.fmt, link = H.link, safe_url = H.safe_url,
        fact = H.fact, chip = H.chip, group = H.group;

    // -- Groups ---------------------------------------------------------------
    var icon_house = '<span class="hp-sys-icon"><i class="bi bi-house"></i></span>';
    var icon_rad = '<span class="hp-sys-icon"><span class="svg-icon-radiator"></span></span>';
    var icon_dhw = '<span class="hp-sys-icon"><span class="svg-icon-shower"></span></span>';
    var icon_meter = '<span class="hp-sys-icon"><i class="bi bi-speedometer2"></i></span>';
    var icon_installer = '<span class="hp-sys-icon"><i class="bi bi-tools"></i></span>';
    var icon_hp = '<span class="hp-sys-icon"><span class="svg-icon-hpmon"></span></span>';

    function heatpump_group() {
        var name = [m.hp_manufacturer, m.hp_model].filter(has).join(" ");
        var b = "";
        b += fact("Make & model", name);
        b += fact("Type", m.hp_type);
        b += fact("Refrigerant", m.refrigerant);
        if (num(m.hp_max_output)) b += fact("Datasheet max", fmt(m.hp_max_output, 1), "kW");
        if (num(m.hp_max_output_test)) b += fact("Tested max", fmt(m.hp_max_output_test, 1), "kW");
        var chips = "";
        if (m.hp_hybrid) chips += chip("Hybrid", true, "fire");
        if (m.uses_backup_heater) chips += chip("Backup heater", true, "lightning-charge");
        if (chips) b += '<div class="hp-sys-chips">' + chips + '</div>';
        return group(icon_hp, "Heat pump", b);
    }

    function property_group() {
        var b = "";
        b += fact("Property", m.property);
        b += fact("Built", m.age);
        if (num(m.floor_area)) b += fact("Floor area", fmt(m.floor_area, 0), "m²");
        if (num(m.heat_loss) && num(m.floor_area)) b += fact("Design heat loss", fmt(1000 * m.heat_loss / m.floor_area, 0), "W/m²");
        b += fact("Insulation", m.insulation);
        return group(icon_house, "Property", b);
    }

    function heating_group() {
        var b = "";
        var emitters = [["New radiators", m.new_radiators], ["Existing radiators", m.old_radiators], ["Underfloor", m.UFH], ["Fan coils", m.fan_coil_radiators]];
        if (emitters.some(function (e) { return e[1]; })) {
            b += '<div class="hp-sys-chips">' + emitters.map(function (e) { return chip(e[0], e[1]); }).join("") + '</div>';
        }
        if (num(m.zone_number)) b += fact("Zones", m.zone_number);
        b += fact("Hydraulic separation", m.hydraulic_separation);
        if (m.volumiser) b += fact("Volumiser", "Yes");
        if (m.freeze && m.freeze !== "Not applicable") b += fact("Freeze protection", m.freeze);
        return group(icon_rad, "Space heating", b);
    }

    function water_group() {
        if (!has(m.dhw_method) || m.dhw_method === "None") return group(icon_dhw, "Hot water", has(m.dhw_method) ? fact("Storage", "None") : "");
        var b = "";
        b += fact("Storage", m.dhw_method);
        b += fact("Cylinder", m.dhw_make_model);
        if (num(m.cylinder_volume)) b += fact("Volume", fmt(m.cylinder_volume, 0), "L");
        if (num(m.dhw_target_temperature)) b += fact("Target", fmt(m.dhw_target_temperature, 1), "°C");
        if (has(m.legionella_frequency) && m.legionella_frequency !== "No cylinder") {
            b += fact("Legionella cycle", m.legionella_frequency + (m.legionella_immersion ? " (immersion)" : ""));
        }
        return group(icon_dhw, "Hot water", b);
    }

    function metering_group() {
        var b = "";
        var badges = "";
        if (m.mid_metering) badges += '<span class="hp-sys-badge is-good"><i class="bi bi-patch-check-fill"></i>MID metered</span>';
        if (has(m.metering_boundary_code) && m.metering_boundary_code !== 0) {
            badges += '<span class="hp-sys-badge" title="SEPEMO system boundary">Boundary H' + esc(String(m.metering_boundary_code).replace(/^H/i, "")) + '</span>';
        }
        if (badges) b += '<div class="hp-sys-chips">' + badges + '</div>';
        b += fact("Electricity", m.electric_meter);
        b += fact("Heat", m.heat_meter);
        var inc = [
            ["Primary pump", m.metering_inc_central_heating_pumps],
            ["Secondary pumps", m.metering_inc_secondary_heating_pumps],
            ["Controls", m.metering_inc_controls],
            ["Backup heater", m.metering_inc_boost],
            ["Immersion", m.metering_inc_immersion]
        ];
        if (m.hp_type === "Ground Source") inc.push(["Brine pumps", m.metering_inc_brine_pumps]);
        if (inc.some(function (e) { return has(e[1]); })) {
            b += '<div class="hp-sys-fact-label">Electricity meter includes</div>';
            b += '<div class="hp-sys-chips">' + inc.map(function (e) { return chip(e[0], e[1]); }).join("") + '</div>';
        }
        if (m.data_flag) {
            b += '<div class="hp-sys-flag"><i class="bi bi-exclamation-triangle-fill"></i>' + (has(m.data_flag_note) ? esc(m.data_flag_note) : "Data issue flagged") + '</div>';
        }
        return group(icon_meter, "Metering", b);
    }

    function installer_group() {
        var b = "";
        if (has(m.installer_name)) {
            var logo = has(m.installer_logo) ? '<img class="hp-sys-logo" src="' + esc(path + "theme/img/installers/" + m.installer_logo) + '" alt="">' : "";
            b += '<div class="hp-sys-installer">' + logo + '<div class="hp-sys-installer-name">' + link(m.installer_url, esc(m.installer_name)) + '</div></div>';
        }
        var training = [["Heat Geek", m.heatgeek], ["Ultimate Renewables", m.ultimaterenewables], ["Heating Academy", m.heatingacademy], ["Guild", m.guild]]
            .filter(function (t) { return t[1]; });
        if (training.length) {
            b += '<div class="hp-sys-chips">' + training.map(function (t) { return '<span class="hp-sys-badge"><i class="bi bi-mortarboard"></i>' + esc(t[0]) + '</span>'; }).join("") + '</div>';
        }
        if (num(m.installation_Cost)) b += fact("Installation cost", "£" + Math.round(m.installation_Cost).toLocaleString("en-GB"), "before grant");
        var learn = "";
        if (safe_url(m.youtube)) learn += link(m.youtube, '<i class="bi bi-youtube"></i>YouTube');
        if (safe_url(m.betateach)) learn += link(m.betateach, '<i class="bi bi-mic"></i>BetaTalk');
        if (learn) b += '<div class="hp-sys-links">' + learn + '</div>';
        return group(icon_installer, "Installer", b);
    }

    function notes() {
        if (!has(m.notes)) return "";
        // Escaped first, then web addresses made into links
        var text = esc(m.notes).replace(/https?:\/\/[^\s<]+/g, function (u) {
            return '<a href="' + u + '" target="_blank" rel="noopener">' + u + '</a>';
        });
        return '<blockquote class="hp-sys-notes"><i class="bi bi-quote"></i>' + text + '</blockquote>';
    }

    var groups = heatpump_group() + property_group() + heating_group() + water_group() + metering_group() + installer_group();
    if (!groups && !has(m.notes)) return;

    var note = has(m.location) ? '<span class="app-caption-note"><i class="bi bi-geo-alt"></i> ' + esc(m.location) + '</span>' : '';
    H.card(el, "system", "System", note, (groups ? '<div class="hp-sys-groups">' + groups + '</div>' : '') + notes());

    // A missing installer logo is removed rather than shown broken
    var logo_img = el.querySelector(".hp-sys-logo");
    if (logo_img) logo_img.addEventListener("error", function () { logo_img.remove(); });
}

// Draws both cards again, keeping each open or minimised, e.g. after the heat
// demand tool saves into system_meta
function system_card_render() {
    if (typeof measurements_card_render == "function") measurements_card_render();
    system_meta_render();
}
system_card_render();
