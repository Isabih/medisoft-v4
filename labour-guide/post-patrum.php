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

            function saveNewbornData() {
                const tableBody = document.querySelector("#newbornTable tbody");
                const rows = tableBody.querySelectorAll("tr");
                const data = new FormData();

                data.append("client_id", client_id);

                const fields = ["datetime", "hr", "temp", "respiration", "umbilicus", "breastfeeding", "observation", "provider"];

                rows.forEach(row => {
                    fields.forEach(field => {
                        const input = row.querySelector(`input[name='${field}[]']`);
                        if (input) data.append(`${field}[]`, input.value);
                    });
                });

                // Collect counselled checkboxes
                const counselled = Array.from(document.querySelectorAll("input[name='counselled[]']:checked"))
                    .map(cb => cb.value);

                // Collect custom counselling text inputs (not checkboxes!)
                const customInputs = Array.from(document.querySelectorAll("input[name^='custom_']"));
                const custom_counselled = customInputs.map(i => i.value.trim()).filter(v => v !== "");

                // Visit time + first PNC
                const visit_time = document.querySelector("input[name='visit_time_baby']")?.value || "";
                const first_pnc_checkbox = document.querySelector("input[name='first_pnc_baby']");
                // const first_pnc_baby = first_pnc_checkbox && first_pnc_checkbox.checked ? ["checked"] : [];
                const first_pnc_baby = Array.from(document.querySelectorAll("input[name='first_pnc_baby[]']:checked"))
                    .map(cb => cb.value);
                data.append("first_pnc_baby", JSON.stringify(first_pnc_baby));


                // Append JSON-encoded
                data.append("counselled", JSON.stringify(counselled));
                data.append("custom_counselled", JSON.stringify(custom_counselled));
                data.append("visit_time_baby", visit_time);
                data.append("first_pnc_baby", JSON.stringify(first_pnc_baby));

                // Send to backend
                fetch("../labour-guide/save_newborn.php", {
                    method: "POST",
                    body: data
                })
                    .then(res => res.json())
                    .then(response => {
                        if (response.ok) {
                            console.log("✅ Newborn data saved successfully");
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

            const debouncedSave = debounce(saveNewbornData, 1000);

            // Attach to newborn input fields
            document.querySelectorAll("#newbornTable input").forEach(input => {
                input.addEventListener("input", debouncedSave);
            });

            // Attach to counselling and checkbox inputs
            document.querySelectorAll("input[name='counselled[]'], input[name^='custom_'], input[name='visit_time_baby'], input[name='first_pnc_baby']")
                .forEach(input => {
                    input.addEventListener("change", debouncedSave);
                });
        });
    </script>


</body>

</html>