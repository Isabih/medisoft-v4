<?php require_once __DIR__ . '/_common.php'; ?>
<link rel="stylesheet" href="../anc/assets/css/anc.css">
<script src="../anc/assets/js/anc.js"></script>

<div class="anc-guard-container"></div>

<div class="card anc-card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>Tetanus Diphtheria Vaccine Taken</span>
    <button class="btn btn-sm btn-light anc-refresh" onclick="loadVax()">Refresh</button>
  </div>
  <div class="card-body two-col">
    <div class="table-responsive">
      <table class="table table-sm table-striped">
        <thead>
          <tr>
            <th>#</th>
            <th>Date</th>
            <th>Vaccine</th>
            <th>Dosage</th>
            <th>Practitioner</th>
            <th>Dispensed</th>
            <th>Invoiced</th>
            <th>Company</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody id="tbl-vax"></tbody>
      </table>
    </div>

    <form id="form-vax" class="mt-2">
      <input type="hidden" name="consultation_id">
      <div class="row">
        <div class="col-md-6"><label class="form-label">Date Taken&nbsp;<font color=red>*</font></label><input type="date" value="<?= date('Y-m-d') ?>" name="taken_on" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Vaccine</label><input name="vaccine" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Dosage&nbsp;<font color=red>*</font></label>
          <select name="dosage" class="form-control" required>
            <option>TD1</option>
            <option>TD2</option>
            <option>TD3</option>
            <option>TD4</option>
            <option>TD5</option>
            <option>Full completed</option>
          </select>
        </div>
        <div class="col-md-6"><label class="form-label">Patient code</label><input name="patient_code" value="<?= $_GET['client_id'] ?>" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Healthcare Practitioner</label><input type="text" name="practitioner" value="<?= $_SESSION['post'] ?>" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Practitioner Name</label><input type="text" name="practitioner_name" value="<?= $_SESSION['name'] ?>" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Dispensed</label><select name="dispensed" class="form-control">
            <option value="0">No</option>
            <option value="1">Yes</option>
          </select></div>
        <div class="col-md-6"><label class="form-label">Invoiced</label><select name="invoiced" class="form-control">
            <option value="0">No</option>
            <option value="1">Yes</option>
          </select></div>
        <div class="col-md-6"><label class="form-label">Company</label><input name="company" class="form-control"></div>
      </div>
      <button class="btn btn-primary mt-2" type="submit">Add Vaccination</button>
    </form>
  </div>
</div>

<script>
  $(function() {
    ancGuardPatientDetails(() => {});
    $('input[name=consultation_id]').val(ancGetConsultationId() || '');
    ancBindForm('form-vax', 'anc_vaccinations');
    loadVax();
  });

  function loadVax() {
    ancList('anc_vaccinations', {
      patient_id: ancGetPatientId()
    }, function(err, rows) {
      if (err) {
        alert(err);
        return;
      }
      const cols = ['anc_vaccination_id', 'taken_on', 'vaccine', 'dosage', 'practitioner_name', 'dispensed', 'invoiced', 'company'];
      ancRenderRows($('#tbl-vax'), rows, cols, 'anc_vaccination_id', 'anc_vaccinations');
    });
  }
</script>