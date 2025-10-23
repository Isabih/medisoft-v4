<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$questions = [
    "History of premature delivery?",
    "History of macrosomic baby (≥ 4 kg)?",
    "History of congenital fetal malformations?",
    "History of hypertension during pregnancy?",
    "Previous cesarean section?",
    "History of multiple pregnancy (twins, triplets, etc.)?",
    "History of stillbirth or neonatal death?",
    "History of antepartum/postpartum bleeding?",
    "Recurrent pregnancy loss (≥3 times)?",
    "Used family planning before this pregnancy?",
    "Delivered a newborn <2.5 kg at term?"
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Pregnancy History</title>
<link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
    font-size: 1rem;
    background: #f8f9fa;
    padding: 30px;
    font-family: Arial, sans-serif;
}

.card {
    border-radius: 1rem;
    background: #ffffff;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
    border: none;
    max-height: 80vh; /* Card height */
    display: flex;
    flex-direction: column;
}

.card-header {
    background: #e0e0e0;
    font-weight: 600;
    font-size: 1.2rem;
    color: #333;
    border-radius: 0.8rem 0.8rem 0 0;
    padding: 12px 20px;
    flex-shrink: 0;
}

.scrollable-content {
    flex-grow: 1;
    overflow: auto; /* Scrollable in both directions */
    padding: 15px;
}

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 16px;
    flex-wrap: nowrap; /* Keep two questions per row */
}

.form-group {
    flex: 1 1 45%; /* Each question takes half width */
    display: flex;
    flex-direction: column;
}

label {
    font-weight: 500;
    margin-bottom: 6px;
    font-size: 1rem;
}

select, textarea, input[type="text"] {
    font-size: 1rem;
    padding: 8px 10px;
    border-radius: 6px;
    border: 1px solid #bbb;
    width: 100%;
    box-sizing: border-box;
}

textarea {
    resize: none;
    height: 90px;
}

.table-container {
    margin-top: 25px;
    overflow: auto; /* Horizontal & vertical scrolling */
}

table {
    font-size: 1rem;
    text-align: center;
    white-space: nowrap; /* Prevent wrapping */
}

input.form-control-sm {
    font-size: 1rem;
    height: 38px;
}

.btn-sm {
    font-size: 1rem;
    padding: 6px 12px;
}

.feedback {
    margin-top: 30px;
}
</style>
</head>
<body>
<div class="container">
<div class="card">
    <div class="card-header">Pregnancy History</div>

    <div class="scrollable-content">
        <form method="POST">
            <?php
            // Render 2 questions per row
            for ($i = 0; $i < count($questions); $i += 2) {
                echo '<div class="form-row">';
                for ($j = 0; $j < 2; $j++) {
                    if (!isset($questions[$i + $j])) break;
                    $q = $questions[$i + $j];
                    $qid = "q" . ($i + $j + 1);
                    echo '<div class="form-group">';
                    echo "<label for='$qid'>" . ($i + $j + 1) . ". $q</label>";
                    echo "<select name='$qid' id='$qid' class='form-control form-control-sm'>
                            <option value=''>-- Select --</option>
                            <option value='Yes'>Yes</option>
                            <option value='No'>No</option>
                            <option value='Unknown'>Unknown</option>
                          </select>";
                    echo '</div>';
                }
                echo '</div>';
            }
            ?>
            
            <div class="form-group mt-4">
                <label for="general_comment">Additional Comments</label>
                <textarea name="general_comment" id="general_comment" placeholder="Enter any additional notes here..."></textarea>
            </div>
        </form>

        <div class="table-container">
            <table class="table table-bordered mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>No.</th>
                        <th>Pregnancy No.</th>
                        <th>Babies in Utero</th>
                        <th>Gestational Age</th>
                        <th>Delivery Mode</th>
                        <th>Hypertension Disorders</th>
                        <th>Ante/Postpartum Bleeding</th>
                        <th>Outcome</th>
                        <th>Birth Weight (kg)</th>
                        <th>Child Alive Now</th>
                        <th>Child Death Time (Months)</th>
                    </tr>
                </thead>
                <tbody id="pregTable">
                    <?php
                    for ($r = 1; $r <= 1; $r++) {
                        echo "<tr>";
                        echo "<td>$r</td>";
                        foreach (['pregnancy_no','baby_count','gest_age','delivery_mode','hypertension','bleeding','outcome','weight','child_alive','child_death'] as $name) {
                            $width = in_array($name, ['pregnancy_no','baby_count','weight','child_alive','child_death']) ? 100 : 140;
                            $step = ($name === 'weight') ? " step='0.1'" : "";
                            $type = in_array($name, ['pregnancy_no','baby_count','weight']) ? 'number' : 'text';
                            echo "<td><input type='$type'$step name='{$name}[]' class='form-control form-control-sm' style='width:{$width}px;'></td>";
                        }
                        echo "</tr>";
                    }
                    ?>
                </tbody>
            </table>
            <button type="button" class="btn btn-primary btn-sm mt-3" onclick="addRow()">Add Row</button>
        </div>
    </div>
</div>
</div>

<script>
function addRow(){
    let table = document.getElementById('pregTable');
    let rowCount = table.rows.length + 1;
    let row = table.insertRow();
    row.innerHTML = `<td>${rowCount}</td>
        <td><input type="number" name="pregnancy_no[]" class="form-control form-control-sm" style="width:100px;"></td>
        <td><input type="number" name="baby_count[]" class="form-control form-control-sm" style="width:100px;"></td>
        <td><input type="text" name="gest_age[]" class="form-control form-control-sm" style="width:140px;"></td>
        <td><input type="text" name="delivery_mode[]" class="form-control form-control-sm" style="width:140px;"></td>
        <td><input type="text" name="hypertension[]" class="form-control form-control-sm" style="width:100px;"></td>
        <td><input type="text" name="bleeding[]" class="form-control form-control-sm" style="width:100px;"></td>
        <td><input type="text" name="outcome[]" class="form-control form-control-sm" style="width:140px;"></td>
        <td><input type="number" step="0.1" name="weight[]" class="form-control form-control-sm" style="width:100px;"></td>
        <td><input type="text" name="child_alive[]" class="form-control form-control-sm" style="width:100px;"></td>
        <td><input type="text" name="child_death[]" class="form-control form-control-sm" style="width:100px;"></td>`;
}
</script>

<div id="feedback" class="feedback"></div>
</body>
</html>
