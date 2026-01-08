<form id="ncd-form" class="container-fluid">
    <div class="d-flex flex-wrap gap-2">
        <div class="d-flex flex-wrap align-items-center">
            <!-- Zone radios -->
            <label>Z</label>
            <input type="radio" name="zone" id="zone-z" value="1" class="mx-1" required>
            ,&nbsp;&nbsp;
            <label for="zone-hz">HZ</label>
            <input type="radio" name="zone" id="zone-hz" value="2" class="mx-1">
            ,&nbsp;&nbsp;
            <label for="zone-hd">HD</label>
            <input type="radio" name="zone" id="zone-hd" value="3" class="mx-1">
            ,&nbsp;&nbsp;
            <!-- Case radios -->
            <label for="case-nc">NC</label>
            <input type="radio" name="case" id="case-nc" value="1" class="mx-1">
            ,&nbsp;&nbsp;
            <label for="case-ac">AC</label>
            <input type="radio" name="case" id="case-ac" value="2" class="mx-1">

            <!-- Hidden Inputs -->
            <input type="hidden" name="date" id="date" value="<?= $date ?>" required>
            <input type="hidden" name="client_id" id="client_id" value="<?= $code ?>" required>
        </div>

        <!-- Diagnosis -->
        <select name="diagnosis" id="diagnosis" class="live-input mx-1 rounded " size="1">
            <option value="">Select Diagnosis</option>
            <option value="1">Asthma</option>
            <option value="2">Diabete</option>
            <option value="3">Heart Failure</option>
            <option value="4">Hypertension</option>
        </select>

        <!-- Mois -->
        <?php
        $client_id = isset($_GET['client_id']) ? (int) $_GET['client_id'] : 0;

        // Fetch used months for the specific client
        $usedMonths = [];
        $stmt = $dbh->prepare("SELECT DISTINCT mois FROM ncds WHERE deleted = 0 AND client_id = :client_id");
        $stmt->execute(['client_id' => $client_id]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $usedMonths[] = (int) $row['mois'];
        }
        ?>

        <select name="mois" id="mois" class="live-input mx-1 rounded" size="1">
            <option value="">Select Month</option>
            <?php for ($i = 0; $i <= 36; $i++): ?>
                <?php if (!in_array($i, $usedMonths)): ?>
                    <option value="<?= $i ?>">Month <?= $i ?></option>
                <?php endif; ?>
            <?php endfor; ?>
        </select>

        <!-- Comorbidity -->
        <input type="text" name="comorbidity" placeholder="type comorbidity..." class="live-input mx-1 rounded"
            size="15">

        <!-- Asthma Classification -->
        <div id="classification-container" style="display: none;" class="mx-1">

            <select name="classification" id="classification" class="live-input mx-1 rounded" size="1">
                <option value="">Asthma Classification</option>
                <option value="1">Mild</option>
                <option value="2">Moderate</option>
                <option value="3">Severe</option>
            </select>
        </div>
        <input type="text" name="temperature" placeholder="temperature..." class="live-input mx-1 rounded" size="5">

        <input type="text" name="mode_admission" placeholder="Mode Admission" class="live-input mx-1 rounded" size="15">
        <input type="text" name="oxygene" placeholder="oxygene..." class="live-input mx-1 rounded" size="5">

        <!-- BG (Hidden by default) -->
        <div id="bg-container" style="display: none;" class="mx-1">
            <input type="text" name="bg" placeholder="BG" class="live-input mx-1 rounded" size="5">
        </div>

        <!-- More Inputs -->
        <input type="text" name="height" placeholder="Height" class="live-input mx-1 rounded" size="5">
        <input type="text" name="poids" placeholder="Poids" class="live-input mx-1 rounded" size="5">
        <input type="text" name="bmi" placeholder="BMI" class="live-input mx-1 rounded" size="5">

        <input type="number" name="systolic" placeholder="systolic" class="live-input mx-1 rounded" style="width: 80px;"
            max="999" oninput="if(this.value.length > 3) this.value = this.value.slice(0, 3);">
        <font size=+2>/</font>
        <input type="number" name="diastolic" placeholder="diastolic" class="live-input mx-1 rounded"
            style="width: 80px;" max="999" oninput="if(this.value.length > 3) this.value = this.value.slice(0, 3);">
        <input type="text" name="rate" placeholder="Heart Rate" class="live-input mx-1 rounded" size="5">
        <input type="text" name="raison" placeholder="Raison" class="live-input mx-1 rounded" size="15">
    </div>
</form>

<div id="preview"></div>

