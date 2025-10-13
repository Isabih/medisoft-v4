<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Baseline Laboratory Test</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: Arial, sans-serif;
            font-size: 0.75rem;
            padding: 20px;
        }

        .card {
            border-radius: 1rem;
            background-color: #f5f5f5;
            padding: 15px 20px;
            margin: auto;
            height: 600px;
            display: flex;
            flex-direction: column;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            background-color: #e0e0e0;
            border-radius: 0.5rem;
            padding: 6px 12px;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
            font-size: 0.85rem;
        }

        .scrollable-section {
            overflow-y: auto;
            flex-grow: 1;
            padding-right: 10px;
        }

        .section-title {
            font-weight: 600;
            color: #0056b3;
            margin-top: 15px;
            margin-bottom: 5px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 2px;
            font-size: 0.8rem;
        }

        .form-inline-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 5px;
        }

        .form-inline-group .form-group {
            flex: 1;
            min-width: 100px;
        }

        select.form-control,
        input.form-control {
            font-size: 0.7rem;
            padding: 2px 4px;
        }

        .btn-primary {
            font-size: 0.75rem;
            padding: 4px 10px;
        }
    </style>
</head>

<body>

    <div class="card">
        <?php
        echo "<div class='card-header'>Baseline Laboratory Test</div>";


        echo "<div class='scrollable-section'>";
        echo "<form method='POST'>";

        // 1. Rapid Tests
        $rapid_tests = ['RPR', 'HIV', 'Cytomegalovirus', 'Rubella', 'Hepatitis B', 'Hepatitis C', 'Toxoplasmosis'];
        $rapid_options = ['' => '-- Select --', 'Positive' => 'Positive', 'Negative' => 'Negative', 'Invalid' => 'Invalid', 'Not Done' => 'Not Done'];

        echo "<div class='section-title'>1. Rapid Tests</div>";
        echo "<div class='form-inline-group'>";
        foreach ($rapid_tests as $test) {
            $name = strtolower(str_replace(' ', '_', $test));
            echo "<div class='form-group'><label style='font-size:0.7rem;'>$test</label>";
            echo "<select name='$name' class='form-control form-control-sm' required>";
            foreach ($rapid_options as $val => $text) {
                echo "<option value='$val'>$text</option>";
            }
            echo "</select></div>";
        }
        echo "</div>";

        // 2. Urine protein
        echo "<div class='section-title'>2. Rapid Test for Urine Protein</div>";
        $urine_options = ['' => '-- Select --', 'Negative' => 'Negative', 'Trace' => 'Trace', 'Positive + (30 mg/dL)' => 'Positive + (30 mg/dL)', 'Positive + (100 mg/dL)' => 'Positive + (100 mg/dL)', 'Positive + (300 mg/dL)' => 'Positive + (300 mg/dL)', 'Positive + (≥ 2000 mg/dL)' => 'Positive + (≥ 2000 mg/dL)'];
        echo "<div class='form-group'><label>Result</label><select name='urine_protein' class='form-control form-control-sm' required>";
        foreach ($urine_options as $val => $text) {
            echo "<option value='$val'>$text</option>";
        }
        echo "</select></div>";

        // 3. Random Blood Glucose
        echo "<div class='section-title'>3. Random Blood Glucose (mg/dL)</div>";
        echo "<div class='form-group'><input type='number' step='0.1' name='random_glucose' class='form-control form-control-sm' placeholder='e.g., 95 mg/dL'></div>";

        // 4. Liver Function
        $liver = ['ASAT', 'ALAT'];
        echo "<div class='section-title'>4. Liver Function Test</div>";
        echo "<div class='form-inline-group'>";
        foreach ($liver as $l) {
            $name = strtolower($l);
            echo "<div class='form-group'><label>$l</label><input type='number' step='0.1' name='$name' class='form-control form-control-sm' placeholder='U/L'></div>";
        }
        echo "</div>";

        // 5. Renal Function
        $renal = ['Urea', 'Creatinine'];
        echo "<div class='section-title'>5. Renal Function Tests</div>";
        echo "<div class='form-inline-group'>";
        foreach ($renal as $r) {
            $name = strtolower($r);
            echo "<div class='form-group'><label>$r</label><input type='number' step='0.1' name='$name' class='form-control form-control-sm' placeholder='mg/dL'></div>";
        }
        echo "</div>";

        // 6. Minerals
        $minerals = ['Iron', 'Zinc', 'Magnesium', 'Copper', 'Iodine'];
        echo "<div class='section-title'>6. Minerals</div>";
        echo "<div class='form-inline-group'>";
        foreach ($minerals as $m) {
            $name = strtolower($m);
            echo "<div class='form-group'><label>$m</label><input type='number' step='0.1' name='$name' class='form-control form-control-sm' placeholder='Enter value'></div>";
        }
        echo "</div>";

        // 7. Vitamins
        $vitamins = ['Vitamin A', 'Vitamin D3', 'Vitamin E', 'Vitamin B1', 'Vitamin B3', 'Vitamin B6', 'Vitamin B9', 'Vitamin B12', 'Vitamin C'];
        echo "<div class='section-title'>7. Vitamins</div>";
        echo "<div class='form-inline-group'>";
        foreach ($vitamins as $v) {
            $name = strtolower(str_replace(' ', '_', $v));
            echo "<div class='form-group'><label>$v</label><input type='number' step='0.1' name='$name' class='form-control form-control-sm' placeholder='Enter value'></div>";
        }
        echo "</div>";

        // 8. Full Blood Count
        $fbc = [
            'Red Blood Cell Count',
            'White Blood Cell Count',
            'Hemoglobin',
            'Hematocrit',
            'Platelet Count',
            'Neutrophils',
            'Lymphocytes'
        ];

        echo "<div class='section-title'>8. Full Blood Count</div>";
        echo "<div class='form-inline-group'>";
        foreach ($fbc as $f) {
            $name = strtolower(str_replace(' ', '_', $f));
            echo "<div class='form-group'><label>$f</label><input type='number' step='0.1' name='$name' class='form-control form-control-sm' placeholder='Enter value'></div>";
        }
        echo "</div>";

        // 9. Thyroid
        $thyroid = ['Thyroid Stimulating Hormone (TSH)', 'Thyroxine (T4)', 'Triiodothyronine (T3)'];
        echo "<div class='section-title'>9. Thyroid Function Test</div>";
        echo "<div class='form-inline-group'>";
        foreach ($thyroid as $t) {
            $name = strtolower(str_replace([' ', '(', ')'], '_', $t));
            echo "<div class='form-group'><label>$t</label><input type='number' step='0.1' name='$name' class='form-control form-control-sm' placeholder='Enter value'></div>";
        }
        echo "</div>";

        // 10. Blood group
        $blood_groups = ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'];
        echo "<div class='section-title'>10. Blood Group</div>";
        echo "<div class='form-group'><select name='blood_group' class='form-control form-control-sm' required>";
        echo "<option value=''>-- Select Blood Group --</option>";
        foreach ($blood_groups as $bg) {
            echo "<option>$bg</option>";
        }
        echo "</select></div>";


        echo "</form></div>";
        ?>
    </div>

</body>

</html>