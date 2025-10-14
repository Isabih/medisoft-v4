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
        }

        .card {
            border-radius: 1rem;
            margin-bottom: 20px;
        }

        .questions {
            max-height: 250px;
            overflow-y: auto;
            margin-bottom: 10px;
        }

        .question-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 5px;
            gap: 5px;
        }

        .radio-group {
            display: flex;
            gap: 10px;
        }

        input[type="text"] {
            font-size: 0.8rem;
        }

        .table-container {
            max-height: 550px;
            overflow-y: auto;
        }

        table {
            font-size: 0.8rem;
        }
    </style>
</head>

<body>
    <div class="container">

        <div class="card p-3 ">
            <div class="card-header font-weight-bold">Pregnancy History</div>
            <?php

            $stmt = $db->prepare("SELECT * FROM cpns WHERE client_id = ?");
            $stmt->execute([$client_id]);
            $savedAnswers = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            ?>
            <div class="questions">
                <form method="POST" id="pregnancyQuestions">
                    <input type="hidden" name="client_id" value="<?= htmlspecialchars($client_id) ?>">
                    <?php foreach ($questions as $label => $name): ?>
                        <div class="question-row">
                            <span><?= htmlspecialchars($label) ?></span>
                            <div class="radio-group">
                                <?php foreach (['Y', 'N'] as $opt): ?>
                                    <?php
                                    $checked = (isset($savedAnswers[$name]) && $savedAnswers[$name] === $opt) ? 'checked' : '';
                                    ?>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="<?= htmlspecialchars($name) ?>"
                                            value="<?= $opt ?>" <?= $checked ?>>
                                        <label class="form-check-label"><?= $opt ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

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
                    <?php
                    $stmt = $db->prepare("SELECT pregnancy_no, baby_count, gest_age, delivery_mode, hypertension, bleeding, outcome, weight, child_alive, child_death FROM pregnancy_history WHERE client_id = ?");
                    $stmt->execute([$client_id]);
                    $pregRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    ?>

                    <tbody id="pregTable">
                        <?php if (count($pregRows) > 0): ?>
                            <?php foreach ($pregRows as $i => $row): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <?php
                                    $fields = ['pregnancy_no', 'baby_count', 'gest_age', 'delivery_mode', 'hypertension', 'bleeding', 'outcome', 'weight', 'child_alive', 'child_death'];
                                    foreach ($fields as $field):
                                        $width = in_array($field, ['pregnancy_no', 'baby_count', 'weight', 'child_alive', 'child_death']) ? 60 : 80;
                                        $step = ($field === 'weight') ? " step='0.1'" : "";
                                        $type = in_array($field, ['pregnancy_no', 'baby_count', 'weight']) ? 'number' : 'text';
                                        $value = htmlspecialchars($row[$field]);
                                        ?>
                                        <td><input type="<?= $type ?>" <?= $step ?> name="<?= $field ?>[]" value="<?= $value ?>"
                                                class="form-control form-control-sm" style="width:<?= $width ?>px;"></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <!-- Output 1 empty row if no data -->
                            <tr>
                                <td>1</td>
                                <td><input type="number" name="pregnancy_no[]" class="form-control form-control-sm"
                                        style="width:60px;"></td>
                                <td><input type="number" name="baby_count[]" class="form-control form-control-sm"
                                        style="width:60px;"></td>
                                <td><input type="text" name="gest_age[]" class="form-control form-control-sm"
                                        style="width:80px;"></td>
                                <td><input type="text" name="delivery_mode[]" class="form-control form-control-sm"
                                        style="width:80px;"></td>
                                <td><input type="text" name="hypertension[]" class="form-control form-control-sm"
                                        style="width:60px;"></td>
                                <td><input type="text" name="bleeding[]" class="form-control form-control-sm"
                                        style="width:60px;"></td>
                                <td><input type="text" name="outcome[]" class="form-control form-control-sm"
                                        style="width:80px;"></td>
                                <td><input type="number" step="0.1" name="weight[]" class="form-control form-control-sm"
                                        style="width:60px;"></td>
                                <td><input type="text" name="child_alive[]" class="form-control form-control-sm"
                                        style="width:60px;"></td>
                                <td><input type="text" name="child_death[]" class="form-control form-control-sm"
                                        style="width:60px;"></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>

                </table>
                <button type="button" class="btn btn-primary btn-sm mt-1" onclick="addRow()">Add Row</button>
            </div>
        </div>

    </div>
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
