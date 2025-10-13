<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

$client_id = $_GET['client_id'] ?? '';
$db = (new Database())->connect();
$entry = [];

if ($client_id) {
    $stmt = $db->prepare("SELECT * FROM cpns WHERE client_id = :cid LIMIT 1");
    $stmt->execute([':cid' => $client_id]);
    $entry = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}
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
        echo "<form method='POST' id='baselineLabForm'>";
        echo "<input type='hidden' name='client_id' value='" . htmlspecialchars($client_id) . "'>";

        $rapid_tests = ['RPR', 'HIV', 'Cytomegalovirus', 'Rubella', 'Hepatitis B', 'Hepatitis C', 'Toxoplasmosis'];
        $rapid_options = ['' => '-- Select --', 'Positive' => 'Positive', 'Negative' => 'Negative', 'Invalid' => 'Invalid', 'Not Done' => 'Not Done'];

        echo "<div class='section-title'>1. Rapid Tests</div>";
        echo "<div class='form-inline-group'>";
        foreach ($rapid_tests as $test) {
            $name = strtolower(str_replace(' ', '_', $test));
            $saved_value = $entry[$name] ?? '';
            echo "<div class='form-group'>";
            echo "<label style='font-size:0.7rem;'>$test</label>";
            echo "<select name='$name' class='form-control form-control-sm'>";
            foreach ($rapid_options as $val => $text) {
                $selected = ($saved_value === $val) ? ' selected' : '';
                echo "<option value='" . htmlspecialchars($val) . "'$selected>$text</option>";
            }
            echo "</select></div>";
        }
        echo "</div>";

        echo "<div class='section-title'>2. Rapid Test for Urine Protein</div>";
        $urine_options = [
            '' => '-- Select --',
            'Negative' => 'Negative',
            'Trace' => 'Trace',
            'Positive + (30 mg/dL)' => 'Positive + (30 mg/dL)',
            'Positive + (100 mg/dL)' => 'Positive + (100 mg/dL)',
            'Positive + (300 mg/dL)' => 'Positive + (300 mg/dL)',
            'Positive + (≥ 2000 mg/dL)' => 'Positive + (≥ 2000 mg/dL)'
        ];
        $saved_value = $entry['urine_protein'] ?? '';
        echo "<div class='form-group'>";
        echo "<label>Result</label>";
        echo "<select name='urine_protein' class='form-control form-control-sm'>";
        foreach ($urine_options as $val => $text) {
            $selected = ($saved_value === $val) ? ' selected' : '';
            echo "<option value='" . htmlspecialchars($val) . "'$selected>$text</option>";
        }
        echo "</select></div>";

        $value = $entry['random_glucose'] ?? '';
        echo "<div class='section-title'>3. Random Blood Glucose (mg/dL)</div>";
        echo "<div class='form-group'>";
        echo "<input type='number' step='0.1' name='random_glucose' class='form-control form-control-sm' placeholder='e.g., 95 mg/dL' value='" . htmlspecialchars($value) . "'>";
        echo "</div>";

        $liver = ['ASAT', 'ALAT'];
        echo "<div class='section-title'>4. Liver Function Test</div>";
        echo "<div class='form-inline-group'>";
        foreach ($liver as $l) {
            $name = strtolower($l);
            $value = $entry[$name] ?? '';
            echo "<div class='form-group'>";
            echo "<label>$l</label>";
            echo "<input type='number' step='0.1' name='$name' class='form-control form-control-sm' placeholder='U/L' value='" . htmlspecialchars($value) . "'>";
            echo "</div>";
        }
        echo "</div>";

        $renal = ['Urea', 'Creatinine'];
        echo "<div class='section-title'>5. Renal Function Tests</div>";
        echo "<div class='form-inline-group'>";
        foreach ($renal as $r) {
            $name = strtolower($r);
            $value = $entry[$name] ?? '';
            echo "<div class='form-group'>";
            echo "<label>$r</label>";
            echo "<input type='number' step='0.1' name='$name' class='form-control form-control-sm' placeholder='mg/dL' value='" . htmlspecialchars($value) . "'>";
            echo "</div>";
        }
        echo "</div>";

        $minerals = ['Iron', 'Zinc', 'Magnesium', 'Copper', 'Iodine'];
        echo "<div class='section-title'>6. Minerals</div>";
        echo "<div class='form-inline-group'>";
        foreach ($minerals as $m) {
            $name = strtolower($m);
            $value = $entry[$name] ?? '';
            echo "<div class='form-group'>";
            echo "<label>$m</label>";
            echo "<input type='number' step='0.1' name='$name' class='form-control form-control-sm' placeholder='Enter value' value='" . htmlspecialchars($value) . "'>";
            echo "</div>";
        }
        echo "</div>";

        $vitamins = ['Vitamin A', 'Vitamin D3', 'Vitamin E', 'Vitamin B1', 'Vitamin B3', 'Vitamin B6', 'Vitamin B9', 'Vitamin B12', 'Vitamin C'];
        echo "<div class='section-title'>7. Vitamins</div>";
        echo "<div class='form-inline-group'>";
        foreach ($vitamins as $v) {
            $name = strtolower(str_replace(' ', '_', $v));
            $value = $entry[$name] ?? '';
            echo "<div class='form-group'>";
            echo "<label>$v</label>";
            echo "<input type='number' step='0.1' name='$name' class='form-control form-control-sm' placeholder='Enter value' value='" . htmlspecialchars($value) . "'>";
            echo "</div>";
        }
        echo "</div>";

        $fbc = ['Red Blood Cell Count', 'White Blood Cell Count', 'Hemoglobin', 'Hematocrit', 'Platelet Count', 'Neutrophils', 'Lymphocytes'];
        echo "<div class='section-title'>8. Full Blood Count</div>";
        echo "<div class='form-inline-group'>";
        foreach ($fbc as $f) {
            $name = strtolower(str_replace(' ', '_', $f));
            $value = $entry[$name] ?? '';
            echo "<div class='form-group'>";
            echo "<label>$f</label>";
            echo "<input type='number' step='0.1' name='$name' class='form-control form-control-sm' placeholder='Enter value' value='" . htmlspecialchars($value) . "'>";
            echo "</div>";
        }
        echo "</div>";

        $thyroid = ['Thyroid Stimulating Hormone (TSH)', 'Thyroxine (T4)', 'Triiodothyronine (T3)'];
        echo "<div class='section-title'>9. Thyroid Function Test</div>";
        echo "<div class='form-inline-group'>";
        foreach ($thyroid as $t) {
            $name = strtolower(preg_replace('/[ ()]+/', '_', $t));
            $name = rtrim($name, '_');
            $value = $entry[$name] ?? '';
            echo "<div class='form-group'>";
            echo "<label>$t</label>";
            echo "<input type='number' step='0.1' name='$name' class='form-control form-control-sm' placeholder='Enter value' value='" . htmlspecialchars($value) . "'>";
            echo "</div>";
        }
        echo "</div>";

        $blood_groups = ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'];
        $saved_value = $entry['blood_group'] ?? '';
        echo "<div class='section-title'>10. Blood Group</div>";
        echo "<div class='form-group'>";
        echo "<label>Blood Group</label>";
        echo "<select name='blood_group' class='form-control form-control-sm'>";
        echo "<option value=''>-- Select Blood Group --</option>";
        foreach ($blood_groups as $bg) {
            $selected = ($saved_value === $bg) ? ' selected' : '';
            echo "<option value='$bg'$selected>$bg</option>";
        }
        echo "</select></div>";

        echo "</form>";
        echo "</div>"; 
        ?>
    </div>
