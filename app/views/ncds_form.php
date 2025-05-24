<form id="ncd-form">
  <div class="d-flex">
    <input type="radio" name="zone" id="zone" value="Z" class="mx-1" required>
    <label for="zone">Z</label>
    <input type="radio" name="zone" id="zone" value="HZ" class="mx-1">
    <label for="zone">HZ</label>
    <input type="radio" name="zone" id="zone" value="HD" class="mx-1">
    <label for="zone">HD</label> ,
    <!-- radio button for NC,AC and this considered case  -->
    <input type="radio" name="case" id="case" value="NC" class="mx-1">
    <label for="case">NC</label>
    <input type="radio" name="case" id="case" value="AC" class="mx-1">
    <label for="case">AC</label> ,&nbsp;&nbsp;

    <input type="hidden" name="date" id="date" placeholder="Date" class="live-input mx-1" value="<?= $date ?>" required>
    <input type="hidden" name="client_id" id="client_id" value="<?= $code ?>" required>

    <select name="comorbidity" id="comorbidity" class="live-input mx-1 rounded" size="1">
      <option value="">Comorbidity</option>
      <option value="1">Diabete</option>
      <option value="2">Asthma</option>
    </select>
    <input type="text" name="mode_admission" placeholder="Mode Admission" class="live-input mx-1 rounded" size="15">
    <input type="text" name="BMI" placeholder="BMI" class="live-input mx-1 rounded" size="5">
    <input type="text" name="Height" placeholder="Height" class="live-input mx-1 rounded" size="5">
    <input type="text" name="Poids" placeholder="Poids" class="live-input mx-1 rounded" size="5">
    <input type="text" name="Pressure" placeholder="Pressure (e.g., 120/80)" class="live-input mx-1 rounded" size="10">
    <input type="text" name="Rate" placeholder="Rate" class="live-input mx-1 rounded" size="5">
    <input type="text" name="Raison" placeholder="Raison" class="live-input mx-1 rounded" size="15">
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