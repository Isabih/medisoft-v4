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

    <!-- Search -->
    <div class="mb-3">
      <input type="text" id="anc-search-input" class="form-control" placeholder="Search ANC patient...">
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
            <th>Partener</th>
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
document.addEventListener("DOMContentLoaded", function () {
  const today = new Date().toISOString().split("T")[0];
  let ancInitialized = false;

  // Default date = today
  $("#fromDateANC").val(today);
  $("#toDateANC").val(today);

  // Load initial data
  loadANCPatients(today, today);

  // Filter button
  $("#filterANC").on("click", function () {
    const fromDate = $("#fromDateANC").val();
    const toDate = $("#toDateANC").val();

    if (!fromDate || !toDate) {
      alert("Please select both From and To dates.");
      return;
    }

    loadANCPatients(fromDate, toDate);
  });

  // Search filter
  $("#anc-search-input").on("keyup", function () {
    const value = $(this).val().toLowerCase();
    $("#anc-patient-table-body tr").filter(function () {
      $(this).toggle($(this).text().toLowerCase().includes(value));
    });
  });

  // Optional: If ANC is loaded via tab
  $('a[data-bs-toggle="tab"][href="#anc"]').on("shown.bs.tab", function () {
    if (!ancInitialized) {
      loadANCPatients(today, today);
      ancInitialized = true;
    }
  });

  // Main loader
  function loadANCPatients(from, to) {
    $.ajax({
      url: "http://localhost/hie/medisoft/app/api/anc_patients.php",
      method: "GET",
      data: { from: from, to: to },
      dataType: "json",
      success: function (response) {
        console.log("ANC API response:", response);

        if (!Array.isArray(response)) {
          $("#anc-patient-table-body").html(
            `<tr><td colspan="7" class="text-center text-muted">Invalid data received</td></tr>`
          );
          return;
        }

        if (response.length === 0) {
          $("#anc-patient-table-body").html(
            `<tr><td colspan="7" class="text-center text-muted">No ANC patients found for this date range.</td></tr>`
          );
          $("#anc-summary").html("");
          return;
        }

        let rows = "";
        response.forEach((client, i) => {
          const servedAt = new Date(client.date).toLocaleDateString();

          rows += `
            <tr>
              <td>${i + 1}</td>
              <td>${client.client_id}</td>
              <td>${client.beneficiary || ""}</td>
              <td>${client.upid || ""}</td>
              <td>${client.service || ""}</td>
              <td>${servedAt}</td>
              <td>
                <a class="btn btn-sm btn-success" 
                   href="http://localhost/hie/medisoft/cpn/cpn.php?service=2&client_id=${client.client_id}&date=${client.date}">
                   OK
                </a>
              </td>
            </tr>`;
        });

        $("#anc-patient-table-body").html(rows);
        $("#anc-summary").html(
          `<span class="badge bg-primary p-2 text-white">Total: ${response.length}</span>`
        );
      },
      error: function (xhr) {
        console.error("AJAX Error:", xhr.responseText);
        alert("Failed to load ANC patients:\n" + xhr.responseText);
      },
    });
  }
});
</script>
