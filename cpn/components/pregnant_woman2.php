<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Questions array
$questions = [
    'History of premature delivery?' => 'history_premature_delivery',
    'History of macrosomic baby (≥ 4 kg)?' => 'history_macrosomic_baby',
    'History of congenital fetal malformations?' => 'history_fetal_malformations',
    'History of hypertension during pregnancy?' => 'history_pregnancy_hypertension',
    'Previous cesarean section?' => 'previous_c_section',
    'History of multiple pregnancy (twins, triplets, etc.)?' => 'multiple_pregnancy_history',
    'History of stillbirth or neonatal death?' => 'history_stillbirth_or_neonatal_death',
    'History of antepartum/postpartum bleeding?' => 'history_bleeding',
    'Recurrent pregnancy loss (≥3 times)?' => 'recurrent_pregnancy_loss',
    'Used family planning before this pregnancy?' => 'used_family_planning',
    'Delivered a newborn <2.5 kg at term?' => 'low_birthweight_delivery',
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
    font-size: 0.8rem;
    background: #f8f9fa;
    padding: 20px;
    font-family: Arial, sans-serif;
}

.card {
    border-radius: 1rem;
    background: #f5f5f5;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    border: none;
}

.card-header {
    background: #e0e0e0;
    font-weight: 600;
    color: #333;
}

.questions {
    padding: 10px 15px;
}

.form-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 10px;
}

.form-group {
    flex: 1;
    display: flex;
    flex-direction: column;
}

label {
    font-weight: 500;
    margin-bottom: 3px;
    font-size: 0.75rem;
}

select {
    font-size: 0.75rem;
    padding: 2px 5px;
    border-radius: 4px;
    border: 1px solid #ccc;
    height: 28px;
    width: 100%;
}

textarea {
    font-size: 0.75rem;
    border-radius: 6px;
    border: 1px solid #ccc;
    padding: 6px;
    width: 100%;
    resize: none;
    height: 70px;
}

.table-container {
    margin-top: 15px;
}

table {
    font-size: 0.75rem;
}

  .feedback {
      margin-top: 400px;
    }
</style>
</head>

<body>
<div class="container">
<div class="card p-3 shadow-sm">
    <div class="card-header">Pregnancy History</div>

    <div class="questions">
    <form method="POST">
        <?php
        // Render 3 questions per row
        for ($i = 0; $i < count($questions); $i += 3) {
            echo '<div class="form-row">';
            for ($j = 0; $j < 3; $j++) {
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
        
        <div class="form-group mt-3">
            <label for="general_comment">Additional Comments</label>
            <textarea name="general_comment" id="general_comment" placeholder="Enter any additional notes here..."></textarea>
        </div>
    </form>
    </div>

    <div class="table-container">
        <table class="table table-bordered table-sm mb-0 text-center">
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
                        $width = in_array($name, ['pregnancy_no','baby_count','weight','child_alive','child_death']) ? 60 : 80;
                        $step = ($name === 'weight') ? " step='0.1'" : "";
                        $type = in_array($name, ['pregnancy_no','baby_count','weight']) ? 'number' : 'text';
                        echo "<td><input type='$type'$step name='{$name}[]' class='form-control form-control-sm' style='width:{$width}px;'></td>";
                    }
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
        <button type="button" class="btn btn-primary btn-sm mt-2" onclick="addRow()">Add Row</button>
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
<div id="feedback" class="feedback"></div>
</body>

</html>
    <script>
    document.addEventListener("DOMContentLoaded", () => {
        const form = document.getElementById("pregnancyQuestions");
        const client_id = form.querySelector("[name='client_id']").value;

        if (!client_id) {
            console.error("Missing client_id");
            return;
        }

        // -------------------------
        // Debounce helper
        // -------------------------
        function debounce(fn, delay) {
            let timer = null;
            return function (...args) {
                clearTimeout(timer);
                timer = setTimeout(() => fn.apply(this, args), delay);
            };
        }

        // -------------------------
        // Save pregnancy history table
        // -------------------------
        function savePregnancyHistory() {
            const inputNames = [
                'pregnancy_no', 'baby_count', 'gest_age', 'delivery_mode',
                'hypertension', 'bleeding', 'outcome', 'weight',
                'child_alive', 'child_death'
            ];

            const data = new FormData();
            data.append('client_id', client_id);

            inputNames.forEach(name => {
                const inputs = document.querySelectorAll(`input[name='${name}[]']`);
                inputs.forEach(input => data.append(name + '[]', input.value));
            });

            fetch('../cpn/components/save_pregnancy_history.php', {
                method: 'POST',
                body: data
            })
            .then(res => res.json())
            .then(response => {
                if (!response.ok) {
                    console.error('Pregnancy history save failed:', response.error);
                } else {
                    console.log(`Pregnancy history saved. Rows: ${response.rows}`);
                }
            })
            .catch(err => console.error('Fetch error:', err));
        }

        const debouncedSavePregnancy = debounce(savePregnancyHistory, 800);

        // Attach to table input events
        const pregTable = document.getElementById('pregTable');
        if (pregTable) {
            pregTable.addEventListener('input', debouncedSavePregnancy);
        }

        // -------------------------
        // Save pregnancy questions (radio)
        // -------------------------
        form.querySelectorAll("input[type='radio']").forEach(input => {
            input.addEventListener("change", () => {
                const field = input.name;
                const value = form.querySelector(`input[name='${field}']:checked`)?.value;

                if (!field || !value) return;

                const data = new FormData();
                data.append('client_id', client_id);
                data.append('field', field);
                data.append('value', value);

                fetch('../cpn/components/save_cpns.php', {
                    method: 'POST',
                    body: data
                })
                .then(res => res.json())
                .then(response => {
                    if (!response.ok) {
                        console.error(`Save failed for ${field}:`, response.error);
                    } else {
                        console.log(`Saved ${field}: ${value}`);
                    }
                })
                .catch(err => console.error('Fetch error:', err));
            });
        });
    });

    // -------------------------
    // Add dynamic row to pregnancy history table
    // -------------------------
    function addRow() {
        const table = document.getElementById('pregTable');
        const rowCount = table.rows.length + 1;
        const row = table.insertRow();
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
