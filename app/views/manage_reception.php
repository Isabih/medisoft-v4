<!-- Live Search -->
<div class="col-md-5">
  <!-- <input type="text" id="searchInput" class="form-control mb-3" placeholder="Search Patients..." onkeyup="fetchPatients(this.value)"> -->
</div>

<!-- Patient Table -->
<div class="table-responsive">
  <table id="patientsTable" class="table table-striped">
    <thead>
      <tr>
        <th>ID</th>
        <th>NIDA</th>
        <th>Beneficiary</th>
        <th>UPID</th>
        <th>Insurance</th>
        <th>Visit Date</th>
        <th>Service</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody id="receptionListTableBody">
      <tr>
        <td colspan="8" class="text-center">Loading...</td>
      </tr>
    </tbody>
  </table>
</div>