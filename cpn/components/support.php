<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Referral and Next Steps</title>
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
            height: 500px;
            display: flex;
            flex-direction: column;
        }

        .card-header {
            background-color: #e0e0e0;
            border-radius: 0.5rem;
            padding: 8px 15px;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }

        .scrollable-section {
            overflow-y: auto;
            flex-grow: 1;
            padding-right: 10px;
        }

        label {
            font-weight: 500;
            color: #333;
        }

        .form-group {
            margin-bottom: 10px;
        }

        .checkbox-group label {
            display: block;
            margin-left: 10px;
            font-weight: normal;
        }

        .btn-primary {
            font-size: 0.85rem;
            padding: 5px 12px;
        }
    </style>
</head>

<body>

    <div class="card">
        <div class="card-header">Referral and Next Steps</div>

        <?php
        echo "<div class='scrollable-section'>";
        echo "<form method='POST' id='referralForm'>";
        echo "<input type='hidden' name='client_id' value='" . htmlspecialchars($client_id) . "'>";

        // $yes_no = ['' => '-- Select --', 'Yes' => 'Yes', 'No' => 'No'];
        $yes_no = ['' => '-- Select --', 'Y' => 'Yes', 'N' => 'No'];

        $questions = [
            '1. Was the patient referred?' => ['type' => 'select', 'name' => 'was_referred', 'options' => $yes_no],
            '2. When was the referral decision made?' => ['type' => 'datetime', 'name' => 'referral_decision_time'],
            '3. When did the ambulance arrive?' => ['type' => 'datetime', 'name' => 'ambulance_arrival_time'],
            '4. When did the patient arrive at the referral destination?' => ['type' => 'datetime', 'name' => 'patient_arrival_time'],
            '5. Were there qualified personnel on the ambulance to provide assistance?' => ['type' => 'select', 'name' => 'qualified_personnel', 'options' => $yes_no],
            '6. Upon arrival, was there a qualified health provider ready to support?' => ['type' => 'select', 'name' => 'qualified_provider', 'options' => $yes_no]
        ];

        foreach ($questions as $label => $field) {
            $field_name = $field['name'];
            $saved_value = $entry[$field_name] ?? '';

            echo "<div class='form-group'>";
            echo "<label>{$label}</label>";

            if ($field['type'] === 'radio') {
                echo "<div>";
                echo "<label><input type='radio' name='{$field_name}' value='Y' " . ($saved_value === 'Y' ? 'checked' : '') . "> Yes</label> ";
                echo "<label><input type='radio' name='{$field_name}' value='N' " . ($saved_value === 'N' ? 'checked' : '') . "> No</label>";
                echo "</div>";
            } elseif ($field['type'] === 'select') {
                echo "<select name='{$field_name}' class='form-control'>";
                foreach ($field['options'] as $val => $text) {
                    $selected = ($saved_value === $val) ? ' selected' : '';
                    echo "<option value='" . htmlspecialchars($val) . "'$selected>$text</option>";
                }
                echo "</select>";
            } elseif ($field['type'] === 'datetime') {
                $formatted = '';
                if (!empty($saved_value)) {
                    $dt = date_create($saved_value);
                    if ($dt) {
                        $formatted = $dt->format('Y-m-d\TH:i');
                    }
                }
                echo "<input type='datetime-local' name='{$field_name}' class='form-control' value='" . htmlspecialchars($formatted) . "'>";
            }

            echo "</div>";
        }


        $danger_signs = [
            "Severe vaginal bleeding",
            "Convulsions",
            "Severe headaches with blurred vision",
            "Severe abdominal pain",
            "Reduced fetal movement",
            "Swelling of the hands and face"
        ];

        $selected_signs = [];
        if (!empty($entry['danger_signs'])) {
            $decoded = json_decode($entry['danger_signs'], true);
            if (is_array($decoded)) {
                $selected_signs = $decoded;
            }
        }

        echo "<div class='form-group'>";
        echo "<label>7. If danger signs are present, please select all that apply:</label>";
        echo "<div class='checkbox-group'>";
        foreach ($danger_signs as $sign) {
            $checked = in_array($sign, $selected_signs) ? 'checked' : '';
            echo "<label><input type='checkbox' name='danger_signs[]' value='" . htmlspecialchars($sign) . "' $checked> $sign</label>";
        }
        echo "</div></div>";

        echo "</form>";
        echo "</div>";
        ?>
    </div>


</body>

</html>
<script>
    document.addEventListener("DOMContentLoaded", () => {
        const form = document.getElementById("referralForm");
        if (!form) return;

        const clientId = form.querySelector("[name='client_id']").value;

        const saveField = (field, value) => {
            const data = new FormData();
            data.append("client_id", clientId);
            data.append("field", field);
            data.append("value", value);

            fetch("../cpn/components/save_cpns.php", {
                method: "POST",
                body: data
            })
                .then(res => res.json())
                .then(response => {
                    if (!response.ok) {
                        console.error("Failed to save", field, response.error);
                    } else {
                        console.log(`Saved ${field}: ${value}`);
                    }
                })
                .catch(err => console.error("Fetch error:", err));
        };

        // Handle inputs and selects
        form.querySelectorAll("input, select").forEach(input => {
            input.addEventListener("change", () => {
                const field = input.name;
                let value;

                if (input.type === "checkbox" && input.name === "danger_signs[]") {
                    const selected = Array.from(form.querySelectorAll("input[name='danger_signs[]']:checked"))
                        .map(cb => cb.value);
                    saveField("danger_signs", JSON.stringify(selected));
                } else if (input.type === "radio") {
                    value = form.querySelector(`input[name='${field}']:checked`)?.value;
                    saveField(field, value);
                } else {
                    value = input.value;
                    saveField(field, value);
                }
            });
        });
    });
</script>