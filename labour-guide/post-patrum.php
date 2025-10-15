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
        font-size: 1rem; /* Larger font */
        padding: 25px;
        font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
    }
    .card {
        border-radius: 0.75rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .table th, .table td {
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

        <div class="card-body">
            <form method="POST">

                <table class="table table-bordered table-sm" id="obsTable">
                    <thead class="thead-light">
                        <tr>
                            <?php
                            $headers = [
                                'Date & Time', 'Pulse', 'T°', 'BP', 'Vaginal bleeding',
                                'Uterine height & tone', 'Observation & Treatment', 'Provider Name & Signature'
                            ];
                            foreach ($headers as $header) {
                                echo "<th>$header</th>";
                            }
                            ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Start with one row
                        echo "<tr>";
                        foreach (['datetime','pulse','temp','bp','bleeding','uterine','observation','provider'] as $field) {
                            echo "<td><input type='text' name='{$field}[]' class='form-control'></td>";
                        }
                        echo "</tr>";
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
                             'Lochia and involution',
                              'Follow-up visits', 
                              'Nutrition',
                            'Return to fertility, birth spacing and PPFP',
                            'Resumption of sexual activity, safer sex',
                             'Rest, help with care in the home',
                            'Danger signs, emergency preparedness'
                            
                        ];

                        foreach ($counselling_points as $point) {
                            echo "<div class='col-md-4 checkbox-group'>
                                    <label><input type='checkbox' name='counselled[]' value='{$point}'> $point</label>
                                  </div>";
                        }

                        // Three blank custom checkboxes
                        for ($i = 1; $i <= 1; $i++) {
                            echo "<div class='col-md-4 checkbox-group'>
                                    <label><input type='checkbox' name='custom_counselled_$i'> __________________</label>
                                     <label><input type='checkbox' name='custom_counselled_$i'> __________________</label>
                                  </div>";
                        }
                        ?>
                    </div>

                    <div class="mt-4">
                        <label><strong>First PNC within 24 hrs:</strong></label><br>
                        <label>Visit time (woman):</label>
                        <input type="date" name="visit_time" class="form-control d-inline-block w-auto" placeholder="Enter time">
                        <label class="ml-2"><input type="checkbox" name="first_pnc"> __________________</label>
                    </div>

                </div>

            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('addRow').addEventListener('click', function() {
    const table = document.getElementById('obsTable').getElementsByTagName('tbody')[0];
    const newRow = table.rows[0].cloneNode(true);
    newRow.querySelectorAll('input').forEach(i => i.value = '');
    table.appendChild(newRow);
});
</script>

</body>
</html>
