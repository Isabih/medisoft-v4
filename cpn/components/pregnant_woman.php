<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$questions = [
    ["text" => "Do you have a history of surgical procedures, cervical trauma, or cerclage?", "type" => "radio", "name" => "surgical_history"],
    ["text" => "Do you have a history of gynecological problems?", "type" => "radio", "name" => "gyne_history"],
    ["text" => "Are you currently taking any medicines?", "type" => "radio", "name" => "current_meds"],
    ["text" => "If yes, please provide the list of medication currently taking", "type" => "text", "name" => "current_meds_list"],
    ["text" => "Do you have a history of diabetes?", "type" => "radio", "name" => "diabetes_history"],
    ["text" => "If yes (to question 5), Are you currently on medication for diabetes?", "type" => "radio", "name" => "current_diabetes_med"],
    ["text" => "If yes (to question 6), please specify diabetes medication", "type" => "text", "name" => "specified_diabetes_med"],
    ["text" => "Do you have history or currently have hypertension?", "type" => "radio", "name" => "current_hypertension"],
    ["text" => "If yes, are you currently on medication for hypertension?", "type" => "radio", "name" => "current_hypertension_med"],
    ["text" => "If yes, Specify medication of hypertension", "type" => "text", "name" => "specified_hypertension_med"],
    ["text" => "Do you have a history of lung disease?", "type" => "radio", "name" => "history_lung_disease"],
    ["text" => "Do you have any known medical allergies?", "type" => "radio", "name" => "medical_allergies"],
    ["text" => "Do you have a history of kidney problems?", "type" => "radio", "name" => "history_kidney_problems"],
    ["text" => "Do you consume alcohol?", "type" => "radio", "name" => "alcohol_consumption"],
    ["text" => "Have you ever been diagnosed with a mental illness?", "type" => "radio", "name" => "diagnosed_mental_illness"],
    ["text" => "Do you have a history of heart disease?", "type" => "radio", "name" => "heart_disease_history"],
    ["text" => "If yes, please clarify the heart diseases", "type" => "text", "name" => "clarified_heart_disease"],
    ["text" => "Do you use tobacco?", "type" => "radio", "name" => "tabacco_use"],
];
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
            font-size: 0.75rem;
            padding: 20px;
        }

        .card {
            border-radius: 1rem;
            height: 400px;
            background-color: #f5f5f5;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            background-color: #e0e0e0;
            font-weight: 600;
            color: #333;
        }

        .card-body {
            overflow-y: auto;
            padding: 0.6rem;
        }

        .question-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 3px;
        }

        .radio-group {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        input[type="radio"] {
            width: 13px;
            height: 13px;
        }

        input[type="text"] {
            font-size: 0.75rem;
            padding: 2px 3px;
            width: 150px;
        }

        label {
            margin: 0;
        }
    </style>
</head>

<body>
    <?php
    $db = (new Database())->connect();
    $entryStmt = $db->prepare("SELECT * FROM cpns WHERE client_id = :cid ORDER BY id DESC LIMIT 1");
    $entryStmt->execute([':cid' => $client_id]);
    $entry = $entryStmt->fetch(PDO::FETCH_ASSOC);

    $questions = [
        ['name' => 'surgical_history', 'text' => 'Surgical History', 'type' => 'radio'],
        ['name' => 'gyne_history', 'text' => 'Gynecological History', 'type' => 'radio'],
        ['name' => 'current_meds', 'text' => 'Current Medications', 'type' => 'radio'],
        ['name' => 'current_meds_list', 'text' => 'Current Medications List', 'type' => 'text'],
        ['name' => 'diabetes_history', 'text' => 'Diabetes History', 'type' => 'radio'],
        ['name' => 'current_diabetes_med', 'text' => 'Current Diabetes Medication', 'type' => 'radio'],
        ['name' => 'specified_diabetes_med', 'text' => 'Specified Diabetes Medication', 'type' => 'text'],
        ['name' => 'current_hypertension', 'text' => 'Current Hypertension', 'type' => 'radio'],
        ['name' => 'current_hypertension_med', 'text' => 'Current Hypertension Medication', 'type' => 'radio'],
        ['name' => 'specified_hypertension_med', 'text' => 'Specified Hypertension Medication', 'type' => 'text'],
        ['name' => 'history_lung_disease', 'text' => 'History of Lung Disease', 'type' => 'radio'],
        ['name' => 'medical_allergies', 'text' => 'Medical Allergies', 'type' => 'radio'],
        ['name' => 'history_kidney_problems', 'text' => 'History of Kidney Problems', 'type' => 'radio'],
        ['name' => 'alcohol_consumption', 'text' => 'Alcohol Consumption', 'type' => 'radio'],
        ['name' => 'diagnosed_mental_illness', 'text' => 'Diagnosed Mental Illness', 'type' => 'radio'],
        ['name' => 'heart_disease_history', 'text' => 'Heart Disease History', 'type' => 'radio'],
        ['name' => 'clarified_heart_disease', 'text' => 'Clarified Heart Disease', 'type' => 'text'],
        ['name' => 'tabacco_use', 'text' => 'Tobacco Use', 'type' => 'radio'],
    ];

    ?>

    <div class="container">
        <div class="card shadow-sm">
            <div class="card-header py-2">Medical History Checklist</div>
            <div class="card-body">
                <form id="cpns-form" method="post">
                    <input type="hidden" name="client_id" id="client_id" value="<?= htmlspecialchars($client_id) ?>">

                    <?php foreach ($questions as $index => $q):
                        $qid = $q['name'];
                        $val = $entry[$qid] ?? '';
                        ?>
                        <div class="question-row">
                            <label for="<?= $qid ?>"><?= ($index + 1) . '. ' . htmlspecialchars($q['text']) ?></label>

                            <?php if ($q['type'] === 'radio'):
                                // Radio has Yes/No options mapped to 'Y'/'N' in DB
                                $yesChecked = ($val === 'Y') ? 'checked' : '';
                                $noChecked = ($val === 'N') ? 'checked' : '';
                                ?>
                                <div class="radio-group">
                                    <label>
                                        <input type="radio" name="<?= $qid ?>" value="Y" <?= $yesChecked ?>> Yes
                                    </label>
                                    <label>
                                        <input type="radio" name="<?= $qid ?>" value="N" <?= $noChecked ?>> No
                                    </label>
                                </div>
                            <?php else: ?>
                                <input type="text" name="<?= $qid ?>" id="<?= $qid ?>" value="<?= htmlspecialchars($val) ?>"
                                    placeholder="Enter details">
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </form>
            </div>
        </div>
    </div>

</body>

</html>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('cpns-form');
        const clientIdInput = form.querySelector('input[name="client_id"]');

        if (!clientIdInput || !clientIdInput.value) {
            console.error('client_id is missing!');
            return;
        }

        const clientId = clientIdInput.value;

        // debounce timers for each input by name
        const timers = {};

        // Send autosave request for one field
        function autosaveField(fieldName, value) {
            const data = new FormData();
            data.append('client_id', clientId);
            data.append('field', fieldName);
            data.append('value', value);

            fetch('../cpn/components/save_cpns.php', {
                method: 'POST',
                body: data
            })
                .then(res => res.json())
                .then(result => {
                    console.log('Autosaved:', fieldName, result);
                })
                .catch(err => {
                    console.error('Save failed:', err);
                });
        }

        // Listen for changes per input/select in the form
        form.querySelectorAll('input, select, textarea').forEach(input => {
            const name = input.name;
            if (!name || name === 'client_id') return; // skip client_id input itself

            if (input.type === 'radio') {
                input.addEventListener('change', () => {
                    const checked = form.querySelector(`input[name="${name}"]:checked`);
                    if (checked) {
                        autosaveField(name, checked.value);
                    }
                });
            } else {
                input.addEventListener('input', () => {
                    clearTimeout(timers[name]);
                    timers[name] = setTimeout(() => {
                        autosaveField(name, input.value);
                    }, 1000);
                });
            }
        });
    });
</script>