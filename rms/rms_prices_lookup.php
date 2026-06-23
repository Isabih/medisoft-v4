<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <title>Prices Lookup</title>
  <style>
    tr:hover { border: 1px solid #F00; }
    .button{ border:hidden; display:inline-block; border-radius:4px; background-color:#069; color:#FFF; padding:7px; cursor:pointer; }
    .test:hover{ background-color:#F4F4F4; }
    input { border:1px solid #069; height:18px; padding:4px 8px; font-size:14px; }
    select { border:1px solid #069; height:28px; padding:4px 8px; font-size:14px; }
    table { border-collapse:collapse; }
    td { padding:6px; }
    .small { width:140px; }
    .num { width:100px; }
    .result { margin-top:12px; padding:8px; border:1px solid #DDD; }
  </style>
</head>
<body>
  <?php include(__DIR__ . '/../link.php'); ?>
  <div>
    <em><b>PRICES LOOKUP</b></em>
    <hr />
    <form id="pricesForm">
      <table>
        <tr>
          <td>Facility ID:</td>
          <td><input type="text" name="facilityId" id="facilityId" required class="small form-control" /></td>
        </tr>
        <tr>
          <td>Program:</td>
          <td>
            <select id="program" name="program" class="form-control">
              <option value="CA">CA</option>
              <option value="CB">CB</option>
              <option value="CP">CP</option>
              <option value="OTHER">OTHER</option>
            </select>
          </td>
        </tr>
      </table>

      <hr />

      <div>
        <strong>NPC Codes</strong>
        <table id="codesTable" style="width:100%; margin-top:8px;">
          <tr style="text-align: left;">
            <th>Item Name</th>
            <th>NPC Code</th>
            <th>Action</th>
          </tr>
          <tr class="codeRow">
            <td style="position:relative;">
              <input type="text" name="itemName[]" class="itemName small form-control" placeholder="Type item name..." autocomplete="off" style="width: 600px !important" required />
              <ul class="autocomplete-list" style="position:absolute; top:100%; left:0; width:600px !important; max-height:200px; overflow-y:auto; background:white; border:1px solid #069; list-style:none; padding:0; margin:0; display:none; z-index:1000;"></ul>
            </td>
            <td><input type="text" name="npcCode[]" class="npc form-control" disabled /></td>
            <td><button type="button" class="btn btn-danger removeBtn">Remove</button></td>
          </tr>
        </table>
        <hr>
        <p>
          <button type="button" id="addCode" class="btn btn-primary">Add Item</button>
          <button type="submit" id="lookupBtn" class="button"><span>Get Prices</span></button>
        </p>
      </div>

    </form>

    <div id="status" class="result"></div>
  </div>

  <script>
    // const BASE_URL = 'http://197.243.23.190:8089'; // Testing
    const BASE_URL = 'http://197.243.23.190:9099'; //Production

    function checkAuth() {
      const token = localStorage.getItem('jwt_token');
      if (!token) {
        window.location.href = 'rms_api_login.php';
        return null;
      }
      return token;
    }

    (function(){
      const token = checkAuth();
      if (!token) return;

      const addCode = document.getElementById('addCode');
      const codesTable = document.getElementById('codesTable');
      const pricesForm = document.getElementById('pricesForm');
      const lookupBtn = document.getElementById('lookupBtn');
      const statusEl = document.getElementById('status');

      addCode.addEventListener('click', () => {
        const tr = document.createElement('tr');
        tr.className = 'codeRow';
        tr.innerHTML = `<td style="position:relative;">
                          <input type="text" name="itemName[]" class="itemName small form-control" placeholder="Type item name..." autocomplete="off"  style="width: 600px !important" required />
                          <ul class="autocomplete-list" style="position:absolute; top:100%; left:0; width:600px !important; max-height:200px; overflow-y:auto; background:white; border:1px solid #069; list-style:none; padding:0; margin:0; display:none; z-index:1000;"></ul>
                        </td>`+
                       '<td><input type="text" name="npcCode[]" class="npc form-control" disabled /></td>'+ 
                       '<td><button type="button" class="btn btn-danger removeBtn">Remove</button></td>';
        codesTable.appendChild(tr);
        setupAutocomplete(tr.querySelector('.itemName'));
      });

      codesTable.addEventListener('click', (e) => {
        if (e.target && e.target.classList.contains('removeBtn')) {
          const row = e.target.closest('tr');
          if (row) row.remove();
        }
      });

      function setupAutocomplete(inputEl) {
        inputEl.addEventListener('input', async (e) => {
          const row = inputEl.closest('tr');
          const listEl = row.querySelector('.autocomplete-list');
          const searchVal = inputEl.value.trim();
          const program = document.getElementById('program').value.trim();

          if (!searchVal || !program) {
            listEl.style.display = 'none';
            return;
          }

          try {
            const resp = await fetch('search_products.php?program=' + encodeURIComponent(program) + '&search=' + encodeURIComponent(searchVal));
            const results = await resp.json();

            if (Array.isArray(results) && results.length > 0) {
              listEl.innerHTML = results.map(p =>
                `<li style="padding:8px; cursor:pointer; border-bottom:1px solid #ddd;" data-npc="${p.npc_code}" data-desc="${p.material_description}">${p.material_description}</li>`
              ).join('');
              listEl.style.display = 'block';
            } else {
              listEl.style.display = 'none';
            }
          } catch (err) {
            console.error('Autocomplete error:', err);
            listEl.style.display = 'none';
          }
        });
      }

      document.addEventListener('click', (e) => {
        const li = e.target.closest('li');
        if (li && li.parentElement && li.parentElement.classList.contains('autocomplete-list')) {
          const row = li.closest('tr');
          const inputEl = row.querySelector('.itemName');
          const npcInput = row.querySelector('.npc');
          inputEl.value = li.dataset.desc || '';
          npcInput.value = li.dataset.npc || '';
          row.querySelector('.autocomplete-list').style.display = 'none';
          return;
        }

        if (!e.target.closest('.autocomplete-list') && !e.target.closest('.itemName')) {
          document.querySelectorAll('.autocomplete-list').forEach(list => list.style.display = 'none');
        }
      });

      document.querySelectorAll('.itemName').forEach(el => setupAutocomplete(el));

      pricesForm.addEventListener('submit', function(ev){
        ev.preventDefault();
        statusEl.textContent = '';
        statusEl.innerHTML = '';

        const facilityId = document.getElementById('facilityId').value.trim();
        const program = document.getElementById('program').value;

        if (!facilityId) { alert('Facility ID is required'); return; }

        const rows = Array.from(document.querySelectorAll('.codeRow'));
        const codes = rows.map(r => ({
          itemName: r.querySelector('.itemName').value.trim(),
          npcCode: r.querySelector('.npc').value.trim()
        })).filter(v => v.itemName && v.npcCode);

        if (codes.length === 0) { alert('Add at least one item and select it from the list'); return; }

        const payload = { facilityId: facilityId, program: program, npcCodes: codes.map(c => c.npcCode) };

        lookupBtn.disabled = true;
        lookupBtn.textContent = 'Querying...';

        fetch('api_prices_proxy.php', {
          method: 'POST',
          headers: { 
            'Content-Type': 'application/json',
            'Authorization': 'Bearer ' + token
          },
          body: JSON.stringify(payload)
        }).then(async (resp) => {
          const body = await resp.json().catch(()=>null);
          if (resp.status === 200 && body) {
            const matched = body.matchedPrices || [];
            const unmatched = body.unmatchedNpcCodes || [];
            let html = '';
            if (matched.length) {
              html += '<strong>Matched Prices:</strong><ul>' + matched.map(m => '<li>'+m.npcCode+': '+m.materialDescription + ' - <b style="color:#007bff;">' + m.sellingPrice+' Rwf</b></li>').join('') + '</ul>';
            } else {
              html += '<strong>No matched prices returned.</strong>';
            }
            if (unmatched.length) {
              html += '<strong> Unmatched NPC Codes:</strong><br>' + unmatched.join(', ');
            }
            statusEl.innerHTML = html;
          } else if (resp.status === 400) {
            statusEl.textContent = (body && body.error) ? body.error : 'Bad Request';
          } else if (resp.status === 401) {
            localStorage.removeItem('jwt_token');
            window.location.href = 'rms_api_login.php';
          } else {
            statusEl.textContent = (body && (body.message||body.error)) ? (body.message||body.error) : ('Unexpected response: '+resp.status);
          }
        }).catch(err => {
          statusEl.textContent = 'Network error: ' + err;
        }).finally(() => {
          lookupBtn.disabled = false;
          lookupBtn.textContent = 'Get Prices';
        });
      });
    })();
  </script>
</body>
</html>
