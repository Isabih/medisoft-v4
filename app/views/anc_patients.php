<div class="card border-primary mb-3">
    <div class="card-body">

        <!-- Date Filter -->
        <div class="row mb-3">
            <div class="col-md-4">
                <input type="date" id="fromDateANC" class="form-control" placeholder="From date">
            </div>
            <div class="col-md-4">
                <input type="date" id="toDateANC" class="form-control" placeholder="To date">
            </div>
            <div class="col-md-4">
                <button id="filterANC" class="btn btn-primary w-100">Filter</button>
            </div>
        </div>

        <!-- Search Inputs -->
        <div class="row mb-3">
            <div class="col-md-6">
                <input type="text" id="anc-search-input" class="form-control"
                    placeholder="Search ANC patient (female)...">
            </div>
            <div class="col-md-6">
                <input type="text" id="partner-search-input" class="form-control"
                    placeholder="Search Partner by UPID (male)...">
            </div>
        </div>

        <!-- Summary -->
        <div id="anc-summary" class="mb-3"></div>

        <!-- Table -->
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>CODE</th>
                        <th>Beneficiary</th>
                        <th>Partner UPID</th>
                        <th>Service</th>
                        <th>Served At</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="anc-patient-table-body">
                    <!-- dynamic rows go here -->
                </tbody>
            </table>
        </div>

    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const today = new Date().toISOString().split("T")[0];
    let ancInitialized = false;
    let selectedMale = null; // store selected male when searching by UPID

    $("#fromDateANC").val(today);
    $("#toDateANC").val(today);
    loadANCPatients(today, today);

    // Filter button
    $("#filterANC").on("click", function() {
        const fromDate = $("#fromDateANC").val();
        const toDate = $("#toDateANC").val();
        if (!fromDate || !toDate) {
            alert("Please select both From and To dates.");
            return;
        }
        loadANCPatients(fromDate, toDate);
    });

    // Female search filter
    $("#anc-search-input").on("keyup", function() {
        const value = $(this).val().toLowerCase();
        $("#anc-patient-table-body tr").filter(function() {
            $(this).toggle($(this).text().toLowerCase().includes(value));
        });
    });

    // Partner UPID search
    $("#partner-search-input").on("keyup", function() {
        const upid = $(this).val().trim();
        if (upid.length === 0) {
            selectedMale = null;
            loadANCPatients($("#fromDateANC").val(), $("#toDateANC").val());
            return;
        }

        $.ajax({
            url: base_url + "app/api/anc_patients.php",
            method: "GET",
            data: {
                sex: 1,
                upid: upid
            },
            dataType: "json",
            success: function(response) {
                if (response && response.length > 0) {
                    selectedMale = response[0]; // store first male result
                    $("#anc-summary").html(
                        `<span class="badge bg-info p-2 text-white">Selected Partner: ${selectedMale.beneficiary} (CODE: ${selectedMale.patient_id}) (UPID: ${selectedMale.upid})</span>`
                    );
                } else {
                    selectedMale = null;
                    $("#anc-summary").html(
                        `<span class="badge bg-danger p-2">No male found</span>`);
                }
            },
            error: function(xhr) {
                console.error("AJAX Error:", xhr.responseText);
            },
        });
    });

    $('a[data-bs-toggle="tab"][href="#anc"]').on("shown.bs.tab", function() {
        if (!ancInitialized) {
            loadANCPatients(today, today);
            ancInitialized = true;
        }
    });

    // ----------- FUNCTIONS ------------

    function loadANCPatients(from, to) {
        $.ajax({
            url: base_url + "app/api/anc_patients.php",
            method: "GET",
            data: {
                from: from,
                to: to,
                sex: 2
            },
            dataType: "json",
            success: function(response) {
                renderTable(response);
            },
            error: function(xhr) {
                console.error("AJAX Error:", xhr.responseText);
                alert("Failed to load ANC patients:\n" + xhr.responseText);
            },
        });
    }

    function renderTable(response) {
        if (!Array.isArray(response) || response.length === 0) {
            $("#anc-patient-table-body").html(
                `<tr><td colspan="7" class="text-center text-muted">No ANC patients found.</td></tr>`
            );
            $("#anc-summary").html("");
            return;
        }

        let rows = "";
        response.forEach((client, i) => {
            const servedAt = new Date(client.date).toLocaleDateString();
            rows += `
        <tr data-female-id="${client.client_id}">
          <td>${i + 1}</td>
          <td>${client.client_id}</td>
          <td>${client.beneficiary || ""}</td>
          <td>${client.upid || ""}</td>
          <td>${client.service || ""}</td>
          <td>${servedAt}</td>
          <td>
            <button class="btn btn-sm btn-warning link-partner-btn" data-female-id="${client.client_id}">
              Link Partner
            </button>
          </td>
        </tr>`;
        });

        $("#anc-patient-table-body").html(rows);
        $("#anc-summary").append(
            `<span class="badge bg-primary p-2 text-white">Total: ${response.length}</span>`
        );

        // attach partner-link event
        $(".link-partner-btn").on("click", function() {
            const femaleId = $(this).data("female-id");
            if (!selectedMale) {
                alert("Please search and select a male partner first.");
                return;
            }
            linkPartner(femaleId, selectedMale.patient_id);
        });
    }

    // POST request to link partner
    function linkPartner(femaleId, maleId) {
        $.ajax({
            url: base_url + "app/api/anc_patients.php",
            method: "POST",
            contentType: "application/json",
            data: JSON.stringify({
                female_id: femaleId,
                male_id: maleId
            }),
            success: function(response) {
                alert(response.message || "Partner linked successfully!");
            },
            error: function(xhr) {
                console.error("Linking Error:", xhr.responseText);
                alert("Failed to link partner:\n" + xhr.responseText);
            },
        });
    }
});
</script>