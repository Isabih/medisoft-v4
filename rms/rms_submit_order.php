<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <title>Submit Order</title>
  <style>
    tr:hover { border: 1px solid #F00; }
    .button{ border:hidden; display:inline-block; border-radius:4px; background-color:#069; color:#FFF; padding:7px; cursor:pointer; }
    .test:hover{ background-color:#F4F4F4; }
    input, select { border:1px solid #069; height:18px; padding:4px 8px; font-size:14px; width: 150px !important; }
    table { border-collapse:collapse; }
    td { padding:6px; }
    .small { width:120px; }
    .num { width:80px; }
  </style>
</head>
<body>
  <?php 
    include(__DIR__ . '/../link.php'); 
    $fosa = mysqli_query($link,"SELECT fosaid FROM address");
    if (!$fosa) { die('Query preparation failed: ' . mysqli_error($link)); }
    while ($row = mysqli_fetch_assoc($fosa)) {
        $fosaId = $row['fosaid'];
        // echo 'FOSA ID: ' . $fosaId . '<br>';
    }
    $query = mysqli_query($link,"SELECT id, order_number FROM purchase_orders ORDER BY id DESC LIMIT 1");
    if (!$query) { die('Query preparation failed: ' . mysqli_error($link)); }
    while ($row = mysqli_fetch_assoc($query)) {
        $orderNo = $row['order_number'];
        // echo $orderNo . ' Nice<br>';
    }
    $ord = explode('-', $orderNo);
    $newOrderNo = 'ORD-' . $fosaId . '-' . ($ord[2] + 1);
    // echo $newOrderNo;
  ?>
  <div>
    <em><b>PURCHASE ORDER</b></em>
    <hr />
    <form id="orderForm">
      <table>
        <tr>
          <td>Date:</td>
          <td><input type="date" class="form-control" name="date" id="date" value="<?php echo date('Y-m-d') ?>" /></td>
        </tr>
        <tr>
          <td>Order Number:</td>
          <td><input type="text" name="orderNumber" id="orderNumber" required class="small form-control" value="<?= $newOrderNo; ?>" disabled/></td>
        </tr>
        <tr>
          <td>Facility ID:</td>
          <td><input type="text" name="facilityId" id="facilityId" required class="small form-control" value="<?= $fosaId; ?>" disabled/></td>
        </tr>
        <tr>
          <td>Program:</td>
          <td>
            <select id="program" name="program" required class="small form-control p-2" style="width:170px !important;height:30px;">
              <option value="">--Select--</option>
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
        <strong>Order Details</strong>
        <table id="detailsTable" style="width:100%; margin-top:8px;">
          <tr style="text-align: left;">
            <th>Item</th>
            <th>NPC Code</th>
            <th>Quantity</th>
            <th>Price</th>
            <th>Action</th>
          </tr>
          <tr class="detailRow">
            <td style="position:relative;">
              <input type="text" name="itemName[]" class="itemName small form-control" style="width:300px;height:30px;" placeholder="Search item..." autocomplete="off" required />
              <input type="hidden" name="npcCode[]" class="npc form-control" />
              <ul class="autocomplete-list" style="position:absolute; top:100%; left:0; width:300px; max-height:200px; overflow-y:auto; background:white; border:1px solid #069; list-style:none; padding:0; margin:0; display:none; z-index:1000;"></ul>
            </td>
            <td><input type="text" name="itemCode[]" class="item num form-control" style="width:100px;" readonly required disabled/></td>
            <td><input type="number" name="quantity[]" class="qty num form-control" min="1" value="1" style="width:30px;" required /></td>
            <td><input type="text" name="price[]" class="price num form-control" style="width:50px;" readonly required disabled/></td>
            <td><button type="button" class="btn btn-danger removeBtn">X</button></td>
          </tr>
        </table>
        <hr>
        <div id="totalAmount" style="margin-top:10px; font-weight:bold;">Total Amount: 0.00 Rwf</div>
        <p>
          <button type="button" id="addItem" class="btn btn-primary">Add Item</button>
          <button type="button" id="saveDraftBtn" class="btn btn-secondary">Save Draft</button>
          <button type="submit" id="sendBtn" class="btn btn-success"><span>Send Order</span></button>
        </p>
      </div>
    </form>

    <div id="status" style="margin-top:12px;color:#069;"></div>
  </div>

  <script>
    const BASE_URL = 'http://197.243.23.190:8089';
    let products = [];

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

      const addItem = document.getElementById('addItem');
      const saveDraftBtn = document.getElementById('saveDraftBtn');
      const detailsTable = document.getElementById('detailsTable');
      const orderForm = document.getElementById('orderForm');
      const sendBtn = document.getElementById('sendBtn');
      const statusEl = document.getElementById('status');
      const programSelect = document.getElementById('program');

      programSelect.addEventListener('change', (e) => {
        
      });

      addItem.addEventListener('click', () => {
        const tr = document.createElement('tr');
        tr.className = 'detailRow';
        tr.innerHTML = `<td style="position:relative;">
                          <input type="text" name="itemName[]" class="itemName small" style="width:300px;height:30px;" placeholder="Search item..." autocomplete="off" required />
                          <input type="hidden" name="npcCode[]" class="npc" />
                          <ul class="autocomplete-list" style="position:absolute; top:100%; left:0; width:300px; max-height:200px; overflow-y:auto; background:white; border:1px solid #069; list-style:none; padding:0; margin:0; display:none; z-index:1000;"></ul>
                        </td>`+
                        '<td><input type="text" name="itemCode[]" class="item num" style="width:100px;" readonly required disabled/></td>'+
                        '<td><input type="number" name="quantity[]" class="qty num" min="1" value="1" style="width:30px;" required /></td>'+
                       '<td><input type="text" name="price[]" class="price num" style="width:50px;" readonly required disabled/></td>'+
                       '<td><button type="button" class="btn btn-danger removeBtn">X</button></td>';
        detailsTable.appendChild(tr);
        setupAutocomplete(tr.querySelector('.itemName'));
        calculateTotal();
      });

      saveDraftBtn.addEventListener('click', () => {
        saveOrder('draft');
      });

      // Load draft on page load
      loadDraft();

      detailsTable.addEventListener('click', (e) => {
        if (e.target && e.target.classList.contains('removeBtn')) {
          const row = e.target.closest('tr');
          if (row) row.remove();
        }
      });

      function calculateTotal() {
        const rows = Array.from(document.querySelectorAll('.detailRow'));
        let total = 0;
        rows.forEach(r => {
          const qty = parseFloat(r.querySelector('.qty').value) || 0;
          const price = parseFloat(r.querySelector('.price').value) || 0;
          total += qty * price;
        });
        document.getElementById('totalAmount').textContent = 'Total Amount: ' + total.toFixed(2) + ' Rwf';
      }

      function setupAutocomplete(inputEl) {
        inputEl.addEventListener('input', async (e) => {
          const row = inputEl.closest('tr');
          const listEl = row.querySelector('.autocomplete-list');
          const searchVal = e.target.value.trim();
          const program = document.getElementById('program').value.trim();
          
          if (!searchVal || !program) {
            listEl.style.display = 'none';
            return;
          }
          
          try {
            const resp = await fetch('search_products.php?program=' + encodeURIComponent(program) + '&search=' + encodeURIComponent(searchVal));
            const results = await resp.json();
            
            if (results.length > 0) {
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
      
      function fetchPrice(npcCode, row) {
        const facilityId = document.getElementById('facilityId').value.trim();
        const program = document.getElementById('program').value.trim();
        const priceInput = row.querySelector('.price');
        const itemCodeInput = row.querySelector('.item');
        
        if (!npcCode || !facilityId || !program) return;
        
        const payload = { facilityId, program, npcCodes: [npcCode] };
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
            if (matched.length > 0) {
              priceInput.value = matched[0].sellingPrice;
              itemCodeInput.value = matched[0].npcCode;
            } else {
              priceInput.value = body.message || 'No price found';
            }
          } else {
            priceInput.value = '';
            itemCodeInput.value = '';
          }
          calculateTotal();
        }).catch(() => {
          priceInput.value = '';
          itemCodeInput.value = '';
          calculateTotal();
        });
      }
      
      document.addEventListener('click', (e) => {
        if (e.target.closest('.autocomplete-list') && e.target.closest('li')) {
          const li = e.target.closest('li');
          const npcCode = li.dataset.npc;
          const desc = li.dataset.desc;
          const row = li.closest('tr');
          const inputEl = row.querySelector('.itemName');
          const npcInput = row.querySelector('.npc');
          
          inputEl.value = desc;
          npcInput.value = npcCode;
          row.querySelector('.autocomplete-list').style.display = 'none';
          
          fetchPrice(npcCode, row);
        } else if (!e.target.closest('.autocomplete-list') && !e.target.closest('.itemName')) {
          document.querySelectorAll('.autocomplete-list').forEach(list => list.style.display = 'none');
        }
      });
      
      document.addEventListener('input', (e) => {
        if (e.target.classList.contains('qty')) {
          calculateTotal();
        }
      });

      orderForm.addEventListener('submit', function(ev){
        ev.preventDefault();
        statusEl.textContent = '';
        const orderNumber = document.getElementById('orderNumber').value.trim();
        const facilityId = document.getElementById('facilityId').value.trim();
        const program = document.getElementById('program').value.trim();
        const date = document.getElementById('date').value;

        if (!facilityId) { alert('Facility ID is required'); return; }
        if (!orderNumber) { alert('Order Number is required'); return; }
        if (!program) { alert('Program is required'); return; }

        const rows = Array.from(document.querySelectorAll('.detailRow'));
        const orderDetails = rows.map(r => {
          const npc = r.querySelector('.npc').value.trim();
          const qty = parseInt(r.querySelector('.qty').value, 10) || 0;
          const price = (r.querySelector('.price').value || '0').toString();
          return { npcCode: npc, itemName: r.querySelector('.itemName').value.trim(), quantity: qty, price: price };
        }).filter(d => d.npcCode && d.quantity > 0);

        if (orderDetails.length === 0) { alert('Add at least one order item'); return; }

        sendBtn.disabled = true;
        sendBtn.textContent = 'Sending...';

        // Save order to database with 'submitted' status
        const totalAmount = parseFloat(document.getElementById('totalAmount').textContent.replace(/[^0-9.-]+/g,"")) || 0;
        const savePayload = { orderNumber: orderNumber, facilityId: facilityId, program: program, date: date, status: 'submitted', orderDetails: orderDetails, totalAmount: totalAmount };
        
        fetch('save_order.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(savePayload)
        }).then(async (resp) => {
          // After saving, proceed with sending to API
          const payload = { orderNumber: orderNumber, facilityId: facilityId, program: program, orderDetails: orderDetails };
          
          return fetch('api_submit_order_proxy.php', {
            method: 'POST',
            headers: { 
              'Content-Type': 'application/json',
              'Authorization': 'Bearer ' + token
            },
            body: JSON.stringify(payload)
          });
        }).then(async (resp) => {
          const body = await resp.json().catch(()=>null);
          if (resp.status === 200) {
            statusEl.textContent = 'Order received and successfully transmitted upstream.';
            updateOrderStatus(orderNumber, 'submitted');
          } else if (resp.status === 207) {
            statusEl.textContent = 'Order received and saved, but upstream transmission failed.';
          } else if (resp.status === 400) {
            statusEl.textContent = (body && body.error) ? body.error : 'Bad Request';
          } else if (resp.status === 401) {
            localStorage.removeItem('jwt_token');
            window.location.href = 'rms_api_login.php';
          } else if (resp.status === 500) {
            statusEl.textContent = (body && body.message) ? body.message : 'Server error during processing.';
          } else {
            statusEl.textContent = (body && (body.message||body.error)) ? (body.message||body.error) : ('Unexpected response: '+resp.status);
          }
        }).catch(err => {
          statusEl.textContent = 'Network error: ' + err;
        }).finally(() => {
          sendBtn.disabled = false;
          sendBtn.textContent = 'Send Order';
        });
      });      // Setup autocomplete for initial row
      document.querySelectorAll('.itemName').forEach(el => setupAutocomplete(el));
            calculateTotal();

      function saveOrder(status) {
        const orderNumber = document.getElementById('orderNumber').value.trim();
        const facilityId = document.getElementById('facilityId').value.trim();
        const program = document.getElementById('program').value.trim();
        const date = document.getElementById('date').value;

        if (!facilityId) { alert('Facility ID is required'); return; }
        if (!orderNumber) { alert('Order Number is required'); return; }
        if (!program) { alert('Program is required'); return; }

        const rows = Array.from(document.querySelectorAll('.detailRow'));
        const orderDetails = rows.map(r => {
          const npc = r.querySelector('.npc').value.trim();
          const qty = parseInt(r.querySelector('.qty').value, 10) || 0;
          const price = parseFloat(r.querySelector('.price').value) || 0;
          return { npcCode: npc, itemName: r.querySelector('.itemName').value.trim(), quantity: qty, price: price };
        }).filter(d => d.npcCode && d.quantity > 0);

        if (orderDetails.length === 0) { alert('Add at least one order item'); return; }

        const totalAmount = parseFloat(document.getElementById('totalAmount').textContent.replace(/[^0-9.-]+/g,"")) || 0;
        const payload = { orderNumber: orderNumber, facilityId: facilityId, program: program, date: date, status: status, orderDetails: orderDetails, totalAmount: totalAmount }; 

        saveDraftBtn.disabled = true;
        saveDraftBtn.textContent = 'Saving...';

        fetch('save_order.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        }).then(async (resp) => {
          const body = await resp.json().catch(()=>null);
          if (resp.status === 200 && body.success) {
            statusEl.textContent = 'Draft saved successfully.';
          } else {
            statusEl.textContent = (body && body.error) ? body.error : 'Failed to save draft';
          }
        }).catch(err => {
          statusEl.textContent = 'Network error: ' + err;
        }).finally(() => {
          saveDraftBtn.disabled = false;
          saveDraftBtn.textContent = 'Save Draft';
        });
      }

      function loadDraft() {
        fetch('save_order.php')
        .then(async (resp) => {
          const drafts = await resp.json().catch(()=>[]);
          if (drafts.length > 0) {
            // Load the most recent draft
            const draft = drafts[0];
            document.getElementById('orderNumber').value = draft.orderNumber;
            document.getElementById('facilityId').value = draft.facilityId;
            document.getElementById('program').value = draft.program;
            document.getElementById('date').value = draft.date;

            // Clear existing rows except header
            const tbody = detailsTable.querySelectorAll('tr.detailRow');
            tbody.forEach(tr => tr.remove());

            // Add draft items
            draft.orderDetails.forEach(item => {
              const tr = document.createElement('tr');
              tr.className = 'detailRow';
              tr.innerHTML = `<td style="position:relative;">
                                <input type="text" name="itemName[]" class="itemName small" style="width:300px;height:30px;" value="${item.itemName}" autocomplete="off" required />
                                <input type="hidden" name="npcCode[]" class="npc" value="${item.npcCode}" />
                                <ul class="autocomplete-list" style="position:absolute; top:100%; left:0; width:300px; max-height:200px; overflow-y:auto; background:white; border:1px solid #069; list-style:none; padding:0; margin:0; display:none; z-index:1000;"></ul>
                              </td>`+
                              `<td><input type="text" name="itemCode[]" class="item num" style="width:100px;" value="${item.npcCode}" readonly required disabled/></td>`+
                              `<td><input type="number" name="quantity[]" class="qty num" min="1" value="${item.quantity}" style="width:30px;" required /></td>`+
                             `<td><input type="text" name="price[]" class="price num" style="width:50px;" value="${item.price}" readonly required disabled/></td>`+
                             '<td><button type="button" class="btn btn-danger removeBtn">X</button></td>';
              detailsTable.appendChild(tr);
              setupAutocomplete(tr.querySelector('.itemName'));
            });
            calculateTotal();
            statusEl.textContent = 'Draft loaded. You can continue editing or send the order.';
          }
        }).catch(err => {
          console.error('Failed to load draft:', err);
        });
      }

      function updateOrderStatus(orderNumber, newStatus) {
        fetch('save_order.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'update_status', orderNumber: orderNumber, status: newStatus })
        }).catch(err => {
          console.error('Failed to update order status:', err);
        });
      }
    })();
  </script>
</body>
</html>
