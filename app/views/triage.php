<div class="row">
    <!-- Left side: Filters + Search + Table -->
    <div class="col-md-7">
        <div class="card border-primary mb-3">
            <div class="card-body">

                <!-- Filters -->
                <div class="row mb-3">
                    <div class="col-md-4">
                        <input type="date" id="triageFrom" class="form-control" placeholder="From date">
                    </div>
                    <div class="col-md-4">
                        <input type="date" id="triageTo" class="form-control" placeholder="To date">
                    </div>
                    <div class="col-md-4">
                        <button id="filterTriage" class="btn btn-primary w-100">Filter</button>
                    </div>
                </div>

                <!-- Search -->
                <div class="mb-3">
                    <input type="text" id="triage-search-input" class="form-control" placeholder="Search patient...">
                </div>

                <!-- Table -->
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <!-- <th>#</th> -->
                                <th>Code</th>
                                <th>Beneficiary</th>
                                <th>Age</th>
                                <th>UPID</th>
                                <th>Service</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="triage-patient-table-body">
                            <!-- dynamic content -->
                        </tbody>
                    </table>
                </div>
                <!-- Pagination Controls -->
                <nav>
                    <ul class="pagination justify-content-center" id="triage-pagination">
                        <!-- JS will populate this -->
                    </ul>
                </nav>

            </div>
        </div>
    </div>

    <!-- Right side: Triage Form -->
    <div class="col-md-5" id="triage-form-container">
        <div class="alert alert-info">Select a patient to start triage</div>
    </div>
</div>


