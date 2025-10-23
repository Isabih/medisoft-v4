<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);


// Dropdown options
$preg_locations = ['Intrauterine', 'Ectopic', 'Not visualized'];
$fetal_heart_options = ['Yes', 'No'];
$entry['fetal_heart'] = 'Yes';
$placenta_locations = ['Fundal', 'Anterior', 'Posterior', 'Low-lying', 'Placenta previa'];

$client_id = $_GET['client_id'] ?? ''; 
$db = (new Database())->connect();

$entry = [];
if ($client_id) {
    $stmt = $db->prepare("SELECT * FROM cpns WHERE client_id = :cid LIMIT 1");
    $stmt->execute([':cid' => $client_id]);
    $entry = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

if (!empty($entry['fetal_heart'])) {
    $entry['fetal_heart'] = $entry['fetal_heart'] === 'Y' ? 'Yes' : 'No';
}

}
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
</head>

<body>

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
              
            // 1. Pregnancy Location
            echo "<div class='form-group'>";
            echo "<label>.Pregnancy Location</label>";
            echo "<select name='preg_location' class='form-control' required>";
            echo "<option value=''>-- Select --</option>";
            foreach ($preg_locations as $loc) echo "<option>$loc</option>";
            echo "</select></div>";

            // 2. Fetal Heart Activity
            echo "<div class='form-group'>";
            echo "<label>.Fetal Heart Activity</label>";
            echo "<select name='fetal_heart' id='fetal_heart' class='form-control' onchange='toggleFHRField()' required>";
            echo "<option value=''>-- Select --</option>";
            foreach ($fetal_heart_options as $opt) echo "<option>$opt</option>";
            echo "</select></div>";

            // 3. If Yes, specify FHR
            echo "<div class='form-group' id='fhrField' style='display:none;'>";
            echo "<label>.If Yes, Specify FHR</label>";
            echo "<input type='text' name='fhr_value' class='form-control' placeholder='e.g., 140 bpm'>";
            echo "</div>";
?>
                <div class="form-group">
                    <label>2. Fetal Heart Activity</label>
                    <select name="fetal_heart" class="form-control">
                        <option value="">-- Select --</option>
                        <?php
                        foreach ($fetal_heart_options as $opt) {
                            $selected = ($entry['fetal_heart'] ?? '') === $opt ? 'selected' : '';
                            echo "<option value='$opt' $selected>$opt</option>";
                        }
                        ?>
                    </select>
                </div>



             ?>
            </div>

             <div class="col-md-6">
            <?php
           
            // 6. Crown Rump Length
            echo "<div class='form-group'>";
            echo "<label>.Crown Rump Length (mm)</label>";
            echo "<input type='number' step='0.1' name='crl' class='form-control' placeholder='Enter CRL'>";
            echo "</div>";

            // 7. Estimated Gestational Age
            echo "<div class='form-group'>";
            echo "<label>.Estimated Gestational Age</label>";
            echo "<input type='text' name='gestational_age' class='form-control' placeholder='e.g., 12w + 3d'>";
            echo "</div>";


                          // 5. Placental Location
     echo "<div class='form-group' style='margin-bottom: 40px;'>";
echo "<label>Placental Location</label>";
echo "<select name='placenta_location' class='form-control' required>";
echo "<option value=''>-- Select --</option>";
foreach ($placenta_locations as $plac) echo "<option>$plac</option>";
echo "</select>";
echo "</div>";

  
          
            ?>

            </div></div>

            	 <div class="col-md-6">
             <?php
             
             ?></div></div>
             </div></div>

    <script>
        function toggleFHRField() {
            const show = document.getElementById("fetal_heart").value === "Yes";
            document.getElementById("fhrField").style.display = show ? "block" : "none";
        }

        document.addEventListener("DOMContentLoaded", () => {
            toggleFHRField(); // Initial toggle

            const form = document.getElementById("ultrasound-form");

            form.querySelectorAll("input, select").forEach(input => {
                input.addEventListener("change", () => {
                    const field = input.name;
                    const value = input.value;
                    const client_id = form.querySelector("[name='client_id']").value;

                    if (!field || !client_id) return;

                    const data = new FormData();
                    data.append('field', field);
                    data.append('value', value);
                    data.append('client_id', client_id); 
                    fetch('../cpn/components/save_cpns.php', {
                        method: 'POST',
                        body: data
                    })
                        .then(res => res.json())
                        .then(response => {
                            if (!response.ok) {
                                console.error('Save failed:', response.error);
                            } else {
                                console.log(`Saved ${field}: ${value}`);
                            }
                        })
                        .catch(err => console.error('Fetch error:', err));
                });
            });
        });
    </script>

</body>

</html>