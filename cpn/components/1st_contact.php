<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Health Info Form</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .feedback { margin-top: 10px; }
    </style>
</head>

<body>

<div class="container mt-4">
    <section class="questions">
        <div class="row">
            <div class="col-md-4">
                <details>
                    <summary>
                        <br>
                        <input type="text" class="form-control mb-2" id="age_gestation" name="age_gestation" placeholder="Insert Age Gestation" required>
                        <input type="text" class="form-control" id="muac" name="muac" placeholder="Insert MUAC" required><br>
                    </summary>
                </details>
            </div>

            <div class="col-md-4">
                <details>
                    <summary>
                        <br>Risk factors<br>
                        <textarea name="risk" id="risk" class="form-control" required></textarea>
                    </summary>
                </details>
            </div>

            <div class="col-md-4">
                <details>
                    <summary>
                        Urinary infection<br>
                        N <input type="radio" name="urinary" value="N">
                        P <input type="radio" name="urinary" value="P">
                        <br><br>
                        Provision of folic acid<br>
                        Y <input type="radio" name="pofa" value="Y">
                        N <input type="radio" name="pofa" value="N">
                    </summary>
                </details>
            </div>
        </div>
    </section>

    <div id="feedback" class="feedback"></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const clientId = '<?= $client_id ?? "" ?>';  // Injected via PHP
    const feedback = document.getElementById('feedback');

    // Pre-fill age_gestation from history_obstetric.php
    if (clientId) {
        fetch(`history_obstetric.php?client_id=${clientId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.age_gestation) {
                    document.getElementById('age_gestation').value = data.age_gestation;
                }
            })
            .catch(err => console.error('Error fetching age_gestation:', err));
    }

    // Auto-submit on change
    ['age_gestation', 'muac', 'risk', 'urinary', 'pofa'].forEach(field => {
        document.querySelectorAll(`[name="${field}"]`).forEach(element => {
            element.addEventListener('change', submitData);
        });
    });

    function submitData() {
        const dataPayload = {
            client_id: clientId,
            age_gestation: document.getElementById('age_gestation').value,
            muac: document.getElementById('muac').value,
            risk: document.getElementById('risk').value,
            urinary: document.querySelector('input[name="urinary"]:checked')?.value || '',
            pofa: document.querySelector('input[name="pofa"]:checked')?.value || '',
        };

        fetch('http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(dataPayload)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showFeedback('✅ Data saved successfully.', 'success');
            } else {
                showFeedback(`❌ Failed to save: ${data.message}`, 'danger');
            }
        })
        .catch(error => {
            console.error('Error saving data:', error);
            showFeedback('❌ Error submitting data. Please try again.', 'danger');
        });
    }

    function showFeedback(message, type) {
        feedback.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
        setTimeout(() => { feedback.innerHTML = ''; }, 3000);
    }
});
</script>

</body>
</html>
