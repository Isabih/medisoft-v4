<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Handle form submission
$submitted = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($submitted) {
    echo "<div class='alert alert-success p-2 mb-2'>✅ Report Saved Successfully!</div>";
}

// Arrays for dropdowns
$preg_locations = ['Intrauterine', 'Ectopic', 'Not visualized'];
$fetal_heart_options = ['Yes', 'No'];
$placenta_locations = ['Fundal', 'Anterior', 'Posterior', 'Low-lying', 'Placenta previa'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Ultrasound Report - First Trimester</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: Arial, sans-serif;
            font-size: 0.85rem;
            padding: 20px;
        }

        .card {
            border-radius: 1rem;
            background-color: #f5f5f5;
            padding: 15px 20px;
            margin: auto;
            height: 400px;
            display: flex;
            flex-direction: column;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            background-color: #e0e0e0;
            border-radius: 0.5rem;
            padding: 8px 15px;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }

        .scroll-area {
            overflow-y: auto;
            flex-grow: 1;
            padding-right: 5px;
        }

        .form-row {
            display: flex;
            gap: 10px;
        }

        .form-group {
            flex: 1;
            margin-bottom: 10px;
        }

        label {
            font-weight: 500;
            color: #333;
        }

        select,
        input {
            font-size: 0.85rem;
        }

        .btn-primary {
            font-size: 0.85rem;
            padding: 5px 12px;
        }
    </style>
</head>

<body>

    <div class="card">
        <div class="card-header">Ultrasound Report — First Trimester</div>

        <div class="scroll-area">
            <form method="POST">
                <?php
                // 1 & 2 in one row
                echo "<div class='form-row'>";
                echo "<div class='form-group'><label>1. Pregnancy Location</label><select name='preg_location' class='form-control' required>";
                echo "<option value=''>-- Select --</option>";
                foreach ($preg_locations as $loc) {
                    echo "<option>$loc</option>";
                }
                echo "</select></div>";

                echo "<div class='form-group'><label>2. Fetal Heart Activity</label><select name='fetal_heart' class='form-control' id='fetal_heart' onchange='toggleFHRField()' required>";
                echo "<option value=''>-- Select --</option>";
                foreach ($fetal_heart_options as $opt) {
                    echo "<option>$opt</option>";
                }
                echo "</select></div></div>";

                // 3. Conditional FHR
                echo "<div class='form-row' id='fhrField' style='display:none;'><div class='form-group'><label>3. If Yes, Specify FHR</label><input type='text' name='fhr_value' class='form-control' placeholder='e.g., 140 bpm'></div></div>";

                // 4 & 5 in one row
                echo "<div class='form-row'>";
                echo "<div class='form-group'><label>4. Number of Fetuses</label><input type='number' name='fetuses' min='1' class='form-control' placeholder='Enter number'></div>";
                echo "<div class='form-group'><label>5. Placental Location</label><select name='placenta_location' class='form-control' required>";
                echo "<option value=''>-- Select --</option>";
                foreach ($placenta_locations as $plac) {
                    echo "<option>$plac</option>";
                }
                echo "</select></div></div>";

                // 6 & 7 in one row
                $other_inputs = [
                    ['label' => '6. Crown Rump Length (mm)', 'name' => 'crl', 'type' => 'number', 'step' => '0.1', 'placeholder' => 'Enter CRL'],
                    ['label' => '7. Estimated Gestational Age', 'name' => 'gestational_age', 'type' => 'text', 'placeholder' => 'e.g., 12w + 3d']
                ];
                echo "<div class='form-row'>";
                foreach ($other_inputs as $inp) {
                    $step = isset($inp['step']) ? "step='{$inp['step']}'" : "";
                    echo "<div class='form-group'><label>{$inp['label']}</label><input type='{$inp['type']}' name='{$inp['name']}' $step class='form-control' placeholder='{$inp['placeholder']}'></div>";
                }
                echo "</div>";

                // 8. EDD
                echo "<div class='form-row'><div class='form-group'><label>8. Ultrasound Due Date (EDD)</label><input type='date' name='edd' class='form-control'></div></div>";

                echo "<button type='submit' class='btn btn-primary btn-sm mt-2'>Save Report</button>";
                echo "</form></div>"; // end scroll-area
                ?>
        </div>

        <script>
            function toggleFHRField() {
                document.getElementById("fhrField").style.display = document.getElementById("fetal_heart").value === "Yes" ? "flex" : "none";
            }
        </script>

</body>

</html>