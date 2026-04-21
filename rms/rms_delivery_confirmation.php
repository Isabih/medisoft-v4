<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <title>Delivery Confirmation</title>
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <style>
    tr:hover {
      border: 1px solid #F00;
    }

    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #069;
      color: #FFF;
      padding: 7px;
      cursor: pointer;
    }

    select,
    textarea {
      border: 1px solid #069;
      padding: 4px 8px;
      font-size: 14px;
    }

    input {
      border: 1px solid #069;
      padding: 1px 4px;
      font-size: 14px;
      height: 18px;
    }

    input[type="text"],
    input[type="number"],
    input[type="date"],
    input[type="time"],
    input[type="datetime-local"] {
      height: 28px;
    }

    table {
      border-collapse: collapse;
    }

    td {
      padding: 6px;
    }

    .small {
      width: 120px;
    }

    .num {
      width: 80px;
    }

    .result {
      margin-top: 12px;
      padding: 8px;
      border: 1px solid #DDD;
    }

    .section-title {
      font-weight: bold;
      margin-top: 16px;
      margin-bottom: 8px;
      color: #069;
    }
  </style>
</head>

<body>
  <?php include(__DIR__ . '/../link.php'); ?>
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
              <td><input type="text" name="deliveryId" id="deliveryId" required class="small form-control" placeholder="DEL-54321" /></td>
            </tr>
            <tr>
              <td>Order Number:</td>
              <td><input type="text" name="orderNo" id="orderNo" required class="small form-control" placeholder="ORD-12345" /></td>
            </tr>
            <tr>
              <td>Customer Code:</td>
              <td><input type="text" name="customerCode" id="customerCode" required class="small form-control" placeholder="FOSA-0364" /></td>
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
              <td><input type="text" name="receivedByName" id="receivedByName" required class="small form-control" placeholder="John Doe" /></td>
            </tr>
            <tr>
              <td>Received By Role:</td>
              <td><input type="text" name="receivedByRole" id="receivedByRole" required class="small form-control" placeholder="Pharmacist" /></td>
            </tr>
            <tr>
              <td>National ID/Staff ID:</td>
              <td><input type="text" name="nationalIdOrStaffId" id="nationalIdOrStaffId" required class="small form-control" placeholder="NRC-123456-78-9" /></td>
            </tr>
            <tr>
              <td>Contact Phone:</td>
              <td><input type="tel" name="contactPhone" id="contactPhone" required class="small form-control" placeholder="+260971000000" /></td>
            </tr>
            <tr>
              <td>Signed At:</td>
              <td><input type="datetime-local" name="signedAt" id="signedAt" required class="form-control" /></td>
            </tr>
          </table>
        </fieldset>
  
      </div>
      <fieldset>

        <legend class="section-title">Delivery Line Items</legend>
        <table id="linesTable" style="width:100%; margin-top:8px;">
          <tr style="text-align: left;">
            <th>Item No</th>
            <th>NPC Code</th>
            <th>Batch</th>
            <th>Delivered Qty</th>
            <th>Accepted Qty</th>
            <th>Rejected Qty</th>
            <th>UOM</th>
            <th>Reason Code</th>
            <th>Reason Detail</th>
            <th>Evidence URLs</th>
            <th>Expiry Date</th>
            <th>Product Code</th>
            <th>Notes</th>
            <th>Action</th>
          </tr>
          <tr class="lineRow">
            <td><input type="number" class="itemNo num form-control" value="10" min="1" required /></td>
            <td><input type="text" class="npc small form-control" required /></td>
            <td><input type="text" class="batch small form-control" placeholder="BATCH-APR-001" /></td>
            <td><input type="number" class="delivered num form-control" min="0" value="0" required /></td>
            <td><input type="number" class="accepted num form-control" min="0" value="0" required /></td>
            <td><input type="number" class="rejected num form-control" min="0" value="0" required /></td>
            <td><input type="text" class="uom small form-control" value="EA" required /></td>
            <td><input type="text" class="reasonCode small form-control" placeholder="DAMAGED" /></td>
            <td><input type="text" class="reasonDetail form-control" placeholder="10 units had damaged outer packaging." /></td>
            <td><input type="url" class="evidenceUrls form-control" placeholder="https://..." /></td>
            <td><input type="date" class="expiryDate form-control" /></td>
            <td><input type="text" class="productCode small form-control" /></td>
            <td><input type="text" class="notes form-control" placeholder="Damage noted at receiving dock." /></td>
            <td><button type="button" class="btn btn-danger removeBtn">X</button></td>
          </tr>
        </table>
      </fieldset>

      <hr>
      <div class="section-title">Overall Notes</div>
      <textarea name="overallNotes" id="overallNotes" class="form-control" rows="3" cols="80" placeholder="Partial rejection due to carton damage."></textarea>
      <hr>
      <p>
        <button type="button" id="addLine" class="btn btn-primary">Add Line Item</button>
        <button type="submit" id="sendBtn" class="button"><span>Submit Delivery Confirmation</span></button>
      </p>
    </form>

    <div id="status" class="result"></div>
  </div>

  <script>
    const BASE_URL = 'http://197.243.23.190:8089';

    function checkAuth() {
      const token = localStorage.getItem('jwt_token');
      if (!token) {
        window.location.href = 'rms_api_login.php';
        return null;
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

      // Set current datetime and date
      const now = new Date();
      const dateStr = now.toISOString().slice(0, 16);
      document.getElementById('signedAt').value = dateStr;
      const dateOnly = now.toISOString().slice(0, 10);
      document.getElementById('deliveryDate').value = dateOnly;

      addLine.addEventListener('click', () => {
        const rows = Array.from(document.querySelectorAll('.lineRow'));
        const nextItemNo = rows.length + 10; // Start from 10, increment by 10 or something
        const tr = document.createElement('tr');
        tr.className = 'lineRow';
        tr.innerHTML = '<td><input type="number" class="itemNo num form-control" value="' + nextItemNo + '" min="1" required /></td>' +
          '<td><input type="text" class="npc small form-control" required /></td>' +
          '<td><input type="text" class="batch small form-control" placeholder="BATCH-APR-001" /></td>' +
          '<td><input type="number" class="delivered num form-control" min="0" value="0" required /></td>' +
          '<td><input type="number" class="accepted num form-control" min="0" value="0" required /></td>' +
          '<td><input type="number" class="rejected num form-control" min="0" value="0" required /></td>' +
          '<td><input type="text" class="uom small form-control" value="EA" required /></td>' +
          '<td><input type="text" class="reasonCode small form-control" placeholder="DAMAGED" /></td>' +
          '<td><input type="text" class="reasonDetail form-control" placeholder="10 units had damaged outer packaging." /></td>' +
          '<td><input type="url" class="evidenceUrls form-control" placeholder="https://..." /></td>' +
          '<td><input type="date" class="expiryDate form-control" /></td>' +
          '<td><input type="text" class="productCode small form-control" /></td>' +
          '<td><input type="text" class="notes form-control" placeholder="Damage noted at receiving dock." /></td>' +
          '<td><button type="button" class="btn btn-danger removeBtn">X</button></td>';
        linesTable.appendChild(tr);
      });

      linesTable.addEventListener('click', (e) => {
        if (e.target && e.target.classList.contains('removeBtn')) {
          const row = e.target.closest('tr');
          if (row) row.remove();
        }
      });

      deliveryForm.addEventListener('submit', function(ev) {
        ev.preventDefault();
        statusEl.textContent = '';
        statusEl.innerHTML = '';

        const deliveryId = document.getElementById('deliveryId').value.trim();
        const orderNo = document.getElementById('orderNo').value.trim();
        const customerCode = document.getElementById('customerCode').value.trim();
        const deliveryDate = document.getElementById('deliveryDate').value;
        const receivedByName = document.getElementById('receivedByName').value.trim();
        const receivedByRole = document.getElementById('receivedByRole').value.trim();
        const nationalIdOrStaffId = document.getElementById('nationalIdOrStaffId').value.trim();
        const contactPhone = document.getElementById('contactPhone').value.trim();
        const signedAtStr = document.getElementById('signedAt').value;
        const overallNotes = document.getElementById('overallNotes').value.trim();

        if (!deliveryId || !orderNo || !customerCode || !deliveryDate || !receivedByName || !receivedByRole || !nationalIdOrStaffId || !contactPhone || !signedAtStr) {
          alert('All required fields must be filled');
          return;
        }

        // Convert local datetime to ISO string
        const signedAt = new Date(signedAtStr).toISOString();
        const deliveryTimestamp = signedAt; // Use signedAt as deliveryTimestamp

        const rows = Array.from(document.querySelectorAll('.lineRow'));
        const items = rows.map(r => {
          const itemNo = r.querySelector('.itemNo').value.trim();
          const npcCode = r.querySelector('.npc').value.trim();
          const batch = r.querySelector('.batch').value.trim();
          const deliveredQuantity = parseInt(r.querySelector('.delivered').value, 10) || 0;
          const acceptedQuantity = parseInt(r.querySelector('.accepted').value, 10) || 0;
          const rejectedQuantity = parseInt(r.querySelector('.rejected').value, 10) || 0;
          const uom = r.querySelector('.uom').value.trim();
          const reasonCode = r.querySelector('.reasonCode').value.trim();
          const reasonDetail = r.querySelector('.reasonDetail').value.trim();
          const evidenceUrls = r.querySelector('.evidenceUrls').value.trim();
          const expiryDate = r.querySelector('.expiryDate').value;
          const productCode = r.querySelector('.productCode').value.trim();
          const notes = r.querySelector('.notes').value.trim();

          const item = {
            itemNo: itemNo,
            npcCode: npcCode,
            batch: batch || null,
            deliveredQuantity: deliveredQuantity,
            acceptedQuantity: acceptedQuantity,
            rejectedQuantity: rejectedQuantity,
            uom: uom,
            expiryDate: expiryDate || null,
            productCode: productCode || null,
            notes: notes || null
          };

          if (rejectedQuantity > 0 && (reasonCode || reasonDetail || evidenceUrls)) {
            item.rejection = {};
            if (reasonCode) item.rejection.reasonCode = reasonCode;
            if (reasonDetail) item.rejection.reasonDetail = reasonDetail;
            if (evidenceUrls) item.rejection.evidenceUrls = [evidenceUrls];
          }

          return item;
        }).filter(i => i.npcCode);

        if (items.length === 0) {
          alert('Add at least one line item with NPC code');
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
            nationalIdOrStaffId: nationalIdOrStaffId,
            contactPhone: contactPhone,
            signedAt: signedAt
          },
          overallNotes: overallNotes || null,
          idempotencyKey: deliveryId + '-v1' // Simple key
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
            statusEl.textContent = 'Success: ' + (body || 'Delivery confirmation submitted successfully.');
          } else if (resp.status === 401) {
            localStorage.removeItem('jwt_token');
            window.location.href = 'rms_api_login.php';
          } else {
            statusEl.textContent = (body || ('Unexpected response: ' + resp.status));
          }
        }).catch(err => {
          statusEl.textContent = 'Network error: ' + err;
        }).finally(() => {
          sendBtn.disabled = false;
          sendBtn.textContent = 'Submit Delivery Confirmation';
        });
      });
    })();
  </script>
</body>

</html>