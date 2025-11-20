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
    document.addEventListener("DOMContentLoaded", function () {
        const today = new Date().toISOString().split("T")[0];
        $("#triageFrom").val(today);
        $("#triageTo").val(today);

        let allPatients = [];
        let currentPage = 1;
        const itemsPerPage = 10;

        const initialSearch = $("#triage-search-input").val().trim();
        loadTriagePatients(today, today, initialSearch);

        $("#filterTriage").on("click", function () {
            const from = $("#triageFrom").val();
            const to = $("#triageTo").val();
            const search = $("#triage-search-input").val().trim();
            if (!from || !to) {
                alert("Please select both dates.");
                return;
            }
            loadTriagePatients(from, to, search);
        });


        $("#triage-search-input").on("keyup", function () {
            const from = $("#triageFrom").val();
            const to = $("#triageTo").val();
            const search = $(this).val().trim();
            loadTriagePatients(from, to, search);
        });

        function loadTriagePatients(from, to, search = "") {
            //

            $.get(base_url + "/app/api/triage_status.php", { from, to, search }, function (data) {
                allPatients = Array.isArray(data) ? data : [];
                currentPage = 1;
                renderTable();
            });
        }

        function renderTable() {
            const tableBody = $("#triage-patient-table-body");

            if (!allPatients.length) {
                tableBody.html(`<tr><td colspan="8" class="text-center text-muted">No patients found.</td></tr>`);
                $("#triage-pagination").empty();
                return;
            }

            const pending = [], completed = [];
            allPatients.forEach((client, i) => {
                const statusBadge = client.triage_status === "Completed"
                    ? `<span class="badge bg-success p-2">Completed</span>`
                    : `<span class="badge bg-warning text-dark p-2">Pending</span>`;

                const row = `
                <tr data-client-id="${client.client_id}" data-date="${client.date}" data-age="${client.age}">
                    <td>${client.client_id}</td>
                    <td>${client.beneficiary}</td>
                    <td>${client.age}</td>
                    <td>${client.upid || "-"}</td>
                    <td>${client.service || "-"}</td>
                    <td>${client.date}</td>
                    <td class="triage-status">${statusBadge}</td>
                    <td><button class="btn btn-sm btn-primary start-triage-btn">Start</button></td>
                </tr>`;
                if (client.triage_status === "Completed") completed.push(row);
                else pending.push(row);
            });

            const allRows = [...pending, ...completed];
            const paginatedRows = paginate(allRows, itemsPerPage, currentPage);
            tableBody.html(paginatedRows.join(""));
            renderPagination(allRows.length, itemsPerPage, currentPage);
        }



        function paginate(array, page_size, page_number) {
            return array.slice((page_number - 1) * page_size, page_number * page_size);
        }

        function renderPagination(totalItems, itemsPerPage, currentPage) {
            const totalPages = Math.ceil(totalItems / itemsPerPage);
            const pagination = $("#triage-pagination");
            pagination.empty();

            if (totalPages <= 1) return;

            const createPageItem = (page, label = page, active = false, disabled = false) => `
            <li class="page-item ${active ? "active" : ""} ${disabled ? "disabled" : ""}">
                <a class="page-link" href="#" data-page="${page}">${label}</a>
            </li>`;

            pagination.append(createPageItem(currentPage - 1, "Previous", false, currentPage === 1));
            for (let i = 1; i <= totalPages; i++) {
                pagination.append(createPageItem(i, i, currentPage === i));
            }
            pagination.append(createPageItem(currentPage + 1, "Next", false, currentPage === totalPages));
        }

        // function loadTriagePatients(from, to) {
        //     $.get("http://localhost/hie/medisoft/app/api/triage_status.php", { from, to }, function (data) {
        //         allPatients = Array.isArray(data) ? data : [];
        //         currentPage = 1;
        //         renderTable();
        //     });
        // }
        $(document).on("click", "#triage-pagination .page-link", function (e) {
            e.preventDefault();
            const page = parseInt($(this).data("page"));
            const totalPages = Math.ceil(allPatients.length / itemsPerPage);
            if (page >= 1 && page <= totalPages) {
                currentPage = page;
                renderTable();
            }
        });
        function loadTriagePatients(from, to, search = "") {
            $.get(base_url + "/app/api/triage_status.php", { from, to, search }, function (data) {
                allPatients = Array.isArray(data) ? data : [];
                currentPage = 1;
                renderTable();
            });
        }

        function renderTable() {
            const tableBody = $("#triage-patient-table-body");

            if (!allPatients.length) {
                tableBody.html(`<tr><td colspan="8" class="text-center text-muted">No patients found.</td></tr>`);
                $("#triage-pagination").empty();
                return;
            }

            const pending = [], completed = [];
            allPatients.forEach((client, i) => {
                const statusBadge = client.triage_status === "Completed"
                    ? `<span class="badge bg-success p-2">Completed</span>`
                    : `<span class="badge bg-warning text-dark p-2">Pending</span>`;

                const row = `
                <tr data-client-id="${client.client_id}" data-date="${client.date}" data-age="${client.age}">
                    <td>${client.client_id}</td>
                    <td>${client.beneficiary}</td>
                    <td>${client.age}</td>
                    <td>${client.upid || "-"}</td>
                    <td>${client.service || "-"}</td>
                    <td>${client.date}</td>
                    <td class="triage-status">${statusBadge}</td>
                    <td><button class="btn btn-sm btn-primary start-triage-btn">Start</button></td>
                </tr>`;
                if (client.triage_status === "Completed") completed.push(row);
                else pending.push(row);
            });

            const allRows = [...pending, ...completed];
            const paginatedRows = paginate(allRows, itemsPerPage, currentPage);
            tableBody.html(paginatedRows.join(""));
            renderPagination(allRows.length, itemsPerPage, currentPage);
        }

        $(document).on("click", "#triage-pagination .page-link", function (e) {
            e.preventDefault();
            const page = parseInt($(this).data("page"));
            const totalPages = Math.ceil(allPatients.length / itemsPerPage);
            if (page >= 1 && page <= totalPages) {
                currentPage = page;
                renderTable();
            }
        });

        // -- Start triage button logic, now also fetches vitals history for that client --

        $(document).on("click", ".start-triage-btn", function () {
            const row = $(this).closest("tr");
            const client_id = row.data("client-id");
            const date = row.data("date");
            const age = row.data("age");
            const name = row.find("td:nth-child(2)").text();

            console.log("Fetching vitals for:", { client_id, date, age });

            // Fetch current vitals for selected date
            $.get(base_url + "/app/api/get_vitals.php", {
                client_id,
                date
            })
                .done(function (vitals) {
                    console.log("Vitals received:", vitals);

                    if (!vitals || typeof vitals !== 'object') {
                        console.warn("Unexpected response format from get_vitals.php:", vitals);
                        alert("Warning: Unexpected response received from server.");
                        return;
                    }

                    const poids = vitals.poids || "";
                    const taille = vitals.taille || "";
                    const temperature = vitals.temperature || "";
                    const tension = vitals.tension || "";
                    const oxygen = vitals.oxygen || "";

                    // Build the triage form HTML
                    const formHTML = `
                            <div class="card">
                                <div class="card-header bg-primary text-white">
                                    Triage for <strong>${name}</strong>
                                </div>
                                <div class="card-body">
                                     <form id="triage-form" class="row g-3">
                                        <!-- First row of inputs -->
                                        <div class="col-md-3">
                                            <label class="form-label small mb-1">Poids (kg)</label>
                                            <input id="poids" class="form-control form-control-sm" type="number" value="${poids}" placeholder="kg" />
                                            <div class="invalid-feedback">Poids must be between 1 and 250 kg.</div>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small mb-1">Taille (cm)</label>
                                            <input id="taille" class="form-control form-control-sm" type="number" value="${taille}" placeholder="cm" />
                                            <div class="invalid-feedback">Taille must be between 30 and 250 cm.</div>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small mb-1">BMI</label>
                                            <input id="bmi" class="form-control form-control-sm" type="text" value="${vitals.bmi || ''}" placeholder="Auto" readonly />
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small mb-1">MUAC (cm)</label>
                                            <input id="muac" class="form-control form-control-sm" type="number" value="${vitals.muac || ''}" placeholder="cm" />
                                            <div class="invalid-feedback">MUAC must be between 5 and 50 cm.</div>
                                        </div>

                                        <!-- Second row of inputs -->
                                        <div class="col-md-3">
                                            <label class="form-label small mb-1">Temp (°C)</label>
                                            <input id="temperature" class="form-control form-control-sm" type="number" value="${temperature}" placeholder="°C" />
                                            <div class="invalid-feedback">Température must be between 34°C and 42°C.</div>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small mb-1">Tension (SYS/DIA)</label>
                                            <input id="tension" class="form-control form-control-sm" type="text" value="${vitals.systolic}/${vitals.distolic}" placeholder="120/80" />
                                            <div class="invalid-feedback">Tension must be in format SYS/DIA (e.g. 120/80).</div>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small mb-1">Oxygen (%)</label>
                                            <input id="oxygen" class="form-control form-control-sm" type="number" value="${oxygen}" placeholder="%" />
                                            <div class="invalid-feedback">Oxygen must be between 50% and 100%.</div>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small mb-1">Pain Score</label>
                                            <select id="pain_score" class="form-control form-control-sm">
                                            <option value="">--</option>
                                            ${Array.from({ length: 11 }, (_, i) => `
                                                <option value="${i}" ${vitals.pain_score == i ? 'selected' : ''}>${i}</option>
                                            `).join("")}
                                            </select>
                                            <div class="invalid-feedback">Pain score must be between 0 and 10.</div>
                                        </div>
                                        </form>

                                    <!-- Live preview -->
                                    <div class="my-4 p-3 border bg-light" style="font-size: 1rem;">
                                        <strong>Live Preview: ${date}</strong><br />
                                        <div class="row">
                                            <div class="col-md-6">Poids: <span id="p-poids">${poids || "-"}</span> kg</div>
                                            <div class="col-md-6">Taille: <span id="p-taille">${taille || "-"}</span> cm</div>
                                            <div class="col-md-6">BMI: <span id="p-bmi">${vitals.bmi || "-"}</span></div>
                                            <div class="col-md-6">MUAC: <span id="p-muac">${vitals.muac || "-"}</span> cm</div>
                                            <div class="col-md-6">Temp: <span id="p-temperature">${temperature || "-"}</span> °C</div>
                                            <div class="col-md-6">Tension: <span id="p-tension">${vitals.systolic}/${vitals.distolic || "-"}</span></div>
                                            <div class="col-md-6">Oxygen: <span id="p-oxygen">${oxygen || "-"}</span>%</div>
                                            <div class="col-md-6">Pain: <span id="p-pain">${(vitals.pain_score !== undefined && vitals.pain_score !== null) ? vitals.pain_score : "-"}
                                            </span>/10</div>
                                        </div>
                                </div>

                                    <!-- Autosave status -->
                                    <div id="autosave-status" class="mt-2 small text-muted"></div>
                                </div>
                            </div>`;

                    $("#triage-form-container").html(formHTML);
                    console.log("🔍 Fetching vitals history for client_id:", client_id);

                    if (!client_id) {
                        console.error("❌ client_id is undefined! Cannot fetch history.");
                    }
                    let historySaveTimers = {};  // ✅ Add this
                    $.get(base_url + "/app/api/get_vitals_history.php", { client_id })
                        .done(function (history) {
                            console.log("🔍 Vitals history response:", history);

                            if (!Array.isArray(history) || history.length === 0) {
                                $("#triage-form-container").append('<div class="alert alert-info mt-3">No previous vitals history found.</div>');
                                return;
                            }

                            const filteredHistory = history.filter(v => v.date !== date);
                            if (filteredHistory.length === 0) return;

                            const historyHTML = filteredHistory.map(v => `
                            <tr data-client-id="${client_id}" data-date="${v.date}" data-age="${v.age || ''}">
                                <td>${v.date}</td>
                                <td><input class="form-control form-control-sm history-input" data-field="poids" value="${v.poids || ''}"></td>
                                <td><input class="form-control form-control-sm history-input" data-field="taille" value="${v.taille || ''}"></td>
                                <td><input class="form-control form-control-sm history-input" data-field="bmi" value="${v.bmi || ''}" readonly></td>
                                <td><input class="form-control form-control-sm history-input" data-field="muac" value="${v.muac || ''}"></td>
                                <td><input class="form-control form-control-sm history-input" data-field="temperature" value="${v.temperature || ''}"></td>
                                <td><input class="form-control form-control-sm history-input" data-field="tension" value="${v.tension || ''}"></td>
                                <td><input class="form-control form-control-sm history-input" data-field="oxygen" value="${v.oxygen || ''}"></td>
                                <td><select class="form-control form-control-sm history-input" data-field="pain_score">
                                    ${Array.from({ length: 11 }, (_, i) => `<option value="${i}" ${v.pain_score == i ? 'selected' : ''}>${i}</option>`).join("")}
                                </select></td>
                                <td><div class="history-status small text-muted"></div></td>
                            </tr>
                            `).join("");



                            const historyTable = `
                            <div class="card mt-3">
                                <div class="card-header bg-secondary text-white">Previous Vital Signs</div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-sm table-striped m-0">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Poids</th>
                                                    <th>Taille</th>
                                                    <th>BMI</th>
                                                    <th>MUAC</th>
                                                    <th>Temp</th>
                                                    <th>Tension</th>
                                                    <th>Oxygen</th>
                                                    <th>Pain</th>
                                                </tr>
                                            </thead>
                                            <tbody>${historyHTML}</tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                         `;
                            $("#triage-form-container").append(historyTable);

                            // Input listener
                            let historySaveTimers = {};
                            $(document).on("input", ".history-input", function () {
                                const input = $(this);
                                const row = input.closest("tr");

                                const date = row.data("date");
                                const age = row.data("age") || "";
                                const client_id = row.data("client-id");

                                console.log("🔍 Editing input:", {
                                    client_id,
                                    date,
                                    age,
                                    field: input.data("field"),
                                    value: input.val()
                                });

                                if (!client_id || !date) {
                                    console.error("❌ Missing client_id or date for this row", row);
                                    return;
                                }

                                const field = input.data("field");
                                const value = input.val().trim();
                                const statusCell = row.find(".history-status");

                                const validators = {
                                    poids: v => {
                                        const num = parseFloat(v);
                                        return !isNaN(num) && num >= 1 && num <= 250;
                                    },
                                    taille: v => {
                                        const num = parseFloat(v);
                                        return !isNaN(num) && num >= 30 && num <= 250;
                                    },
                                    temperature: v => {
                                        const num = parseFloat(v);
                                        return !isNaN(num) && num >= 34 && num <= 42;
                                    },
                                    tension: v => typeof v === "string" && /^\d{2,3}\/\d{2,3}$/.test(v.trim()),
                                    oxygen: v => {
                                        const num = parseInt(v);
                                        return !isNaN(num) && num >= 50 && num <= 100;
                                    },
                                    bmi: v => {
                                        const num = parseFloat(v);
                                        return !isNaN(num) && num > 0;
                                    },
                                    muac: v => {
                                        const num = parseFloat(v);
                                        return !isNaN(num) && num >= 5 && num <= 50;
                                    },
                                    pain_score: v => {
                                        const num = parseInt(v);
                                        return !isNaN(num) && num >= 0 && num <= 10;
                                    }
                                };



                                if (validators[field] && !validators[field](value)) {
                                    input.addClass("is-invalid");
                                    statusCell.text("Invalid").removeClass("text-muted text-success").addClass("text-danger");
                                    return;
                                } else {
                                    input.removeClass("is-invalid");
                                    statusCell.text("Saving...").removeClass("text-success text-danger").addClass("text-muted");
                                }


                                const key = `${date}-${field}`;
                                clearTimeout(historySaveTimers[key]);
                                historySaveTimers[key] = setTimeout(() => {
                                    console.log("🔍 Payload before POST:", { client_id, date, age, [field]: value });
                                    $.post(base_url + "/app/api/update_vitals.php", {
                                        client_id,
                                        date,
                                        age,
                                        [field]: value
                                    }).done(() => {
                                        console.log("✅ Auto-saved:", { client_id, date, field, value });
                                        statusCell.text("Saved").removeClass("text-muted text-danger").addClass("text-success");
                                    }).fail((xhr) => {
                                        console.error("❌ Auto-save error:", xhr.status, xhr.responseText);
                                        statusCell.text("Error").removeClass("text-muted text-success").addClass("text-danger");
                                    });
                                }, 800);
                            });
                        })
                        .fail(function (xhr, status, error) {
                            console.error("❌ Failed to fetch vitals history:", { status, error, responseText: xhr.responseText });
                        });

                    // Live preview input listeners + autosave logic

                    // Debounce timer
                    function calculateBMI() {
                        const poids = parseFloat($("#poids").val());
                        const taille = parseFloat($("#taille").val());

                        if (!isNaN(poids) && !isNaN(taille) && taille > 0) {
                            const bmi = (poids / ((taille / 100) ** 2)).toFixed(2);
                            $("#bmi").val(bmi);
                            $("#p-bmi").text(bmi);
                            return bmi;
                        } else {
                            $("#bmi").val("");
                            $("#p-bmi").text("-");
                            return "";
                        }
                    }

                    let saveTimer = null;

                    function autoSaveField() {
                        clearTimeout(saveTimer);
                        $("#autosave-status").text("Saving...").removeClass("text-success").addClass("text-muted");

                        saveTimer = setTimeout(() => {
                            const bmi = calculateBMI(); // ✅ recalc BMI before saving

                            const payload = { client_id, date, age };
                            ["poids", "taille", "temperature", "tension", "oxygen", "bmi", "muac", "pain"].forEach(f => {
                                const val = $(`#${f === 'pain' ? 'pain_score' : f}`).val();
                                if (val !== "") payload[f] = val;
                                // const val = $(`#${f}`).val();
                                // if (val !== "") payload[f] = val;
                            });

                            const validators = {
                                poids: v => {
                                    const num = parseFloat(v);
                                    return !isNaN(num) && num >= 1 && num <= 250;
                                },
                                taille: v => {
                                    const num = parseFloat(v);
                                    return !isNaN(num) && num >= 30 && num <= 250;
                                },
                                temperature: v => {
                                    const num = parseFloat(v);
                                    return !isNaN(num) && num >= 34 && num <= 42;
                                },
                                tension: v => typeof v === "string" && /^\d{2,3}\/\d{2,3}$/.test(v.trim()),
                                oxygen: v => {
                                    const num = parseInt(v);
                                    return !isNaN(num) && num >= 50 && num <= 100;
                                },
                                bmi: v => {
                                    const num = parseFloat(v);
                                    return !isNaN(num) && num > 0;
                                },
                                muac: v => {
                                    const num = parseFloat(v);
                                    return !isNaN(num) && num >= 5 && num <= 50;
                                },
                                pain_score: v => {
                                    const num = parseInt(v);
                                    return !isNaN(num) && num >= 0 && num <= 10;
                                }
                            };


                            let valid = true;
                            Object.keys(payload).forEach(field => {
                                if (validators[field] && !validators[field](payload[field])) {
                                    $(`#${field}`).addClass("is-invalid");
                                    valid = false;
                                } else $(`#${field}`).removeClass("is-invalid");
                            });

                            if (!valid) {
                                $("#autosave-status").text("Fix invalid values").removeClass("text-success").addClass("text-danger");
                                return;
                            }

                            $.post(base_url + "/app/api/save_vitals.php", payload)
                                .done(() => {
                                    $("#autosave-status").text("All changes saved.").removeClass("text-muted text-danger").addClass("text-success");
                                    updateTriageStatusBadge(client_id, "Completed");
                                })
                                .fail(() => {
                                    $("#autosave-status").text("Error saving").removeClass("text-success").addClass("text-danger");
                                });

                        }, 1000);
                    }

                    // 2️⃣ Attach input listeners AFTER defining autoSaveField
                    ["poids", "taille"].forEach(field => {
                        $(`#${field}`).on("input", e => {
                            const poids = parseFloat($("#poids").val());
                            const taille = parseFloat($("#taille").val());


                            // Update live preview
                            $("#p-" + field).text(e.target.value || "-");

                            // Calculate BMI if both values exist
                            if (!isNaN(poids) && !isNaN(taille) && taille > 0) {
                                const bmi = (poids / ((taille / 100) ** 2)).toFixed(2);
                                $("#p-bmi").text(bmi);    // live preview
                                $("#bmi").val(bmi);       // update hidden/real input
                            }

                            autoSaveField();
                        });
                    });


                    $("#muac").on("input", e => { $("#p-muac").text(e.target.value || "-"); autoSaveField(); });
                    $("#pain_score").on("change", e => { $("#p-pain").text(e.target.value || "-"); autoSaveField(); });
                    $("#temperature").on("input", e => { $("#p-temperature").text(e.target.value || "-"); autoSaveField(); });
                    $("#tension").on("input", e => { $("#p-tension").text(e.target.value || "-"); autoSaveField(); });
                    $("#oxygen").on("input", e => { $("#p-oxygen").text(e.target.value || "-"); autoSaveField(); });

                    calculateBMI(); // initial BMI calculation on form render
                })
                .fail(function (xhr, status, error) {
                    console.error("Error fetching vitals:", {
                        status,
                        error,
                        responseText: xhr.responseText
                    });
                    alert(`Failed to fetch vitals.
                Status: ${status}
                Error: ${error}
                Details: ${xhr.responseText}`);
                });
        });

        // Helper to update status badge in table after save
        function updateTriageStatusBadge(client_id, status) {
            const row = $(`#triage-patient-table-body tr[data-client-id='${client_id}']`);
            const badge = status === "Completed"
                ? `<span class="badge bg-success p-2">Completed</span>`
                : `<span class="badge bg-warning text-dark p-2">Pending</span>`;
            row.find(".triage-status").html(badge);
        }
    });
</script>