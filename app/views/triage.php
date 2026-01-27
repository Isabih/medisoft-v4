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

    const REQUIRED_FIELDS = ["poids", "taille", "temperature", "tension", "oxygen", "muac", "pain",
        "heart_rate"];
    const FIELD_RANGES = {
        poids: {
            min: 1,
            max: 500
        },
        },
        taille: {
            min: 30,
            max: 250
        },
        },
        muac: {
            min: 5,
            max: 40
        },
        },
        temperature: {
            min: 35,
            max: 42
        },
        },
        oxygen: {
            min: 50,
            max: 100
        },
        },
        pain: {
            min: 1,
            max: 10
        },
        heart_rate: {
            min: 30,
            max: 200
        }
    };

    let triageContext = null;
    let autoSaveTimer = null;

    // =========================
    // LOAD PATIENTS
    // =========================
    loadTriagePatients(today, today, "");

    $("#filterTriage").on("click", () => {
        loadTriagePatients($("#triageFrom").val(), $("#triageTo").val(), $("#triage-search-input").val()
            .trim());
        loadTriagePatients($("#triageFrom").val(), $("#triageTo").val(), $("#triage-search-input").val()
            .trim());
    });

    $("#triage-search-input").on("keyup", function() {
        loadTriagePatients($("#triageFrom").val(), $("#triageTo").val(), $(this).val().trim());
        loadTriagePatients($("#triageFrom").val(), $("#triageTo").val(), $(this).val().trim());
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

    function renderTable() {
        const tbody = $("#triage-patient-table-body");
        if (!allPatients.length) {
            tbody.html(`<tr><td colspan="8" class="text-center text-muted">No patients found</td></tr>`);
            $("#triage-pagination").empty();
            return;
        }

        const pending = [],
            completed = [];
        allPatients.forEach(c => {
            const badge = c.triage_status === "Completed" ?
                `<span class="badge bg-success">Completed</span>` :
                `<span class="badge bg-warning text-dark">Pending</span>`;
            const row = `<tr data-client-id="${c.client_id}" data-date="${c.date}" data-age="${c.age}" data-service-id="${c.service_id}">
            const row = `<tr data-client-id="${c.client_id}" data-date="${c.date}" data-age="${c.age}" data-service-id="${c.service_id}">
                <td>${c.client_id}</td>
                <td>${c.beneficiary}</td>
                <td>${c.age}</td>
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
            p.append(`<li class="page-item ${i===currentPage?"active":""}">
                <a class="page-link" href="#" data-page="${i}">${i}</a></li>`);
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
        triageContext = {
            client_id: row.data("client-id"),
            date: row.data("date"),
            age: row.data("age"),
            service: row.data("service-id")
        };
        const name = row.find("td:nth-child(2)").text();

        $("#triage-form-container").html(buildForm(name, triageContext.date));
        $("#triage-form-container").html(buildForm(name, triageContext.date));
        initLivePreview();
        loadVitalsHistory(triageContext.client_id);
        loadVitalsHistory(triageContext.client_id);
    });

    // =========================
    // BUILD FORM
    // =========================
    window.buildForm = function(name, date) {
        return `<div class="card">
            <div class="card-header bg-primary text-white">Triage for <strong>${name}</strong> (${date})</div>
    // =========================
    // BUILD FORM
    // =========================
    window.buildForm = function(name, date) {
        return `<div class="card">
            <div class="card-header bg-primary text-white">Triage for <strong>${name}</strong> (${date})</div>
            <div class="card-body">
                <form id="triage-form" class="row g-3">
                    ${window.input("Poids (kg)","poids","number")}
                    ${window.input("Taille (cm)","taille","number")}
                    ${window.input("BMI","bmi","text",true)}
                    ${window.input("MUAC (cm)","muac","number")}
                    ${window.input("Temp (°C)","temperature","number")}
                    ${window.input("Tension (SYS/DIA)","tension","text")}
                    ${window.input("Oxygen (%)","oxygen","number")}
                    ${window.inputPain()}
                    ${window.input("Heart Rate (bpm)","heart_rate","number")}
                </form>
                ${window.livePreview()}
                ${window.livePreview()}
                <div id="form-status" class="small mt-2 text-muted"></div>
            </div>
        </div>`;
    };
    };

    window.input = function(label, id, type, readonly = false) {
        return `<div class="col-md-6">
    window.input = function(label, id, type, readonly = false) {
        return `<div class="col-md-6">
            <label class="form-label small">${label}</label>
            <input id="${id}" type="${type}" class="form-control form-control-sm" ${readonly?"readonly":""}>
        </div>`;
    };
    };

    window.inputPain = function() {
        return `<div class="col-md-6">
    window.inputPain = function() {
        return `<div class="col-md-6">
            <label class="form-label small">Pain Score (1-10)</label>
            <input id="pain_score" type="number" class="form-control form-control-sm" min="1" max="10" placeholder="Enter 1 to 10">
        </div>`;
    };
    // heart rate input 
    window.inputHeartRate = function() {
        return `<div class="col-md-6">
            <label class="form-label small">Heart Rate (bpm)</label>
            <input id="heart_rate" type="number" class="form-control form-control-sm" min="30" max="200" placeholder="Enter heart rate in bpm">
        </div>`;
    };


    window.livePreview = function() {
        return `<div class="border p-3 mt-4 bg-light">
    window.livePreview = function() {
        return `<div class="border p-3 mt-4 bg-light">
            <strong>Live Preview</strong>
            <div class="row mt-2">
                ${preview("Poids","poids")}
                ${preview("Taille","taille")}
                ${preview("BMI","bmi")}
                ${preview("MUAC","muac")}
                ${preview("Temp","temperature")}
                ${preview("Tension","tension")}
                ${preview("Oxygen","oxygen")}
                ${preview("Pain","pain")}
                ${preview("Heart Rate","heart_rate")}
            </div>
        </div>`;
    };
    };

    function preview(label, id) {
        return `<div class="col-md-6">${label}: <strong><span id="p-${id}">-</span></strong></div>`;
    }

    // =========================
    // LIVE PREVIEW + BMI
    // =========================
    // =========================
    // LIVE PREVIEW + BMI
    // =========================
    function initLivePreview() {
        let autoCheckTimer = null;

        $(document).on("input change", "#triage-form input, #triage-form select", function() {
        let autoCheckTimer = null;

        $(document).on("input change", "#triage-form input, #triage-form select", function() {
            const id = this.id;
            const val = this.value || "-";

            // Update live preview

            // Update live preview
            $("#p-" + (id === "pain_score" ? "pain" : id)).text(val);

            // BMI calculation
            // BMI calculation
            if (id === "poids" || id === "taille") {
                const w = parseFloat($("#poids").val());
                const h = parseFloat($("#taille").val());
                if (w > 0 && h > 0) {
                    const bmi = (w / ((h / 100) ** 2)).toFixed(2);
                    $("#bmi").val(bmi);
                    $("#p-bmi").text(bmi);
                }
            }

            // Remove previous highlights and messages
            $("#triage-form input").removeClass("is-invalid");
            $(".invalid-feedback").remove();

            // Clear previous timer
            clearTimeout(autoCheckTimer);

            // Start 3-second timer
            autoCheckTimer = setTimeout(() => {
                const payload = {
                    ...triageContext,
                    poids: $("#poids").val(),
                    taille: $("#taille").val(),
                    temperature: $("#temperature").val(),
                    tension: $("#tension").val(),
                    oxygen: $("#oxygen").val(),
                    muac: $("#muac").val(),
                    pain: $("#pain_score").val(),
                    heart_rate: $("#heart_rate").val()
                };

                let errorFields = [];

                REQUIRED_FIELDS.forEach(f => {
                    const v = payload[f];
                    const inputEl = $(`#${f}`);
                    let msg = "";

                    // Required check
                    if (!v && v !== 0) {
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
                    }
                });

                if (errorFields.length) {
                    $("#form-status")
                        .text("Please correct highlighted fields")
                        .removeClass("text-success")
                        .addClass("text-danger");
                } else {
                    // All valid → auto-submit
                    $.post(base_url + "/app/api/save_vitals.php", payload)
                        .done(() => {
                            $("#form-status")
                                .text("Saved successfully")
                                .removeClass("text-danger")
                                .addClass("text-success");
                            $("#triage-form")[0].reset();
                            $("#bmi").val("");
                            $("[id^='p-']").text("-");
                            loadVitalsHistory(triageContext.client_id);
                        })
                        .fail(() => {
                            $("#form-status")
                                .text("Save failed")
                                .removeClass("text-success")
                                .addClass("text-danger");
                        });
                }
            }, 3000);
        });
    }



    function validateFields(payload) {
        for (let field of REQUIRED_FIELDS) {
            if (!payload[field] && payload[field] !== 0) return `${field} is required`;
            if (FIELD_RANGES[field]) {
                const val = parseFloat(payload[field]);
                if (isNaN(val) || val < FIELD_RANGES[field].min || val > FIELD_RANGES[field].max) {
                    return `${field} must be between ${FIELD_RANGES[field].min} and ${FIELD_RANGES[field].max}`;
                }
            }
        }
        return null;
    }

    function attemptAutoSubmit() {
        if (!triageContext) return;
        const payload = {
            ...triageContext,
            poids: $("#poids").val(),
            taille: $("#taille").val(),
            temperature: $("#temperature").val(),
            tension: $("#tension").val(),
            oxygen: $("#oxygen").val(),
            muac: $("#muac").val(),
            pain: $("#pain_score").val(),
            heart_rate: $("#heart_rate").val()
        };

        const error = validateFields(payload);
        if (error) return; // still incomplete → show warning

        $.post(base_url + "/app/api/save_vitals.php", payload)
            .done(() => {
                $("#form-status").text("Saved successfully").removeClass("text-danger").addClass(
                    "text-success");
                $("#triage-form")[0].reset();
                $("#bmi").val("");
                $("[id^='p-']").text("-");
                loadVitalsHistory(triageContext.client_id);
            })
            .fail(() => {
                $("#form-status").text("Save failed").removeClass("text-success").addClass("text-danger");
            });
    }

    function loadVitalsHistory(client_id) {
        $.get(base_url + "/app/api/get_vitals_history.php", {
            client_id
        }, h => {
            if (!Array.isArray(h) || !h.length) return;
            let rows = h.map(v => `<tr>
                <td>${v.date||"-"}</td>
                <td>${v.poids||"-"}</td>
                <td>${v.taille||"-"}</td>
                <td>${v.bmi||"-"}</td>
                <td>${v.muac||"-"}</td>
                <td>${v.temperature||"-"}</td>
                <td>${v.systolic && v.diastolic? v.systolic+"/"+v.diastolic : (v.tension||"-")}</td>
                <td>${v.oxygen||"-"}</td>
                <td>${v.pain_score||"-"}</td>
                <td>${v.heart_rate||"-"}</td>
            </tr>`).join("");
            $("#previous-history").remove();
            $("#triage-form-container").append(`<div id="previous-history" class="card mt-4">
                <div class="card-header bg-secondary text-white">Previous Vital Signs</div>
                <div class="card-body p-0">
                    <table class="table table-sm table-striped m-0">
                        <thead>
                            <tr>
                                <th>Date</th><th>Poids</th><th>Taille</th><th>BMI</th>
                                <th>MUAC</th><th>Temp</th><th>Tension</th>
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