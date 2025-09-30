<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Medical History Checklist</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        body {
            background-color: #f8f9fa;
            font-size: 0.85rem; /* smaller font */
        }

        .card {
            border-radius: 0.5rem;
            height: 420px;
            font: 0.9em sans-serif;
        }

        .form-check-label {
            font-weight: 300;
            margin-right: 0.9rem;
        }

        .form-group {
            margin-bottom: 0.5rem;
        }

        #feedback {
            margin-top: 10px;
            font-weight: bold;
            font-size: 0.85rem;
        }
    </style>
</head>

<body>

    <div class="container my-2">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h6 class="mb-2">Medical History Checklist of Pregnant Woman</h6>
            </div>
            <div class="card-body p-3">
                <form id="medicalChecklist">
                    <?php
                    $questions = [
                        "Surgical history or cervical trauma or cerclage",
                        "History of Diabetes",
                        "History of Kidney problems",
                        "History of Heart disease",
                        "History of gynecological problem",
                        "History of Tuberculosis",
                        "Currently taking medicines? (If yes, mention)",
                        "Any medical allergies? (If yes, mention)",
                        "Does she take alcohol?",
                        "Does she take tobacco?",
                        "History of psychological problems?"
                    ];

                    foreach ($questions as $index => $question) {
                        $qid = "q" . ($index + 1);
                        echo '<div class="form-group d-flex align-items-center">';
                        echo '<label class="form-check-label flex-grow-1">' . $question . '</label>';
                        echo '<div class="form-check form-check-inline mb-0">';
                        echo '<input class="form-check-input" type="radio" name="' . $qid . '" value="Yes" id="' . $qid . '_yes">';
                        echo '<label class="form-check-label" for="' . $qid . '_yes">Yes</label>';
                        echo '</div>';
                        echo '<div class="form-check form-check-inline mb-0">';
                        echo '<input class="form-check-input" type="radio" name="' . $qid . '" value="No" id="' . $qid . '_no">';
                        echo '<label class="form-check-label" for="' . $qid . '_no">No</label>';
                        echo '</div>';
                        echo '</div>';
                    }
                    ?>
                </form>

                <div id="feedback" class="text-info mt-2"></div>
            </div>
        </div>
    </div>
</body>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        const form = document.getElementById("medicalChecklist");
        const feedback = document.getElementById("feedback");

        form.addEventListener("submit", e => {
            e.preventDefault();
            feedback.textContent = "Use radio buttons to save data automatically.";
        });

        form.querySelectorAll("input[type=radio]").forEach(input => {
            input.addEventListener("change", () => {
                const data = {};
                form.querySelectorAll("input[type=radio]:checked").forEach(radio => {
                    data[radio.name] = radio.value;
                });
                feedback.textContent = "✅ Checklist updated.";
                console.log("Checklist data:", data);
            });
        });
    });
</script>

</html>
