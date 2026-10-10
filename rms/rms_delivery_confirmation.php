<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <title>Delivery Confirmation</title>
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <style>
    
     tr:hover { border: 1px solid #09f; }
    .button{ border:hidden; display:inline-block; border-radius:4px; background-color:#069; color:#FFF; padding:7px; cursor:pointer; }
    .test:hover{ background-color:#F4F4F4; }
    input, select { border:1px solid #069; height:18px; padding:4px 8px; font-size:14px; width: 260px !important; }
    table { border-collapse:collapse; }
    td { padding:6px; }
    .small { width:120px !important;}
    .num { width:80px !important; }
    .numno { width: 30px !important; padding: 2px 6px !important; }
    .desc { width:320px !important; }
    .expiryDate { width: 110px !important; }
    .batch { width: 100px !important; }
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
    }

    $username = $_SESSION['name'] ?? '';
    $role = ucfirst($_SESSION['post']) ?? '';
  ?>
  <div>
    <em><b>DELIVERY CONFIRMATION</b></em>
    <hr />
    <form id="deliveryForm">
      <div class="d-flex flex-wrap">
        <fieldset class="m-4">
  
          <legend class="section-title">Delivery Information</legend>
          <table>
            <tr>
              <td>Delivery ID:</td>
              <td><input type="text" name="deliveryId" id="deliveryId" required class="form-control" placeholder="DEL-54321" /></td>
            </tr>
            <tr>
              <td>Order Number:</td>
              <td>
                <select name="orderNo" id="orderNo" required class="form-control">
                  <option value="">--Select Purchase Order--</option>
                </select>
              </td>
            </tr>
            <tr>
              <td>Customer Code:</td>
              <td><input type="text" name="customerCode" id="customerCode" required class="form-control" disabled value="<?= $fosaId; ?>"/></td>
            </tr>
            <tr>
              <td>Delivery Date:</td>
              <td><input type="date" name="deliveryDate" id="deliveryDate" required class="form-control" /></td>
            </tr>
          </table>
        </fieldset>
        <fieldset class="m-4">
  
          <legend class="section-title">Sign-Off Information</legend>
          <table>
            <tr>
              <td>Received By Name:</td>
              <td><input type="text" name="receivedByName" id="receivedByName" required class="form-control" value="<?= $username; ?>" disabled/></td>
            </tr>
            <tr>
              <td>Received By Role:</td>
              <td><input type="text" name="receivedByRole" id="receivedByRole" required class="form-control" value="<?= $role; ?>" disabled/></td>
            </tr>
            <!-- <tr>
              <td>National ID/Staff ID:</td>
              <td><input type="text" name="nationalIdOrStaffId" id="nationalIdOrStaffId" required class="small form-control" placeholder="NRC-123456-78-9" /></td>
            </tr> -->
            <tr>
              <td>Contact Phone:</td>
              <td><input type="tel" name="contactPhone" id="contactPhone" required class="form-control" placeholder="+260971000000" /></td>
            </tr>
            <tr>
              <td>Signed At:</td>
              <td><input type="datetime-local" name="signedAt" id="signedAt" required class="form-control" disabled/></td>
            </tr>
          </table>
        </fieldset>
  
      </div>
      <fieldset>

        <legend class="section-title">Delivery Line Items</legend>
        <table id="linesTable" style="width:100%; margin-top:8px;">
          <tr style="text-align: left;">
            <th>No</th>
            <th>Item</th>
            <th>Batch</th>
            <th>Requested Qty</th>
            <th>Delivered Qty</th>
            <th>Accepted Qty</th>
            <th>Rejected Qty</th>
            <!-- <th>UOM</th> -->
            <th>Reason Code</th>
            <!-- <th>Reason Detail</th> -->
            <!-- <th>Evidence URLs</th> -->
            <th>Expiry Date</th>
            <!-- <th>Product Code</th> -->
            <th>Notes</th>
            <th>Action</th>
          </tr>
          <tr class="lineRow">
            <td><input type="text" class="itemNo numno form-control" value="1" min="1" disabled /></td>
            <td><input type="hidden" class="npc small form-control" required />
            <input type="text" class="desc form-control" required /></td>
            <td><input type="text" class="batch small form-control" disabled /></td>
            <td><input type="number" class="requested num form-control" min="0" value="0" readonly /></td>
            <td><input type="number" class="delivered num form-control" min="0" value="0" required /></td>
            <td><input type="number" class="accepted num form-control" min="0" value="0" required /></td>
            <td><input type="number" class="rejected num form-control" min="0" value="0" required /></td>
            <!-- <td>
              <select class="uom small form-control" required >
                <option value="">--Select--</option>
                <option value="AMP">Ampoule</option>
                <option value="BAG">Bag</option>
                <option value="BTL">Bottle</option>
                <option value="BOX">Box</option>
                <option value="CTN">Carton</option>
                <option value="CS">Case</option>
                <option value="EA">Each</option>
                <option value="KIT">Kit</option>
                <option value="PK">Pack</option>
                <option value="PKG">Package</option>
                <option value="STRIP">Strip</option>
                <option value="VIAL">Vial</option>
              </select>
            </td> -->
            <td><select class="reasonCode small form-control">
                <option value="">--Select--</option>
                <option value="DAMAGED">Damaged</option>
                <option value="EXPIRED">Expired</option>
                <option value="SHORT_EXPIRY">Short Expiry</option>
                <option value="INCORRECT">Incorrect</option>
                <option value="TEMPERATURE_EXCURSION">Temperature Excursion</option>
                <option value="WRONG_ITEM">Wrong Item</option>
                <option value="OTHER">Other</option>
            </select></td>
            <!-- <td><input type="text" class="reasonDetail form-control" placeholder="10 units had damaged outer packaging." /></td> -->
            <!-- <td><input type="url" class="evidenceUrls form-control" placeholder="https://..." /></td> -->
            <td><input type="text" class="expiryDate small form-control" disabled/></td>
            <!-- <td><input type="text" class="productCode small form-control" /></td> -->
            <td><input type="text" class="notes form-control" placeholder="Damage noted at receiving dock." /></td>
            <td><button type="button" class="btn btn-danger removeBtn">Remove</button></td>
          </tr>
        </table>
      </fieldset>

      <hr>
      <div class="section-title">Overall Notes</div>
      <textarea name="overallNotes" id="overallNotes" class="form-control" rows="3" cols="80" placeholder="Partial rejection due to carton damage."></textarea>
      <hr>
      <p>
        <button type="button" id="addLine" class="btn btn-primary">Add Line Item</button>
        <button type="submit" id="sendBtn" class="btn btn-success"><span>Submit Delivery Confirmation</span></button>
      </p>
    </form>

    <div id="status"></div>
  </div>

  <script>
    // const BASE_URL = 'http://197.243.23.190:8089'; //Testing
    const BASE_URL = 'http://197.243.23.190:9099'; //Production

    function checkAuth() {
      const token = localStorage.getItem('jwt_token');
      const expiryTime = localStorage.getItem('jwt_token_expiry');
      
      if (!token) {
        window.location.href = 'rms_api_login.php';
        return null;
      }
      
      // Check if token has expired
      if (expiryTime) {
        const now = new Date().getTime();
        if (now > parseInt(expiryTime)) {
          // Token expired, clear it and redirect to login
          localStorage.removeItem('jwt_token');
          localStorage.removeItem('jwt_token_expiry');
          alert('Your session has expired. Please log in again.');
          window.location.href = 'rms_api_login.php';
          return null;
        }
      }
      
      return token;
    }

    (function() {
      const token = checkAuth();
      if (!token) return;

      const addLine = document.getElementById('addLine');
      const linesTable = document.getElementById('linesTable');
      const deliveryForm = document.getElementById('deliveryForm');
      const sendBtn = document.getElementById('sendBtn');
      const statusEl = document.getElementById('status');
      const orderNoSelect = document.getElementById('orderNo');
      const deliveryId = document.getElementById('deliveryId');
      const fosaId = document.getElementById('customerCode').value;

      const now = new Date();
      const dateStr = now.toISOString().slice(0, 16);
      document.getElementById('signedAt').value = dateStr;
      const dateOnly = now.toISOString().slice(0, 10);
      document.getElementById('deliveryDate').value = dateOnly;

      function showToast(message, type = 'info') {
        statusEl.textContent = message;
        statusEl.className = type;
        statusEl.classList.remove('hidden');
        
        setTimeout(() => {
          statusEl.classList.add('hidden');
        }, 3000);
      }

      function loadPurchaseOrders() {
        fetch('get_purchase_orders.php')
          .then(resp => resp.json())
          .catch(() => [])
          .then(data => {
            const orders = Array.isArray(data) ? data : [];
            populateOrderSelect(orders);
          });
      }

      function populateOrderSelect(orders) {
        orderNoSelect.innerHTML = '<option value="">--Select Purchase Order--</option>';
        orders.forEach(order => {
          const option = document.createElement('option');
          option.value = order.order_number;
          option.textContent = `${order.order_number}`;
          option.dataset.facilityId = order.facility_id;
          orderNoSelect.appendChild(option);
        });
      }

      // Handle order selection
      orderNoSelect.addEventListener('change', function() {
        const orderNumber = this.value;
        if (!orderNumber) {
          // Clear line items if no order selected
          const existingRows = Array.from(document.querySelectorAll('.lineRow'));
          existingRows.slice(1).forEach(row => row.remove()); // Keep first row
          const firstRow = document.querySelector('.lineRow');
          if (firstRow) {
            firstRow.querySelectorAll('input[type="text"], input[type="number"], input[type="date"], select').forEach(field => {
              if (field.className !== 'itemNo') field.value = '';
            });
          }
          return;
        }

        const option = this.options[this.selectedIndex];
        const facilityId = option.dataset.facilityId;

        // Fetch delivery details
        fetchDeliveryDetails(facilityId, orderNumber);
      });

      function fetchDeliveryDetails(facilityId, orderNumber) {
        showToast('Loading delivery details...', 'info');

        // Fetch both delivery details and requested quantities in parallel
        Promise.all([
          fetch('api_delivery_details_proxy.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': 'Bearer ' + token
            },
            body: JSON.stringify({
              facility_id: facilityId,
              order_number: orderNumber
            })
          }).then(resp => resp.json()),
          fetch('get_order_items_qty.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json'
            },
            body: JSON.stringify({
              order_number: orderNumber
            })
          }).then(resp => resp.json())
        ])
        .catch(err => {
          console.error('Error:', err);
          return [{ error: 'Failed to fetch delivery details' }, []];
        })
        .then(([deliveryData, qtyData]) => {
          if (deliveryData.error) {
            showToast('Error: ' + deliveryData.error, 'error');
          } else {
            // Create a map of requested quantities by npc_code
            const qtyMap = {};
            if (Array.isArray(qtyData)) {
              qtyData.forEach(item => {
                qtyMap[item.npc_code] = item.requested_quantity;
              });
            }
            
            // Merge requested quantities into delivery items
            if (deliveryData.items && Array.isArray(deliveryData.items)) {
              deliveryData.items.forEach(item => {
                item.requestedQuantity = qtyMap[item.npcCode] || 0;
              });
            }
            
            populateLineItems(deliveryData);
            deliveryId.value = deliveryData.deliveryId;
          }
        });
      }

      function populateLineItems(delivery) {        
        const existingRows = Array.from(document.querySelectorAll('.lineRow'));
        existingRows.forEach(row => row.remove());
        
        delivery.items.forEach((item, index) => {
          const tr = document.createElement('tr');
          tr.className = 'lineRow';
          
          const expiryDate = item.expiryDate ? item.expiryDate.split('T')[0] : '';
          
          tr.innerHTML = `
            <td><input type="text" class="itemNo numno form-control" value="${item.itemNo}" min="1" disabled /></td>
            <td><input type="hidden" class="npc small form-control" value="${item.npcCode}" required />
            <input type="text" class="desc form-control" value="${item.description}" required /></td>
            <td><input type="text" class="batch small form-control" value="${item.batch || ''}" disabled /></td>
            <td><input type="number" class="requested num form-control" value="${item.requestedQuantity}" min="0" readonly /></td>
            <td><input type="number" class="delivered num form-control" value="${item.deliveryQuantity}" min="0" required /></td>
            <td><input type="number" class="accepted num form-control" value="${item.deliveryQuantity}" min="0" required /></td>
            <td><input type="number" class="rejected num form-control" value="0" min="0" required /></td>
            <!-- <td>
              <select class="uom small form-control" required>
                <option value="">--Select--</option>
                <option value="AMP" ${item.units === 'AMP' ? 'selected' : ''}>Ampoule</option>
                <option value="BAG" ${item.units === 'BAG' ? 'selected' : ''}>Bag</option>
                <option value="BTL" ${item.units === 'BTL' ? 'selected' : ''}>Bottle</option>
                <option value="BOX" ${item.units === 'BOX' ? 'selected' : ''}>Box</option>
                <option value="CTN" ${item.units === 'CTN' ? 'selected' : ''}>Carton</option>
                <option value="CS" ${item.units === 'CS' ? 'selected' : ''}>Case</option>
                <option value="EA" ${!item.units || item.units === 'EA' ? 'selected' : ''}>Each</option>
                <option value="KIT" ${item.units === 'KIT' ? 'selected' : ''}>Kit</option>
                <option value="PK" ${item.units === 'PK' ? 'selected' : ''}>Pack</option>
                <option value="PKG" ${item.units === 'PKG' ? 'selected' : ''}>Package</option>
                <option value="STRIP" ${item.units === 'STRIP' ? 'selected' : ''}>Strip</option>
                <option value="VIAL" ${item.units === 'VIAL' ? 'selected' : ''}>Vial</option>
              </select>
            </td> -->
            <td>
              <select class="reasonCode small form-control">
                <option value="">--Select--</option>
                <option value="DAMAGED">Damaged</option>
                <option value="EXPIRED">Expired</option>
                <option value="SHORT_EXPIRY">Short Expiry</option>
                <option value="INCORRECT">Incorrect</option>
                <option value="TEMPERATURE_EXCURSION">Temperature Excursion</option>
                <option value="WRONG_ITEM">Wrong Item</option>
                <option value="OTHER">Other</option>
              </select>
            </td>
            <!-- <td><input type="text" class="reasonDetail form-control" placeholder="10 units had damaged outer packaging." /></td> -->
            <td><input type="text" class="expiryDate small form-control" value="${expiryDate}" disabled/></td>
            <td><input type="text" class="notes form-control" placeholder="Damage noted at receiving dock." /></td>
            <td><button type="button" class="btn btn-danger removeBtn">Remove</button></td>
          `;
          linesTable.appendChild(tr);
        });
        
        const deliveryDate = new Date(delivery.deliveryDate).toISOString().split('T')[0];
        document.getElementById('deliveryDate').value = deliveryDate;
      }
      
      loadPurchaseOrders();

      addLine.addEventListener('click', () => {
        const rows = Array.from(document.querySelectorAll('.lineRow'));
        const nextItemNo = rows.length + 1; 
        const tr = document.createElement('tr');
        tr.className = 'lineRow';
        tr.innerHTML = '<td><input type="text" class="itemNo numno form-control" value="' + nextItemNo + '" min="1" disabled /></td>' +
          '<td><input type="hidden" class="npc small form-control" required /><input type="text" class="desc form-control" required /></td>' +
          '<td><input type="text" class="batch small form-control" disabled /></td>' +
          '<td><input type="number" class="requested num form-control" min="0" value="0" readonly /></td>' +
          '<td><input type="number" class="delivered num form-control" min="0" value="0" required /></td>' +
          '<td><input type="number" class="accepted num form-control" min="0" value="0" required /></td>' +
          '<td><input type="number" class="rejected num form-control" min="0" value="0" required /></td>' +
          // '<td><select class="uom small form-control" required >' +
          //       '<option value="">--Select--</option>' +
          //       '<option value="AMP">Ampoule</option>' +
          //       '<option value="BAG">Bag</option>' +
          //       '<option value="BTL">Bottle</option>' +
          //       '<option value="BOX">Box</option>' +
          //       '<option value="CTN">Carton</option>' +
          //       '<option value="CS">Case</option>' +
          //       '<option value="EA">Each</option>' +
          //       '<option value="KIT">Kit</option>' +
          //       '<option value="PK">Pack</option>' +
          //       '<option value="PKG">Package</option>' +
          //       '<option value="STRIP">Strip</option>' +
          //       '<option value="VIAL">Vial</option>' +
          // '</select></td>' +
          '<td><select class="reasonCode small form-control">' +
                '<option value="">--Select--</option>' +
                '<option value="DAMAGED">Damaged</option>' +
                '<option value="EXPIRED">Expired</option>' +
                '<option value="SHORT_EXPIRY">Short Expiry</option>' +
                '<option value="INCORRECT">Incorrect</option>' +
                '<option value="TEMPERATURE_EXCURSION">Temperature Excursion</option>' +
                '<option value="WRONG_ITEM">Wrong Item</option>' +
                '<option value="OTHER">Other</option>' +
          '</select></td>' +
          // '<td><input type="text" class="reasonDetail form-control" placeholder="10 units had damaged outer packaging." /></td>' +
          '<td><input type="text" class="expiryDate small form-control" disabled/></td>' +
          '<td><input type="text" class="notes form-control" placeholder="Damage noted at receiving dock." /></td>' +
          '<td><button type="button" class="btn btn-danger removeBtn">Remove</button></td>';
        linesTable.appendChild(tr);
      });

      linesTable.addEventListener('click', (e) => {
        if (e.target && e.target.classList.contains('removeBtn')) {
          const row = e.target.closest('tr');
          if (row) row.remove();
        }
      });

      
      linesTable.addEventListener('change', (e) => {
        if (e.target && e.target.classList.contains('accepted')) {
          const row = e.target.closest('tr');
          const deliveredInput = row.querySelector('.delivered');
          const acceptedInput = row.querySelector('.accepted');
          const rejectedInput = row.querySelector('.rejected');
          const reasonCodeSelect = row.querySelector('.reasonCode');
          const notesInput = row.querySelector('.notes');

          const deliveredQty = parseInt(deliveredInput.value, 10) || 0;
          const acceptedQty = parseInt(acceptedInput.value, 10) || 0;        
          
          const rejectedQty = deliveredQty - acceptedQty;
          rejectedInput.value = Math.max(0, rejectedQty); 
          
          if (rejectedQty > 0) {
            reasonCodeSelect.setAttribute('required', 'required');
            notesInput.setAttribute('required', 'required');
            reasonCodeSelect.style.borderColor = '#dc3545'; 
            notesInput.style.borderColor = '#dc3545';
          } else {
            reasonCodeSelect.removeAttribute('required');
            notesInput.removeAttribute('required');
            reasonCodeSelect.style.borderColor = '#069'; 
            notesInput.style.borderColor = '#069';
          }
        }
      });

      deliveryForm.addEventListener('submit', function(ev) {
        ev.preventDefault();

        const deliveryId = document.getElementById('deliveryId').value.trim();
        const orderNo = document.getElementById('orderNo').value.trim();
        const customerCode = document.getElementById('customerCode').value.trim();
        const deliveryDate = document.getElementById('deliveryDate').value;
        const receivedByName = document.getElementById('receivedByName').value.trim();
        const receivedByRole = document.getElementById('receivedByRole').value.trim();
        // const nationalIdOrStaffId = document.getElementById('nationalIdOrStaffId').value.trim();
        const contactPhone = document.getElementById('contactPhone').value.trim();
        const signedAtStr = document.getElementById('signedAt').value;
        const overallNotes = document.getElementById('overallNotes').value.trim();

        if (!deliveryId || !orderNo || !customerCode || !deliveryDate || !receivedByName || !receivedByRole || !contactPhone || !signedAtStr) {
          showToast('All required fields must be filled', 'error');
          return;
        }

        const signedAt = new Date(signedAtStr).toISOString();
        const deliveryTimestamp = signedAt; 

        const rows = Array.from(document.querySelectorAll('.lineRow'));
        const items = rows.map(r => {
          const itemNo = r.querySelector('.itemNo').value.trim();
          const npcCode = r.querySelector('.npc').value.trim();
          const batch = r.querySelector('.batch').value.trim();
          const requestedQuantity = parseInt(r.querySelector('.requested').value, 10) || 0;
          const deliveredQuantity = parseInt(r.querySelector('.delivered').value, 10) || 0;
          const acceptedQuantity = parseInt(r.querySelector('.accepted').value, 10) || 0;
          const rejectedQuantity = parseInt(r.querySelector('.rejected').value, 10) || 0;
          // const uom = r.querySelector('.uom').value.trim();
          const reasonCode = r.querySelector('.reasonCode').value.trim();
          // const reasonDetail = r.querySelector('.reasonDetail').value.trim();
          // const evidenceUrls = r.querySelector('.evidenceUrls').value.trim();
          const expiryDate = r.querySelector('.expiryDate').value;
          // const productCode = r.querySelector('.productCode').value.trim();
          const notes = r.querySelector('.notes').value.trim();
          
          if (rejectedQuantity > 0) {
            if (!reasonCode) {
              showToast(`Item ${itemNo}: Reason code is required when qty is rejected`, 'error');
              return null;
            }
            if (!notes) {
              showToast(`Item ${itemNo}: Notes are required when qty is rejected`, 'error');
              return null;
            }
          }

          const item = {
            itemNo: itemNo,
            npcCode: npcCode,
            batch: batch || null,
            deliveredQuantity: deliveredQuantity,
            acceptedQuantity: acceptedQuantity,
            rejectedQuantity: rejectedQuantity,
            // uom: uom,
            expiryDate: expiryDate || null,
            // productCode: productCode || null,
            notes: notes || null
          };

          if (rejectedQuantity > 0 && (reasonCode || reasonDetail)) {
            item.rejection = {};
            if (reasonCode) item.rejection.reasonCode = reasonCode;
            // if (reasonDetail) item.rejection.reasonDetail = reasonDetail;
            // if (evidenceUrls) item.rejection.evidenceUrls = [evidenceUrls];
          }

          return item;
        }).filter(i => i && i.npcCode);

        if (items.length === 0) {
          showToast('Add at least one line item with NPC code', 'error');
          return;
        }

        const payload = {
          deliveryId: deliveryId,
          orderNo: orderNo,
          customerCode: customerCode,
          deliveryDate: deliveryDate,
          deliveryTimestamp: deliveryTimestamp,
          items: items,
          signoff: {
            receivedByName: receivedByName,
            receivedByRole: receivedByRole,
            // nationalIdOrStaffId: nationalIdOrStaffId,
            contactPhone: contactPhone,
            signedAt: signedAt
          },
          overallNotes: overallNotes || null
          // idempotencyKey: deliveryId + '-v1' // Simple key
        };

        sendBtn.disabled = true;
        sendBtn.textContent = 'Submitting...';

        fetch('api_delivery_confirmation_proxy.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Authorization': 'Bearer ' + token
          },
          body: JSON.stringify(payload)
        }).then(async (resp) => {
          const body = await resp.text().catch(() => null);
          if (resp.status === 200) {
            showToast('Delivery confirmation submitted successfully. Updating PO status...', 'success');
                        
            fetch('update_po_status.php', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json'
              },
              body: JSON.stringify({
                order_number: orderNo,
                status: 'delivered'
              })
            })
            .then(poResp => poResp.json())
            .then(poData => {
              if (poData.success) {
                showToast('Purchase order status updated to delivered', 'success');
              } else {
                console.warn('PO status update warning:', poData.message);
              }
              // Reset form regardless
              deliveryForm.reset();
              const existingRows = Array.from(document.querySelectorAll('.lineRow'));
              existingRows.forEach(row => row.remove());
            })
            .catch(err => {
              console.warn('PO status update error:', err);              
              deliveryForm.reset();
              const existingRows = Array.from(document.querySelectorAll('.lineRow'));
              existingRows.forEach(row => row.remove());
            });
          } else if (resp.status === 401) {
            localStorage.removeItem('jwt_token');
            window.location.href = 'rms_api_login.php';
          } else {
            showToast(body || ('Unexpected response: ' + resp.status), 'error');
          }
        }).catch(err => {
          showToast('Network error: ' + err, 'error');
        }).finally(() => {
          sendBtn.disabled = false;
          sendBtn.textContent = 'Submit Delivery Confirmation';
        });
      });
    })();
  </script>
</body>

</html>