<script>
    document.querySelectorAll('.live-input').forEach(input => {
        input.addEventListener('blur', function() {
            const client_id = document.getElementById('client_id').value;
            const date = document.getElementById('date').value;
            if (!client_id || this.value.length < 1) return;
            const field = this.name;
            const value = this.value;
            // alert('Saving: ' + field + ' = ' + value + ' for client ' + client_id + ' on date ' + date);

            fetch(base_url + 'app/api/insert_ncds.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: new URLSearchParams({
                    client_id,
                    field,
                    value,
                    date
                })
            }).then(res => res.json()).then(data => {
                if (data.status === 'success') {
                    loadInsertedValues(client_id, date);
                }
            });
        });
    });

    document.addEventListener('change', function(event) {
        const target = event.target;
        if (target.matches('input[type="radio"], select')) {
            const client_id = document.getElementById('client_id').value;
            const date = document.getElementById('date').value;
            if (!client_id || !date) return;
            // alert('Change detected: ' + target.name + ' = ' + target.value + ' for client ' + client_id + ' on date ' + date);
            const field = target.name;
            const value = target.value;

            // console.log('Change detected:', client_id, field, value);

            fetch(base_url + 'app/api/insert_ncds.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: new URLSearchParams({
                    client_id,
                    field,
                    value,
                    date
                })
            }).then(res => res.json()).then(data => {
                if (data.status === 'success') {
                    loadInsertedValues(client_id, date);
                }
            });
        }
    });

    function loadInsertedValues(client_id, date = null) {
        fetch(base_url + `../app/api/fetch_ncds.php?client_id=${client_id}&date=${date || ''}`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                const mappings = {
                    zone: {
                        1: 'Z',
                        2: 'ZH',
                        3: 'HD'
                    },
                    case: {
                        1: 'NC',
                        2: 'AC'
                    },
                    diagnosis: {
                        1: 'Asthma',
                        2: 'Diabete',
                        3: 'Heart Failure',
                        4: 'Hypertension'
                    }
                };

                const today = new Date().toISOString().split('T')[0];
                let output = '';
                const usedMonths = new Set();

                data.forEach(d => {
                    const key = d.vitael.toLowerCase();
                    let value = d.value || d.comment || '';
                    const date = d.date;

                    // Handle special display for mois
                    if (key === 'mois' && d.mois !== null && d.mois !== undefined && d.mois !== 99) {
                        value = `Month ${d.mois}`;
                        usedMonths.add(parseInt(d.mois)); // Track used months
                    }

                    // Mapped display values
                    const displayValue = mappings[key]?.[d.value] || value;

                    // Lock BMI input
                    if (key === 'bmi') {
                        const bmiInput = document.querySelector('input[name="bmi"]');
                        if (bmiInput) {
                            bmiInput.value = value;
                            bmiInput.readOnly = true;
                            bmiInput.classList.add('bg-light');
                        }
                    }

                    // Lock Height input
                    if (key === 'height') {
                        const heightInput = document.querySelector('input[name="height"]');
                        if (heightInput) {
                            heightInput.value = value;
                            heightInput.readOnly = true;
                            heightInput.classList.add('bg-light');
                        }
                    }

                    // Set today's Poids
                    if (key === 'poids' && date === today) {
                        const poidsInput = document.querySelector('input[name="poids"]');
                        if (poidsInput) {
                            poidsInput.value = value;
                        }
                    }
                    // ...existing code...

                    // Auto-calculate BMI when height or poids changes
                    // ...existing code...

                    function calculateBMI() {
                        const poidsInput = document.querySelector('input[name="poids"]');
                        const heightInput = document.querySelector('input[name="height"]');
                        const bmiInput = document.querySelector('input[name="bmi"]');
                        const client_id = document.getElementById('client_id').value;
                        const date = document.getElementById('date').value;
                        const poids = parseFloat(poidsInput?.value);
                        const height = parseFloat(heightInput?.value);

                        if (poidsInput && heightInput && bmiInput && !isNaN(poids) && !isNaN(height) && height >
                            0) {
                            const bmi = (poids / ((height / 100) ** 2)).toFixed(2);
                            bmiInput.value = bmi;
                            bmiInput.readOnly = true;
                            bmiInput.classList.add('bg-light');

                            // Save BMI automatically
                            if (client_id && date) {
                                fetch(base_url + 'app/api/insert_ncds.php', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/x-www-form-urlencoded'
                                    },
                                    body: new URLSearchParams({
                                        client_id,
                                        field: 'bmi',
                                        value: bmi,
                                        date
                                    })
                                }).then(res => res.json()).then(data => {
                                    if (data.status === 'success') {
                                        loadInsertedValues(client_id, date);
                                    }
                                });
                            }
                        } else if (bmiInput) {
                            bmiInput.value = '';
                        }
                    }

                    // Only add listeners ONCE, outside loadInsertedValues
                    document.querySelector('input[name="poids"]').addEventListener('input', calculateBMI);
                    document.querySelector('input[name="height"]').addEventListener('input', calculateBMI);

                    // ...existing code...

                    // ...existing code...

                    // Display item preview
                    output += `
          <div class="d-flex justify-content-between align-items-center m-2 p-2 border rounded bg-light">
            <strong class="me-2">${d.vitael}:</strong>
            <span>${displayValue}</span>
          </div>
        `;
                });

                // Inject preview to DOM
                document.getElementById('preview').innerHTML = `<div class="m-2 d-flex flex-wrap">${output}</div>`;

                // Disable used mois in <select>
                const moisSelect = document.getElementById('mois');
                if (moisSelect) {
                    [...moisSelect.options].forEach(option => {
                        const val = parseInt(option.value);
                        if (!isNaN(val) && usedMonths.has(val)) {
                            option.disabled = true;
                            option.style.color = '#999';
                        }
                    });
                }
            });
    }


    const diagnosisSelect = document.getElementById('diagnosis');
    const classificationContainer = document.getElementById('classification-container');
    const classificationSelect = document.getElementById('classification');
    const bgContainer = document.getElementById('bg-container');
    const bgInput = document.querySelector('input[name="bg"]');

    diagnosisSelect.addEventListener('change', function() {
        const value = this.value;

        // Show/hide Asthma Classification
        if (value === '1') {
            classificationContainer.style.display = 'inline';
        } else {
            classificationContainer.style.display = 'none';
            classificationSelect.value = '';
        }

        // Show/hide BG input for Diabete
        if (value === '2') {
            bgContainer.style.display = 'inline';
        } else {
            bgContainer.style.display = 'none';
            bgInput.value = '';
        }
    });
</script>