<?php
$patient_id = $code; // dynamic from your app
$vital_id   = 8;
// $date_sql   = $date;
?>
<div class="rounded shadow p-2" style="background-color: #daf7f8ff;">
  <label><input type="radio" name="zone" value="1"> Zone</label>
  <label><input type="radio" name="zone" value="2"> HZ</label>
  <label><input type="radio" name="zone" value="3"> HD</label>
  <p id="status" style="color:green;"></p>
</div>

<script>
  const patient_id = <?= $patient_id ?>;
  const vital_id = <?= $vital_id ?>;
  const date_sql = '<?= $date ?>';
  const service = <?= $service ?>;
</script>
<script src="js/vital.js"></script>