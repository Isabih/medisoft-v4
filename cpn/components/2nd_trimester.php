<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Handle form submission
$submitted = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($submitted) {
    echo "<div class='alert alert-success p-2 mb-2'>✅ Second & Third Trimester Report Saved!</div>";
}

// Dropdown options
$preg_locations = ['Intrauterine', 'Ectopic', 'Not visualized'];
$fetal_heart_options = ['Yes','No'];
$placenta_locations = ['Fundal','Anterior','Posterior','Low-lying','Placenta previa'];
$fetal_presentations = ['Cephalic','Breech','Transverse','Oblique'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Ultrasound Report - Second & Third Trimester</title>
<link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light p-4">

<div class="card mx-auto" style="height:450px;">
    <div class="card-header font-weight-bold">Ultrasound Report — Second & Third Trimester</div>
    <div class="card-body overflow-auto">

    <form method="POST">

    <?php
    // 9 & 10: Pregnancy location & Fetal heart
    echo "<div class='form-row mb-2'>";
        echo "<div class='form-group col-md-6'>
                <label>9. Pregnancy Location</label>
                <select name='preg_location' class='form-control' required>
                    <option value=''>-- Select --</option>";
                    foreach($preg_locations as $loc){ echo "<option>$loc</option>"; }
        echo "</select></div>";

        echo "<div class='form-group col-md-6'>
                <label>10. Fetal Heart Activity</label>
                <select name='fetal_heart' class='form-control' id='fetal_heart' onchange='toggleFHRField()' required>
                    <option value=''>-- Select --</option>";
                    foreach($fetal_heart_options as $opt){ echo "<option>$opt</option>"; }
        echo "</select></div>";
    echo "</div>";

    // 11: FHR conditional
    echo "<div class='form-row mb-2' id='fhrField' style='display:none;'>
            <div class='form-group col-12'>
                <label>11. If Yes, Specify FHR</label>
                <input type='text' name='fhr_value' class='form-control' placeholder='e.g., 140 bpm'>
            </div>
          </div>";

    // 12 & 13: Number of fetuses & Fetal weight
    echo "<div class='form-row mb-2'>";
        echo "<div class='form-group col-md-6'>
                <label>12. Number of Fetuses</label>
                <input type='number' name='fetuses' class='form-control' min='1' placeholder='Enter number'>
              </div>";
        echo "<div class='form-group col-md-6'>
                <label>13. Estimated Fetal Weight</label>
                <input type='text' name='fetal_weight' class='form-control' placeholder='e.g., 2800 g'>
              </div>";
    echo "</div>";

    // 14 & 15: Placental location & Amniotic fluid index
    echo "<div class='form-row mb-2'>";
        echo "<div class='form-group col-md-6'>
                <label>14. Placental Location</label>
                <select name='placenta_location' class='form-control' required>
                    <option value=''>-- Select --</option>";
                    foreach($placenta_locations as $plac){ echo "<option>$plac</option>"; }
        echo "</select></div>";
        echo "<div class='form-group col-md-6'>
                <label>15. Amniotic Fluid Index (cm)</label>
                <input type='number' step='0.1' name='afi' class='form-control' placeholder='e.g., 12.5'>
              </div>";
    echo "</div>";

    // 16 & 17: Fetal presentation & Gestational age
    echo "<div class='form-row mb-2'>";
        echo "<div class='form-group col-md-6'>
                <label>16. Fetal Presentation</label>
                <select name='presentation' class='form-control' required>
                    <option value=''>-- Select --</option>";
                    foreach($fetal_presentations as $pres){ echo "<option>$pres</option>"; }
        echo "</select></div>";
        echo "<div class='form-group col-md-6'>
                <label>17. Estimated Gestational Age</label>
                <input type='text' name='gestational_age' class='form-control' placeholder='e.g., 32w + 4d'>
              </div>";
    echo "</div>";

    // 18: EDD
    echo "<div class='form-row mb-2'>";
        echo "<div class='form-group col-12'>
                <label>18. Ultrasound Due Date (EDD)</label>
                <input type='date' name='edd' class='form-control'>
              </div>";
    echo "</div>";

    // Submit button
    echo "<button type='submit' class='btn btn-primary btn-sm mt-2'>Save Report</button>";
    ?>

    </form>
    </div>
</div>

<script>
function toggleFHRField() {
    document.getElementById("fhrField").style.display =
        document.getElementById("fetal_heart").value === "Yes" ? "block" : "none";
}
</script>

</body>
</html>
