<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Preventive Measures Checklist</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            padding: 20px;
        }

        .card {
            border-radius: 0.75rem;
        }

        .table th,
        .table td {
            vertical-align: middle;
            text-align: center;
        }

        input[type="text"] {
            width: 100%;
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Preventive Measures</h5>
            </div>
            <div class="card-body">
                <form id="preventiveChecklist">
                    <table class="table table-bordered table-hover">
                        <thead class="thead-light">
                            <tr>
                                <th>Number of Contacts</th>
                                <th>Iron</th>
                                <th>Mebendazole</th>
                                <th>Tetanus & Diphtheria</th>
                                <th>Calcium</th>
                                <th> Mosquito Net</th>
                                <th> Urinary Infection</th>
                                <th>RDV</th>
                                <th>Name of Health Provider</th>
                                <th>Signature</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            for ($i = 1; $i <= 3; $i++) { // Adjust number of rows as needed
                                $rowId = "r" . $i;
                                echo "<tr>";

                                // Number of Contacts as radio buttons (1 or 2)
                                echo "<td>";
                                echo "<input type='radio' name='{$rowId}_contacts' value='1'> 1 ";
                                echo "<input type='radio' name='{$rowId}_contacts' value='2'> 2";
                                echo "</td>";

                                // Preventive measures columns
                                $columns = ['iron', 'mebendazole', 'td', 'calcium', 'mosquito', 'urinary'];
                                foreach ($columns as $col) {
                                    echo "<td>";
                                    echo "<input type='radio' name='{$rowId}_{$col}' value='Yes'> Yes ";
                                    echo "<input type='radio' name='{$rowId}_{$col}' value='No'> No";
                                    echo "</td>";
                                }

                                // RDV, Provider, Signature
                                echo "<td><input type='text' name='{$rowId}_rdv'></td>";
                                echo "<td><input type='text' name='{$rowId}_provider'></td>";
                                echo "<td><input type='text' name='{$rowId}_signature'></td>";

                                echo "</tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                    <div class="text-right">
                        <button type="submit" class="btn btn-success">Save Checklist</button>
                        <button type="reset" class="btn btn-secondary">Clear</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</body>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        const form = document.getElementById("preventiveChecklist");

        form.addEventListener("submit", e => {
            e.preventDefault();
            const data = {};

            // Collect radio button values
            form.querySelectorAll("input[type=radio]").forEach(radio => {
                if (radio.checked) {
                    data[radio.name] = radio.value;
                }
            });

            // Collect text input values
            form.querySelectorAll("input[type=text]").forEach(input => {
                if(input.value.trim() !== '') {
                    data[input.name] = input.value;
                }
            });

            console.log("Preventive Measures data:", data);
            alert("✅ Checklist data logged to console.");
        });
    });
</script>

</html>
