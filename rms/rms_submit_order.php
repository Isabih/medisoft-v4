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
    input, select { border:1px solid #069; height:18px; padding:4px 8px; font-size:14px; width: 200px !important; }
    table { border-collapse:collapse; }
    td { padding:6px; }
    .small { width:260px !important; }
    .num { width:80px; }
    #status {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 15px 20px;
      border-radius: 8px;
      font-weight: bold;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
      max-width: 400px;
      z-index: 9999;
      opacity: 1;
      transition: opacity 0.3s ease;
    }
    #status.success {
      background-color: #28a745;
      color: white !important;
      border: 1px solid #20c997;
    }
    #status.error {
      background-color: #dc3545;
      color: white !important;
      border: 1px solid #c82333;
    }
    #status.info {
      background-color: #069;
      color: white !important;
      border: 1px solid #0056b3;
    }
    #status.hidden {
      opacity: 0;
      pointer-events: none;
    }
  </style>
</head>
<body>
  <?php 
    session_start();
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
    }
    $ord = explode('-', $orderNo);
    if (date('Y') - date('Y', strtotime($ord[2])) > 0) {
        $ord[3] = 0;
    } 
    $newOrderNo = 'ORD-' . $fosaId . '-' . date('Ymd') . '-' . ($ord[3] + 1);
    // echo date('Y') - date('Y', strtotime($ord[2])) . ' years<br>';
  ?>
  <div>
    <em><b>PURCHASE ORDER</b></em>
    <hr />
    <form id="orderForm">
      <table>
        <tr>
          <td>Date:</td>
          <td><input type="date" class="small form-control" name="date" id="date" value="<?php echo date('Y-m-d') ?>" /></td>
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
            <select id="program" name="program" required class="small form-control p-2" style="height:50px !important;">
              <option value="">--Select--</option>
              <option value="CA">CA</option>
              <option value="CB">CB</option>
              <option value="CP">CP</option>
              <option value="OTHER">OTHER</option>
            </select>
          </td>
        </tr>
        <tr>
          <td>Delivery Date:</td>
          <td><input type="date" name="deliveryDate" id="deliveryDate" required class="small form-control" value="<?php echo date('Y-m-d') ?>" /></td>
        </tr>
      </table>

      <hr />

      <div>
        <strong>Order Details</strong>
        <table id="detailsTable" style="width:100%; margin-top:8px;">
          <tr style="text-align: left;">
            <th>Item</th>
            <th>Program</th>
            <th>NPC Code</th>
            <th>Quantity</th>
            <th>Price</th>
            <th>Total</th>
            <th>Action</th>
          </tr>
          <tr class="detailRow">
            <td style="position:relative;">
              <input type="text" name="itemName[]" class="itemName small form-control" style="width:500px !important;height:40px !important;" placeholder="Search item..." autocomplete="off" required />
              <input type="hidden" name="npcCode[]" class="npc form-control" />
              <ul class="autocomplete-list list-inline" style="position:absolute; top:100%; left:0; width:500px; max-height:200px; overflow-y:auto; background:white; border:1px solid #069; list-style:none; padding:0; margin:0; display:none; z-index:1000;"></ul>
            </td>
            <td><input type="text" name="program[]" class="program form-control" style="width:70px !important;" readonly required disabled/></td>
            <td><input type="text" name="itemCode[]" class="item num form-control" style="width:100px;" readonly required disabled/></td>
            <td><input type="number" name="quantity[]" class="qty num form-control" min="1" value="1" style="width:70px !important;" required /></td>
            <td><input type="text" name="price[]" class="price num form-control" style="width:50px;" readonly required disabled/></td>
            <td><input type="text" name="total[]" class="total num form-control" style="width:100px;" readonly required disabled/></td>
            <td><button type="button" class="btn btn-danger removeBtn">Remove</button></td>
          </tr>
        </table>
        <hr>
        <div id="totalAmount" style="font-size:26px; font-weight:bold; text-align: right;padding-right: 150px;">Total Amount: 0.00 Rwf</div>
        <p>
          <button type="button" id="addItem" class="btn btn-primary">Add Item</button>
          <button type="button" id="saveDraftBtn" class="btn btn-secondary">Save Draft</button>
          <?php if ($_SESSION['post'] === 'titulaire') { ?>
            <button type="button" id="sendBtn" class="btn btn-success" data-status="submitted"><span>Send Order</span></button>
          <?php } else { ?>
            <button type="button" id="sendBtn" class="btn btn-success" data-status="pending approval"><span>Send for Approval</span></button>
          <?php } ?>
        </p>
      </div>
    </form>

    <div id="status" style="margin-top:12px;color:#069;"></div>
  </div>

  <script>
    // const BASE_URL = 'http://197.243.23.190:8089'; //Testing
    const BASE_URL = 'http://197.243.23.190:9099'; //Production
    let products = [];

    function checkAuth() {
      const token = localStorage.getItem('jwt_token');
      const expiryTime = localStorage.getItem('jwt_token_expiry');
      
      if (!token) {
        window.location.href = 'rms_api_login.php';
        return null;
      }
      
      if (expiryTime) {
        const now = new Date().getTime();
        if (now > parseInt(expiryTime)) {
          localStorage.removeItem('jwt_token');
          localStorage.removeItem('jwt_token_expiry');
          alert('Your session has expired. Please log in again.');
          window.location.href = 'rms_api_login.php';
          return null;
        }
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

      function showToast(message, type = 'info') {
        statusEl.textContent = message;
        statusEl.className = type;
        statusEl.classList.remove('hidden');
        
        setTimeout(() => {
          statusEl.classList.add('hidden');
        }, 3000);
      }

      function updateProgramDisabledState() {
        const rows = Array.from(document.querySelectorAll('.detailRow'));
        const hasItems = rows.some(r => r.querySelector('.npc').value.trim() !== '');
        programSelect.disabled = hasItems;
        programSelect.style.backgroundColor = hasItems ? '#E9ECEF' : '#FFF';
        programSelect.style.cursor = hasItems ? 'not-allowed' : 'pointer';
      }

      addItem.addEventListener('click', () => {
        const program = document.getElementById('program').value;
        const tr = document.createElement('tr');
        tr.className = 'detailRow';
        tr.innerHTML = `<td style="position:relative;">
                          <input type="text" name="itemName[]" class="itemName small form-control" style="width:500px !important;height:40px !important;" placeholder="Search item..." autocomplete="off" required />
                          <input type="hidden" name="npcCode[]" class="npc" />
                          <ul class="autocomplete-list list-inline" style="position:absolute; top:100%; left:0; width:500px !important; max-height:200px; overflow-y:auto; background:white; border:1px solid #069; list-style:none; padding:0; margin:0; display:none; z-index:1000;"></ul>
                        </td>`+
                        '<td><input type="text" name="program[]" class="program form-control" style="width:70px !important;" value="' + program + '" readonly required disabled/></td>'+
                        '<td><input type="text" name="itemCode[]" class="item num form-control" style="width:100px;" readonly required disabled/></td>'+
                        '<td><input type="number" name="quantity[]" class="qty num form-control" min="1" value="1" style="width:70px !important;" required /></td>'+
                       '<td><input type="text" name="price[]" class="price num form-control" style="width:50px;" readonly required disabled/></td>'+
                        '<td><input type="text" name="total[]" class="total num form-control" style="width:100px;" readonly required disabled/></td>'+
                       '<td><button type="button" class="btn btn-danger removeBtn">Remove</button></td>';
        detailsTable.appendChild(tr);
        setupAutocomplete(tr.querySelector('.itemName'));
        calculateTotal();
        updateProgramDisabledState();
      });

      saveDraftBtn.addEventListener('click', () => {
        saveOrder('draft');
      });
      
      const urlParams = new URLSearchParams(window.location.search);
      const orderId = urlParams.get('orderId');
      
      loadOrder(orderId);

      detailsTable.addEventListener('click', (e) => {
        if (e.target && e.target.classList.contains('removeBtn')) {
          const row = e.target.closest('tr');
          if (row) row.remove();
          updateProgramDisabledState();
        }
      });

      function formatNumberWithSeparator(num) {
        const formatted = parseFloat(num).toFixed(1);
        const parts = formatted.split('.');
        const intPart = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        return intPart + '.' + parts[1];
      }

      function calculateRowTotal(row) {
        const qty = parseFloat(row.querySelector('.qty').value) || 0;
        const price = parseFloat(row.querySelector('.price').value) || 0;
        const rowTotal = qty * price;
        row.querySelector('.total').value = formatNumberWithSeparator(rowTotal);
        return rowTotal;
      }

      function calculateTotal() {
        const rows = Array.from(document.querySelectorAll('.detailRow'));
        let total = 0;
        rows.forEach(r => {
          total += calculateRowTotal(r);
        });
        document.getElementById('totalAmount').textContent = 'Total Amount: ' + formatNumberWithSeparator(total) + ' Rwf';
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
          row.querySelector('.program').value = document.getElementById('program').value;
          updateProgramDisabledState();
          row.querySelector('.autocomplete-list').style.display = 'none';
          
          fetchPrice(npcCode, row);
        } else if (!e.target.closest('.autocomplete-list') && !e.target.closest('.itemName')) {
          document.querySelectorAll('.autocomplete-list').forEach(list => list.style.display = 'none');
        }
      });
      
      document.addEventListener('input', (e) => {
        if (e.target.classList.contains('qty') || e.target.classList.contains('price')) {
          calculateTotal();
        }
      });

      orderForm.addEventListener('submit', function(ev){
        ev.preventDefault();
      });

      sendBtn.addEventListener('click', function() {
        const status = this.getAttribute('data-status');
        const orderNumber = document.getElementById('orderNumber').value.trim();
        if (status === 'submitted') {
          send_to_API(status);
          updateOrderStatus(orderNumber, status);
          clearForm();
        } else {
          saveOrder('pending approval');
        }
      });

      function send_to_API(status) {
        const orderNumber = document.getElementById('orderNumber').value.trim();
        const facilityId = document.getElementById('facilityId').value.trim();
        const program = document.getElementById('program').value.trim();
        const date = document.getElementById('date').value;
        const deliveryDate = document.getElementById('deliveryDate').value;

        if (!facilityId) { alert('Facility ID is required'); return; }
        if (!orderNumber) { alert('Order Number is required'); return; }
        if (!program) { alert('Program is required'); return; }
        if (!deliveryDate) { alert('Delivery Date is required'); return; }

        const rows = Array.from(document.querySelectorAll('.detailRow'));
        const orderDetails = rows.map((r, index) => {
          const itemDesc = r.querySelector('.itemName').value.trim();
          const npc = r.querySelector('.npc').value.trim();
          const qty = parseInt(r.querySelector('.qty').value, 10) || 0;
          const price = parseFloat((r.querySelector('.price').value || '0').replace(/,/g, '')) || 0;
          const lineAmount = qty * price;
          
          return {
            lineNumber: (index + 1).toString(),
            requestDeliveryDate: deliveryDate,
            requestQuantity: qty,
            // quantityUom: "EA",
            unitPrice: price,
            totalAmount: lineAmount,
            // currency: "RWF",
            lineAmount: lineAmount,
            itemName: npc,
            lnProgramName: program,
            itemDescription: itemDesc
          };
        }).filter(d => d.itemName && d.requestQuantity > 0);

        if (orderDetails.length === 0) { alert('Add at least one order item'); return; }

        sendBtn.disabled = true;
        sendBtn.textContent = 'Sending...';

        const totalAmount = parseFloat(document.getElementById('totalAmount').textContent.replace(/[^0-9.-]+/g,"")) || 0;
        const savePayload = { orderNumber: orderNumber, facilityId: facilityId, program: program, date: date, deliveryDate: deliveryDate, status: status, orderDetails: orderDetails, totalAmount: totalAmount };
        
        fetch('save_order.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(savePayload)
        }).then(async (resp) => {
          // After saving to DB, sending to API
          const payload = { orderNumber: orderNumber, facilityId: facilityId, orderDetails: orderDetails };
          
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
            showToast('Order received and successfully transmitted upstream.', 'success');
            updateOrderStatus(orderNumber, status);
            clearForm();
          } else if (resp.status === 207) {
            showToast('Order received and saved, but upstream transmission failed.', 'error');
            clearForm();
          } else if (resp.status === 400) {
            showToast((body && body.error) ? body.error : 'Bad Request', 'error');
          } else if (resp.status === 401) {
            localStorage.removeItem('jwt_token');
            window.location.href = 'rms_api_login.php';
          } else if (resp.status === 500) {
            showToast((body && body.message) ? body.message : 'Server error during processing.', 'error');
          } else {
            showToast((body && (body.message||body.error)) ? (body.message||body.error) : ('Unexpected response: '+resp.status), 'error');
          }
        }).catch(err => {
          showToast('Network error: ' + err, 'error');
        }).finally(() => {
          sendBtn.disabled = false;
          sendBtn.textContent = 'Send Order';
        });
      };

      // Setup autocomplete for initial row
      document.querySelectorAll('.itemName').forEach(el => setupAutocomplete(el));
      calculateTotal();

      function saveOrder(status) {
        const orderNumber = document.getElementById('orderNumber').value.trim();
        const facilityId = document.getElementById('facilityId').value.trim();
        const program = document.getElementById('program').value.trim();
        const date = document.getElementById('date').value;
        const deliveryDate = document.getElementById('deliveryDate').value;

        if (!facilityId) { alert('Facility ID is required'); return; }
        if (!orderNumber) { alert('Order Number is required'); return; }
        if (!program) { alert('Program is required'); return; }
        if (!deliveryDate) { alert('Delivery Date is required'); return; }

        const rows = Array.from(document.querySelectorAll('.detailRow'));
        const orderDetails = rows.map((r, index) => {
          const itemDesc = r.querySelector('.itemName').value.trim();
          const npc = r.querySelector('.npc').value.trim();
          const qty = parseInt(r.querySelector('.qty').value, 10) || 0;
          const price = parseFloat((r.querySelector('.price').value || '0').replace(/,/g, '')) || 0;
          const lineAmount = qty * price;
          
          return {
            lineNumber: (index + 1).toString(),
            requestDeliveryDate: deliveryDate,
            requestQuantity: qty,
            // quantityUom: "EA",
            unitPrice: price,
            totalAmount: lineAmount,
            // currency: "RWF",
            lineAmount: lineAmount,
            itemName: npc,
            lnProgramName: program,
            itemDescription: itemDesc
          };
        }).filter(d => d.itemName && d.requestQuantity > 0);

        if (orderDetails.length === 0) { alert('Add at least one order item'); return; }

        const totalAmount = parseFloat(document.getElementById('totalAmount').textContent.replace(/[^0-9.-]+/g,"")) || 0;
        const payload = { orderNumber: orderNumber, facilityId: facilityId, program: program, date: date, deliveryDate: deliveryDate, status: status, orderDetails: orderDetails, totalAmount: totalAmount }; 

        saveDraftBtn.disabled = true;
        saveDraftBtn.textContent = 'Saving...';

        fetch('save_order.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        }).then(async (resp) => {
          const body = await resp.json().catch(()=>null);
          if (resp.status === 200 && body.success) {
            showToast('Draft saved successfully.', 'success');
          } else {
            showToast((body && body.error) ? body.error : 'Failed to save draft', 'error');
          }
        }).catch(err => {
          showToast('Network error: ' + err, 'error');
        }).finally(() => {
          saveDraftBtn.disabled = false;
          saveDraftBtn.textContent = 'Save Draft';
        });
      }

      function loadOrder(orderId) {
        const endpoint = orderId ? `save_order.php?orderId=${orderId}` : 'save_order.php';
        fetch(endpoint)
        .then(async (resp) => {
          const data = await resp.json().catch(()=>[]);
          const drafts = Array.isArray(data) ? data : (data && data.order ? [data.order] : []);
          if (drafts.length > 0) {
            const draft = drafts[0];
            document.getElementById('orderNumber').value = draft.orderNumber;
            document.getElementById('facilityId').value = draft.facilityId;
            document.getElementById('program').value = draft.program;
            document.getElementById('date').value = draft.date;
            document.getElementById('deliveryDate').value = draft.deliveryDate;

            const tbody = detailsTable.querySelectorAll('tr.detailRow');
            tbody.forEach(tr => tr.remove());

            draft.orderDetails.forEach((item, index) => {
              const tr = document.createElement('tr');
              tr.className = 'detailRow';
              const itemPrice = item.unitPrice || item.price || 0;
              const itemQty = item.requestQuantity || item.quantity || 0;
              const itemTotal = formatNumberWithSeparator(itemQty * itemPrice);
              
              tr.innerHTML = `<td style="position:relative;">
                                <input type="text" name="itemName[]" class="itemName small form-control" style="width:500px !important;height:40px !important;" value="${item.itemName}" autocomplete="off" required />
                                <input type="hidden" name="npcCode[]" class="npc" value="${item.npcCode}" />
                                <ul class="autocomplete-list list-inline" style="position:absolute; top:100%; left:0; width:500px !important; max-height:200px; overflow-y:auto; background:white; border:1px solid #069; list-style:none; padding:0; margin:0; display:none; z-index:1000;"></ul>
                              </td>`+
                              `<td><input type="text" name="program[]" class="program form-control" style="width:70px !important;" value="${draft.program}" readonly required disabled/></td>`+
                              `<td><input type="text" name="itemCode[]" class="item num form-control" style="width:100px;" value="${item.npcCode}" readonly required disabled/></td>`+
                              `<td><input type="number" name="quantity[]" class="qty num form-control" min="1" value="${itemQty}" style="width:70px !important;" required /></td>`+
                             `<td><input type="text" name="price[]" class="price num form-control" style="width:50px;" readonly required disabled/></td>`+
                             `<td><input type="text" name="total[]" class="total num form-control" style="width:100px;" readonly required disabled/></td>`+
                             '<td><button type="button" class="btn btn-danger removeBtn">Remove</button></td>';
              detailsTable.appendChild(tr);
              setupAutocomplete(tr.querySelector('.itemName'));
              updateProgramDisabledState();
              
              fetchPrice(item.npcCode, tr);
            });
            calculateTotal();
            const messageType = orderId ? 'Order loaded. You can now send it for approval.' : 'Draft loaded. You can continue editing or send the order.';
            showToast(messageType, 'info');
          }
        }).catch(err => {
          console.error('Failed to load order:', err);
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

      function clearForm() {
        document.getElementById('program').value = '';
        const tbody = detailsTable.querySelectorAll('tr.detailRow');
        tbody.forEach(tr => tr.remove());
        const tr = document.createElement('tr');
        tr.className = 'detailRow';
        tr.innerHTML = `<td style="position:relative;">
                          <input type="text" name="itemName[]" class="itemName small form-control" style="width:500px !important;height:40px !important;" placeholder="Search item..." autocomplete="off" required />
                          <input type="hidden" name="npcCode[]" class="npc form-control" />
                          <ul class="autocomplete-list list-inline" style="position:absolute; top:100%; left:0; width:500px; max-height:200px; overflow-y:auto; background:white; border:1px solid #069; list-style:none; padding:0; margin:0; display:none; z-index:1000;"></ul>
                        </td>`+
                        '<td><input type="text" name="program[]" class="program form-control" style="width:70px !important;" readonly required disabled/></td>'+
                        '<td><input type="text" name="itemCode[]" class="item num form-control" style="width:100px;" readonly required disabled/></td>'+
                        '<td><input type="number" name="quantity[]" class="qty num form-control" min="1" value="1" style="width:70px !important;" required /></td>'+
                       '<td><input type="text" name="price[]" class="price num form-control" style="width:50px;" readonly required disabled/></td>'+
                       '<td><input type="text" name="total[]" class="total num form-control" style="width:100px;" readonly required disabled/></td>'+
                       '<td><button type="button" class="btn btn-danger removeBtn">Remove</button></td>';
        detailsTable.appendChild(tr);
        setupAutocomplete(tr.querySelector('.itemName'));
        calculateTotal();
        updateProgramDisabledState();
      }
      
      updateProgramDisabledState();
    })();
  </script>
</body>
</html>
