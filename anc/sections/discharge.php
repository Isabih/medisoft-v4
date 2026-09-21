<?php require_once __DIR__ . '/_common.php'; ?>
<link rel="stylesheet" href="../anc/assets/css/anc.css?v=2">
<script src="../anc/assets/js/anc.js"></script>

<div class="anc-guard-container"></div>

<div class="card anc-card">
  <div class="card-header">Discharge</div>
  <div class="card-body two-col">
    <form id="form-discharge">
      <div class="anc-grid">
        <div class="col-md-6"><label class="form-label">Patient Status</label>
          <select name="status" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
            <option value="">-- Select Status --</option>
            <option>Discharged</option>
            <option>Following</option>
            <option>OnAntiretrovirals</option>
            <option>PatientCured</option>
            <option>PatientDefaulted</option>
            <option>PatientDied</option>
            <option>PatientTransferredOut</option>
            <option>PatientLostFollowUp</option>
          </select>
        </div>
        <div class="col-md-6"><label class="form-label">Discharge date</label><input type="date" value="<?= date('Y-m-d') ?>" name="discharge_date" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required></div>
        <div class="col-md-6"><label class="form-label">Discharging Service</label><input name="service" class="form-control" value="ANC" readonly></div>
        <div class="col-md-12 anc-span-all"><label class="form-label">Clinical summary</label><textarea name="clinical_summary" class="form-control" rows="4" <?php if ($discharged === true) echo 'disabled'; ?>></textarea></div>
      </div>
      <button class="btn btn-primary mt-2" type="submit">Save Discharge</button>
    </form>
  </div>
</div>

<script>
$(function(){
  ancGuardPatientDetails(()=>{});
  ancBindForm('form-discharge','anc_discharge');
  
  // After successful discharge save, reload to apply disabled state
  $('#form-discharge').on('submit', function(e){
    const originalHandler = $(this).data('submit-handler');
    setTimeout(function(){
      location.reload();
    }, 1500);
  });
});
</script>
