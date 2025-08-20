<div class="row">
    <!-- Left side: Filters + Search + Table -->
    <div class="col-md-6">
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
                                <th>#</th>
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

            </div>
        </div>
    </div>

    <!-- Right side: Triage Form -->
    <div class="col-md-6" id="triage-form-container">
        <div class="alert alert-info">Select a patient to start triage</div>
    </div>
</div>


<script>
    document.addEventListener("DOMContentLoaded", function () {
        const today = new Date().toISOString().split("T")[0];
        $("#triageFrom").val(today);
        $("#triageTo").val(today);

        loadTriagePatients(today, today);

        $("#filterTriage").on("click", function () {
            const from = $("#triageFrom").val();
            const to = $("#triageTo").val();
            if (!from || !to) {
                alert("Please select both dates.");
                return;
            }
            loadTriagePatients(from, to);
        });

        $("#triage-search-input").on("keyup", function () {
            const val = $(this).val().toLowerCase();
            $("#triage-patient-table-body tr").filter(function () {
                $(this).toggle($(this).text().toLowerCase().includes(val));
            });
        });

        function loadTriagePatients(from, to) {
            $.get("http://localhost/hie/medisoft/app/api/triage_status.php", { from, to }, function (data) {
                let rows = "";

                if (!Array.isArray(data) || data.length === 0) {
                    rows = `<tr><td colspan="8" class="text-center text-muted">No patients found.</td></tr>`;
                } else {
                    data.forEach((client, i) => {
                        const statusBadge = client.triage_status === "Completed"
                            ? `<span class="badge bg-success p-2">Completed</span>`
                            : `<span class="badge bg-warning text-dark p-2">Pending</span>`;

                        rows += `
                    <tr data-client-id="${client.client_id}" data-date="${client.date}" data-age="${client.age}">
                        <td>${i + 1}</td>
                        <td>${client.beneficiary}</td>
                        <td>${client.age}</td>
                        <td>${client.upid || "-"}</td>
                        <td>${client.service || "-"}</td>
                        <td>${client.date}</td>
                        <td class="triage-status">${statusBadge}</td>
                        <td>
                            <button class="btn btn-sm btn-primary start-triage-btn">Start Triage</button>
                        </td>
                    </tr>
                `;
                    });
                }

                $("#triage-patient-table-body").html(rows);
            });
        }
        // submit triage form
        $(document).on("click", "#submitTriage", function () {
    const client_id = $(this).data("client");
    const date = $(this).data("date");
    const age = $(this).data("age");

    const payload = {
        client_id,
        date,
        age,
        poids: $("#poids").val(),
        taille: $("#taille").val(),
        temperature: $("#temperature").val(),
        tension: $("#tension").val(),
        oxygen: $("#oxygen").val()
    };

    console.log("Submitting vitals:", payload); // ✅ Debug

    $.post("http://localhost/hie/medisoft/app/api/save_vitals.php", payload)
        .done(function (response) {
            console.log("Insert response:", response);
            alert("Vitals saved successfully.");
        })
        .fail(function (xhr, status, error) {
            console.error("Insert failed:", {
                status,
                error,
                responseText: xhr.responseText
            });

            alert(`Failed to save vitals.
            Status: ${status}
            Error: ${error}
            Details: ${xhr.responseText}`);
        });
});

        // end submit triage form
        $(document).on("click", ".start-triage-btn", function () {
            const row = $(this).closest("tr");
            const client_id = row.data("client-id");
            const date = row.data("date");
            const age = row.data("age");
            const name = row.find("td:nth-child(2)").text();

            console.log("Fetching vitals for:", { client_id, date, age });

            $.get("http://localhost/hie/medisoft/app/api/get_vitals.php", {
                client_id,
                date,
                age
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

                    const formHTML = `
            <div class="card">
                <div class="card-header bg-primary text-white">
                    Triage for <strong>${name}</strong>
                </div>
                <div class="card-body">
                    <form id="triage-form" class="d-flex flex-wrap gap-2 align-items-end">
                        <div style="flex: 1 1 90px;">
                            <label class="form-label small mb-1">Poids (kg)</label>
                            <input id="poids" class="form-control form-control-sm" type="number" value="${poids}" placeholder="kg">
                        </div>
                        <div style="flex: 1 1 90px;">
                            <label class="form-label small mb-1">Taille (cm)</label>
                            <input id="taille" class="form-control form-control-sm" type="number" value="${taille}" placeholder="cm">
                        </div>
                        <div style="flex: 1 1 90px;">
                            <label class="form-label small mb-1">Temp (°C)</label>
                            <input id="temperature" class="form-control form-control-sm" type="number" value="${temperature}" placeholder="°C">
                        </div>
                        <div style="flex: 1 1 110px;">
                            <label class="form-label small mb-1">Tension (SYS/DIA)</label>
                            <input id="tension" class="form-control form-control-sm" type="text" value="${tension}" placeholder="120/80">
                        </div>
                        <div style="flex: 1 1 90px;">
                            <label class="form-label small mb-1">Oxygen (%)</label>
                            <input id="oxygen" class="form-control form-control-sm" type="number" value="${oxygen}" placeholder="%">
                        </div>
                        <div>
                            <button type="button" class="btn btn-success btn-sm" id="submitTriage"
                                data-client="${client_id}" data-date="${date}" data-age="${age}" style="height:32px;">
                                Submit
                            </button>
                        </div>
                    </form>
                    <div class="my-3 p-2 border bg-light small">
                        <strong>Live Preview:</strong><br>
                        Poids: <span id="p-poids">${poids || "-"}</span> kg,
                        Taille: <span id="p-taille">${taille || "-"}</span> cm,
                        Temp: <span id="p-temp">${temperature || "-"}</span> °C,
                        Tension: <span id="p-tension">${tension || "-"}</span>,
                        Oxygen: <span id="p-oxygen">${oxygen || "-"}</span>%
                    </div>
                </div>
            </div>
        `;

                    $("#triage-form-container").html(formHTML);

                    // Live preview input listeners
                    ["poids", "taille", "temperature", "tension", "oxygen"].forEach(field => {
                        $(`#${field}`).on("input", e => $(`#p-${field}`).text(e.target.value || '-'));
                    });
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





    });
</script>