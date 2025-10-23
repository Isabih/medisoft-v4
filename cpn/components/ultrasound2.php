<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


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
<title>Ultrasound Report - Second </title>
<link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
</head>
<style>
    body {
        background-color: #f4f4f4;
        font-family: Arial, sans-serif;
        font-size: 1rem;
        color: #333;
        padding: 20px;
        height: 500px;
    }
    .card {
       
        background-color: #ffffff;
        display: flex;
        flex-direction: column;
        height: 500px;
    }
    .card-header {
        background-color: #e0e0e0;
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
        font-size: 1.8rem;
    }
</style>
<body class="bg-light p-4">

<div class="container-fluid py-4">
	<!-- Hidden current entry id (set after first insert) -->
	<input type="hidden" id="entry_id" value="">

	<div>
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>ULTRASOUND REPORT</span>
		</div>
		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">

   

    <?php
    // 9 & 10: Pregnancy location & Fetal heart
    echo "<div class='form-row mb-2'>";
         echo "<div class='form-group col-md-6'>
                <label> Estimated Fetal Weight</label>
                <input type='text' name='fetal_weight' class='form-control' placeholder='e.g., 2800 g'>
              </div>";
 echo "<div class='form-group col-md-6'>
                <label> Fetal Presentation</label>
                <select name='presentation' class='form-control' required>
                    <option value=''>-- Select --</option>";
                    foreach($fetal_presentations as $pres){ echo "<option>$pres</option>"; }
        echo "</select></div>";

    echo "</div>";

    // 11: FHR conditional
    echo "<div class='form-row mb-2' id='fhrField' style='display:none;'>
            <div class='form-group col-12'>
                <label> If Yes, Specify FHR</label>
                <input type='text' name='fhr_value' class='form-control' placeholder='e.g., 140 bpm'>
            </div>
          </div>";

    // 18: EDD
    echo "<div class='form-row mb-2'>";
        echo "<div class='form-group col-12'>
                <label> Ultrasound Due Date (EDD)</label>
                <input type='date' name='edd' class='form-control'>
              </div>";
    echo "</div>";
    ?>
    </div>

<div class="col-md-6">
            <label for="ddr">Visit Type</label>
          
    <select select class="form-control mb-2" id="visit_type" name="visit_type" required>
        <option value="1">Routine ANC Checkup (Standard)</option>
        <option value="2">Visit due to Health Concern (Non-standard)</option>
        <option value="3">Continuing Care Visit (Non-Standard)</option>
    </select>
            
              <label class="form-label">If Visit type is Continuing Care(3)</label>
            <input type="text" class="form-control">
              <p>Specify Health Concern Details</p>
            </div>
            <div class="col-md-6">
            <label for="ddr">number of visits during pregnancy</label>
          
    <select select class="form-control mb-2" id="visit_number" name="visit_number" required>
        <option value="1">First</option>
        <option value="2">Second</option>
        <option value="3">Third</option>
        <option value="4">Fourth</option>
         <option value="5">Fifth</option>
          <option value="6">sixth</option>
          <option value="7">seventh</option>
           <option value="8">Eighth</option>
    </select>
</div> <div class="col-md-6">
               <label class="form-label">Followup Date</label>
            <input type="date" class="form-control">
            </div>
    </div>
</div>
</div>
</div>
<div>
    
</div>

<div class="card-body">
			<div class="row g-3">
				 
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
