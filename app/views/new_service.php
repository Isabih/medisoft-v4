<div class="card border-primary mb-3">

    <div class="card-body">

        <div id="payment-summary" class="mb-3">
        </div>

        <div id="search-container" class="mb-3">
            <input type="text" id="searchInput" class="form-control" placeholder="Search client...">
        </div>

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
                        <th>Change Service</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="payment-status-body">
                    <!-- Dynamic rows go here -->
                </tbody>
            </table>

        </div>

    </div>
</div>
<script>
    $(document).ready(function() {
        let servicesList = [];

        async function fetchServices() {
            try {
                const response = await fetch(base_url + "app/api/get_services.php");
                const data = await response.json();
                if (data.status === "success") {
                    servicesList = data.data;
                } else {
                    console.error("Failed to fetch services:", data.message);
                }
            } catch (error) {
                console.error("Error fetching services:", error);
            }
        }

        function loadPaymentStatus(date) {
            $.ajax({
                url: base_url + "app/api/payment_status.php",
                method: "GET",
                data: {
                    date: date
                },
                dataType: "json",
                success: function(response) {
                    let paid = 0;
                    let unpaid = 0;
                    let rows = "";

                    if (Array.isArray(response)) {
                        response.forEach((client, index) => {
                            const isPaid = client.payment_status === "Paid";
                            const badge = isPaid ?
                                "<span class='badge bg-success p-2 text-white'>Paid</span>" :
                                "<span class='badge bg-danger p-2 text-white'>Not Paid</span>";

                            if (isPaid) paid++;
                            else unpaid++;

                            const servedAt = new Date(client.token_start).toLocaleTimeString(
                                [], {
                                    hour: "2-digit",
                                    minute: "2-digit",
                                    hour12: false,
                                });

                            let serviceOptions = "<option value=''>Select Service</option>";
                            servicesList.forEach(service => {
                                const selected = service.id === client.service_id ?
                                    "selected" : "";
                                serviceOptions +=
                                    `<option value="${service.id}" ${selected}>${service.service}</option>`;
                            });

                            rows += `
								<tr>
										<td>${index + 1}</td>
										<td>${client.client_id}</td>
										<td>${client.beneficiary}</td>
										<td>${client.upid}</td>
										<td>${client.service}</td>
										<td>${client.token_time}</td>
										<td>${badge}</td>
										<td>
											
												<select class='form-control service-select'>${serviceOptions}</select>
												<input type='hidden' class='visit-date' value='${date}'>
										</td>
										<td>
												<a href='#' class='btn btn-sm btn-warning update-service-btn' data-id='${client.client_id}'>Update</a>
										</td>
								</tr>`;
                        });
                    } else {
                        rows =
                            `<tr><td colspan="9" class="text-center text-muted">No data found</td></tr>`;
                    }

                    $("#payment-status-body").html(rows);
                    $("#payment-summary").html(`
                        <span class="badge bg-success me-2 p-2 text-white">Paid: ${paid}</span>
                        <span class="badge bg-danger p-2 text-white">Not Paid: ${unpaid}</span>
                    `);
                },
                error: function(xhr, status, error) {
                    alert("Error loading payment status.\n" + xhr.responseText);
                }
            });
        }

        // Fetch services and load payment status
        fetchServices().then(() => {
            const today = new Date().toISOString().split("T")[0];
            loadPaymentStatus(today);
        });

        // Search functionality
        $("#searchInput").on("keyup", function() {
            const value = $(this).val().toLowerCase();
            $("#payment-status-body tr").filter(function() {
                $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
            });
        });

        // Update service functionality
        $(document).on("click", ".update-service-btn", function(e) {
            e.preventDefault();

            const row = $(this).closest("tr");
            const client_id = $(this).data("id");
            const service_id = row.find(".service-select").val();
            const date = row.find(".visit-date").val();

            if (!service_id) {
                alert("Please select a service.");
                return;
            }

            $.ajax({
                url: base_url + "app/api/add_service.php",
                type: "POST",
                data: {
                    client_id: client_id,
                    service_id: service_id,
                    date: date
                },
                success: function(response) {
                    console.log("Server response:",
                        response); // Object with keys: status, visit, token
                    try {
                        if (["success", "exists", "updated"].includes(response.status)) {
                            // Use the returned visit or token if needed
                            console.log("Visit code:", response.visit, "Token:", response
                                .token);

                            window.location.href =
                                `detail/details.php?client_id=${client_id}&service=${service_id}&date=${date}`;
                        } else {
                            alert("Update failed: " + (response.message || "Unknown error"));
                        }
                    } catch (err) {
                        console.error("Error processing response:", err);
                        alert("Server response could not be processed.");
                    }
                },

                error: function() {
                    alert("Failed to update service.");
                }
            });
        });

        // Delegate change event for dynamically created select elements
        $(document).on("change", ".service-select", function() {
            const service_id = $(this).val();
            console.log("Service changed to: ", service_id); // Optional for debugging
        });

    });
</script>