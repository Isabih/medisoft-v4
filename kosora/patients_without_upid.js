function editPatient(data) {
  for (const key in data) {
    const el = document.getElementById(key);
    if (el) el.value = data[key];
  }
  new bootstrap.Modal(document.getElementById('patientModal')).show();
}

document.getElementById('patientForm').onsubmit = async function (e) {
  e.preventDefault();
  const formData = new FormData(this);
  const res = await fetch('update_patient.php', {
    method: 'POST',
    body: formData
  });
  const msg = await res.text();
  alert(msg);
  location.reload();
};

function liveSearch(inputId, tableId) {
  const input = document.getElementById(inputId);
  const table = document.getElementById(tableId);
  input.addEventListener('input', function () {
    const term = this.value.toLowerCase();
    const rows = table.getElementsByTagName('tr');
    for (let row of rows) {
      const text = row.innerText.toLowerCase();
      row.style.display = text.includes(term) ? '' : 'none';
    }
  });
}

liveSearch('searchNoUpid', 'tableNoUpid');
