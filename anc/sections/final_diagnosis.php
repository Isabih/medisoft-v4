<?php require_once __DIR__ . '/_common.php'; ?>
<link rel="stylesheet" href="../anc/assets/css/anc.css">
<script src="../anc/assets/js/anc.js"></script>

<div class="anc-guard-container"></div>

<div class="card anc-card">
  <div class="card-header">Final Diagnosis / Action</div>
  <div class="card-body two-col">
    <form id="form-final-dx">
      <input type="hidden" name="consultation_id">
      <div class="row">
        <div class="col-md-6"><label class="form-label">Department</label><input name="department" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>></div>
        <div class="col-md-12"><label class="form-label">Treatment / Action Taken</label><textarea name="treatment_action" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> rows="4"></textarea></div>
      </div>
      <button class="btn btn-primary mt-2" type="submit">Save Final Diagnosis</button>
    </form>
  </div>
</div>

<script>
$(function(){
  ancGuardPatientDetails(()=>{});
  $('input[name=consultation_id]').val(ancGetConsultationId()||'');
  ancBindForm('form-final-dx','anc_final_diagnosis');
});
</script>