<script>
document.addEventListener("DOMContentLoaded", function() {
    const today = new Date().toISOString().split("T")[0];
    $("#triageFrom").val(today);
    $("#triageTo").val(today);

    let allPatients = [];
    let currentPage = 1;
    const itemsPerPage = 10;

    // NOTE: fixed to match the actual input ids in buildForm() below - this used
    // to list "pain" and "tension", which don't exist as field ids (the real
    // ids are "pain_score", "systolic", "diastolic"), so every auto-save was
    // silently blocked by a permanent "required" validation failure.
    const REQUIRED_FIELDS = ["poids", "taille", "temperature", "systolic", "diastolic", "oxygen",
        "muac", "pain_score", "heart_rate", "respiration_rate"
    ];
    const FIELD_RANGES = {
        poids: {
            min: 1,
            max: 500
        },
        taille: {
            min: 30,
            max: 250
        },
        muac: {
            min: 5,
            max: 40
        },
        temperature: {
            min: 35,
            max: 42
        },
        systolic: {
            min: 50,
            max: 250
        },
        diastolic: {
            min: 30,
            max: 150
        },
        oxygen: {
            min: 50,
            max: 100
        },
        pain_score: {
            min: 1,
            max: 10
        },
        heart_rate: {
            min: 30,
            max: 200
        },
        respiration_rate: {
            min: 10,
            max: 60
        }
    };

    let triageContext = null;
    let currentFindings = {};
    let searchDebounce = null;

    // =========================
    // LOAD PATIENTS
    // =========================
    loadTriagePatients(today, today, "");

    $("#filterTriage").on("click", () => {
        loadTriagePatients($("#triageFrom").val(), $("#triageTo").val(), $("#triage-search-input").val()
            .trim());
    });

    $("#triage-search-input").on("keyup", function() {
        clearTimeout(searchDebounce);
        searchDebounce = setTimeout(() => {
            loadTriagePatients($("#triageFrom").val(), $("#triageTo").val(),
                $("#triage-search-input").val().trim());
        }, 300);
    });

    function loadTriagePatients(from, to, search) {
        $.get(base_url + "/app/api/triage_status.php", {
            from,
            to,
            search
        }, data => {
            allPatients = Array.isArray(data) ? data : [];
            currentPage = 1;
            renderTable();
        });
    }

    // The initial load and the filter/search bindings above were duplicated
    // here, so every Filter click and every keystroke fired two requests.
    //
    // initVitalsForm() binds delegated handlers off document, so binding it
    // once here covers every form rendered later. It used to be called inside
    // the Start handler, which added another #save-vitals-btn click handler per
    // patient selected - after three patients, one click POSTed three times and
    // wrote three duplicate sets of vital_sign rows.
    initVitalsForm();

    // =========================
    // TABLE RENDERING
    // =========================
    function renderTable() {
        const tbody = $("#triage-patient-table-body");
        if (!allPatients.length) {
            tbody.html('<tr><td colspan="8" class="text-center text-muted">No patients found</td></tr>');
            $("#triage-pagination").empty();
            return;
        }

        const pending = [],
            completed = [];
        allPatients.forEach(c => {
            const badge = c.triage_status === "Completed" ?
                `<span class="badge bg-success">Completed</span>` :
                `<span class="badge bg-warning text-dark">Pending</span>`;
            const row = `<tr data-client-id="${c.client_id}" data-date="${c.date}" data-age="${c.age}" data-birth-date="${c.birth_date||""}" data-service-id="${c.service_id}"
                data-beneficiary="${c.beneficiary||""}" data-upid="${c.upid||""}" data-sex="${c.sex||""}" data-service="${c.service||""}"
                data-status="${c.triage_status||"Pending"}">
                <td>${c.client_id}</td>
                <td>${c.beneficiary}</td>
                <td>${ageText(c.birth_date, c.age)}</td>
                <td>${c.upid||"-"}</td>
                <td>${c.service||"-"}</td>
                <td>${c.date}</td>
                <td class="triage-status">${badge}</td>
                <td><button class="btn btn-sm btn-primary start-triage-btn">Start</button></td>
            </tr>`;
            c.triage_status === "Completed" ? completed.push(row) : pending.push(row);
        });

        const rows = [...pending, ...completed];
        tbody.html(rows.slice((currentPage - 1) * itemsPerPage, currentPage * itemsPerPage).join(""));
        renderPagination(rows.length);
    }

    function renderPagination(total) {
        const pages = Math.ceil(total / itemsPerPage);
        const p = $("#triage-pagination").empty();
        if (pages <= 1) return;
        for (let i = 1; i <= pages; i++) {
            p.append(
                `<li class="page-item ${i===currentPage?"active":""}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`
            );
        }
    }

    $(document).on("click", "#triage-pagination .page-link", function(e) {
        e.preventDefault();
        currentPage = parseInt($(this).data("page"));
        renderTable();
    });

    // =========================
    // START TRIAGE
    // =========================
    $(document).on("click", ".start-triage-btn", function() {
        const row = $(this).closest("tr");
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
        loadVitalsHistory(triageContext.client_id);
    });

    // =========================
    // PATIENT DETAILS
    // =========================

    // patients.sex holds mixed values: numeric codes on older rows (which is
    // why this card used to read "Sex: 2") and free text on newer ones, since
    // registration posts "Male"/"Female". This mirrors
    // RhiePatientPayloadBuilder::mapGender() in rhie-local/lib - the same
    // mapping used to build the FHIR Patient resource pushed to the national
    // HIE - so the screen and the HIE payload never disagree.
    // An unrecognised value is shown as-is rather than hidden behind
    // "Unknown", so bad data stays visible instead of being papered over.
    function formatSex(value) {
        if (value === null || value === undefined || value === "") return "-";
        const v = String(value).trim().toLowerCase();
        if (["1", "m", "male"].includes(v)) return "Male";
        if (["2", "f", "female"].includes(v)) return "Female";
        if (v === "other") return "Other";
        if (v === "unknown" || v === "u") return "Unknown";
        return String(value);
    }

    // Display-only age string. Falls back to the whole-year number if the
    // shared formatter did not load, so the column never breaks.
    function ageText(birthDate, years) {
        return typeof window.formatAgeDisplay === "function"
            ? window.formatAgeDisplay(birthDate, years)
            : (years === null || years === undefined || years === "" ? "-" : String(years));
    }

    function patientDetails(p) {
        return `<div class="card mb-3">
            <div class="card-header bg-info text-white">Patient Details</div>
            <div class="card-body py-2">
                <div class="row">
                    <div class="col-6 col-md-4"><strong>Code:</strong> ${p.code ?? "-"}</div>
                    <div class="col-6 col-md-8"><strong>Beneficiary:</strong> ${p.beneficiary || "-"}</div>
                    <div class="col-6 col-md-4"><strong>Sex:</strong> ${formatSex(p.sex)}</div>
                    <div class="col-6 col-md-4"><strong>Age:</strong> ${ageText(p.birthDate, p.age)}</div>
                    <div class="col-6 col-md-4"><strong>UPID:</strong> ${p.upid || "-"}</div>
                    <div class="col-6 col-md-4"><strong>Service:</strong> ${p.service || "-"}</div>
                    <div class="col-6 col-md-8"><strong>Date:</strong> ${p.date || "-"}</div>
                </div>
            </div>
        </div>`;
    }

    // =========================
    // BUILD FORM
    // =========================
    window.buildForm = function(patient) {
        const approved = !!patient.hasVitals;
        return `${patientDetails(patient)}
        <div class="card">
            <div class="card-header bg-primary text-white">Triage Vital Signs</div>
            <div class="card-body">
                <form id="triage-form" class="row g-3">
                    ${window.input("Poids (kg)","poids","number")}
                    ${window.input("Taille (cm)","taille","number")}
                    ${window.input("BMI","bmi","text",true,true)}
                    ${window.input("MUAC (cm)","muac","number",false,true)}
                    ${window.input("Temp (°C)","temperature","number",false,true)}
                    ${window.input("Systolic","systolic","number",false,true)}
                    ${window.input("Diastolic","diastolic","number",false,true)}
                    ${window.input("Respiration Rate (breaths/min)","respiration_rate","number",false,true)}
                    ${window.input("Oxygen (%)","oxygen","number",false,true)}
                    ${window.inputPain()}
                    ${window.input("Heart Rate (bpm)","heart_rate","number",false,true)}
                </form>
                <div id="clinical-summary" class="mt-2"></div>
                <!-- COMMENTED OUT: Live Preview box, per user request (no more auto-save,
                     so a running preview of unsaved values no longer applies).
                     See window.livePreview() below - left defined, just not called here. -->
                <button type="button" id="save-vitals-btn"
                    class="btn ${approved ? "btn-success" : "btn-dark"} w-100 mt-3">
                    ${approved ? "Vital Sign Approved" : "Save Vital Sign"}
                </button>
                <div id="form-status" class="small mt-2 text-muted"></div>
            </div>
        </div>`;
    };

    window.input = function(label, id, type, readonly = false, badge = false) {
        return `<div class="col-md-4">
            <label class="form-label small">${label}
                ${badge ? `<span id="cat-${id}" class="badge d-none ms-1"></span>` : ""}
            </label>
            <input id="${id}" type="${type}" class="form-control form-control-sm" ${readonly?"readonly":""}>
        </div>`;
    };

    window.inputPain = function() {
        return `<div class="col-md-4">
            <label class="form-label small">Pain Score (1-10)
                <span id="cat-pain_score" class="badge d-none ms-1"></span>
            </label>
            <input id="pain_score" type="number" class="form-control form-control-sm" min="1" max="10" placeholder="Enter 1 to 10">
        </div>`;
    }


    window.livePreview = function() {
        return `<div class="border p-3 mt-4 bg-light">
            <strong>Live Preview</strong>
            <div class="row mt-2">
                ${preview("Poids","poids")}
                ${preview("Taille","taille")}
                ${preview("BMI","bmi")}
                ${preview("MUAC","muac")}
                ${preview("Temp","temperature")}
                ${preview("Systolic","systolic")}
                ${preview("Diastolic","diastolic")}
                ${preview("Respiration Rate","respiration_rate")}
                ${preview("Oxygen","oxygen")}
                ${preview("Pain","pain_score")}
                ${preview("Heart Rate","heart_rate")}
            </div>
        </div>`;
    };

    function preview(label, id) {
        return `<div class="col-md-6">${label}: <strong><span id="p-${id}">-</span></strong></div>`;
    }

    // =========================
    // CLINICAL CONDITION BADGES
    // Same thresholds/labels/colors as vitals/js/triage.js (the dedicated
    // Triage page) - ported here so this tab gives the same decision-support
    // hints. These are reference flags to help a human decide, not a diagnosis.
    // =========================
    function setVitalBadge(selector, label, colorClass) {
        const badge = $(selector);
        const allColors = "bg-info bg-success bg-warning bg-danger";
        if (!label || !colorClass) {
            badge.addClass("d-none").removeClass(allColors + " text-white").text("");
            return;
        }
        badge.removeClass("d-none " + allColors).addClass(colorClass + " text-white").text(label);
    }

    function severityFromColor(colorClass) {
        return colorClass.replace("bg-", "");
    }

    function updateBmiCategory(bmi) {
        if (bmi === null || isNaN(bmi)) {
            setVitalBadge("#cat-bmi", null, null);
            currentFindings.bmi = null;
            renderClinicalSummary();
            return;
        }
        let label, colorClass;
        if (bmi < 18.5) {
            label = "Underweight";
            colorClass = "bg-info";
        } else if (bmi < 25) {
            label = "Normal";
            colorClass = "bg-success";
        } else if (bmi < 30) {
            label = "Overweight";
            colorClass = "bg-warning";
        } else {
            label = "Obese";
            colorClass = "bg-danger";
        }
        setVitalBadge("#cat-bmi", label, colorClass);
        currentFindings.bmi = {
            severity: severityFromColor(colorClass),
            label,
            text: `BMI ${bmi} - ${label}`
        };
        renderClinicalSummary();
    }

    function updatePainCategory(pain) {
        if (pain === null || isNaN(pain)) {
            setVitalBadge("#cat-pain_score", null, null);
            currentFindings.pain = null;
            renderClinicalSummary();
            return;
        }
        let label, colorClass;
        if (pain <= 3) {
            label = "Mild";
            colorClass = "bg-success";
        } else if (pain <= 6) {
            label = "Moderate";
            colorClass = "bg-warning";
        } else {
            label = "Severe";
            colorClass = "bg-danger";
        }
        setVitalBadge("#cat-pain_score", label, colorClass);
        currentFindings.pain = {
            severity: severityFromColor(colorClass),
            label,
            text: `Pain score ${pain} - ${label}`
        };
        renderClinicalSummary();
    }

    function updateTempCategory(temp) {
        if (isNaN(temp)) {
            setVitalBadge("#cat-temperature", null, null);
            currentFindings.temperature = null;
            renderClinicalSummary();
            return;
        }
        let label, colorClass;
        if (temp < 35) {
            label = "Hypothermia";
            colorClass = "bg-info";
        } else if (temp < 36.1) {
            label = "Low";
            colorClass = "bg-warning";
        } else if (temp <= 37.2) {
            label = "Normal";
            colorClass = "bg-success";
        } else if (temp <= 38) {
            label = "Elevated";
            colorClass = "bg-warning";
        } else {
            label = "Fever";
            colorClass = "bg-danger";
        }
        setVitalBadge("#cat-temperature", label, colorClass);
        currentFindings.temperature = {
            severity: severityFromColor(colorClass),
            label,
            text: `Temperature ${temp}°C - ${label}`
        };
        renderClinicalSummary();
    }

    function updateOxygenCategory(spo2) {
        if (isNaN(spo2)) {
            setVitalBadge("#cat-oxygen", null, null);
            currentFindings.oxygen = null;
            renderClinicalSummary();
            return;
        }
        let label, colorClass;
        if (spo2 < 90) {
            label = "Low";
            colorClass = "bg-danger";
        } else if (spo2 < 95) {
            label = "Mild Hypoxia";
            colorClass = "bg-warning";
        } else {
            label = "Normal";
            colorClass = "bg-success";
        }
        setVitalBadge("#cat-oxygen", label, colorClass);
        currentFindings.oxygen = {
            severity: severityFromColor(colorClass),
            label,
            text: `Oxygen ${spo2}% - ${label}`
        };
        renderClinicalSummary();
    }

    function updateHeartRateCategory(hr) {
        if (isNaN(hr)) {
            setVitalBadge("#cat-heart_rate", null, null);
            currentFindings.heart_rate = null;
            renderClinicalSummary();
            return;
        }
        let label, colorClass;
        if (hr < 60) {
            label = "Bradycardia";
            colorClass = "bg-warning";
        } else if (hr <= 100) {
            label = "Normal";
            colorClass = "bg-success";
        } else {
            label = "Tachycardia";
            colorClass = "bg-danger";
        }
        setVitalBadge("#cat-heart_rate", label, colorClass);
        currentFindings.heart_rate = {
            severity: severityFromColor(colorClass),
            label,
            text: `Heart rate ${hr} bpm - ${label}`
        };
        renderClinicalSummary();
    }

    function updateRespirationCategory(rr) {
        if (isNaN(rr)) {
            setVitalBadge("#cat-respiration_rate", null, null);
            currentFindings.respiration_rate = null;
            renderClinicalSummary();
            return;
        }
        let label, colorClass;
        if (rr < 12) {
            label = "Low";
            colorClass = "bg-warning";
        } else if (rr <= 20) {
            label = "Normal";
            colorClass = "bg-success";
        } else {
            label = "Elevated";
            colorClass = "bg-danger";
        }
        setVitalBadge("#cat-respiration_rate", label, colorClass);
        currentFindings.respiration_rate = {
            severity: severityFromColor(colorClass),
            label,
            text: `Respiration rate ${rr}/min - ${label}`
        };
        renderClinicalSummary();
    }

    // MUAC (Mid-Upper Arm Circumference) malnutrition classification.
    // Cutoffs are age-banded because they differ for young children vs. older
    // children/adults. These were NOT confirmed against this clinic's own
    // protocol - they are standard reference values (WHO growth standards for
    // children 6-59 months; a simple Sphere/UNHCR-style adult band otherwise).
    // Adjust here if the clinic uses different cutoffs.
    function updateMuacCategory(muac, age) {
        if (isNaN(muac)) {
            setVitalBadge("#cat-muac", null, null);
            currentFindings.muac = null;
            renderClinicalSummary();
            return;
        }
        let label, colorClass;
        const isYoungChild = (age !== undefined && age !== null && age !== "" && parseFloat(age) < 5);
        if (isYoungChild) {
            // WHO reference (children 6-59 months)
            if (muac < 11.5) {
                label = "SAM";
                colorClass = "bg-danger";
            } else if (muac < 12.5) {
                label = "MAM";
                colorClass = "bg-warning";
            } else {
                label = "Normal";
                colorClass = "bg-success";
            }
        } else {
            // Simple adult/older-child band (Sphere/UNHCR style)
            if (muac < 18.5) {
                label = "Severe";
                colorClass = "bg-danger";
            } else if (muac <= 22.5) {
                label = "At Risk";
                colorClass = "bg-warning";
            } else {
                label = "Normal";
                colorClass = "bg-success";
            }
        }
        setVitalBadge("#cat-muac", label, colorClass);
        currentFindings.muac = {
            severity: severityFromColor(colorClass),
            label,
            text: `MUAC ${muac} cm - ${label}`
        };
        renderClinicalSummary();
    }

    function updateBloodPressureCategory() {
        const systolic = parseFloat($("#systolic").val());
        const diastolic = parseFloat($("#diastolic").val());

        if (isNaN(systolic) || isNaN(diastolic)) {
            setVitalBadge("#cat-systolic", null, null);
            setVitalBadge("#cat-diastolic", null, null);
            currentFindings.bp = null;
            renderClinicalSummary();
            return;
        }

        let label, colorClass;
        if (systolic < 90 || diastolic < 60) {
            label = "Low";
            colorClass = "bg-info";
        } else if (systolic < 120 && diastolic < 80) {
            label = "Normal";
            colorClass = "bg-success";
        } else if (systolic < 130 && diastolic < 80) {
            label = "Elevated";
            colorClass = "bg-warning";
        } else {
            label = "High";
            colorClass = "bg-danger";
        }

        setVitalBadge("#cat-systolic", label, colorClass);
        setVitalBadge("#cat-diastolic", label, colorClass);
        currentFindings.bp = {
            severity: severityFromColor(colorClass),
            label,
            text: `Blood pressure ${systolic}/${diastolic} mmHg - ${label}`
        };
        renderClinicalSummary();
    }

    // Consolidated list of everything currently flagged as not "Normal" -
    // the point is to make abnormal findings jump out at a glance rather
    // than requiring the user to scan every individual field badge.
    function renderClinicalSummary() {
        const abnormal = Object.values(currentFindings).filter(f => f && f.severity !== "success");
        const box = $("#clinical-summary");
        if (!abnormal.length) {
            box.html("");
            return;
        }
        const rows = abnormal.map(f =>
            `<div class="d-flex align-items-center gap-2 py-1">
                <span class="badge bg-${f.severity} text-white">${f.label}</span>
                <span>${f.text}</span>
            </div>`
        ).join("");
        box.html(`<div class="alert alert-secondary py-2 px-3 mb-0">
            <strong>Clinical Flags <small class="text-muted">(reference only, not a diagnosis - use clinical judgment)</small>:</strong>
            ${rows}
        </div>`);
    }

    // =========================
    // BMI LIVE CALC + SAVE ON BUTTON CLICK (no auto-save)
    // =========================
    function initVitalsForm() {
        $(document).on("input change", "#triage-form input, #triage-form select", function() {
            const id = this.id;

            // BMI calculation - no live-preview box, no auto-save
            if (id === "poids" || id === "taille") {
                const w = parseFloat($("#poids").val());
                const h = parseFloat($("#taille").val());
                if (w > 0 && h > 0) {
                    const bmi = (w / ((h / 100) ** 2)).toFixed(2);
                    $("#bmi").val(bmi);
                    updateBmiCategory(parseFloat(bmi));
                } else {
                    updateBmiCategory(null);
                }
            }

            // Clinical condition badges
            if (id === "temperature") updateTempCategory(parseFloat($(this).val()));
            if (id === "oxygen") updateOxygenCategory(parseFloat($(this).val()));
            if (id === "heart_rate") updateHeartRateCategory(parseFloat($(this).val()));
            if (id === "respiration_rate") updateRespirationCategory(parseFloat($(this).val()));
            if (id === "pain_score") updatePainCategory(parseFloat($(this).val()));
            if (id === "muac") updateMuacCategory(parseFloat($(this).val()), triageContext ? triageContext.age : null);
            if (id === "systolic" || id === "diastolic") updateBloodPressureCategory();

            // Remove previous invalid highlight on this field as the user edits it
            $(this).removeClass("is-invalid");
            $(this).next(".invalid-feedback").remove();
        });

        $(document).on("click", "#save-vitals-btn", function() {
            const btn = $(this);
            if (!triageContext) return;

            const payload = {
                ...triageContext,
                poids: $("#poids").val().trim(),
                taille: $("#taille").val().trim(),
                temperature: $("#temperature").val().trim(),
                systolic: $("#systolic").val().trim(),
                diastolic: $("#diastolic").val().trim(),
                respiration_rate: $("#respiration_rate").val().trim(),
                oxygen: $("#oxygen").val().trim(),
                muac: $("#muac").val().trim(),
                pain_score: $("#pain_score").val().trim(),
                heart_rate: $("#heart_rate").val().trim()
            };

            let errorFields = [];

            REQUIRED_FIELDS.forEach(f => {
                const inputEl = $(`#${f}`);
                const v = payload[f];

                let msg = "";

                // Required check
                if (!v) {
                    msg = "This field is required.";
                } else if (FIELD_RANGES[f]) {
                    const num = parseFloat(v);
                    if (isNaN(num) || num < FIELD_RANGES[f].min || num >
                        FIELD_RANGES[f].max) {
                        msg =
                            `Value must be between ${FIELD_RANGES[f].min} and ${FIELD_RANGES[f].max}.`;
                    }
                }

                if (msg) {
                    inputEl.addClass("is-invalid");
                    if (inputEl.next(".invalid-feedback").length === 0) {
                        inputEl.after(`<div class="invalid-feedback">${msg}</div>`);
                    }
                    errorFields.push(f);
                } else {
                    inputEl.removeClass("is-invalid");
                    inputEl.next(".invalid-feedback").remove();
                }
            });

            if (errorFields.length) {
                $("#form-status")
                    .text("Please correct highlighted fields")
                    .removeClass("text-success")
                    .addClass("text-danger");
                return;
            }

            btn.prop("disabled", true);

            $.post(base_url + "/app/api/save_vitals.php", payload)
                .done(() => {
                    $("#form-status")
                        .text("")
                        .removeClass("text-danger")
                        .addClass("text-success");

                    // Button becomes the green "approved" state
                    btn.text("Vital Sign Approved")
                        .removeClass("btn-dark")
                        .addClass("btn-success")
                        .prop("disabled", false);

                    loadVitalsHistory(triageContext.client_id);

                    // This patient just moved Pending -> Completed: refresh the
                    // queue so its Status cell is not stale, and the count on
                    // the Triage tab button so it agrees with the queue.
                    loadTriagePatients($("#triageFrom").val(), $("#triageTo").val(),
                        $("#triage-search-input").val().trim());
                    if (typeof window.refreshTriagePendingBadge === "function") {
                        window.refreshTriagePendingBadge();
                    }
                })
                .fail(() => {
                    $("#form-status")
                        .text("Save failed")
                        .removeClass("text-success")
                        .addClass("text-danger");
                    btn.prop("disabled", false);
                });
        });
    }


    // If the patient already has vitals recorded for the currently selected
    // triage date, fill the form with those values (and re-run the clinical
    // badge checks) instead of leaving it blank.
    function populateVitalsForDate(history, date) {
        if (!Array.isArray(history) || !date) return;
        const match = history.find(v => v.date === date);
        if (!match) return;

        const has = v => v !== null && v !== undefined && v !== "";
        ["poids", "taille", "bmi", "muac", "temperature", "systolic", "diastolic",
         "respiration_rate", "oxygen", "pain_score", "heart_rate"].forEach(f => {
            if (has(match[f])) $("#" + f).val(match[f]);
        });

        if (has(match.bmi)) updateBmiCategory(parseFloat(match.bmi));
        if (has(match.temperature)) updateTempCategory(parseFloat(match.temperature));
        if (has(match.oxygen)) updateOxygenCategory(parseFloat(match.oxygen));
        if (has(match.heart_rate)) updateHeartRateCategory(parseFloat(match.heart_rate));
        if (has(match.respiration_rate)) updateRespirationCategory(parseFloat(match.respiration_rate));
        if (has(match.pain_score)) updatePainCategory(parseFloat(match.pain_score));
        if (has(match.muac)) updateMuacCategory(parseFloat(match.muac), triageContext ? triageContext.age : null);
        if (has(match.systolic) || has(match.diastolic)) updateBloodPressureCategory();

        // Vitals already exist for this date - reflect that on the save button.
        $("#save-vitals-btn").text("Vital Sign Approved").removeClass("btn-dark").addClass("btn-success");
    }

    // ---- Read-only classification helpers for the Previous Vital Signs table.
    // These mirror the exact same thresholds as the live badges above (see the
    // update*Category functions) so the history table and live entry form
    // always agree with each other.
    function classifyBmi(bmi) {
        if (isNaN(bmi)) return null;
        if (bmi < 18.5) return { label: "Underweight", colorClass: "bg-info" };
        if (bmi < 25) return { label: "Normal", colorClass: "bg-success" };
        if (bmi < 30) return { label: "Overweight", colorClass: "bg-warning" };
        return { label: "Obese", colorClass: "bg-danger" };
    }
    function classifyPain(pain) {
        if (isNaN(pain)) return null;
        if (pain <= 3) return { label: "Mild", colorClass: "bg-success" };
        if (pain <= 6) return { label: "Moderate", colorClass: "bg-warning" };
        return { label: "Severe", colorClass: "bg-danger" };
    }
    function classifyTemp(temp) {
        if (isNaN(temp)) return null;
        if (temp < 35) return { label: "Hypothermia", colorClass: "bg-info" };
        if (temp < 36.1) return { label: "Low", colorClass: "bg-warning" };
        if (temp <= 37.2) return { label: "Normal", colorClass: "bg-success" };
        if (temp <= 38) return { label: "Elevated", colorClass: "bg-warning" };
        return { label: "Fever", colorClass: "bg-danger" };
    }
    function classifyOxygen(spo2) {
        if (isNaN(spo2)) return null;
        if (spo2 < 90) return { label: "Low", colorClass: "bg-danger" };
        if (spo2 < 95) return { label: "Mild Hypoxia", colorClass: "bg-warning" };
        return { label: "Normal", colorClass: "bg-success" };
    }
    function classifyHeartRate(hr) {
        if (isNaN(hr)) return null;
        if (hr < 60) return { label: "Bradycardia", colorClass: "bg-warning" };
        if (hr <= 100) return { label: "Normal", colorClass: "bg-success" };
        return { label: "Tachycardia", colorClass: "bg-danger" };
    }
    function classifyRespiration(rr) {
        if (isNaN(rr)) return null;
        if (rr < 12) return { label: "Low", colorClass: "bg-warning" };
        if (rr <= 20) return { label: "Normal", colorClass: "bg-success" };
        return { label: "Elevated", colorClass: "bg-danger" };
    }
    function classifyMuac(muac, age) {
        if (isNaN(muac)) return null;
        const isYoungChild = (age !== undefined && age !== null && age !== "" && parseFloat(age) < 5);
        if (isYoungChild) {
            if (muac < 11.5) return { label: "SAM", colorClass: "bg-danger" };
            if (muac < 12.5) return { label: "MAM", colorClass: "bg-warning" };
            return { label: "Normal", colorClass: "bg-success" };
        }
        if (muac < 18.5) return { label: "Severe", colorClass: "bg-danger" };
        if (muac <= 22.5) return { label: "At Risk", colorClass: "bg-warning" };
        return { label: "Normal", colorClass: "bg-success" };
    }
    function classifyBp(systolic, diastolic) {
        if (isNaN(systolic) || isNaN(diastolic)) return null;
        if (systolic < 90 || diastolic < 60) return { label: "Low", colorClass: "bg-info" };
        if (systolic < 120 && diastolic < 80) return { label: "Normal", colorClass: "bg-success" };
        if (systolic < 130 && diastolic < 80) return { label: "Elevated", colorClass: "bg-warning" };
        return { label: "High", colorClass: "bg-danger" };
    }

    // Wraps a value in a colored badge when it has a classification, otherwise
    // shows it as plain text (e.g. Poids/Taille have no clinical color band).
    function historyCell(value, classification) {
        if (value === null || value === undefined || value === "" || value === "-") return "-";
        if (!classification) return value;
        return `<span class="badge ${classification.colorClass} text-white">${value}</span>`;
    }

    function loadVitalsHistory(client_id) {
        $.get(base_url + "/app/api/get_vitals_history.php", {
            client_id
        }, h => {
            if (Array.isArray(h) && h.length) {
                populateVitalsForDate(h, triageContext ? triageContext.date : null);
            }
            if (!Array.isArray(h) || !h.length) return;
            const historyAge = triageContext ? triageContext.age : null;
            const rows = h.map(v => `<tr>
                <td>${v.date||"-"}</td>
                <td>${v.poids||"-"}</td>
                <td>${v.taille||"-"}</td>
                <td>${historyCell(v.bmi, classifyBmi(parseFloat(v.bmi)))}</td>
                <td>${historyCell(v.muac, classifyMuac(parseFloat(v.muac), historyAge))}</td>
                <td>${historyCell(v.temperature, classifyTemp(parseFloat(v.temperature)))}</td>
                <td>${v.systolic && v.diastolic ? historyCell(v.systolic+"/"+v.diastolic, classifyBp(parseFloat(v.systolic), parseFloat(v.diastolic))) : "-"}</td>
                <td>${historyCell(v.respiration_rate, classifyRespiration(parseFloat(v.respiration_rate)))}</td>
                <td>${historyCell(v.oxygen, classifyOxygen(parseFloat(v.oxygen)))}</td>
                <td>${historyCell(v.pain_score, classifyPain(parseFloat(v.pain_score)))}</td>
                <td>${historyCell(v.heart_rate, classifyHeartRate(parseFloat(v.heart_rate)))}</td>
            </tr>`).join("");
            $("#previous-history").remove();
            $("#triage-form-container").append(`<div id="previous-history" class="card mt-4">
                <div class="card-header bg-secondary text-white">Previous Vital Signs</div>
                <div class="card-body p-0">
                    <table class="table table-sm table-striped m-0">
                        <thead>
                            <tr>
                                <th>Date</th><th>Poids</th><th>Taille</th><th>BMI</th>
                                <th>MUAC</th><th>Temp</th><th>Tension</th><th>Resp. Rate</th>
                                <th>Oxygen</th><th>Pain</th><th>Heart Rate</th>
                            </tr>
                        </thead>
                        <tbody>${rows}</tbody>
                    </table>
                </div>
            </div>`);
        });
    }
});
</script>