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
            font-size: 1rem;
            padding: 20px;
        }

        .card {
            border-radius: 1rem;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
            background: #ffffff;
            overflow: hidden;
            height: 85vh; /* Full page height */
            display: flex;
            flex-direction: column;
        }

        .card-header {
            background-color: #e0e0e0;
            font-weight: 600;
            color: #333;
            font-size: 1.2rem;
            padding: 12px 18px;
            flex-shrink: 0;
        }

        .scrollable-body {
            padding: 1rem 1.5rem;
            overflow-y: auto; /* Enable vertical scrolling */
            flex-grow: 1;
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
            margin-bottom: 4px;
            font-size: 1rem;
        }

        select,
        input[type="text"] {
            font-size: 1rem;
            padding: 6px 8px;
            border-radius: 6px;
            border: 1px solid #ccc;
            height: 36px;
            width: 100%;
        }

        select:focus,
        input[type="text"]:focus {
            border-color: #007bff;
            outline: none;
            box-shadow: 0 0 0 0.1rem rgba(0, 123, 255, 0.25);
        }

        /* Scrollbar styling */
        .scrollable-body::-webkit-scrollbar {
            width: 8px;
        }

        .scrollable-body::-webkit-scrollbar-thumb {
            background-color: #bdbdbd;
            border-radius: 8px;
        }

        .scrollable-body::-webkit-scrollbar-thumb:hover {
            background-color: #8a8a8a;
        }
    </style>
</head>

<body>
    <?php
    // Sample questions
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
        <div class="card">
            <div class="card-header">Medical History Checklist</div>

            <div class="scrollable-body">
                <form id="cpns-form" method="post">
                    <?php
                    // Display 3 questions per row
                    for ($i = 0; $i < count($questions); $i += 3): ?>
                        <div class="form-row">
                            <?php for ($j = 0; $j < 3; $j++):
                                if (!isset($questions[$i + $j])) break;
                                $q = $questions[$i + $j];
                                $qid = $q['name'];
                                ?>
                                <div class="form-group">
                                    <label for="<?= $qid ?>"><?= htmlspecialchars(($i + $j + 1) . '. ' . $q['text']) ?></label>
                                    <?php if ($q['type'] === 'select'): ?>
                                        <select name="<?= $qid ?>" id="<?= $qid ?>">
                                            <option value="">-- Select --</option>
                                            <option value="Y">Yes</option>
                                            <option value="N">No</option>
                                            <option value="U">Unknown</option>
                                        </select>
                                    <?php else: ?>
                                        <input type="text" name="<?= $qid ?>" id="<?= $qid ?>" placeholder="Enter details">
                                    <?php endif; ?>
                                </div>
                            <?php endfor; ?>
                        </div>
                    <?php endfor; ?>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
