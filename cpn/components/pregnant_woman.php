<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Medical History Checklist</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f8f9fa;
            font-family: Arial, sans-serif;
            font-size: 0.8rem;
            padding: 20px;
        }

       
        .card-header {
            background-color: #e0e0e0;
            font-weight: 600;
            color: #333;
        }

        .card-body {
            padding: 1rem 1.5rem;
        }

        .form-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 8px;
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

        select,
        input[type="text"] {
            font-size: 0.75rem;
            padding: 2px 5px;
            border-radius: 4px;
            border: 1px solid #ccc;
            height: 28px;
        }

        select {
            width: 100%;
        }

        input[type="text"] {
            width: 100%;
        }
    </style>
</head>

<body>
    <?php
    // Database connection
    $db = (new Database())->connect();
    $entryStmt = $db->prepare("SELECT * FROM cpns WHERE client_id = :cid ORDER BY id DESC LIMIT 1");
    $entryStmt->execute([':cid' => $client_id]);
    $entry = $entryStmt->fetch(PDO::FETCH_ASSOC);

    $questions = [
        ['name' => 'surgical_history', 'text' => 'History of surgical procedures, cervical trauma, or cerclage?', 'type' => 'select'],
        ['name' => 'gyne_history', 'text' => 'History of gynecological problems?', 'type' => 'select'],
        ['name' => 'current_meds', 'text' => 'Currently taking any medicines?', 'type' => 'select'],
        ['name' => 'current_meds_list', 'text' => 'If yes, list current medications', 'type' => 'text'],
        ['name' => 'diabetes_history', 'text' => 'History of diabetes?', 'type' => 'select'],
        ['name' => 'current_diabetes_med', 'text' => 'Currently on diabetes medication?', 'type' => 'select'],
        ['name' => 'specified_diabetes_med', 'text' => 'Specify diabetes medication', 'type' => 'text'],
        ['name' => 'current_hypertension', 'text' => 'History or current hypertension?', 'type' => 'select'],
        ['name' => 'current_hypertension_med', 'text' => 'Currently on hypertension medication?', 'type' => 'select'],
        ['name' => 'specified_hypertension_med', 'text' => 'Specify hypertension medication', 'type' => 'text'],
        ['name' => 'history_lung_disease', 'text' => 'History of lung disease?', 'type' => 'select'],
        ['name' => 'medical_allergies', 'text' => 'Known medical allergies?', 'type' => 'select'],
        ['name' => 'history_kidney_problems', 'text' => 'History of kidney problems?', 'type' => 'select'],
        ['name' => 'alcohol_consumption', 'text' => 'Consume alcohol?', 'type' => 'select'],
        ['name' => 'diagnosed_mental_illness', 'text' => 'Diagnosed with mental illness?', 'type' => 'select'],
        ['name' => 'heart_disease_history', 'text' => 'History of heart disease?', 'type' => 'select'],
        ['name' => 'clarified_heart_disease', 'text' => 'If yes, clarify heart disease', 'type' => 'text'],
        ['name' => 'tabacco_use', 'text' => 'Use tobacco?', 'type' => 'select'],
    ];
    ?>

    <div class="container">
        <div >
            <div class="card-header py-2">Medical History Checklist</div>
            <div class="card-body">
                <form id="cpns-form" method="post">
                    <input type="hidden" name="client_id" value="<?= htmlspecialchars($client_id) ?>">

                    <?php
                    // Display 3 questions per row
                    for ($i = 0; $i < count($questions); $i += 3): ?>
                        <div class="form-row">
                            <?php for ($j = 0; $j < 3; $j++):
                                if (!isset($questions[$i + $j])) break;
                                $q = $questions[$i + $j];
                                $qid = $q['name'];
                                $val = $entry[$qid] ?? '';
                                ?>
                                <div class="form-group">
                                    <label for="<?= $qid ?>"><?= htmlspecialchars(($i + $j + 1) . '. ' . $q['text']) ?></label>
                                    <?php if ($q['type'] === 'select'): ?>
                                        <select name="<?= $qid ?>" id="<?= $qid ?>">
                                            <option value="">-- Select --</option>
                                            <option value="Y" <?= $val === 'Y' ? 'selected' : '' ?>>Yes</option>
                                            <option value="N" <?= $val === 'N' ? 'selected' : '' ?>>No</option>
                                            <option value="U" <?= $val === 'U' ? 'selected' : '' ?>>Unknown</option>
                                        </select>
                                    <?php else: ?>
                                        <input type="text" name="<?= $qid ?>" id="<?= $qid ?>" value="<?= htmlspecialchars($val) ?>" placeholder="Enter details">
                                    <?php endif; ?>
                                </div>
                            <?php endfor; ?>
                        </div>
                    <?php endfor; ?>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('cpns-form');
            const clientIdInput = form.querySelector('input[name="client_id"]');
            if (!clientIdInput || !clientIdInput.value) return;
            const clientId = clientIdInput.value;
            const timers = {};

            function autosaveField(name, value) {
                const data = new FormData();
                data.append('client_id', clientId);
                data.append('field', name);
                data.append('value', value);

                fetch('../cpn/components/save_cpns.php', { method: 'POST', body: data })
                    .then(res => res.json())
                    .then(result => console.log('Saved:', name, result))
                    .catch(err => console.error('Save failed:', err));
            }

            form.querySelectorAll('input, select').forEach(input => {
                const name = input.name;
                if (!name || name === 'client_id') return;

                input.addEventListener('input', () => {
                    clearTimeout(timers[name]);
                    timers[name] = setTimeout(() => autosaveField(name, input.value), 700);
                });
            });
        });
    </script>
</body>
</html>
