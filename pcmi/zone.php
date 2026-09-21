<?php
$patient_id = $code; // dynamic from your app
$vital_id   = 8;
// $date_sql   = $date; style="background-color: #daf7f8ff;"
?>
<div class="col-md-1 rounded shadow-sm p-2 bg-light" >
  <span class="hz-field-label">Zone</span>
  <label>Z <input type="radio" name="zone" value="1"></label>
  <label>HZ <input type="radio" name="zone" value="2"></label>
  <label>HD <input type="radio" name="zone" value="3"></label>
  <p id="status" class="hz-zone-status" aria-live="polite"></p>
</div>

<script>
  const patient_id = <?= $patient_id ?>;
  const vital_id = <?= $vital_id ?>;
  const date_sql = '<?= $date ?>';
  const service = <?= $service ?>;
</script>
<script src="js/radio_vital.js"></script>