<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Observation & Treatment Record</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-size: 1rem;
            /* Larger font */
            padding: 25px;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        }

        .card {
            border-radius: 0.75rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .table th,
        .table td {
            text-align: center;
            vertical-align: middle;
        }

        .form-control {
            font-size: 0.95rem;
            padding: 6px 8px;
        }

        .checkbox-group label {
            display: block;
            margin-bottom: 6px;
        }

        h6 {
            font-weight: bold;
        }

        .btn-sm {
            font-size: 0.9rem;
            padding: 5px 10px;
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="card">
            <div class="card-header bg-light">
                <h5 class="mb-0 text-center">Observation & Treatment Record</h5>
            </div>

            <?php
            // Fetch existing data from DB for this client
            $db = (new Database())->connect();

            $stmt = $db->prepare("SELECT * FROM postnatal_observations WHERE client_id = :cid ORDER BY datetime ASC");
            $stmt->execute([':cid' => $client_id]);
            $observations = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Prepare counselling & custom counselling defaults (from first row if exists)
            $counselled = [];
            $customCounselled = [];
            $visit_time = '';

            if (!empty($observations)) {
                $firstRow = $observations[0];

                $counselled = json_decode($firstRow['counselled'] ?? '[]', true) ?: [];
                $customCounselled = json_decode($firstRow['custom_counselled_1'] ?? '[]', true) ?: [];
                $visit_time = $firstRow['visit_time'] ?? '';
            }
            ?>

            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="client_id" value="<?= htmlspecialchars($client_id) ?>">

                    <table class="table table-bordered table-sm" id="obsTable">
                        <thead>
                            <tr>
                                <?php
                                $headers = [
                                    'Date & Time',
                                    'Pulse',
                                    'T°',
                                    'BP',
                                    'Vaginal bleeding',
                                    'Uterine height & tone',
                                    'Observation & Treatment',
                                    'Provider Name & Signature'
                                ];
                                foreach ($headers as $header) {
                                    echo "<th>$header</th>";
                                }
                                ?>
                            </tr>
                        </thead>
                        <tbody id="obsTableBody">
                            <?php
                            $fields = ['datetime', 'pulse', 'temp', 'bp', 'bleeding', 'uterine', 'observation', 'provider'];

                            if (count($observations) > 0) {
                                foreach ($observations as $idx => $row) {
                                    echo "<tr data-row-index='{$idx}'>";
                                    foreach ($fields as $field) {
                                        $value = htmlspecialchars($row[$field]);
                                        if ($field === 'datetime') {
                                            // Convert datetime to HTML5 datetime-local format: YYYY-MM-DDTHH:MM
                                            $dtVal = date('Y-m-d\TH:i', strtotime($value));
                                            echo "<td><input type='datetime-local' name='{$field}[]' data-field='{$field}' class='form-control' value='{$dtVal}'></td>";
                                        } else {
                                            echo "<td><input type='text' name='{$field}[]' data-field='{$field}' class='form-control' value='{$value}'></td>";
                                        }
                                    }
                                    echo "</tr>";
                                }
                            } else {
                                // Show one blank row if no data
                                echo "<tr data-row-index='0'>";
                                foreach ($fields as $field) {
                                    if ($field === 'datetime') {
                                        echo "<td><input type='datetime-local' name='{$field}[]' data-field='{$field}' class='form-control'></td>";
                                    } else {
                                        echo "<td><input type='text' name='{$field}[]' data-field='{$field}' class='form-control'></td>";
                                    }
                                }
                                echo "</tr>";
                            }
                            ?>
                        </tbody>
                    </table>

                    <div class="text-right mb-3">
                        <button type="button" id="addRow" class="btn btn-primary btn-sm mt-1">Add Row</button>
                    </div>

                    <div class="border-top pt-3">
                        <h6 class="mt-3">Counselled on:</h6>
                        <div class="row">
                            <?php
                            $counselling_points = [
                                'Postpartum care and hygiene',
                                'Nutrition',
                                'Rest, help with care in the home',
                                'Lochia and involution',
                                'Follow-up visits',
                                'Return to fertility, birth spacing and PPFP',
                                'Resumption of sexual activity, safer sex',
                                'Danger signs, emergency preparedness'
                            ];

                            foreach ($counselling_points as $point) {
                                $checked = in_array($point, $counselled) ? 'checked' : '';
                                echo "<div class='col-md-4 checkbox-group'>
                        <label>
                            <input type='checkbox' name='counselled[]' value='{$point}' $checked> $point
                        </label>
                      </div>";
                            }

                            // Two blank custom counselling text inputs, prefill if data exists
                            for ($i = 1; $i <= 2; $i++) {
                                $val = $customCounselled[$i - 1] ?? '';
                                $valEsc = htmlspecialchars($val);
                                echo "<div class='col-md-4 checkbox-group'>
                        <label>Other:</label>
                        <input type='text' name='custom_counselled_{$i}' class='form-control' placeholder='Enter custom advice' value='{$valEsc}'>
                      </div>";
                            }
                            ?>
                        </div>

                        <div class="mt-4">
                            <label><strong>First PNC within 24 hrs:</strong></label><br>
                            <label>Visit time (woman):</label>
                            <input type="date" name="visit_time" class="form-control d-inline-block w-auto"
                                placeholder="Enter time" value="<?= htmlspecialchars($visit_time) ?>">
                        </div>
                    </div>
                </form>
            </div>


        </div>
    </div>

    <script>
        document.getElementById('addRow').addEventListener('click', function () {
            const table = document.getElementById('obsTable').getElementsByTagName('tbody')[0];
            const newRow = table.rows[0].cloneNode(true);
            newRow.querySelectorAll('input').forEach(i => i.value = '');
            table.appendChild(newRow);
        });
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const client_id = <?= (int) $client_id ?>;

            function debounce(func, delay) {
                let timeout;
                return function () {
                    clearTimeout(timeout);
                    timeout = setTimeout(() => func.apply(this, arguments), delay);
                };
            }

            function saveAllObservations() {
                const tableBody = document.getElementById("obsTableBody");
                const rows = tableBody.querySelectorAll("tr");
                const data = new FormData();

                data.append("client_id", client_id);

                const fields = ["datetime", "pulse", "temp", "bp", "bleeding", "uterine", "observation", "provider"];

                rows.forEach(row => {
                    fields.forEach(field => {
                        const input = row.querySelector(`input[data-field='${field}']`);
                        data.append(`${field}[]`, input ? input.value : "");
                    });
                });

                // 1. Collect all selected counselling checkbox values
                const counselledChecked = Array.from(document.querySelectorAll("input[name='counselled[]']:checked"))
                    .map(cb => cb.value);

                // 2. Define which counselling points count as first PNC
                const firstPncChecklist = [
                    'Lochia and involution',
                    'Return to fertility, birth spacing and PPFP',
                    'Resumption of sexual activity, safer sex'
                ];

                // 3. Determine which of the selected items fall under first PNC
                const firstPncItems = counselledChecked.filter(item => firstPncChecklist.includes(item));

                // 4. Collect custom counselling input text values
                const customInputs = document.querySelectorAll("input[name^='custom_counselled_']");
                const customCounselled = Array.from(customInputs)
                    .map(input => input.value.trim())
                    .filter(value => value !== "");

                // 5. Visit time
                const visitTime = document.querySelector("input[name='visit_time']");
                const visitTimeValue = visitTime ? visitTime.value : "";

                // Append JSON-formatted values
                data.append("counselled", JSON.stringify(counselledChecked));
                data.append("first_pnc", JSON.stringify(firstPncItems));
                data.append("custom_counselled", JSON.stringify(customCounselled));
                data.append("visit_time", visitTimeValue);

                // DEBUG: Console log all data before sending
                console.log("Saving observation with data:");
                for (let [key, value] of data.entries()) {
                    console.log(`${key}:`, value);
                }

                // Submit to server
                fetch("../labour-guide/save_postnatal.php", {
                    method: "POST",
                    body: data
                })
                    .then(res => res.json())
                    .then(response => {
                        if (response.ok) {
                            console.log("✅ Saved successfully");
                            // Optional: alert("Observation saved");
                        } else {
                            console.error("❌ Save failed:", response.error);
                            alert("Save failed: " + response.error);
                        }
                    })
                    .catch(err => {
                        console.error("Fetch error:", err);
                        alert("Fetch error: " + err.message);
                    });
            }

            const debouncedSave = debounce(saveAllObservations, 1000);

            // Auto-save all table inputs
            document.querySelectorAll("#obsTableBody input").forEach(input => {
                input.addEventListener("input", debouncedSave);
            });

            // Auto-save on counselling checkbox or visit time change
            document.querySelectorAll("input[name='counselled[]'], input[name^='custom_counselled_'], input[name='visit_time']")
                .forEach(input => {
                    input.addEventListener("change", debouncedSave);
                });
        });
    </script>

</body>

</html>