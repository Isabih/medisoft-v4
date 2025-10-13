<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// Dropdown options
$preg_locations = ['Intrauterine', 'Ectopic', 'Not visualized'];
$fetal_heart_options = ['Yes', 'No'];
$placenta_locations = ['Fundal', 'Anterior', 'Posterior', 'Low-lying', 'Placenta previa'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<title>Ultrasound Report — First Trimester</title>
<link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
<style>
    body {
        background-color: #f4f4f4;
        font-family: Arial, sans-serif;
        font-size: 0.8rem;
        color: #333;
        padding: 20px;
    }
    .card {
        border-radius: 1rem;
        background-color: #ffffff;
        box-shadow: 0 1px 4px rgba(0,0,0,0.1);
        padding: 15px 20px;
     
        margin: auto;
        height: 450px;
        display: flex;
        flex-direction: column;
    }
    .card-header {
        background-color: #e0e0e0;
        border-radius: 0.5rem;
        padding: 8px 15px;
        font-weight: 600;
        color: #333;
        text-align: center;
    }
    .scroll-section {
        overflow-y: auto;
        flex-grow: 1;
        padding-right: 5px;
    }
    .form-group {
        margin-bottom: 10px;
    }
    label {
        font-weight: 500;
        color: #333;
    }
    select, input {
        font-size: 0.8rem;
    }
    .btn {
        font-size: 0.8rem;
        padding: 5px 12px;
        border-radius: 4px;
    }
    .btn-blue {
        background-color: #007bff;
        color: #fff;
        border: none;
    }
    .btn-blue:hover {
        background-color: #0056b3;
    }
</style>
</head>

<body>

<div class="card">
    <div class="card-header">Ultrasound Report — First Trimester</div>
    <div class="scroll-section">
        <form method="POST">
            <?php
            // 1. Pregnancy Location
            echo "<div class='form-group'>";
            echo "<label>1. Pregnancy Location</label>";
            echo "<select name='preg_location' class='form-control' required>";
            echo "<option value=''>-- Select --</option>";
            foreach ($preg_locations as $loc) echo "<option>$loc</option>";
            echo "</select></div>";

            // 2. Fetal Heart Activity
            echo "<div class='form-group'>";
            echo "<label>2. Fetal Heart Activity</label>";
            echo "<select name='fetal_heart' id='fetal_heart' class='form-control' onchange='toggleFHRField()' required>";
            echo "<option value=''>-- Select --</option>";
            foreach ($fetal_heart_options as $opt) echo "<option>$opt</option>";
            echo "</select></div>";

            // 3. If Yes, specify FHR
            echo "<div class='form-group' id='fhrField' style='display:none;'>";
            echo "<label>3. If Yes, Specify FHR</label>";
            echo "<input type='text' name='fhr_value' class='form-control' placeholder='e.g., 140 bpm'>";
            echo "</div>";

            // 4. Number of Fetuses
            echo "<div class='form-group'>";
            echo "<label>4. Number of Fetuses</label>";
            echo "<input type='number' name='fetuses' min='1' class='form-control' placeholder='Enter number'>";
            echo "</div>";

            // 5. Placental Location
            echo "<div class='form-group'>";
            echo "<label>5. Placental Location</label>";
            echo "<select name='placenta_location' class='form-control' required>";
            echo "<option value=''>-- Select --</option>";
            foreach ($placenta_locations as $plac) echo "<option>$plac</option>";
            echo "</select></div>";

            // 6. Crown Rump Length
            echo "<div class='form-group'>";
            echo "<label>6. Crown Rump Length (mm)</label>";
            echo "<input type='number' step='0.1' name='crl' class='form-control' placeholder='Enter CRL'>";
            echo "</div>";

            // 7. Estimated Gestational Age
            echo "<div class='form-group'>";
            echo "<label>7. Estimated Gestational Age</label>";
            echo "<input type='text' name='gestational_age' class='form-control' placeholder='e.g., 12w + 3d'>";
            echo "</div>";

            // 8. EDD
            echo "<div class='form-group'>";
            echo "<label>8. Ultrasound Due Date (EDD)</label>";
            echo "<input type='date' name='edd' class='form-control'>";
            echo "</div>";

            echo "<div class='text-center mt-2'>";
            
            echo "</div>";
            ?>
        </form>
    </div>
</div>

<script>
function toggleFHRField() {
    const show = document.getElementById("fetal_heart").value === "Yes";
    document.getElementById("fhrField").style.display = show ? "block" : "none";
}
</script>

</body>

</html>