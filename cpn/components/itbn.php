<center class="mt-4">
  <h5>ITBN</h5>

  <input type="date" class="form-control" id="itbn_date" name="itbn_date" required style="width: 250px; margin: auto;">
  <br>

  <label for="itbn">Yes
    <input type="radio" name="itbn" value="1" /></label>&nbsp;&nbsp;&nbsp;
  <label for="itbn">No
    <input type="radio" name="itbn" value="0" /></label>

  <div id="responseMessage" class="mt-3"></div>
</center>

<script>
  document.addEventListener("DOMContentLoaded", () => {
    const params = new URLSearchParams(window.location.search);
    const clientId = params.get('client_id');
    const dateField = document.getElementById('itbn_date');
    const radios = document.querySelectorAll('input[name="itbn"]');
    const msgDiv = document.getElementById('responseMessage');
    let saveTimer;

    // Validate client ID
    if (!clientId) {
      msgDiv.innerHTML = `<span style="color: red;">❌ Missing client ID in URL</span>`;
      dateField.disabled = true;
      radios.forEach(radio => radio.disabled = true);
      return;
    }

    // -------- Load Most Recent Saved Data --------
    function loadSavedData() {
      fetch(base_url + `../app/api/cpn/save_obstrestic.php?client_id=${clientId}`)
        .then(res => res.json())
        .then(data => {
          if (data.success && data.data) {
            const saved = data.data;
            if (saved.itbn_date) {
              dateField.value = saved.itbn_date;
            }
            if (saved.itbn !== undefined && saved.itbn !== null) {
              const selected = document.querySelector(`input[name="itbn"][value="${saved.itbn}"]`);
              if (selected) selected.checked = true;
            }
          }
        })
        .catch(() => {
          msgDiv.innerHTML = `<span style="color: red;">❌ Failed to load saved ITBN data.</span>`;
        });
    }

    // -------- Save Data --------
    function saveData() {
      const selectedRadio = document.querySelector('input[name="itbn"]:checked');
      const payload = {
        client_id: clientId,
        itbn_date: dateField.value,
        itbn: selectedRadio ? selectedRadio.value : ''
      };

      fetch(base_url + 'app/api/cpn/save_obstrestic.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(result => {
          if (result.success) {
            msgDiv.innerHTML = `<span style="color: green;">✅ ${result.message || 'Saved successfully.'}</span>`;
          } else {
            msgDiv.innerHTML = `<span style="color: red;">❌ ${result.message || 'Save failed.'}</span>`;
          }
        })
        .catch(() => {
          msgDiv.innerHTML = `<span style="color: red;">❌ Network error. Could not save data.</span>`;
        });
    }

    // -------- Auto-save with debounce --------
    dateField.addEventListener('change', () => {
      clearTimeout(saveTimer);
      saveTimer = setTimeout(saveData, 800);
    });

    radios.forEach(radio => {
      radio.addEventListener('change', () => {
        clearTimeout(saveTimer);
        saveTimer = setTimeout(saveData, 800);
      });
    });

    // Load recent data on page load
    loadSavedData();
  });
</script>