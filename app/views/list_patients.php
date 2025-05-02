<!-- Live Search -->
<!-- <div class="row mb-3"> -->
<div class="col-md-5">
  <input type="text" id="searchInput" class="form-control border border-info mb-2" placeholder="Search by NIDA, UPID, or Name...">
</div>
<div class="col-md-3">
  <input type="text" id="searchInputCode" class="form-control border border-info mb-2" placeholder="Search by CODE...">
</div>
<!-- </div> -->

<!-- Patient Table -->
<div class="table-responsive">
  <table class="table table-bordered table-striped" style="font-size: 14px;">
    <thead class="table-light">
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
        <th>Actions</th>
      </tr>
    </thead>
    <tbody id="patientsTableBody">
      <tr>
        <td colspan="10" class="text-center">Loading...</td>
      </tr>
    </tbody>
  </table>
</div>