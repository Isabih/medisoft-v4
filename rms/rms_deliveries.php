<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <title>Deliveries</title>
  <style>
    body {
      background-color: #f5f5f5;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .container-main {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 20px;
      padding: 20px;
      min-height: 100vh;
    }
    .section {
      background: white;
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
      padding: 20px;
      overflow-y: auto;
      max-height: calc(100vh - 80px);
    }
    .section h3 {
      margin-bottom: 20px;
      color: #333;
      font-weight: 600;
      border-bottom: 2px solid #069;
      padding-bottom: 10px;
    }
    .po-list {
      list-style: none;
      padding: 0;
      margin: 0;
    }
    .po-item {
      padding: 15px;
      margin-bottom: 10px;
      border: 1px solid #ddd;
      border-radius: 6px;
      cursor: pointer;
      transition: all 0.3s ease;
      background-color: #fafafa;
    }
    .po-item:hover {
      background-color: #f0f0f0;
      border-color: #069;
      box-shadow: 0 2px 6px rgba(0, 102, 153, 0.2);
    }
    .po-item.active {
      background-color: #e8f4f8;
      border-color: #069;
      border-left: 4px solid #069;
    }
    .po-number {
      font-weight: 600;
      color: #069;
      margin-bottom: 5px;
    }
    .po-facility {
      font-size: 0.9em;
      color: #666;
    }
    .status-badge {
      display: inline-block;
      padding: 3px 8px;
      border-radius: 3px;
      font-size: 0.8em;
      font-weight: 600;
      margin-top: 5px;
    }
    .status-submitted {
      background-color: #d4edda;
      color: #155724;
    }
    .delivery-details {
      display: none;
    }
    .delivery-details.show {
      display: block;
    }
    .detail-section {
      margin-bottom: 5px;
      padding-bottom: 5px;
      border-bottom: 1px solid #ddd;
    }
    .detail-section:last-child {
      border-bottom: none;
    }
    .detail-label {
      font-weight: 600;
      color: #333;
      margin-bottom: 5px;
      font-size: 0.95em;
    }
    .detail-value {
      color: #666;
      margin-bottom: 15px;
      word-break: break-word;
    }
    .delivery-items {
      width: 100%;
      border-collapse: collapse;
      margin-top: 10px;
    }
    .delivery-items th {
      background-color: #f0f0f0;
      padding: 10px;
      text-align: left;
      font-weight: 600;
      border: 1px solid #ddd;
      font-size: 0.9em;
    }
    .delivery-items td {
      padding: 10px;
      border: 1px solid #ddd;
      font-size: 0.9em;
    }
    .delivery-items tr:nth-child(even) {
      background-color: #fafafa;
    }
    .loading {
      text-align: center;
      padding: 40px;
      color: #666;
    }
    .spinner {
      display: inline-block;
      width: 30px;
      height: 30px;
      border: 3px solid #f3f3f3;
      border-top: 3px solid #069;
      border-radius: 50%;
      animation: spin 1s linear infinite;
    }
    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
    .error {
      background-color: #f8d7da;
      color: #721c24;
      padding: 15px;
      border-radius: 6px;
      border: 1px solid #f5c6cb;
      margin-bottom: 15px;
    }
    .success {
      background-color: #d4edda;
      color: #155724;
      padding: 15px;
      border-radius: 6px;
      border: 1px solid #c3e6cb;
      margin-bottom: 15px;
    }
    .placeholder {
      text-align: center;
      padding: 60px 20px;
      color: #999;
    }
    @media (max-width: 1200px) {
      .container-main {
        grid-template-columns: 1fr;
      }
      .section {
        max-height: none;
      }
    }
  </style>