</body>


</html>
<script>
    document.addEventListener("DOMContentLoaded", () => {
        const form = document.getElementById("baselineLabForm");
        const clientIdInput = form.querySelector("[name='client_id']");
        if (!clientIdInput) {
            console.error("client_id input not found");
            return;
        }
        const clientId = clientIdInput.value;

        // Optional: show save status next to each field
        const showStatus = (field, status) => {
            const existing = document.querySelector(`.save-status[data-field='${field}']`);
            if (existing) {
                existing.textContent = status;
            }
        };

        form.querySelectorAll("input, select").forEach(input => {
            input.addEventListener("change", () => {
                const field = input.name;
                if (!field || !clientId) return;

                const value = input.type === 'radio'
                    ? form.querySelector(`input[name='${field}']:checked`)?.value || ''
                    : input.value;

                showStatus(field, "⏳"); // optional loading indicator

                const formData = new FormData();
                formData.append("client_id", clientId);
                formData.append("field", field);
                formData.append("value", value);

                fetch("../cpn/components/save_cpns.php", {
                    method: "POST",
                    body: formData
                })
                    .then(res => res.json())
                    .then(response => {
                        if (response.ok) {
                            showStatus(field, "✔️");
                            console.log(`Saved ${field}: ${value}`);
                        } else {
                            showStatus(field, "❌");
                            console.error(`Failed to save ${field}: ${response.error}`);
                        }
                    })
                    .catch(error => {
                        showStatus(field, "❌");
                        console.error("Fetch error:", error);
                    });
            });
        });
    });
</script>