<?php
$patient_id = $code; // dynamic from your app
$vital_id   = 8;
$date_sql   = date('Y-m-d');
// $service    = 0; // example service ID
?>

  <label><input type="radio" name="zone" value="1"> Zone</label>
  <label><input type="radio" name="zone" value="2"> HZ</label>
  <label><input type="radio" name="zone" value="3"> HD</label>
  <!-- hidden input -->
  <p id="status" style="color:green;"></p>

  <script>
  const patient_id = <?= $patient_id ?>;
  const vital_id   = <?= $vital_id ?>;
  const date_sql   = '<?= $date_sql ?>';
  const service   = <?= $service ?>;

  </script>
  <script src="js/vital.js"></script>

