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
        font-size: 0.75rem; /* small font */
        padding: 20px;
    }
    .card {
        border-radius: 1rem;
        height: 500px; /* fixed height */
        background-color: #f5f5f5; /* neutral background */
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    .card-header {
        background-color: #e0e0e0; /* soft neutral header */
        font-weight: 600;
        color: #333;
    }
    .card-body {
        overflow-y: auto; /* scroll if content overflows */
        padding: 0.6rem;
    }
    .question-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 3px; /* compact spacing */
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
    <div class="card shadow-sm">
        <div class="card-header py-2">
            Medical History Checklist
        </div>
        <div class="card-body">
            <form>
                <?php
                $questions = [
                    ["text" => "Do you have a history of surgical procedures, cervical trauma, or cerclage?", "type" => "radio", "name" => "q1"],
                    ["text" => "Do you have a history of gynecological problems?", "type" => "radio", "name" => "q2"],
                    ["text" => "Are you currently taking any medicines?", "type" => "radio", "name" => "q3"],
                    ["text" => "If yes, please provide the list of medication currently taking", "type" => "text", "name" => "q4_medication"],
                    ["text" => "Do you have a history of diabetes?", "type" => "radio", "name" => "q5"],
                    ["text" => "If yes (to question 5), Are you currently on medication for diabetes?", "type" => "radio", "name" => "q6"],
                    ["text" => "If yes (to question 6), please specify diabetes medication", "type" => "text", "name" => "q7_medication"],
                    ["text" => "Do you have history or currently have hypertension?", "type" => "radio", "name" => "q8"],
                    ["text" => "If yes, are you currently on medication for hypertension?", "type" => "radio", "name" => "q9"],
                    ["text" => "If yes, Specify medication of hypertension", "type" => "text", "name" => "q10_medication"],
                    ["text" => "Do you have a history of lung disease?", "type" => "radio", "name" => "q11"],
                    ["text" => "Do you have any known medical allergies?", "type" => "radio", "name" => "q12"],
                    ["text" => "Do you have a history of kidney problems?", "type" => "radio", "name" => "q13"],
                    ["text" => "Do you consume alcohol?", "type" => "radio", "name" => "q14"],
                    ["text" => "Have you ever been diagnosed with a mental illness?", "type" => "radio", "name" => "q15"],
                    ["text" => "Do you have a history of heart disease?", "type" => "radio", "name" => "q16"],
                    ["text" => "If yes, please clarify the heart diseases", "type" => "text", "name" => "q17_heart"],
                    ["text" => "Do you use tobacco?", "type" => "radio", "name" => "q18"],
                ];

                foreach($questions as $index => $q){
                    $qid = $q['name'];
                    echo '<div class="question-row">';
                    echo '<span>'.($index+1).'. '.$q['text'].'</span>';

                    if($q['type'] === "radio"){
                        echo '<div class="radio-group">';
                        echo '<label><input type="radio" name="'.$qid.'" value="Yes"> Yes</label>';
                        echo '<label><input type="radio" name="'.$qid.'" value="No"> No</label>';
                        echo '</div>';
                    } elseif($q['type'] === "text"){
                        echo '<input type="text" name="'.$qid.'" placeholder="Enter details">';
                    }

                    echo '</div>';
                }
                ?>
            </form>
        </div>
    </div>
</div>

</body>
</html>
