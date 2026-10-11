<!-- Live Search -->
<div class="row mb-3">
<div class="col-md-5">
  <input type="text" id="searchInput" class="form-control border border-info mb-2" placeholder="Search by NIDA, UPID, or Name...">
</div>
<div class="col-md-3">
  <input type="text" id="searchInputCode" class="form-control border border-info mb-2" placeholder="Search by CODE...">
</div>
</div>

<!-- Patient Table -->
<div class="table-responsive">
<table class="table table-bordered table-striped" style="font-size: 14px;">
  <thead class="table-light">
    <tr>
      <th><input type="text" size="7" class="form-control form-control-sm" placeholder="Code" onkeyup="filterTable(0)"></th>
      <th><input type="text" size="16" class="form-control form-control-sm" placeholder="NIDA" onkeyup="filterTable(1)"></th>
      <th><input type="text" class="form-control form-control-sm" placeholder="Beneficiary" onkeyup="filterTable(2)"></th>
      <th><input type="text" size="16" class="form-control form-control-sm" placeholder="UPID" onkeyup="filterTable(3)"></th>
      <th><input type="text" class="form-control form-control-sm" placeholder="Chef Manage" onkeyup="filterTable(4)"></th>
      <th><input type="text" size="5" class="form-control form-control-sm" placeholder="Age" onkeyup="filterTable(5)"></th>
      <th></th>
      <th><input type="text" class="form-control form-control-sm" placeholder="Insurance" onkeyup="filterTable(7)"></th>
      <th></th>
      <th></th>
      <th></th>
    </tr>
    <tr>
      <th>Code</th>
      <th>NIDA</th>
      <th>Beneficiary</th>
      <th>UPID</th>
      <th>Chef Manage</th>
      <th>Age</th>
      <th>Sex</th>
      <th>Insurance</th>
      <th>Date</th>
      <th>Service</th>
      <th>Action</th>
    </tr>
  </thead>

    <tbody id="patientsTableBody">
      <!-- Your rows here -->
    </tbody>
  </table>

</div>
<!-- pager: drawn by app/views/js/list_patient.js (renderPatientPager) -->
<div class="hz-pg" id="patientsPager" hidden></div>
<script>
  function filterTable(colIndex) {
    const input = document.querySelectorAll("thead input")[colIndex];
    const filter = input.value.toLowerCase();
    const rows = document.querySelectorAll("#patientsTableBody tr");

    rows.forEach(row => {
      const cell = row.cells[colIndex];
      if (cell) {
        const text = cell.textContent.toLowerCase();
        row.style.display = text.includes(filter) ? "" : "none";
      }
    });
  }
</script>