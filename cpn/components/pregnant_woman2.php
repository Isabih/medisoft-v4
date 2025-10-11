<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Clinical Consideration Checklist</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        body {
            background-color: #f8f9fa;
            font-size: 0.75rem;
        }

        .card {
            border-radius: 1rem;
            height: 300px; /* fixed height */
        }

        .card-body {
            overflow-y: auto; /* scroll if needed */
            padding: 0.6rem;
        }

        .form-group {
            margin-bottom: 0.2rem; /* reduced space between questions */
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .radio-group {
            display: flex;
            align-items: center;
            gap: 8px; /* small gap between Yes/No */
        }

        label {
            margin: 0;
            display: flex;
            align-items: center;
            gap: 2px;
            font-size: 0.75rem;
        }

        input[type="radio"] {
            width: 13px;
            height: 13px;
        }

        input[type="text"] {
            width: 110px;
            font-size: 0.7rem;
            padding: 2px 3px;
        }

        #feedback {
            margin-top: 5px;
            font-weight: bold;
            font-size: 0.7rem;
        }
    </style>
</head>

<body>

    <div class="container my-2">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white py-1">
                <h6 class="mb-0">B. Clinical Consideration of Pregnant Woman</h6>
            </div>
            <div class="card-body">
                <form id="clinicalChecklist">
                    <?php
                    $considerations = [
                        "History of premature delivery",
                        "History of birth disability",
                        "Previous cesarean section",
                        "History of stillbirth/neonatal death",
                        "Recurrent abortion (3 times)",
                        "History of newborn < 2.5 kg",
                        "History of macrosomia ≥ 4 kg",
                        "Hypertension disorders",
                        "Multiple pregnancy",
                        "Vaginal bleeding",
                        "Use of Family Planning before this pregnancy"
                    ];

                    foreach ($considerations as $index => $item) {
                        $cid = "c" . ($index + 1);
                        echo '<div class="form-group">';
                        echo '<span>' . ($index + 1) . '. ' . $item . '</span>';
                        echo '<div class="radio-group">';
                        echo '<label><input type="radio" name="' . $cid . '" value="Yes"> Yes</label>';
                        echo '<label><input type="radio" name="' . $cid . '" value="No"> No</label>';
                        echo '<input type="text" name="' . $cid . '_comments" placeholder="Comments">';
                        echo '</div>';
                        echo '</div>';
                    }
                    ?>
                </form>

                <div id="feedback" class="text-info mt-1"></div>
            </div>
        </div>
    </div>

</body>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        const form = document.getElementById("clinicalChecklist");
        const feedback = document.getElementById("feedback");

        form.querySelectorAll("input[type=radio]").forEach(input => {
            input.addEventListener("change", () => {
                feedback.textContent = "✅ Checklist updated";
            });
        });
    });
</script>

</html>
