<form id="ncd-form">
  <div class="d-flex">
    <label><input type="radio" name="mode_admission" value="OPD" checked> OPD</label>
    <label><input type="radio" name="mode_admission" value="IPD"> IPD</label>
    <label><input type="checkbox" name="comorbidity[]" value="HTN"> HTN</label>
    <label><input type="checkbox" name="comorbidity[]" value="Asthma"> Asthma</label>

    <input type="hidden" name="client_id" id="client_id" value="<?= $code ?>" required>
    <!-- mode admission  -->
    <input type="text" name="mode_admission" placeholder="Mode Admission" class="live-input mx-1">
    <input type="text" name="BMI" placeholder="BMI" class="live-input mx-1">
    <input type="text" name="Height" placeholder="Height" class="live-input mx-1">
    <input type="text" name="Poids" placeholder="Poids" class="live-input mx-1">
    <input type="text" name="Pressure" placeholder="Pressure (e.g., 120/80)" class="live-input mx-1">
    <input type="text" name="Rate" placeholder="Rate" class="live-input mx-1">
    <input type="text" name="Raison" placeholder="Raison" class="live-input mx-1">
  </div>
</form>

<div id="preview"></div>

<script>
  document.querySelectorAll('.live-input').forEach(input => {
    input.addEventListener('keyup', function() {
      const client_id = document.getElementById('client_id').value;
      if (!client_id || this.value.length < 2) return;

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
          value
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