</head>
<body>
  <div class="container-main">
    <div class="section">
      <h3>Purchase Orders</h3>
      <div id="poListContainer">
        <div class="loading">
          <div class="spinner"></div>
          <p>Loading purchase orders...</p>
        </div>
      </div>
    </div>

    <div class="section">
      <h3>Delivery Details</h3>
      <div id="deliveryDetailsContainer">
        <div class="placeholder">
          <p>Select a purchase order to view delivery details</p>
        </div>
      </div>
    </div>
  </div>

  <script>
    // const BASE_URL = 'http://197.243.23.190:8089'; // Testing
    const BASE_URL = 'http://197.243.23.190:9099'; // Production
    let purchaseOrders = [];
    let selectedPO = null;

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

    function loadPurchaseOrders() {
      fetch('get_purchase_orders.php')
        .then(resp => resp.json())
        .catch(() => [])
        .then(data => {
          purchaseOrders = Array.isArray(data) ? data : [];
          displayPurchaseOrders();
        });
    }

    function displayPurchaseOrders() {
      const container = document.getElementById('poListContainer');
      
      if (purchaseOrders.length === 0) {
        container.innerHTML = '<div class="placeholder">No purchase orders found</div>';
        return;
      }

      const listHtml = purchaseOrders.map(po => `
        <div class="po-item" data-po-number="${po.order_number}" data-facility-id="${po.facility_id}">
          <div class="po-number">${po.order_number}</div>
          <div class="po-facility">Facility: ${po.facility_id}</div>
          <div class="po-facility">Status: <span class="status-badge status-${po.status.toLowerCase().replace(/\s+/g, '-')}">${po.status}</span></div>
        </div>
      `).join('');

      container.innerHTML = listHtml;
      
      container.querySelectorAll('.po-item').forEach(item => {
        item.addEventListener('click', function() {
          const orderNumber = this.getAttribute('data-po-number');
          const facilityId = this.getAttribute('data-facility-id');
          selectPO(orderNumber, facilityId, this);
        });
      });
    }

    function selectPO(orderNumber, facilityId, element) {
      document.querySelectorAll('.po-item').forEach(item => item.classList.remove('active'));
      element.classList.add('active');

      selectedPO = { orderNumber, facilityId };
      fetchDeliveryDetails(facilityId, orderNumber);
    }

    function fetchDeliveryDetails(facilityId, orderNumber) {
      const token = checkAuth();
      if (!token) return;

      const container = document.getElementById('deliveryDetailsContainer');
      container.innerHTML = '<div class="loading"><div class="spinner"></div><p>Loading delivery details...</p></div>';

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
      })
      .then(resp => resp.json())
      .catch(err => {
        console.error('Error:', err);
        return { error: 'Failed to fetch delivery details' };
      })
      .then(data => {
        if (data.error) {
          container.innerHTML = `<div class="error">${data.error}</div>`;
        } else {
          displayDeliveryDetails(data);
        }
      });
    }

    function displayDeliveryDetails(delivery) {
      const container = document.getElementById('deliveryDetailsContainer');
      
      const deliveryDate = new Date(delivery.deliveryDate).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
      });

      let itemsHtml = '<table class="delivery-items"><thead><tr><th>Item No</th><th>NPC Code</th><th>Description</th><th>Qty</th><th>Batch</th><th>Expiry Date</th></tr></thead><tbody>';
      
      delivery.items.forEach(item => {
        const expiryDate = new Date(item.expiryDate).toLocaleDateString('en-US', {
          year: 'numeric',
          month: 'short',
          day: 'numeric'
        });
        itemsHtml += `
          <tr>
            <td>${item.itemNo}</td>
            <td>${item.npcCode}</td>
            <td>${item.description}</td>
            <td>${item.deliveryQuantity}</td>
            <td>${item.batch}</td>
            <td>${expiryDate}</td>
          </tr>
        `;
      });
      itemsHtml += '</tbody></table>';

      const html = `
        <div class="detail-section">
          <div class="detail-label">Order Number</div>
          <div class="detail-value">${delivery.orderNo}</div>
        </div>
        <div class="detail-section">
          <div class="detail-label">Customer Name</div>
          <div class="detail-value">${delivery.customerName}</div>
        </div>
        <div class="detail-section">
          <div class="detail-label">Customer Code</div>
          <div class="detail-value">${delivery.customerCode}</div>
        </div>
        <div class="detail-section">
          <div class="detail-label">Delivery ID</div>
          <div class="detail-value">${delivery.deliveryId}</div>
        </div>
        <div class="detail-section">
          <div class="detail-label">Delivery Date</div>
          <div class="detail-value">${deliveryDate}</div>
        </div>
        <div class="detail-section">
          <div class="detail-label">Delivery Items (${delivery.items.length})</div>
          ${itemsHtml}
        </div>
      `;

      container.innerHTML = html;
    }

    (function() {
      const token = checkAuth();
      if (!token) return;
      loadPurchaseOrders();
    })();
  </script>
</body>
</html>
