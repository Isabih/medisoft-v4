<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Questions array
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
body { font-size: 0.8rem; background: #f8f9fa; }
.card { border-radius: 1rem; margin-bottom: 20px; }
.questions { max-height: 250px; overflow-y: auto; margin-bottom: 10px; }
.question-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 5px; gap: 5px; }
.radio-group { display: flex; gap: 10px; }
input[type="text"] { width: 120px; font-size: 0.8rem; }
.table-container { max-height: 550px; overflow-y: auto; }
table { font-size: 0.8rem; }
</style>
</head>
<body>
<div class="container">

<div class="card p-3">
    <div class="card-header font-weight-bold">Pregnancy History</div>

    <div class="questions">
    <form method="POST">
    <?php
    foreach($questions as $i => $q){
        $qid = "q".($i+1);
        echo '<div class="question-row">';
            echo "<span>".($i+1).". $q</span>";
            echo '<div class="radio-group">';
                foreach(['Yes','No'] as $opt){
                    echo "<div class='form-check form-check-inline'>";
                    echo "<input class='form-check-input' type='radio' name='$qid' value='$opt'>";
                    echo "<label class='form-check-label'>$opt</label>";
                    echo "</div>";
                }
            echo '</div>';
            echo "<input type='text' name='{$qid}_comment' class='form-control form-control-sm' placeholder='Comment'>";
        echo '</div>';
    }
    ?>
    </form>
    </div>

    <div class="table-container">
        <table class="table table-bordered table-sm mb-0">
            <thead class="thead-light text-center">
                <tr>
                    <th>No.</th>
                    <th>Pregnancy No.</th>
                    <th>Number of Babies in utero</th>
                    <th>Gestational Age at Birth</th>
                    <th>Mode of Delivery</th>
                    <th>Hypertension Disorders</th>
                    <th>Antepartum or Postpartum Bleeding</th>
                    <th>Outcome of Pregnancy</th>
                    <th>Weight at Birth (kg)</th>
                    <th>Child Alive Now</th>
                    <th>Child Death Time (Months)</th>
                </tr>
            </thead>
            <tbody id="pregTable">
                <?php
                for($r=1;$r<=1;$r++){
                    echo "<tr>";
                    echo "<td>$r</td>";
                    foreach(['pregnancy_no','baby_count','gest_age','delivery_mode','hypertension','bleeding','outcome','weight','child_alive','child_death'] as $name){
                        $width = in_array($name,['pregnancy_no','baby_count','weight','child_alive','child_death']) ? 60 : 80;
                        $step = ($name==='weight') ? " step='0.1'" : "";
                        $type = in_array($name,['pregnancy_no','baby_count','weight']) ? 'number' : 'text';
                        echo "<td><input type='$type'$step name='{$name}[]' class='form-control form-control-sm' style='width:{$width}px;'></td>";
                    }
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
        <button type="button" class="btn btn-primary btn-sm mt-1" onclick="addRow()">Add Row</button>
    </div>
</div>

</div>

<script>
function addRow(){
    let table = document.getElementById('pregTable');
    let rowCount = table.rows.length + 1;
    let row = table.insertRow();
    row.innerHTML = `<td>${rowCount}</td>
        <td><input type="number" name="pregnancy_no[]" class="form-control form-control-sm" style="width:60px;"></td>
        <td><input type="number" name="baby_count[]" class="form-control form-control-sm" style="width:60px;"></td>
        <td><input type="text" name="gest_age[]" class="form-control form-control-sm" style="width:80px;"></td>
        <td><input type="text" name="delivery_mode[]" class="form-control form-control-sm" style="width:80px;"></td>
        <td><input type="text" name="hypertension[]" class="form-control form-control-sm" style="width:60px;"></td>
        <td><input type="text" name="bleeding[]" class="form-control form-control-sm" style="width:60px;"></td>
        <td><input type="text" name="outcome[]" class="form-control form-control-sm" style="width:80px;"></td>
        <td><input type="number" step="0.1" name="weight[]" class="form-control form-control-sm" style="width:60px;"></td>
        <td><input type="text" name="child_alive[]" class="form-control form-control-sm" style="width:60px;"></td>
        <td><input type="text" name="child_death[]" class="form-control form-control-sm" style="width:60px;"></td>`;
}
</script>
</body>
</html>
