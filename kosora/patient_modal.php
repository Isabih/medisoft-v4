<div class="modal fade" id="patientModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <form id="patientForm" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Patient Info</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body row">
        <input type="hidden" name="patient_id" id="patient_id">
        <div class="col-md-6 mb-3">
          <label>Name</label>
          <input type="text" class="form-control" name="beneficiary" id="beneficiary">
        </div>
        <div class="col-md-6 mb-3">
          <label>Date of Birth</label>
          <input type="date" class="form-control" name="age" id="age">
        </div>
        <div class="col-md-6 mb-3">
          <label>Sex</label>
          <select class="form-control" name="sex" id="sex">
            <option value="1">Male</option>
            <option value="2">Female</option>
          </select>
        </div>
        <div class="col-md-6 mb-3">
          <label>NIDA</label>
          <input type="text" class="form-control" name="nida" id="nida">
        </div>
        <div class="col-md-6 mb-3">
          <label>Phone</label>
          <input type="text" class="form-control" name="tel" id="tel">
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-success">Save</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
      </div>
    </form>
  </div>
</div>
