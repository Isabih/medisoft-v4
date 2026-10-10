<?php /* staging/tabs/triage.php — Triage tab, redesigned to the Medisoft template.
   FRONT-END ONLY. Same endpoints (triage_status.php, save_vitals.php,
   get_vitals_history.php), same field ids, same clinical thresholds and
   validation as app/views/triage.php — only the markup/styling changed. */ ?>
<div class="triage-layout">

  <!-- ===== Queue ===== -->
  <div class="panel">
    <div class="panel-header">
      <h2>Triage queue</h2>
      <span class="sub" id="triage-count-sub"></span>
    </div>

    <div class="toolbar">
      <div class="search" id="triageSearchWrap">
        <span class="h-icon" data-icon="search"></span>
        <input id="triage-search-input" placeholder="Search patient by name or code">
        <button class="clear" type="button" aria-label="Clear">&times;</button>
      </div>
      <div class="date-wrap"><span class="date-label">From</span><input type="date" id="triageFrom"></div>
      <div class="date-wrap"><span class="date-label">To</span><input type="date" id="triageTo"></div>
      <button id="filterTriage" class="btn btn-primary"><span class="h-icon" data-icon="filter"></span> Filter</button>
    </div>

    <div class="table-wrap">
      <table class="tbl clickable">
        <thead>
          <tr>
            <th>Code</th><th>Beneficiary</th><th>Age</th><th>UPID</th>
            <th>Service</th><th>Date</th><th>Status</th><th class="no-print">Action</th>
          </tr>
        </thead>
        <tbody id="triage-patient-table-body"></tbody>
      </table>
    </div>

    <div class="pagination">
      <span id="triage-page-info" class="muted small"></span>
      <div class="pager" id="triage-pagination"></div>
    </div>
  </div>

  <!-- ===== Entry ===== -->
  <div id="triage-form-container">
    <div class="panel"><div class="panel-body">
      <div class="empty-state">
        <span class="h-icon" data-icon="stethoscope"></span>
        <h4>No patient selected</h4>
        <p>Pick a patient from the queue to record triage vital signs.</p>
      </div>
    </div></div>
  </div>

