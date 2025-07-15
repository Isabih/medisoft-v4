<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Accompaniment Form</title>

    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .form-section { background: #f9f9f9; border: 1px solid #ddd; padding: 10px; }
        .feedback { margin-top: 10px; }
        fieldset { border-radius: 5px; }
    </style>
</head>

<body>

<div class="container mt-4">
    <form id="accompanimentForm">
        <section class="form-section">
            <div class="row">
                <!-- Accompany and Visit on Conduct -->
                <div class="col-md-6">
                    <fieldset class="border p-3">
                        <legend>Accompaniment</legend>

                        <label>Accompany:</label><br>
                        <input type="radio" name="accompany" value="1" required> Yes
                        <input type="radio" name="accompany" value="0"> No

                        <div class="form-group mt-3">
                            <label for="accompany_on">Visit on Conduct:</label>
                            <select class="form-control" id="accompany_on" name="accompany_on" required>
                                <option value="">-- Select conduct --</option>
                                <option value="1">1st conduct</option>
                                <option value="2">2nd conduct</option>
                                <option value="3">3rd conduct</option>
                            </select>
                        </div>
                    </fieldset>
                </div>

                <!-- HIV Result and FP Selection -->
                <div class="col-md-6">
                    <fieldset class="border p-3">
                        <legend>HIV & FP Information</legend>

                        <div class="form-group">
                            <label for="accompany_hiv">HIV Result:</label>
                            <select class="form-control" id="accompany_hiv" name="accompany_hiv" required>
                                <option value="">-- Select result --</option>
                                <option value="1">Positive</option>
                                <option value="2">Negative</option>
                                <option value="3">Not done</option>
                            </select>
                        </div>

                        <label>FP Selection:</label><br>
                        <input type="radio" name="accompany_fp" value="1" required> F
                        <input type="radio" name="accompany_fp" value="0"> P
                    </fieldset>
                </div>
            </div>
        </section>

        <div class="feedback" id="feedback"></div>
    </form>
</div>

<script>
    const form = document.getElementById('accompanimentForm');
    const feedback = document.getElementById('feedback');

    // Monitor all inputs/selects for changes
    form.querySelectorAll('input, select').forEach(element => {
        element.addEventListener('change', () => {
            if (isFormComplete()) {
                submitForm();
            }
        });
    });

    function isFormComplete() {
        const formData = new FormData(form);
        return (
            formData.get('accompany') !== null &&
            formData.get('accompany_on') !== "" &&
            formData.get('accompany_hiv') !== "" &&
            formData.get('accompany_fp') !== null
        );
    }

    function submitForm() {
        const formData = new FormData(form);
        const jsonData = {};
        formData.forEach((value, key) => {
            jsonData[key] = value;
        });

        fetch('http://localhost/hie/medisoft/app/api/cpn/save_accompaniment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(jsonData)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showFeedback('✅ Accompaniment data saved successfully.', 'success');
            } else {
                showFeedback('❌ Failed to save data: ' + data.message, 'danger');
            }
        })
        .catch(err => {
            console.error(err);
            showFeedback('❌ Error submitting data.', 'danger');
        });
    }

    function showFeedback(message, type) {
        feedback.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
        setTimeout(() => { feedback.innerHTML = ''; }, 3000);
    }
</script>

</body>
</html>
