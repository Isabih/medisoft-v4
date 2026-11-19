<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Post-Natal Follow-Up for Newborn</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f8f9fa;
            font-size: 1rem;
            /* medium readable font */
            padding: 30px;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        }

        .card {
            border-radius: 0.75rem;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        .table th,
        .table td {
            text-align: center;
            vertical-align: middle;
            font-size: 1rem;
        }

        .form-control {
            font-size: 1rem;
            text-align: center;
            padding: 6px;
        }

        .checkbox-group label {
            display: block;
            margin-bottom: 6px;
            font-size: 1rem;
        }


        .add-row-btn {
            background-color: #007bff;
            color: white;
            border: none;
            font-size: 0.8rem;
            padding: 8px 16px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .add-row-btn:hover {
            background-color: #0056b3;
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="card">
            <div class="card-header bg-light text-center">
                <h5 class="mb-0 font-weight-bold">POST-NATAL FOLLOW-UP FOR NEWBORN</h5>
            </div>
            <?php
            // Include DB connection if not already
            $db = (new Database())->connect();
            $client_id = $_GET['client_id'] ?? null;

            $observations = [];
            $counselled = [];
            $custom_counselled = [];
            $first_pnc_baby = [];
            $visit_time_baby = '';

            if ($client_id) {
                $stmt = $db->prepare("SELECT * FROM newborn_observations WHERE client_id = :cid ORDER BY datetime ASC");
                $stmt->execute([':cid' => $client_id]);
                $observations = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (count($observations) > 0) {
                    $firstRow = $observations[0];
                    $counselled = json_decode($firstRow['counselled'] ?? '[]', true) ?: [];
                    $custom_counselled = json_decode($firstRow['custom_counselled'] ?? '[]', true) ?: [];
                    $first_pnc_baby = json_decode($firstRow['first_pnc_baby'] ?? '[]', true) ?: [];
                    $visit_time_baby = $firstRow['visit_time_baby'] ?? '';
                }
            }
            ?>

            <div class="card-body">
                <form method="POST" id="newbornForm">
                    <input type="hidden" name="client_id" value="<?php echo htmlspecialchars($client_id); ?>">
                    <table class="table table-bordered table-sm" id="newbornTable">
                        <thead class="thead-light">
                            <tr>
                                <?php
                                $headers = [
                                    'Date & Time',
                                    'HR',
                                    'T°',
                                    'Respiration',
                                    'Umbilicus',
                                    'Breastfeeding',
                                    'Observation & Treatment',
                                    'Provider Name & Signature'
                                ];
                                foreach ($headers as $header)
                                    echo "<th>$header</th>";
                                ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $fields = ['datetime', 'hr', 'temp', 'respiration', 'umbilicus', 'breastfeeding', 'observation', 'provider'];

                            if (!empty($observations)) {
                                foreach ($observations as $row) {
                                    echo "<tr>";
                                    foreach ($fields as $field) {
                                        $value = htmlspecialchars($row[$field]);
                                        if ($field === 'datetime') {
                                            $value = date('Y-m-d\TH:i', strtotime($value));
                                            echo "<td><input type='datetime-local' name='{$field}[]' class='form-control' value='{$value}'></td>";
                                        } else {
                                            echo "<td><input type='text' name='{$field}[]' class='form-control' value='{$value}'></td>";
                                        }
                                    }
                                    echo "</tr>";
                                }
                            } else {
                                // One blank row if no data
                                echo "<tr>";
                                foreach ($fields as $field) {
                                    $type = ($field === 'datetime') ? 'datetime-local' : 'text';
                                    echo "<td><input type='{$type}' name='{$field}[]' class='form-control'></td>";
                                }
                                echo "</tr>";
                            }
                            ?>
                        </tbody>
                    </table>

                    <!-- Add Row Button -->
                    <div class="text-right mb-3">
                        <button type="button" class="btn btn-primary btn-sm" id="addNewbornRow">Add Row</button>
                    </div>

                    <div class="border-top pt-3">
                        <h6 class="mt-3 font-weight-bold">Counselled on:</h6>
                        <div class="row">
                            <?php
                            $counselling_points = [
                                'Exclusive, responsive breastfeeding',
                                'Prevention of hypo- and hyperthermia',
                                'Danger signs, emergency preparedness',
                                'Hand washing, general hygiene',
                                'Supine sleeping',
                                'Follow-up visits',
                                'Cord care',
                                'Whole body massage',
                                'Rest, help with care in the home'
                            ];

                            foreach ($counselling_points as $point) {
                                $checked = in_array($point, $counselled) ? 'checked' : '';
                                echo "
                    <div class='col-md-4 checkbox-group'>
                        <label><input type='checkbox' name='counselled[]' value='" . htmlspecialchars($point) . "' $checked> $point</label>
                    </div>";
                            }

                            // Custom counselling text inputs
                            for ($i = 1; $i <= 2; $i++) {
                                $val = htmlspecialchars($custom_counselled[$i - 1] ?? '');
                                echo "
                    <div class='col-md-4 checkbox-group'>
                        <label>Other:</label>
                        <input type='text' name='custom_counselled_$i' class='form-control' placeholder='Enter custom advice' value='$val'>
                    </div>";
                            }
                            ?>
                        </div>

                        <?php
                        $first_pnc_checklist = [
                            'Exclusive, responsive breastfeeding',
                            'Prevention of hypo- and hyperthermia',
                            'Danger signs, emergency preparedness'
                        ];
                        ?>
                        <div class="mt-4">
                            <label><strong>First PNC within 24 hrs (select applicable):</strong></label><br>
                            <?php foreach ($first_pnc_checklist as $point):
                                $checked = in_array($point, $first_pnc_baby) ? 'checked' : '';
                                ?>
                                <label class="mr-3">
                                    <input type="checkbox" name="first_pnc_baby[]" value="<?= htmlspecialchars($point) ?>"
                                        <?= $checked ?>>
                                    <?= htmlspecialchars($point) ?>
                                </label>
                            <?php endforeach; ?>
                            <br>
                            <label>Visit time (baby):</label>
                            <input type="date" name="visit_time_baby" class="form-control d-inline-block w-auto"
                                placeholder="Enter time" value="<?= htmlspecialchars($visit_time_baby) ?>">
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript to handle only this Add Row button -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const addRowButton = document.getElementById('addNewbornRow');
            const tableBody = document.querySelector('#newbornTable tbody');

            addRowButton.addEventListener('click', function () {
                const firstRow = tableBody.rows[0];
                const newRow = firstRow.cloneNode(true);

                // Clear inputs in the cloned row
                newRow.querySelectorAll('input').forEach(input => input.value = '');

                tableBody.appendChild(newRow);
            });
        });
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const form = document.getElementById("newbornForm");

            // Debounce function
            function debounce(func, delay) {
                let timeout;
                return function () {
                    clearTimeout(timeout);
                    timeout = setTimeout(() => func.apply(this, arguments), delay);
                };
            }

            function saveNewbornData() {
                const data = new FormData();

                // Ensure client_id is included
                const clientIdInput = document.querySelector("input[name='client_id']");
                const datetimeInput = document.querySelector("input[name='datetime[]']");

                if (!clientIdInput?.value || !datetimeInput?.value) {
                    console.warn("Skipping save: Missing client_id or datetime");
                    return;
                }

                data.append("client_id", clientIdInput.value);

                // Collect all rows
                const tableRows = document.querySelectorAll("#newbornTable tbody tr");
                const fields = ['datetime', 'hr', 'temp', 'respiration', 'umbilicus', 'breastfeeding', 'observation', 'provider'];

                tableRows.forEach(row => {
                    fields.forEach(field => {
                        const input = row.querySelector(`input[name='${field}[]']`);
                        data.append(`${field}[]`, input ? input.value : '');
                    });
                });

                // Counselled checkboxes
                const counselledChecked = Array.from(document.querySelectorAll("input[name='counselled[]']:checked"))
                    .map(cb => cb.value);
                data.append("counselled", JSON.stringify(counselledChecked));

                // Custom counselling text inputs
                const custom = [];
                for (let i = 1; i <= 2; i++) {
                    const val = document.querySelector(`input[name='custom_counselled_${i}']`)?.value.trim();
                    if (val) custom.push(val);
                }
                data.append("custom_counselled", JSON.stringify(custom));

                // First PNC checklist
                const firstPnc = Array.from(document.querySelectorAll("input[name='first_pnc_baby[]']:checked"))
                    .map(cb => cb.value);
                data.append("first_pnc_baby", JSON.stringify(firstPnc));

                // Visit time (baby)
                const visitTime = document.querySelector("input[name='visit_time_baby']")?.value || '';
                data.append("visit_time_baby", visitTime);

                // Debug: log everything being sent
                console.log("Submitting newborn data:");
                for (let [key, value] of data.entries()) {
                    console.log(key, value);
                }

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
                        }
                    })
                    .catch(err => {
                        console.error("Fetch error:", err);
                    });
            }

            const debouncedSave = debounce(saveNewbornData, 1500);

            // Attach event listeners
            form.querySelectorAll("input").forEach(input => {
                input.addEventListener("input", debouncedSave);
                input.addEventListener("change", debouncedSave); // for checkboxes/date inputs
            });
        });
    </script>



</body>

</html>