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
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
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

<div class="container">
    <?php
        echo '<div class="card shadow-sm">';
        echo '<div class="card-header py-2">Medical History Checklist</div>';
        echo '<div class="card-body">';
        echo '<form>';

        foreach($questions as $index => $q){
            $qid = $q['name'];
            echo '<div class="question-row">';
            echo '<span>'.($index+1).'. '.$q['text'].'</span>';

            if($q['type'] === "radio"){
                echo '<div class="radio-group">';
                echo '<label><input type="radio" name="'.$qid.'" value="Yes"> Yes</label>';
                echo '<label><input type="radio" name="'.$qid.'" value="No"> No</label>';
                echo '</div>';
            } else { // text input
                echo '<input type="text" name="'.$qid.'" placeholder="Enter details">';
            }

            echo '</div>';
        }

        echo '</form>';
        echo '</div>'; // card-body
        echo '</div>'; // card
    ?>
</div>

</body>
</html>
