<?php
// At the very top of save_checklist.php:
ini_set('display_errors', 1);  // For debugging only, turn off on production
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Supportive Care Checklist</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        body {
            background-color: #f8f9fa;
        }

        .card {
            border-radius: 1rem;
        }

        .form-check-label {
            font-weight: 500;
        }

        #feedback {
            margin-top: 15px;
            font-weight: bold;
        }
    </style>
</head>

<body>

    <div class="container my-5">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">Health & Supportive Care Checklist</h4>
            </div>
            <div class="card-body">
                <form id="careChecklist">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="care[]" value="Family planning"
                                    id="familyPlanning" />
                                <label class="form-check-label" for="familyPlanning">Family planning</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="care[]"
                                    value="Post partum family planning" id="ppFamilyPlanning" />
                                <label class="form-check-label" for="ppFamilyPlanning">Post partum family
                                    planning</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="care[]" value="Malaria prevention"
                                    id="malariaPrevention" />
                                <label class="form-check-label" for="malariaPrevention">Malaria prevention</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="care[]" value="HIV Prevention"
                                    id="hivPrevention" />
                                <label class="form-check-label" for="hivPrevention">HIV Prevention</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="care[]" value="Nutrition"
                                    id="nutrition" />
                                <label class="form-check-label" for="nutrition">Nutrition</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="care[]" value="Hygiene"
                                    id="hygiene" />
                                <label class="form-check-label" for="hygiene">Hygiene</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="care[]"
                                    value="Caffeine prevention" id="caffeinePrevention" />
                                <label class="form-check-label" for="caffeinePrevention">Caffeine prevention</label>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="care[]"
                                    value="Avoid Alcohol and tobacco, medicine not prescribed by provider"
                                    id="avoidAlcohol" />
                                <label class="form-check-label" for="avoidAlcohol">Avoid Alcohol and tobacco, medicine
                                    not prescribed by provider</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="care[]"
                                    value="Avoid domestic violence" id="avoidViolence" />
                                <label class="form-check-label" for="avoidViolence">Avoid domestic violence</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="care[]" value="Mental health"
                                    id="mentalHealth" />
                                <label class="form-check-label" for="mentalHealth">Mental health</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="care[]" value="Danger signs"
                                    id="dangerSigns" />
                                <label class="form-check-label" for="dangerSigns">Danger signs</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="care[]"
                                    value="Pregnancy complications" id="pregComplications" />
                                <label class="form-check-label" for="pregComplications">Pregnancy complications</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="care[]" value="ANC Calendar"
                                    id="ancCalendar" />
                                <label class="form-check-label" for="ancCalendar">ANC Calendar</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="care[]" value="Birth preparedness"
                                    id="birthPreparedness" />
                                <label class="form-check-label" for="birthPreparedness">Birth preparedness</label>
                            </div>
                        </div>
                    </div>

                    <!-- <div class="mt-4">
                        <button type="submit" class="btn btn-success">Save Checklist</button>
                        <button type="reset" class="btn btn-secondary">Clear</button>
                    </div> -->
                </form>

                <div id="feedback" class="text-info mt-3"></div>
            </div>
        </div>
    </div>
</body>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        const base_url = "http://localhost/hie/medisoft/";
        const form = document.getElementById("careChecklist");
        const feedback = document.getElementById("feedback");

        // Extract client_id from URL
        const clientId = new URLSearchParams(window.location.search).get("client_id");
        if (!clientId) {
            feedback.textContent = "❌ Missing client ID in URL.";
            form.querySelectorAll("input").forEach(input => input.disabled = true);
            return;
        }

        // Prevent form from submitting and reloading page
        form.addEventListener("submit", e => {
            e.preventDefault();
            console.log("Form submission prevented.");
            feedback.textContent = "Use checkboxes to save data automatically.";
        });

        // Load saved data on page load
        async function loadSavedData() {
            try {
                const res = await fetch(`${base_url}app/api/cpn/save_checklist.php?client_id=${clientId}`);
                const data = await res.json();
                if (data.success && Array.isArray(data.data)) {
                    data.data.forEach(entry => {
                        const checkbox = form.querySelector(`input[type=checkbox][value="${entry.item}"]`);
                        if (checkbox) checkbox.checked = entry.value == 1;
                    });
                    feedback.textContent = "✅ Loaded saved checklist.";
                    console.log("Loaded saved checklist:", data.data);
                } else {
                    feedback.textContent = "⚠️ No saved checklist found.";
                    console.log("No saved checklist found.");
                }
            } catch (err) {
                feedback.textContent = "❌ Error loading checklist data.";
                console.error("Load error:", err);
            }
        }

        // Save checklist data with debounce
        let saveTimer;
        async function saveChecklist(e) {
            clearTimeout(saveTimer);
            const checkbox = e.target;
            console.log(`Checkbox toggled: "${checkbox.value}" => ${checkbox.checked}`);

            saveTimer = setTimeout(async () => {
                const items = [];
                form.querySelectorAll("input[type=checkbox]").forEach(cb => {
                    items.push({
                        item: cb.value,
                        value: cb.checked ? 1 : 0
                    });
                });

                const payload = {
                    client_id: clientId,
                    items: items
                };

                try {
                    const res = await fetch(base_url + "app/api/cpn/save_checklist.php", {
                        method: "POST",
                        headers: { "Content-Type": "application/json" },
                        body: JSON.stringify(payload)
                    });
                    const data = await res.json();
                    if (data.success) {
                        feedback.textContent = "✅ Checklist saved.";
                        console.log("Checklist saved successfully:", data);
                    } else {
                        feedback.textContent = `❌ Save failed: ${data.message}`;
                        console.warn("Save failed:", data);
                    }
                } catch (err) {
                    feedback.textContent = "❌ Network error while saving.";
                    console.error("Network error:", err);
                }
            }, 700); // debounce 700ms
        }

        // Attach change event listeners to checkboxes
        form.querySelectorAll("input[type=checkbox]").forEach(cb => {
            cb.addEventListener("change", saveChecklist);
        });

        // Load saved data initially
        loadSavedData();
    });
</script>


</html>