</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const today = new Date().toISOString().split("T")[0];
    $("#triageFrom").val(today);
    $("#triageTo").val(today);

    let allPatients = [];
    let currentPage = 1;
    const itemsPerPage = 10;

    // Same required set / ranges as the live Triage tab.
    const REQUIRED_FIELDS = ["poids", "taille", "temperature", "systolic", "diastolic", "oxygen",
        "muac", "pain_score", "heart_rate", "respiration_rate"];
    const FIELD_RANGES = {
        poids: { min: 1, max: 500 }, taille: { min: 30, max: 250 }, muac: { min: 5, max: 40 },
        temperature: { min: 35, max: 42 }, systolic: { min: 50, max: 250 }, diastolic: { min: 30, max: 150 },
        oxygen: { min: 50, max: 100 }, pain_score: { min: 1, max: 10 },
        heart_rate: { min: 30, max: 200 }, respiration_rate: { min: 10, max: 60 }
    };

    let triageContext = null;
    let currentFindings = {};
    let searchDebounce = null;

    // ---- small local escaper (no external dep) ----
    function esc(s){ return String(s==null?"":s).replace(/[&<>"']/g,function(c){return {"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c];}); }
    // ---- map clinical severity -> template badge class ----
    function sevBadge(sev){ return {info:"b-info",success:"b-done",warning:"b-waiting",danger:"b-uncontrolled"}[sev] || "b-neutral"; }
    function hydrate(el){ if (window.Icons && el) Icons.hydrate(el); }

    loadTriagePatients(today, today, "");
    initVitalsForm();

    $("#filterTriage").on("click", () => {
        loadTriagePatients($("#triageFrom").val(), $("#triageTo").val(), $("#triage-search-input").val().trim());
    });

    $("#triage-search-input").on("keyup", function () {
        $("#triageSearchWrap").toggleClass("has-value", !!this.value);
        clearTimeout(searchDebounce);
        searchDebounce = setTimeout(() => {
            loadTriagePatients($("#triageFrom").val(), $("#triageTo").val(), $("#triage-search-input").val().trim());
        }, 300);
    });
    $("#triageSearchWrap .clear").on("click", function () {
        $("#triage-search-input").val("").trigger("keyup").focus();
    });

    function loadTriagePatients(from, to, search) {
        $.get(base_url + "/app/api/triage_status.php", { from, to, search }, data => {
            allPatients = Array.isArray(data) ? data : [];
            currentPage = 1;
            renderTable();
        });
    }

    // =========================
    // TABLE
    // =========================
    function renderTable() {
        const tbody = $("#triage-patient-table-body");
        if (!allPatients.length) {
            tbody.html('<tr><td colspan="8"><div class="table-empty"><span class="h-icon" data-icon="users"></span>No patients found</div></td></tr>');
            hydrate(tbody[0]);
            $("#triage-pagination").empty();
            $("#triage-page-info").text("");
            $("#triage-count-sub").text("");
            return;
        }

        const pending = [], completed = [];
        allPatients.forEach(c => {
            const badge = c.triage_status === "Completed"
                ? `<span class="badge b-done">Completed</span>`
                : `<span class="badge b-waiting">Pending</span>`;
            const row = `<tr data-client-id="${esc(c.client_id)}" data-date="${esc(c.date)}" data-age="${esc(c.age)}" data-birth-date="${esc(c.birth_date||"")}" data-service-id="${esc(c.service_id)}"
                data-beneficiary="${esc(c.beneficiary||"")}" data-upid="${esc(c.upid||"")}" data-sex="${esc(c.sex||"")}" data-service="${esc(c.service||"")}"
                data-status="${esc(c.triage_status||"Pending")}">
                <td>${esc(c.client_id)}</td>
                <td>${esc(c.beneficiary)}</td>
                <td>${ageText(c.birth_date, c.age)}</td>
                <td>${esc(c.upid||"-")}</td>
                <td>${esc(c.service||"-")}</td>
                <td>${esc(c.date)}</td>
                <td class="triage-status">${badge}</td>
                <td class="no-print"><button class="btn btn-sm btn-primary start-triage-btn">Start</button></td>
            </tr>`;
            c.triage_status === "Completed" ? completed.push(row) : pending.push(row);
        });

        const rows = [...pending, ...completed];
        tbody.html(rows.slice((currentPage - 1) * itemsPerPage, currentPage * itemsPerPage).join(""));
        $("#triage-count-sub").text(`${pending.length} pending · ${completed.length} completed`);
        renderPagination(rows.length);
    }

    function renderPagination(total) {
        const pages = Math.ceil(total / itemsPerPage);
        const p = $("#triage-pagination").empty();
        $("#triage-page-info").text(total ? `${total} patient${total > 1 ? "s" : ""}` : "");
        if (pages <= 1) return;
        for (let i = 1; i <= pages; i++) {
            p.append(`<button class="${i === currentPage ? "active" : ""}" data-page="${i}">${i}</button>`);
        }
    }
    $(document).on("click", "#triage-pagination button", function () {
        currentPage = parseInt($(this).data("page"));
        renderTable();
    });

    // =========================
    // START TRIAGE
    // =========================
    $(document).on("click", ".start-triage-btn", function () {
        const row = $(this).closest("tr");
        row.addClass("selected").siblings().removeClass("selected");
        triageContext = {
            client_id: row.data("client-id"),
            date: row.data("date"),
            age: row.data("age"),
            service: row.data("service-id")
        };
        const patient = {
            beneficiary: row.data("beneficiary") || row.find("td:nth-child(2)").text(),
            code: row.data("client-id"),
            sex: row.data("sex"),
            age: row.data("age"),
            birthDate: row.data("birth-date"),
            upid: row.data("upid"),
            service: row.data("service"),
            date: row.data("date"),
            hasVitals: row.data("status") === "Completed"
        };
        currentFindings = {};
        $("#triage-form-container").html(buildForm(patient));
        hydrate(document.getElementById("triage-form-container"));
        loadVitalsHistory(triageContext.client_id);
    });

    // =========================
    // PATIENT DETAILS + FORM MARKUP (template components)
    // =========================
    function formatSex(value) {
        if (value === null || value === undefined || value === "") return "-";
        const v = String(value).trim().toLowerCase();
        if (["1", "m", "male"].includes(v)) return "Male";
        if (["2", "f", "female"].includes(v)) return "Female";
        if (v === "other") return "Other";
        if (v === "unknown" || v === "u") return "Unknown";
        return String(value);
    }
    function ageText(birthDate, years) {
        return typeof window.formatAgeDisplay === "function"
            ? window.formatAgeDisplay(birthDate, years)
            : (years === null || years === undefined || years === "" ? "-" : String(years));
    }
    function infoItem(l, v) {
        const val = (v || v === 0) ? esc(String(v)) : "-";
        return `<div class="info-item"><div class="lbl">${l}</div><div class="val">${val}</div></div>`;
    }
    function patientDetails(p) {
        return `<div class="panel" style="margin-bottom:16px">
            <div class="panel-header"><h2>Patient</h2><span class="sub">${esc(p.date || "-")}</span></div>
            <div class="panel-body">
                <div class="info-grid">
                    ${infoItem("Code", p.code)}
                    ${infoItem("Beneficiary", p.beneficiary)}
                    ${infoItem("Sex", formatSex(p.sex))}
                    ${infoItem("Age", ageText(p.birthDate, p.age))}
                    ${infoItem("UPID", p.upid)}
                    ${infoItem("Service", p.service)}
                </div>
            </div>
        </div>`;
    }

    // One vitals field as a template .vital-field. `id` stays identical to the
    // live tab so all the calculation/validation logic below is unchanged.
    window.vital = function (label, id, unit, opts) {
        opts = opts || {};
        return `<div class="vital-field" data-for="${id}">
            <div class="lbl"><span>${label}</span><span id="cat-${id}" class="badge vital-cat is-empty"></span></div>
            <div class="in">
                <input id="${id}" type="${opts.type || "number"}" ${opts.readonly ? "readonly" : ""} ${opts.attrs || ""} placeholder="${opts.ph || ""}">
                ${unit ? `<span class="unit">${unit}</span>` : ""}
            </div>
        </div>`;
    };

    window.buildForm = function (patient) {
        const approved = !!patient.hasVitals;
        return `${patientDetails(patient)}
        <div class="panel">
            <div class="panel-header"><h2>Triage vital signs</h2><span class="sub">Clinical flags update as you type</span></div>
            <div class="panel-body">
                <form id="triage-form">
                    <div class="vitals-grid">
                        ${vital("Poids", "poids", "kg")}
                        ${vital("Taille", "taille", "cm")}
                        ${vital("BMI", "bmi", "", { readonly: true })}
                        ${vital("MUAC", "muac", "cm")}
                        ${vital("Temp", "temperature", "°C")}
                        ${vital("Systolic", "systolic", "mmHg")}
                        ${vital("Diastolic", "diastolic", "mmHg")}
                        ${vital("Respiration", "respiration_rate", "br/min")}
                        ${vital("Oxygen", "oxygen", "%")}
                        ${vital("Pain score", "pain_score", "", { attrs: 'min="1" max="10"', ph: "1–10" })}
                        ${vital("Heart rate", "heart_rate", "bpm")}
                    </div>
                </form>
                <div id="clinical-summary" class="clinical-flags"></div>
                <button type="button" id="save-vitals-btn" class="btn ${approved ? "btn-success" : "btn-primary"} block" style="margin-top:14px">
                    ${approved ? "Vital sign approved" : "Save vital sign"}
                </button>
                <div id="form-status" class="small text-muted" style="margin-top:8px"></div>
            </div>
        </div>`;
    };

    // =========================
    // CLINICAL BADGES (identical thresholds to the live tab)
    // =========================
    function setVitalBadge(selector, label, colorClass) {
        const badge = $(selector);
        const all = "b-info b-done b-waiting b-uncontrolled b-neutral";
        if (!label || !colorClass) { badge.addClass("is-empty").removeClass(all).text(""); return; }
        badge.removeClass("is-empty " + all).addClass(sevBadge(colorClass.replace("bg-", ""))).text(label);
    }
    function severityFromColor(colorClass) { return colorClass.replace("bg-", ""); }

    function updateBmiCategory(bmi) {
        if (bmi === null || isNaN(bmi)) { setVitalBadge("#cat-bmi", null, null); currentFindings.bmi = null; return renderClinicalSummary(); }
        let label, colorClass;
        if (bmi < 18.5) { label = "Underweight"; colorClass = "bg-info"; }
        else if (bmi < 25) { label = "Normal"; colorClass = "bg-success"; }
        else if (bmi < 30) { label = "Overweight"; colorClass = "bg-warning"; }
        else { label = "Obese"; colorClass = "bg-danger"; }
        setVitalBadge("#cat-bmi", label, colorClass);
        currentFindings.bmi = { severity: severityFromColor(colorClass), label, text: `BMI ${bmi} - ${label}` };
        renderClinicalSummary();
    }
    function updatePainCategory(pain) {
        if (pain === null || isNaN(pain)) { setVitalBadge("#cat-pain_score", null, null); currentFindings.pain = null; return renderClinicalSummary(); }
        let label, colorClass;
        if (pain <= 3) { label = "Mild"; colorClass = "bg-success"; }
        else if (pain <= 6) { label = "Moderate"; colorClass = "bg-warning"; }
        else { label = "Severe"; colorClass = "bg-danger"; }
        setVitalBadge("#cat-pain_score", label, colorClass);
        currentFindings.pain = { severity: severityFromColor(colorClass), label, text: `Pain score ${pain} - ${label}` };
        renderClinicalSummary();
    }
    function updateTempCategory(temp) {
        if (isNaN(temp)) { setVitalBadge("#cat-temperature", null, null); currentFindings.temperature = null; return renderClinicalSummary(); }
        let label, colorClass;
        if (temp < 35) { label = "Hypothermia"; colorClass = "bg-info"; }
        else if (temp < 36.1) { label = "Low"; colorClass = "bg-warning"; }
        else if (temp <= 37.2) { label = "Normal"; colorClass = "bg-success"; }
        else if (temp <= 38) { label = "Elevated"; colorClass = "bg-warning"; }
        else { label = "Fever"; colorClass = "bg-danger"; }
        setVitalBadge("#cat-temperature", label, colorClass);
        currentFindings.temperature = { severity: severityFromColor(colorClass), label, text: `Temperature ${temp}°C - ${label}` };
        renderClinicalSummary();
    }
    function updateOxygenCategory(spo2) {
        if (isNaN(spo2)) { setVitalBadge("#cat-oxygen", null, null); currentFindings.oxygen = null; return renderClinicalSummary(); }
        let label, colorClass;
        if (spo2 < 90) { label = "Low"; colorClass = "bg-danger"; }
        else if (spo2 < 95) { label = "Mild Hypoxia"; colorClass = "bg-warning"; }
        else { label = "Normal"; colorClass = "bg-success"; }
        setVitalBadge("#cat-oxygen", label, colorClass);
        currentFindings.oxygen = { severity: severityFromColor(colorClass), label, text: `Oxygen ${spo2}% - ${label}` };
        renderClinicalSummary();
    }
    function updateHeartRateCategory(hr) {
        if (isNaN(hr)) { setVitalBadge("#cat-heart_rate", null, null); currentFindings.heart_rate = null; return renderClinicalSummary(); }
        let label, colorClass;
        if (hr < 60) { label = "Bradycardia"; colorClass = "bg-warning"; }
        else if (hr <= 100) { label = "Normal"; colorClass = "bg-success"; }
        else { label = "Tachycardia"; colorClass = "bg-danger"; }
        setVitalBadge("#cat-heart_rate", label, colorClass);
        currentFindings.heart_rate = { severity: severityFromColor(colorClass), label, text: `Heart rate ${hr} bpm - ${label}` };
        renderClinicalSummary();
    }
    function updateRespirationCategory(rr) {
        if (isNaN(rr)) { setVitalBadge("#cat-respiration_rate", null, null); currentFindings.respiration_rate = null; return renderClinicalSummary(); }
        let label, colorClass;
        if (rr < 12) { label = "Low"; colorClass = "bg-warning"; }
        else if (rr <= 20) { label = "Normal"; colorClass = "bg-success"; }
        else { label = "Elevated"; colorClass = "bg-danger"; }
        setVitalBadge("#cat-respiration_rate", label, colorClass);
        currentFindings.respiration_rate = { severity: severityFromColor(colorClass), label, text: `Respiration rate ${rr}/min - ${label}` };
        renderClinicalSummary();
    }
    function updateMuacCategory(muac, age) {
        if (isNaN(muac)) { setVitalBadge("#cat-muac", null, null); currentFindings.muac = null; return renderClinicalSummary(); }
        let label, colorClass;
        const isYoungChild = (age !== undefined && age !== null && age !== "" && parseFloat(age) < 5);
        if (isYoungChild) {
            if (muac < 11.5) { label = "SAM"; colorClass = "bg-danger"; }
            else if (muac < 12.5) { label = "MAM"; colorClass = "bg-warning"; }
            else { label = "Normal"; colorClass = "bg-success"; }
        } else {
            if (muac < 18.5) { label = "Severe"; colorClass = "bg-danger"; }
            else if (muac <= 22.5) { label = "At Risk"; colorClass = "bg-warning"; }
            else { label = "Normal"; colorClass = "bg-success"; }
        }
        setVitalBadge("#cat-muac", label, colorClass);
        currentFindings.muac = { severity: severityFromColor(colorClass), label, text: `MUAC ${muac} cm - ${label}` };
        renderClinicalSummary();
    }
    function updateBloodPressureCategory() {
        const systolic = parseFloat($("#systolic").val());
        const diastolic = parseFloat($("#diastolic").val());
        if (isNaN(systolic) || isNaN(diastolic)) {
            setVitalBadge("#cat-systolic", null, null); setVitalBadge("#cat-diastolic", null, null);
            currentFindings.bp = null; return renderClinicalSummary();
        }
        let label, colorClass;
        if (systolic < 90 || diastolic < 60) { label = "Low"; colorClass = "bg-info"; }
        else if (systolic < 120 && diastolic < 80) { label = "Normal"; colorClass = "bg-success"; }
        else if (systolic < 130 && diastolic < 80) { label = "Elevated"; colorClass = "bg-warning"; }
        else { label = "High"; colorClass = "bg-danger"; }
        setVitalBadge("#cat-systolic", label, colorClass);
        setVitalBadge("#cat-diastolic", label, colorClass);
        currentFindings.bp = { severity: severityFromColor(colorClass), label, text: `Blood pressure ${systolic}/${diastolic} mmHg - ${label}` };
        renderClinicalSummary();
    }

    function renderClinicalSummary() {
        const abnormal = Object.values(currentFindings).filter(f => f && f.severity !== "success");
        const box = $("#clinical-summary");
        if (!abnormal.length) { box.html(""); return; }
        const rows = abnormal.map(f =>
            `<div class="flag-row"><span class="badge ${sevBadge(f.severity)}">${esc(f.label)}</span><span>${esc(f.text)}</span></div>`
        ).join("");
        box.html(`<div class="care-card">
            <div class="care-card-title">Clinical flags <span class="text-muted" style="font-weight:400;text-transform:none;letter-spacing:0">(reference only — not a diagnosis)</span></div>
            ${rows}
        </div>`);
    }

    // =========================
    // BMI CALC + SAVE (button click; no auto-save)
    // =========================
    function initVitalsForm() {
        $(document).on("input change", "#triage-form input, #triage-form select", function () {
            const id = this.id;
            if (id === "poids" || id === "taille") {
                const w = parseFloat($("#poids").val()), h = parseFloat($("#taille").val());
                if (w > 0 && h > 0) { const bmi = (w / ((h / 100) ** 2)).toFixed(2); $("#bmi").val(bmi); updateBmiCategory(parseFloat(bmi)); }
                else updateBmiCategory(null);
            }
            if (id === "temperature") updateTempCategory(parseFloat($(this).val()));
            if (id === "oxygen") updateOxygenCategory(parseFloat($(this).val()));
            if (id === "heart_rate") updateHeartRateCategory(parseFloat($(this).val()));
            if (id === "respiration_rate") updateRespirationCategory(parseFloat($(this).val()));
            if (id === "pain_score") updatePainCategory(parseFloat($(this).val()));
            if (id === "muac") updateMuacCategory(parseFloat($(this).val()), triageContext ? triageContext.age : null);
            if (id === "systolic" || id === "diastolic") updateBloodPressureCategory();

            $(this).closest(".vital-field").removeClass("invalid").find(".vital-err").remove();
        });

        $(document).on("click", "#save-vitals-btn", function () {
            const btn = $(this);
            if (!triageContext) return;

            const payload = {
                ...triageContext,
                poids: $("#poids").val().trim(), taille: $("#taille").val().trim(),
                temperature: $("#temperature").val().trim(), systolic: $("#systolic").val().trim(),
                diastolic: $("#diastolic").val().trim(), respiration_rate: $("#respiration_rate").val().trim(),
                oxygen: $("#oxygen").val().trim(), muac: $("#muac").val().trim(),
                pain_score: $("#pain_score").val().trim(), heart_rate: $("#heart_rate").val().trim()
            };

            let errorFields = [];
            REQUIRED_FIELDS.forEach(f => {
                const inputEl = $("#" + f), wrap = inputEl.closest(".vital-field"), v = payload[f];
                let msg = "";
                if (!v) msg = "Required.";
                else if (FIELD_RANGES[f]) {
                    const num = parseFloat(v);
                    if (isNaN(num) || num < FIELD_RANGES[f].min || num > FIELD_RANGES[f].max)
                        msg = `Must be ${FIELD_RANGES[f].min}–${FIELD_RANGES[f].max}.`;
                }
                if (msg) {
                    wrap.addClass("invalid");
                    if (!wrap.find(".vital-err").length) wrap.find(".in").after(`<div class="vital-err">${msg}</div>`);
                    errorFields.push(f);
                } else { wrap.removeClass("invalid"); wrap.find(".vital-err").remove(); }
            });

            if (errorFields.length) {
                $("#form-status").text("Please correct the highlighted fields").removeClass("text-success text-muted").addClass("text-danger");
                return;
            }

            btn.prop("disabled", true);
            $.post(base_url + "/app/api/save_vitals.php", payload)
                .done(() => {
                    $("#form-status").text("Vitals saved").removeClass("text-danger text-muted").addClass("text-success");
                    btn.text("Vital sign approved").removeClass("btn-primary").addClass("btn-success").prop("disabled", false);
                    loadVitalsHistory(triageContext.client_id);
                    loadTriagePatients($("#triageFrom").val(), $("#triageTo").val(), $("#triage-search-input").val().trim());
                    if (typeof window.refreshTriagePendingBadge === "function") window.refreshTriagePendingBadge();
                })
                .fail(() => {
                    $("#form-status").text("Save failed").removeClass("text-success text-muted").addClass("text-danger");
                    btn.prop("disabled", false);
                });
        });
    }

    function populateVitalsForDate(history, date) {
        if (!Array.isArray(history) || !date) return;
        const match = history.find(v => v.date === date);
        if (!match) return;
        const has = v => v !== null && v !== undefined && v !== "";
        ["poids", "taille", "bmi", "muac", "temperature", "systolic", "diastolic",
         "respiration_rate", "oxygen", "pain_score", "heart_rate"].forEach(f => { if (has(match[f])) $("#" + f).val(match[f]); });
        if (has(match.bmi)) updateBmiCategory(parseFloat(match.bmi));
        if (has(match.temperature)) updateTempCategory(parseFloat(match.temperature));
        if (has(match.oxygen)) updateOxygenCategory(parseFloat(match.oxygen));
        if (has(match.heart_rate)) updateHeartRateCategory(parseFloat(match.heart_rate));
        if (has(match.respiration_rate)) updateRespirationCategory(parseFloat(match.respiration_rate));
        if (has(match.pain_score)) updatePainCategory(parseFloat(match.pain_score));
        if (has(match.muac)) updateMuacCategory(parseFloat(match.muac), triageContext ? triageContext.age : null);
        if (has(match.systolic) || has(match.diastolic)) updateBloodPressureCategory();
        $("#save-vitals-btn").text("Vital sign approved").removeClass("btn-primary").addClass("btn-success");
    }

    // Read-only classifiers for the history table (same thresholds).
    function classifyBmi(b){ if(isNaN(b))return null; if(b<18.5)return{label:"Underweight",colorClass:"bg-info"}; if(b<25)return{label:"Normal",colorClass:"bg-success"}; if(b<30)return{label:"Overweight",colorClass:"bg-warning"}; return{label:"Obese",colorClass:"bg-danger"}; }
    function classifyPain(p){ if(isNaN(p))return null; if(p<=3)return{label:"Mild",colorClass:"bg-success"}; if(p<=6)return{label:"Moderate",colorClass:"bg-warning"}; return{label:"Severe",colorClass:"bg-danger"}; }
    function classifyTemp(t){ if(isNaN(t))return null; if(t<35)return{label:"Hypothermia",colorClass:"bg-info"}; if(t<36.1)return{label:"Low",colorClass:"bg-warning"}; if(t<=37.2)return{label:"Normal",colorClass:"bg-success"}; if(t<=38)return{label:"Elevated",colorClass:"bg-warning"}; return{label:"Fever",colorClass:"bg-danger"}; }
    function classifyOxygen(s){ if(isNaN(s))return null; if(s<90)return{label:"Low",colorClass:"bg-danger"}; if(s<95)return{label:"Mild Hypoxia",colorClass:"bg-warning"}; return{label:"Normal",colorClass:"bg-success"}; }
    function classifyHeartRate(h){ if(isNaN(h))return null; if(h<60)return{label:"Bradycardia",colorClass:"bg-warning"}; if(h<=100)return{label:"Normal",colorClass:"bg-success"}; return{label:"Tachycardia",colorClass:"bg-danger"}; }
    function classifyRespiration(r){ if(isNaN(r))return null; if(r<12)return{label:"Low",colorClass:"bg-warning"}; if(r<=20)return{label:"Normal",colorClass:"bg-success"}; return{label:"Elevated",colorClass:"bg-danger"}; }
    function classifyMuac(m,age){ if(isNaN(m))return null; const y=(age!==undefined&&age!==null&&age!==""&&parseFloat(age)<5); if(y){ if(m<11.5)return{label:"SAM",colorClass:"bg-danger"}; if(m<12.5)return{label:"MAM",colorClass:"bg-warning"}; return{label:"Normal",colorClass:"bg-success"}; } if(m<18.5)return{label:"Severe",colorClass:"bg-danger"}; if(m<=22.5)return{label:"At Risk",colorClass:"bg-warning"}; return{label:"Normal",colorClass:"bg-success"}; }
    function classifyBp(s,d){ if(isNaN(s)||isNaN(d))return null; if(s<90||d<60)return{label:"Low",colorClass:"bg-info"}; if(s<120&&d<80)return{label:"Normal",colorClass:"bg-success"}; if(s<130&&d<80)return{label:"Elevated",colorClass:"bg-warning"}; return{label:"High",colorClass:"bg-danger"}; }

    function historyCell(value, classification) {
        if (value === null || value === undefined || value === "" || value === "-") return "-";
        if (!classification) return esc(value);
        return `<span class="badge ${sevBadge(classification.colorClass.replace("bg-", ""))}">${esc(value)}</span>`;
    }

    function loadVitalsHistory(client_id) {
        $.get(base_url + "/app/api/get_vitals_history.php", { client_id }, h => {
            if (Array.isArray(h) && h.length) populateVitalsForDate(h, triageContext ? triageContext.date : null);
            if (!Array.isArray(h) || !h.length) return;
            const historyAge = triageContext ? triageContext.age : null;
            const rows = h.map(v => `<tr>
                <td>${esc(v.date||"-")}</td>
                <td>${esc(v.poids||"-")}</td>
                <td>${esc(v.taille||"-")}</td>
                <td>${historyCell(v.bmi, classifyBmi(parseFloat(v.bmi)))}</td>
                <td>${historyCell(v.muac, classifyMuac(parseFloat(v.muac), historyAge))}</td>
                <td>${historyCell(v.temperature, classifyTemp(parseFloat(v.temperature)))}</td>
                <td>${v.systolic && v.diastolic ? historyCell(v.systolic + "/" + v.diastolic, classifyBp(parseFloat(v.systolic), parseFloat(v.diastolic))) : "-"}</td>
                <td>${historyCell(v.respiration_rate, classifyRespiration(parseFloat(v.respiration_rate)))}</td>
                <td>${historyCell(v.oxygen, classifyOxygen(parseFloat(v.oxygen)))}</td>
                <td>${historyCell(v.pain_score, classifyPain(parseFloat(v.pain_score)))}</td>
                <td>${historyCell(v.heart_rate, classifyHeartRate(parseFloat(v.heart_rate)))}</td>
            </tr>`).join("");
            $("#previous-history").remove();
            $("#triage-form-container").append(`<div id="previous-history" class="panel" style="margin-top:16px">
                <div class="panel-header"><h2>Previous vital signs</h2></div>
                <div class="table-wrap"><table class="tbl compact">
                    <thead><tr><th>Date</th><th>Poids</th><th>Taille</th><th>BMI</th><th>MUAC</th><th>Temp</th><th>Tension</th><th>Resp.</th><th>Oxygen</th><th>Pain</th><th>HR</th></tr></thead>
                    <tbody>${rows}</tbody>
                </table></div>
            </div>`);
        });
    }
});
</script>
