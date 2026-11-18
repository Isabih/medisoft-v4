<?php
$client_id = $_GET['client_id'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Antenatal Check Form</title>

    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

    <style>
        .feedback {
            margin-top: 10px;
        }

        .loading {
            color: #007bff;
            font-style: italic;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 16px;
        }

        .radio-container {
            display: flex;
            gap: 16px;
        }
    </style>
</head>

<body>
    <div class="main-container container mt-4">
        <div class="form-wrapper">
            <div class="header">
                <h1>Antenatal Check Form</h1>
                <h6>Maternal Assessment and Observations</h6>
            </div>

            <div class="form-container">
                <form id="antenatalForm">
                    <input type="hidden" id="client_id"
                        value="<?= isset($client_id) ? htmlspecialchars($client_id) : '' ?>">

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="weight">Weight in Kg</label>
                            <input type="number" id="weight" name="weight" required>
                        </div>
                        <div class="form-group">
                            <label for="pulse">Pulse</label>
                            <input type="number" id="pulse" name="pulse" required>
                        </div>
                        <div class="form-group">
                            <label for="gestity">Gestité/Gestity</label>
                            <select id="gestity" name="gestity" required>
                                <option value="" disabled selected>-- Select Gestité --</option>
                                <?php for ($k = 0; $k <= 20; $k++) echo "<option value='$k'>$k</option>"; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="parity">Parité/Parity</label>
                            <select id="parity" name="parity" required>
                                <option value="" disabled selected>-- Select Parité --</option>
                                <?php for ($b = 0; $b <= 20; $b++) echo "<option value='$b'>$b</option>"; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="DDR">DDR/LMP</label>
                            <input type="date" id="DDR" name="DDR" required>
                        </div>

                        <div class="form-group">
                            <label for="DPA">DPA/EDD</label>
                            <input type="date" id="DPA" name="DPA" required>
                        </div>

                        <div class="form-group">
                            <label for="gest_age">Gestational age in weeks</label>
                            <input type="text" id="gest_age" name="gest_age" pattern="^([7-9]|[1-8][0-9]|90)$" required
                                placeholder="Enter weeks (7-90)">
                        </div>

                        <div class="form-group">
                            <label for="bp">Blood pressure</label>
                            <input type="text" id="bp" name="bp" required>
                        </div>

                        <div class="form-group">
                            <label for="bpm">Fetal Heart Rate (bpm)</label>
                            <select id="bpm" name="bpm" required>
                                <option value="">-- Select Heart Rate --</option>
                                <?php for ($i = 60; $i <= 200; $i++) echo "<option value='$i'>$i</option>"; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="radio-group-label d-block">Foetus presentation</label>
                            <div class="radio-container">
                                <label><input type="radio" name="foetus_presentation" value="C" required> C</label>
                                <label><input type="radio" name="foetus_presentation" value="B" required> B</label>
                                <label><input type="radio" name="foetus_presentation" value="T" required> T</label>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="cs_count">Number of C/section</label>
                            <select id="cs_count" name="cs_count" required>
                                <option value="" disabled selected>-- Select Number of C/Sections --</option>
                                <?php for ($j = 0; $j <= 10; $j++) echo "<option value='$j'>$j</option>"; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="last_birth_date">Date of birth for last born</label>
                            <input type="date" id="last_birth_date" name="last_birth_date" required>
                        </div>

                        <!-- Removed Term of Pregnancy from this form -->
                    </div>
                </form>

                <div class="feedback" id="feedback"></div>
            </div>

            <div class="border border-secondary mt-4 rounded p-3 bg-white shadow">
                <?php require __DIR__ . '/../app/views/manage_invoice.php'; ?>
            </div>
        </div>
    </div>

    <script>
        let isLoading = false;

        function getAntenatalFormData() {
            const form = document.getElementById("antenatalForm");
            const foetus_presentation = form.querySelector('input[name="foetus_presentation"]:checked');

            return {
                client_id: document.getElementById("client_id")?.value || "",
                weight: form.weight.value || null,
                pulse: form.pulse.value || null,
                gestity: form.gestity.value || null,
                parity: form.parity.value || null,
                DDR: form.DDR.value || null,
                DPA: form.DPA.value || null,
                gest_age: form.gest_age.value || null,
                blood_pressure: form.bp.value || null,
                fetal_heart_rate: form.bpm.value || null,
                foetus_presentation: foetus_presentation ? foetus_presentation.value : null,
                cs_count: form.cs_count.value || null,
                last_birth_date: form.last_birth_date.value || null
                // pregnancy_term removed here
            };
        }

        function getClientId() {
            let client_id = document.getElementById("client_id")?.value;
            if (!client_id) {
                const urlParams = new URLSearchParams(window.location.search);
                client_id = urlParams.get('client_id');
            }
            if (!client_id && typeof(Storage) !== "undefined") {
                client_id = sessionStorage.getItem('client_id');
            }
            if (!client_id && typeof window.CLIENT_ID !== 'undefined') {
                client_id = window.CLIENT_ID;
            }
            return client_id;
        }

        function loadExistingData() {
            const client_id = getClientId();
            if (!client_id) {
                showFeedback("⚠️ No client ID available. Please ensure client ID is provided.", "warning");
                setTimeout(() => {
                    document.getElementById("feedback").innerHTML = "";
                }, 3000);
                return;
            }

            isLoading = true;
            showFeedback("🔄 Loading existing data...", "info");

            const apiUrl = base_url +
                `../app/api/maternity/get_maternal_record.php?client_id=${encodeURIComponent(client_id)}&latest=1`;

            fetch(apiUrl, {
                    method: "GET",
                    headers: {
                        "Content-Type": "application/json"
                    }
                })
                .then(response => {
                    if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                    return response.text();
                })
                .then(text => {
                    try {
                        const data = JSON.parse(text);
                        if (data.success && data.data && Object.keys(data.data).length > 0) {
                            populateForm(data.data);
                            showFeedback("Data loaded successfully", "success");
                        } else {
                            showFeedback("No existing data found", "info");
                        }
                    } catch {
                        showFeedback("Invalid response from server", "danger");
                    }
                })
                .catch(error => {
                    showFeedback("Could not load existing data: " + error.message, "warning");
                })
                .finally(() => {
                    isLoading = false;
                    setTimeout(() => {
                        const feedback = document.getElementById("feedback");
                        if (/Loading|loaded|No existing/.test(feedback.innerText)) feedback.innerHTML = "";
                    }, 3000);
                });
        }

        function populateForm(data) {
            const form = document.getElementById("antenatalForm");
            const fieldMap = {
                'weight': 'weight',
                'pulse': 'pulse',
                'gestity': 'gestity',
                'parity': 'parity',
                'DDR': 'DDR',
                'DPA': 'DPA',
                'gest_age': 'gest_age',
                'blood_pressure': 'bp',
                'fetal_heart_rate': 'bpm',
                'foetus_presentation': 'foetus_presentation',
                'cs_count': 'cs_count',
                'last_birth_date': 'last_birth_date'
                // 'pregnancy_term' removed
            };

            Object.entries(fieldMap).forEach(([apiField, formField]) => {
                const value = data[apiField];
                if (value === null || value === undefined || value === '') return;

                const element = form.querySelector(`[name="${formField}"]`);
                if (!element) return;

                if (element.type === 'radio') {
                    const radioButton = form.querySelector(`input[name="${formField}"][value="${value}"]`);
                    if (radioButton) radioButton.checked = true;
                } else {
                    element.value = value;
                }
            });
        }

        function submitAntenatalForm() {
            if (isLoading) return;

            const jsonData = getAntenatalFormData();
            if (!jsonData.client_id) {
                showFeedback("Client ID is required.", "danger");
                return;
            }

            fetch(base_url + "app/api/maternity/save_maternity_record.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify(jsonData)
                })
                .then(response => response.text())
                .then(text => {
                    try {
                        const data = JSON.parse(text);
                        if (data.success) showFeedback("✅ " + data.message, "success");
                        else showFeedback("❌ " + data.message, "danger");
                    } catch {
                        showFeedback("❌ Server returned invalid JSON.", "info");
                    }
                })
                .catch(() => showFeedback("❌ Error submitting data. Please try again.", "info"));
        }

        function showFeedback(message, type) {
            const feedback = document.getElementById("feedback");
            feedback.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
            if (!message.includes("Loading")) {
                setTimeout(() => {
                    feedback.innerHTML = "";
                }, 3000);
            }
        }

        document.addEventListener("DOMContentLoaded", function() {
            const form = document.getElementById("antenatalForm");
            const fields = form.querySelectorAll('input, select');

            loadExistingData();

            fields.forEach(field => {
                field.addEventListener("change", function() {
                    setTimeout(submitAntenatalForm, 100);
                });
            });
        });
    </script>
</body>

</html>