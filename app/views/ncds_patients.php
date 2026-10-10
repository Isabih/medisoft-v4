<div class="card border-primary mb-3">
    <div class="card-body">

        <!-- Date Filter -->
        <div class="row mb-3">
            <div class="col-md-4">
                <input type="date" id="fromDate" class="form-control" placeholder="From date">
            </div>
            <div class="col-md-4">
                <input type="date" id="toDate" class="form-control" placeholder="To date">
            </div>
            <div class="col-md-4">
                <button id="filterNCDS" class="btn btn-primary w-100">Filter</button>
            </div>
        </div>

        <!-- Search -->
        <div class="mb-3">
            <input type="text" id="ncds-search-input" class="form-control" placeholder="Search NCDS patient...">
        </div>

        <!-- Summary -->
        <div id="ncds-summary" class="mb-3"></div>

        <!-- Table -->
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>CODE</th>
                        <th>Beneficiary</th>
                        <th>UPID</th>
                        <th>Orientation</th>
                        <th>Served At</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="ncds-patient-table-body">
                    <!-- dynamic rows go here -->
                </tbody>
            </table>
        </div>

    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const today = new Date().toISOString().split("T")[0];
    let ncdsInitialized = false; // ✅ Declare this to prevent reference errors

    // Set initial date inputs to today
    $("#fromDate").val(today);
    $("#toDate").val(today);

    // Load initial data for today
    loadNCDSPatients(today, today);

    // Filter button click
    $("#filterNCDS").on("click", function() {
        const fromDate = $("#fromDate").val();
        const toDate = $("#toDate").val();

        if (!fromDate || !toDate) {
            alert("Please select both From and To dates.");
            return;
        }

        loadNCDSPatients(fromDate, toDate);
    });

    // Search filter
    $("#ncds-search-input").on("keyup", function() {
        const value = $(this).val().toLowerCase();
        $("#ncds-patient-table-body tr").filter(function() {
            $(this).toggle($(this).text().toLowerCase().includes(value));
        });
    });

    // If there's a tab that loads NCDS dynamically
    $('a[data-bs-toggle="tab"][href="#ncds"]').on("shown.bs.tab", function() {
        if (!ncdsInitialized) {
            const today = new Date().toISOString().split("T")[0];
            loadNCDSPatients(today, today); // ✅ Pass both from & to
            ncdsInitialized = true;
        }
    });

    // Update button click
    $(document).on("click", ".ncds-update-btn", function(e) {
        e.preventDefault();

        const row = $(this).closest("tr");
        const client_id = $(this).data("id");
        const service_id = row.find(".ncds-service-select").val();
        const date = row.find(".visit-date").val();

        if (!service_id) {
            alert("Please select a service.");
            return;
        }

        $.post(base_url + "app/api/add_service.php", {
            client_id,
            service_id,
            date
        }, function(response) {
            if (response.status === "success" || response.status === "exists") {
                window.location.href =
                    `detail/details.php?client_id=${client_id}&service=${service_id}&date=${date}`;
            } else {
                alert("Update failed: " + response.message);
            }
        }).fail(function() {
            alert("Error updating service.");
        });
    });

    // Main loader function
    function loadNCDSPatients(from, to) {
        $.ajax({
            url: base_url + "app/api/ncds_payment_status.php",
            method: "GET",
            data: {
                from: from,
                to: to
            },
            dataType: "json",
            success: function(response) {
                console.log("API response:", response); // ✅ Debug logging

                const data = Array.isArray(response) ? response : response.data;

                if (!Array.isArray(data)) {
                    $("#ncds-patient-table-body").html(
                        `<tr><td colspan="8" class="text-center text-muted">Invalid data received</td></tr>`
                    );
                    return;
                }


                // const filtered = response; // ✅ service_id filtered by backend already
                const filtered = data;


                if (filtered.length === 0) {
                    $("#ncds-patient-table-body").html(
                        `<tr><td colspan="8" class="text-center text-muted">No NCDS patients found for this date range.</td></tr>`
                        );
                    $("#ncds-summary").html("");
                    return;
                }

                let paid = 0,
                    unpaid = 0;
                let rows = "";

                filtered.forEach((client, i) => {
                    const isPaid = client.payment_status === "Paid";
                    if (isPaid) paid++;
                    else unpaid++;
                    const servedAt = new Date(client.date).toLocaleDateString();

                    // const servedAt = new Date(client.date).toLocaleTimeString([], {
                    //     hour: "2-digit",
                    //     minute: "2-digit",
                    //     hour12: false
                    // });

                    rows += `
                            <tr>
                                <td>${i + 1}</td>
                                <td>${client.client_id}</td>
                                <td>${client.beneficiary}</td>
                                <td>${client.upid}</td>
                                <td>${client.service}</td>
                                <td>${servedAt}</td>
                                <td>${isPaid ? '<span class="badge bg-success p-2 text-white">Paid</span>' : '<span class="badge bg-danger p-2 text-white">Not Paid</span>'}</td>
                                <td><a class="btn btn-sm btn-success" href=base_url + "ncds/ncds.php?service=10&client_id=${client.client_id}&date=${from}">OK</a></td>
                            </tr>`;
                });

                $("#ncds-patient-table-body").html(rows);
                $("#ncds-summary").html(`
                        <span class="badge bg-success me-2 p-2 text-white">Paid: ${paid}</span>
                        <span class="badge bg-danger p-2 text-white">Not Paid: ${unpaid}</span>
                    `);
            },
            error: function(xhr) {
                console.error("AJAX Error:", xhr.responseText);
                alert("Failed to load NCDS patients:\n" + xhr.responseText);
            }
        });
    }
});
</script>