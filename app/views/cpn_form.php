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
    <input type="text" name="rate" placeholder="Heart Rate" class="live-input mx-1 rounded" size="6">
    <!-- <input type="text" name="raison" placeholder="Raison" class="live-input mx-1 rounded" size="15"> -->
  </div>
</form>

<div id="preview"></div>

<script>
  // Listen for input blur to save data
  document.querySelectorAll('.live-input').forEach(input => {
    input.addEventListener('blur', function() {
      const client_id = document.getElementById('client_id').value;
      const date = document.getElementById('date').value;
      if (!client_id || this.value.length < 1) return;
      const field = this.name;
      const value = this.value;

      fetch(base_url + 'app/api/insert_cpn.php', {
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

  // Listen for changes in select or radio inputs
  document.addEventListener('change', function(event) {
    const target = event.target;
    if (target.matches('input[type="radio"], select')) {
      const client_id = document.getElementById('client_id').value;
      const date = document.getElementById('date').value;
      if (!client_id || !date) return;

      const field = target.name;
      const value = target.value;

      fetch(base_url + 'app/api/insert_cpn.php', {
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

  // Function to load inserted values and display them
  function loadInsertedValues(client_id, date = null) {
    fetch(base_url + `../app/api/fetch_cpn.php?client_id=${client_id}&date=${date || ''}`, {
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
          }
        };

        const today = new Date().toISOString().split('T')[0];
        let output = '';
        const usedMonths = new Set();

        data.forEach(d => {
          const key = d.vitael.toLowerCase();
          let value = d.value || d.comment || '';
          const date = d.date;

          // Mapped display values
          const displayValue = mappings[key]?.[d.value] || value;

          // Unlock Height input for editing
          if (key === 'height') {
            const heightInput = document.querySelector('input[name="height"]');
            if (heightInput) {
              heightInput.value = value;
              heightInput.readOnly = false; // Unlock the field for editing
              heightInput.classList.remove('bg-light'); // Optional: remove background color if any
            }
          }

          // Set today's Poids
          if (key === 'poids' && date === today) {
            const poidsInput = document.querySelector('input[name="poids"]');
            if (poidsInput) {
              poidsInput.value = value;
            }
          }

          // Display the inserted values preview
          output += `
          <div class="d-flex justify-content-between align-items-center m-2 p-2 border rounded bg-light">
            <strong class="me-2">${d.vitael}:</strong>
            <span>${displayValue}</span>
          </div>
        `;
        });

        // Inject preview to DOM
        document.getElementById('preview').innerHTML = `<div class="m-2 d-flex flex-wrap">${output}</div>`;

        // Disable used months in <select> if necessary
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
</script>