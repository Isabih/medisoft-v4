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
        font-size: 1rem; /* medium readable font */
        padding: 30px;
        font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
    }
    .card {
        border-radius: 0.75rem;
        box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    }
    .table th, .table td {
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
        font-size: 1rem;
        padding: 8px 16px;
        border-radius: 0.5rem;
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

        <div class="card-body">
            <form method="POST" id="newbornForm">
                <table class="table table-bordered table-sm" id="newbornTable">
                    <thead class="thead-light">
                        <tr>
                            <?php
                            $headers = [
                                'Date & Time', 'HR', 'T°', 'Respiration', 'Umbilicus',
                                'Breastfeeding', 'Observation & Treatment', 'Provider Name & Signature'
                            ];
                            foreach ($headers as $header) echo "<th>$header</th>";
                            ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $fields = ['datetime','hr','temp','respiration','umbilicus','breastfeeding','observation','provider'];
                        echo "<tr>";
                        foreach ($fields as $field) {
                            echo "<td><input type='text' name='{$field}[]' class='form-control'></td>";
                        }
                        echo "</tr>";
                        ?>
                    </tbody>
                </table>

                <!-- Independent Button -->
                <div class="text-right mb-3">
                    <button type="button" class="add-row-btn" id="addNewbornRow"> Add Row</button>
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
                            echo "
                            <div class='col-md-4 checkbox-group'>
                                <label><input type='checkbox' name='counselled[]' value='{$point}'> $point</label>
                            </div>";
                        }

                        // Add blank custom lines
                        for ($i = 1; $i <= 2; $i++) {
                            echo "
                            <div class='col-md-4 checkbox-group'>
                                <label><input type='checkbox' name='custom_$i'> __________________</label>
                            </div>";
                        }
                        ?>
                    </div>

                    <div class="mt-4">
                        <label><strong>First PNC within 24 hrs:</strong></label><br>
                        <label>Visit time (baby):</label>
                        <input type="text" name="visit_time_baby" class="form-control d-inline-block w-auto" placeholder="Enter time">
                        <label class="ml-2"><input type="checkbox" name="first_pnc_baby"> __________________</label>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- JavaScript to handle only this Add Row button -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const addRowButton = document.getElementById('addNewbornRow');
    const tableBody = document.querySelector('#newbornTable tbody');

    addRowButton.addEventListener('click', function() {
        const firstRow = tableBody.rows[0];
        const newRow = firstRow.cloneNode(true);

        // Clear inputs in the cloned row
        newRow.querySelectorAll('input').forEach(input => input.value = '');

        tableBody.appendChild(newRow);
    });
});
</script>

</body>
</html>
