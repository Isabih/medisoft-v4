<form id="ncd-form">
  <div class="d-flex">
    <!-- Zone radios -->
    <input type="radio" name="zone" id="zone-z" value="1" class="mx-1" required>
    <label for="zone-z">Z</label>

    <input type="radio" name="zone" id="zone-hz" value="2" class="mx-1">
    <label for="zone-hz">HZ</label>

    <input type="radio" name="zone" id="zone-hd" value="3" class="mx-1">
    <label for="zone-hd">HD</label> ,&nbsp;&nbsp;

    <!-- Case radios -->
    <input type="radio" name="case" id="case-nc" value="1" class="mx-1">
    <label for="case-nc">NC</label>

    <input type="radio" name="case" id="case-ac" value="2" class="mx-1">
    <label for="case-ac">AC</label> ,&nbsp;&nbsp;

    <!-- Hidden Inputs -->
    <input type="hidden" name="date" id="date" value="<?= $date ?>" required>
    <input type="hidden" name="client_id" id="client_id" value="<?= $code ?>" required>

    <!-- Comorbidity -->
    <select name="diagnosis" id="diagnosis" class="live-input mx-1 rounded" size="1">
      <option value="">Select Diagnosis</option>
      <option value="1">Asthma</option>
      <option value="2">Diabete</option>
      <option value="3">Heart Failure</option>
      <option value="4">Hypertension</option>
    </select>
    <input type="text" name="comorbidity" placeholder="type comorbidity..." class="live-input mx-1 rounded" size="15">

    <!-- Asthma Classification -->
    <div id="classification-container" style="display: none;" class="mx-1">

      <select name="classification" id="classification" class="live-input mx-1 rounded" size="1">
        <option value="">Asthma Classification</option>
        <option value="1">Mild</option>
        <option value="2">Moderate</option>
        <option value="3">Severe</option>
      </select>
    </div>

    <input type="text" name="mode_admission" placeholder="Mode Admission" class="live-input mx-1 rounded" size="15">
    <input type="text" name="bmi" placeholder="BMI" class="live-input mx-1 rounded" size="5">
    <input type="text" name="oxygene" placeholder="oxygene..." class="live-input mx-1 rounded" size="5">

    <!-- BG (Hidden by default) -->
    <div id="bg-container" style="display: none;" class="mx-1">
      <input type="text" name="bg" placeholder="BG" class="live-input mx-1 rounded" size="5">
    </div>

    <!-- More Inputs -->
    <input type="text" name="height" placeholder="Height" class="live-input mx-1 rounded" size="5">
    <input type="text" name="poids" placeholder="Poids" class="live-input mx-1 rounded" size="5">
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
      if (!client_id || this.value.length < 1) return;
      const field = this.name;
      const value = this.value;

      fetch('http://localhost/hie/medisoft/app/api/insert_ncds.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: new URLSearchParams({
          client_id,
          field,
          value,
          date: document.getElementById('date').value
        })
      }).then(res => res.json()).then(data => {
        if (data.status === 'success') {
          loadInsertedValues(client_id);
        }
      });
    });
  });

  document.addEventListener('change', function(event) {
    const target = event.target;
    if (target.matches('input[type="radio"], select')) {
      const client_id = document.getElementById('client_id').value;
      const field = target.name;
      const value = target.value;

      console.log('Change detected:', client_id, field, value);

      fetch('http://localhost/hie/medisoft/app/api/insert_ncds.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: new URLSearchParams({
          client_id,
          field,
          value,
          date: document.getElementById('date').value
        })
      }).then(res => res.json()).then(data => {
        if (data.status === 'success') {
          loadInsertedValues(client_id);
        }
      });
    }
  });

  function loadInsertedValues(client_id) {
    fetch(`http://localhost/hie/medisoft/app/api/fetch_ncds.php?client_id=${client_id}`)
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

        const today = new Date().toISOString().split('T')[0]; // 'YYYY-MM-DD'

        let output = '';

        data.forEach(d => {
          const key = d.vitael.toLowerCase();
          const value = d.value || d.comment || '';
          const date = d.date;

          // Mapped values (for zone, case, comorbidity)
          let displayValue = mappings[key]?.[d.value] || value;

          // Always lock BMI/Height if any exist
          if (key === 'bmi') {
            const bmiInput = document.querySelector('input[name="bmi"]');
            if (bmiInput) {
              bmiInput.value = value;
              bmiInput.readOnly = true;
              bmiInput.classList.add('bg-light');
            }
          }

          if (key === 'height') {
            const heightInput = document.querySelector('input[name="height"]');
            if (heightInput) {
              heightInput.value = value;
              heightInput.readOnly = true;
              heightInput.classList.add('bg-light');
            }
          }

          // Set value for Poids (only if today)
          if (key === 'poids' && date === today) {
            const poidsInput = document.querySelector('input[name="poids"]');
            if (poidsInput) {
              poidsInput.value = value;
            }
          }

          // (Optional) also handle today’s BMI value (already locked though)
          if (key === 'bmi' && date === today) {
            const bmiInput = document.querySelector('input[name="bmi"]');
            if (bmiInput && !bmiInput.value) {
              bmiInput.value = value;
            }
          }

          // Preview display
          output += `
                    <div class="d-flex justify-content-between align-items-center m-2 p-2 border rounded bg-light">
                        <strong class="me-2">${d.vitael}:</strong>
                        <span>${displayValue}</span>
                    </div>
                `;
        });

        document.getElementById('preview').innerHTML = `<div class="m-2 d-flex flex-wrap">${output}</div>`;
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