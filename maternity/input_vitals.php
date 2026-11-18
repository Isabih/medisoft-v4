<?php
$patient_id = $code ?? null; // from session/app
$service    = $service ?? null;
$date_sql   = $date ?? date('Y-m-d');
?>
<div class="col-md-9 rounded shadow-sm p-2 d-flex" style="background-color: #daf7f8ff;">
    <label>Height (cm): <input type="number" id="height" data-vital="2" class="input_vitals"></label><br>
    <label>Weight (kg): <input type="number" id="weight" data-vital="3" class="input_vitals"></label><br>
    <label>BMI: <input type="text" id="bmi" data-vital="1" class="input_vitals" readonly></label><br>
    <label>MUAC (cm): <input type="number" data-vital="27" class="input_vitals"></label><br>
    <label>Pain Score (0–10): <input type="number" data-vital="28" class="input_vitals"></label><br>
    <label>Temperature (°C): <input type="number" data-vital="29" class="input_vitals"></label><br>
    <label>Oxygen (%): <input type="number" data-vital="20" class="input_vitals"></label><br>
    <label>Systolic (mmHg): <input type="number" data-vital="11" class="input_vitals"></label><br>
    <label>Diastolic (mmHg): <input type="number" data-vital="12" class="input_vitals"></label><br>
    <label>Heart Rate: <input type="number" data-vital="30" class="input_vitals"></label><br>

    <p id="status"></p>
</div>

<script>
const patient_id = <?= json_encode($patient_id) ?>;
const service = <?= json_encode($service) ?>;
const date_sql = <?= json_encode($date_sql) ?>;
const statusBox = document.getElementById("status");
</script>
<script src="js/input_vitals.js"></script>