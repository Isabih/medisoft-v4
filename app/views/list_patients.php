<!-- Live Search -->
<!-- <div class="row mb-3"> -->
  <div class="col-md-5">
    <input type="text" id="searchInput" class="form-control border border-info mr-2" placeholder="Search by NIDA, UPID, or Name...">
  </div>
  <div class="col-md-3">
    <input type="text" id="searchInputCode" class="form-control border border-info mx-2" placeholder="Search by CODE...">
  </div>
<!-- </div> -->

<!-- Patient Table -->
<div class="table-responsive">
  <table class="table table-bordered table-striped">
    <thead class="table-light">
      <tr>
        <th>Cl.ID</th>
        <th>Code</th>
        <th>NIDA</th>
        <th>Beneficiary</th>
        <th>UPID</th>
        <th>Age</th>
        <th>Sex</th>
        <th>Insurance</th>
        <th>Date</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody id="patientsTableBody">
      <tr>
        <td colspan="8" class="text-center">Loading...</td>
      </tr>
    </tbody>
  </table>
</div>