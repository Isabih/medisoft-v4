<form id="ncd-form">
  <div class="d-flex">
<!-- Corrected Zone radios -->
<input type="radio" name="zone" id="zone-z" value="Z" class="mx-1" required>
<label for="zone-z">Z</label>

<input type="radio" name="zone" id="zone-hz" value="HZ" class="mx-1">
<label for="zone-hz">HZ</label>

<input type="radio" name="zone" id="zone-hd" value="HD" class="mx-1">
<label for="zone-hd">HD</label> ,&nbsp;&nbsp;

<!-- Corrected Case radios -->
<input type="radio" name="case" id="case-nc" value="NC" class="mx-1">
<label for="case-nc">NC</label>

<input type="radio" name="case" id="case-ac" value="AC" class="mx-1">
<label for="case-ac">AC</label> ,&nbsp;&nbsp;


    <input type="hidden" name="date" id="date" placeholder="Date" class="live-input mx-1" value="<?= $date ?>" required>
    <input type="hidden" name="client_id" id="client_id" value="<?= $code ?>" required>

    <select name="comorbidity" id="comorbidity" class="live-input mx-1 rounded" size="1">
      <option value="">Comorbidity</option>
      <option value="1">Diabete</option>
      <option value="2">Asthma</option>
    </select>
    <select name="classification" id="classification" class="live-input mx-1 rounded" size="1">
      <option value="">Asthma Classification</option>
      <option value="1">Mild  </option>
      <option value="2">Moderate </option>
      <option value="3">Severe </option>
    </select>
    <input type="text" name="mode_admission" placeholder="Mode Admission" class="live-input mx-1 rounded" size="15">
    <input type="text" name="bmi" placeholder="BMI" class="live-input mx-1 rounded" size="5">
    <input type="text" name="bg" placeholder="BG " class="live-input mx-1 rounded" size="5">
    <input type="text" name="hba1c" placeholder="HbA1C " class="live-input mx-1 rounded" size="5">
    <input type="text" name="height" placeholder="Height" class="live-input mx-1 rounded" size="5">
    <input type="text" name="poids" placeholder="Poids" class="live-input mx-1 rounded" size="5">
    <input type="number" name="systolic" placeholder="systolic" class="live-input mx-1 rounded" style="width: 80px;" max="999" oninput="if(this.value.length > 3) this.value = this.value.slice(0, 3);">
    <font size=+2>/</font>
    <input type="number" name="diastolic" placeholder="diastolic" class="live-input mx-1 rounded" style="width: 80px;" max="999" oninput="if(this.value.length > 3) this.value = this.value.slice(0, 3);">
    <input type="text" name="rate" placeholder="Rate" class="live-input mx-1 rounded" size="5">
    <input type="text" name="raison" placeholder="Raison" class="live-input mx-1 rounded" size="15">
  </div>
</form>

<div id="preview"></div>

<script>
  document.querySelectorAll('.live-input').forEach(input => {
    input.addEventListener('keyup', function() {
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

  document.querySelectorAll('input[type="radio"], select').forEach(input => {
    input.addEventListener('change', function() {
      const client_id = document.getElementById('client_id').value;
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


  function loadInsertedValues(client_id) {
    fetch(`http://localhost/hie/medisoft/app/api/fetch_ncds.php?client_id=${client_id}`)
      .then(res => res.json())
      .then(data => {
        const output = data.map(d =>
          `<div class="d-flex justify-content-between align-items-center m-2 p-2 border rounded bg-light">
           <strong class="me-2">${d.vitael}:</strong>
           <span>${d.value || d.comment}</span>
          </div>`
        ).join('');

        document.getElementById('preview').innerHTML = `
        <div class="m-2 d-flex">${output}</div>
      `;
      });
  }
</script>