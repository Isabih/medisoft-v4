<center class="mt-4"> 
  <h5>ITBN</h5>

  <input type="date" class="form-control" id="itbn_date" name="itbn_date"  required style="width: 250px; margin: auto;">
  <br>

  Yes
  <input type="radio" name="itbn" value="1" /> &nbsp;&nbsp;&nbsp;
  No
  <input type="radio" name="itbn" value="0" />

  <div id="responseMessage" class="mt-3"></div>
</center>

<script>
// Get client_id from URL
function getClientId() {
  const params = new URLSearchParams(window.location.search);
  return params.get('client_id');
}

// Send data to api file
async function submitData() {
  const client_id = getClientId();
  const itbn_date = document.getElementById('itbn_date').value;
  const itbnRadios = document.querySelectorAll('input[name="itbn"]');
  let itbn = '';

  itbnRadios.forEach(radio => {
    if (radio.checked) itbn = radio.value;
  });

  if (!client_id || (!itbn_date && itbn === '')) return;

  try {
    const response = await fetch('http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        client_id,
        itbn,
        itbn_date
      })
    });

    const result = await response.json();
    const msgDiv = document.getElementById('responseMessage');

    if (result.success) {
      msgDiv.innerHTML = `<span style="color: green;">${result.message || 'Saved successfully.'}</span>`;
    } else {
      msgDiv.innerHTML = `<span style="color: red;">${result.message || 'Save failed.'}</span>`;
    }
  } catch (err) {
    document.getElementById('responseMessage').innerHTML = `<span style="color: red;">Error submitting data.</span>`;
  }
}

// Trigger submission when any input changes
document.getElementById('itbn_date').addEventListener('change', submitData);
document.querySelectorAll('input[name="itbn"]').forEach(radio => {
  radio.addEventListener('change', submitData);
});
</script>
