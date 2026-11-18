<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Product Master Review</title>
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            background-color: #f5f5f5;
            padding: 20px;
        }
        
        .container {
            background-color: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #069;
            padding-bottom: 15px;
        }
        
        .header h1 {
            margin: 0;
            color: #069;
            font-size: 28px;
        }
        
        .button {
            border: none;
            display: inline-block;
            border-radius: 4px;
            background-color: #069;
            color: #FFF;
            padding: 10px 20px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s;
        }
        
        .button:hover {
            background-color: #057;
        }
        
        .button:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }
        
        .button-danger {
            background-color: #d9534f;
        }
        
        .button-danger:hover {
            background-color: #c9302c;
        }
        
        .button-success {
            background-color: #5cb85c;
        }
        
        .button-success:hover {
            background-color: #449d44;
        }
        
        .status {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            display: none;
        }
        
        .status.show {
            display: block;
        }
        
        .status.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .status.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .status.info {
            background-color: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        .program-section {
            margin-bottom: 30px;
            border: 1px solid #ddd;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .program-header {
            background-color: #069;
            color: white;
            padding: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
        }
        
        .program-header:hover {
            background-color: #057;
        }
        
        .program-count {
            background-color: rgba(255,255,255,0.3);
            padding: 5px 10px;
            border-radius: 3px;
            font-weight: bold;
        }
        
        .program-content {
            padding: 0;
        }
        
        .program-content.collapsed {
            display: none;
        }
        
        table {
            border-collapse: collapse;
            width: 100%;
            margin: 0;
        }
        
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        
        th {
            background-color: #f9f9f9;
            font-weight: bold;
            color: #333;
        }
        
        tr:hover {
            background-color: #f5f5f5;
        }
        
        .product-row {
            cursor: pointer;
        }
        
        .product-row input[type="checkbox"] {
            margin-right: 10px;
            cursor: pointer;
        }
        
        .action-buttons {
            padding: 20px;
            background-color: #f9f9f9;
            border-top: 1px solid #ddd;
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 20px;
            color: #999;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background-color: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 20px;
            text-align: center;
        }
        
        .stat-card .value {
            font-size: 32px;
            font-weight: bold;
            color: #069;
        }
        
        .stat-card .label {
            font-size: 14px;
            color: #666;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <?php include(__DIR__ . '/../link.php'); ?>
    
    <div class="container">
        <div class="header">
            <div>
                <h1>📦 New Product Master Review</h1>
                <p style="margin: 5px 0; color: #666; font-size: 14px;">Review and approve new products from daily fetch</p>
            </div>
            <div style="text-align: right;">
                <button id="fetchBtn" class="button" style="margin-right: 10px;">🔄 Fetch Now</button>
                <button id="refreshBtn" class="button">🔃 Refresh</button>
            </div>
        </div>
        
        <div id="status" class="status"></div>
        
        <div id="statsContainer" class="stats"></div>
        
        <div id="productsContainer"></div>
    </div>

    <script>
        const API_FETCH_URL = 'daily_product_fetch.php';
        const API_GET_PENDING_URL = 'api_get_pending_products.php';
        const API_SAVE_URL = 'api_save_pending_products.php';
        
        let selectedProducts = new Set();
        
        function getToken() {
            const token = localStorage.getItem('jwt_token');
            const expiryTime = localStorage.getItem('jwt_token_expiry');
            
            if (!token) {
                showStatus('error', 'No authentication token found. Please log in first.');
                return null;
            }
            
            if (expiryTime) {
                const now = new Date().getTime();
                if (now > parseInt(expiryTime)) {
                    localStorage.removeItem('jwt_token');
                    localStorage.removeItem('jwt_token_expiry');
                    showStatus('error', 'Your session has expired. Redirecting to login...');
                    setTimeout(() => {
                        window.location.href = 'rms_api_login.php';
                    }, 2000);
                    return null;
                }
            }
            
            return token;
        }
        
        function showStatus(type, message) {
            const statusEl = document.getElementById('status');
            statusEl.className = `status show ${type}`;
            statusEl.textContent = message;
            
            if (type === 'success') {
                setTimeout(() => {
                    statusEl.classList.remove('show');
                }, 5000);
            }
        }
        
        function fetchNewProducts() {
            const token = getToken();
            if (!token) return;
            
            const fetchBtn = document.getElementById('fetchBtn');
            fetchBtn.disabled = true;
            fetchBtn.textContent = '⏳ Fetching...';
            
            showStatus('info', 'Fetching products from master endpoint...');
            
            fetch(API_FETCH_URL + '?token=' + encodeURIComponent(token), {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Authorization': 'Bearer ' + token
                }
            })
            .then(resp => resp.json())
            .then(data => {
                if (data.success) {
                    showStatus('success', `Fetch completed! Found ${data.newProductsCount} new products.`);
                    loadPendingProducts();
                } else {
                    showStatus('error', data.error || 'Failed to fetch products');
                }
            })
            .catch(err => {
                showStatus('error', 'Network error: ' + err);
            })
            .finally(() => {
                fetchBtn.disabled = false;
                fetchBtn.textContent = '🔄 Fetch Now';
            });
        }
        
        function loadPendingProducts() {
            fetch(API_GET_PENDING_URL, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(resp => resp.json())
            .then(data => {
                if (data.success) {
                    renderProducts(data);
                } else {
                    showStatus('error', data.error || 'Failed to load pending products');
                }
            })
            .catch(err => {
                showStatus('error', 'Network error: ' + err);
            });
        }
        
        function renderProducts(data) {
            const container = document.getElementById('productsContainer');
            const statsContainer = document.getElementById('statsContainer');
            let statsHtml = `
                <div class="stat-card">
                    <div class="value">${data.total}</div>
                    <div class="label">Total New Products</div>
                </div>
            `;
            
            Object.entries(data.countByProgram).forEach(([program, count]) => {
                statsHtml += `
                    <div class="stat-card">
                        <div class="value">${count}</div>
                        <div class="label">Program: ${program || 'N/A'}</div>
                    </div>
                `;
            });
            
            statsContainer.innerHTML = statsHtml;
            
            if (data.total === 0) {
                container.innerHTML = `
                    <div class="empty-state">
                        <div class="empty-state-icon">📭</div>
                        <h3>No New Products</h3>
                        <p>All products from the master list are already in the database.</p>
                    </div>
                `;
                return;
            }
                    
            const groupedByProgram = {};
            data.products.forEach(product => {
                const program = product.program || 'Unknown';
                if (!groupedByProgram[program]) {
                    groupedByProgram[program] = [];
                }
                groupedByProgram[program].push(product);
            });
                        
            let html = '';
            Object.entries(groupedByProgram).forEach(([program, products]) => {
                html += `
                    <div class="program-section">
                        <div class="program-header" onclick="toggleProgram(this)">
                            <div>
                                <strong>${program || 'Unknown Program'}</strong>
                                <span class="program-count">${products.length} items</span>
                            </div>
                            <div style="font-size: 18px;">▼</div>
                        </div>
                        <div class="program-content">
                            <table>
                                <thead>
                                    <tr>
                                        <th style="width: 30px;">
                                            <input type="checkbox" class="select-all" data-program="${program}" 
                                                   onchange="selectAllInProgram('${program}', this.checked)">
                                        </th>
                                        <th>NPC Code</th>
                                        <th>Material Description</th>
                                        <th>Type</th>
                                        <th>Date Fetched</th>
                                    </tr>
                                </thead>
                                <tbody>
                `;
                
                products.forEach(product => {
                    const fetchedDate = new Date(product.fetched_date).toLocaleDateString() + ' ' + 
                                       new Date(product.fetched_date).toLocaleTimeString();
                    html += `
                        <tr class="product-row" onclick="toggleProduct(${product.id}, event)">
                            <td><input type="checkbox" class="product-checkbox" data-id="${product.id}" 
                                      data-program="${program}" onchange="updateSelection()"></td>
                            <td><strong>${product.npc_code}</strong></td>
                            <td>${product.material_description}</td>
                            <td><span style="background-color: #e9ecef; padding: 4px 8px; border-radius: 3px; font-size: 12px;">${product.material_type}</span></td>
                            <td style="font-size: 12px; color: #666;">${fetchedDate}</td>
                        </tr>
                    `;
                });
                
                html += `
                                </tbody>
                            </table>
                            <div class="action-buttons">
                                <button class="button button-success" onclick="saveSelectedInProgram('${program}')">
                                    ✓ Approve & Save Selected
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            container.innerHTML = html;
        }
        
        function toggleProgram(headerEl) {
            const content = headerEl.nextElementSibling;
            content.classList.toggle('collapsed');
            const arrow = headerEl.querySelector('div:last-child');
            arrow.style.transform = content.classList.contains('collapsed') ? 'rotate(-90deg)' : 'rotate(0deg)';
            arrow.style.transition = 'transform 0.3s';
        }
        
        function toggleProduct(productId, event) {
            if (event.target.type === 'checkbox') return;
            
            const checkbox = event.currentTarget.querySelector('input[type="checkbox"]');
            checkbox.checked = !checkbox.checked;
            updateSelection();
        }
        
        function selectAllInProgram(program, checked) {
            document.querySelectorAll(`.product-checkbox[data-program="${program}"]`).forEach(cb => {
                cb.checked = checked;
            });
            updateSelection();
        }
        
        function updateSelection() {
            selectedProducts.clear();
            document.querySelectorAll('.product-checkbox:checked').forEach(cb => {
                selectedProducts.add(parseInt(cb.dataset.id));
            });
                        
            const programs = new Set();
            document.querySelectorAll('.product-checkbox').forEach(cb => {
                programs.add(cb.dataset.program);
            });
            
            programs.forEach(program => {
                const allInProgram = document.querySelectorAll(`.product-checkbox[data-program="${program}"]`);
                const checkedInProgram = document.querySelectorAll(`.product-checkbox[data-program="${program}"]:checked`);
                const selectAllCheckbox = document.querySelector(`.select-all[data-program="${program}"]`);
                
                if (selectAllCheckbox) {
                    selectAllCheckbox.checked = allInProgram.length === checkedInProgram.length && allInProgram.length > 0;
                    selectAllCheckbox.indeterminate = checkedInProgram.length > 0 && checkedInProgram.length < allInProgram.length;
                }
            });
        }
        
        function saveSelectedInProgram(program) {
            const programProducts = document.querySelectorAll(`.product-checkbox[data-program="${program}"]:checked`);
            if (programProducts.length === 0) {
                showStatus('error', `Please select at least one product from ${program}`);
                return;
            }
            
            const ids = Array.from(programProducts).map(cb => parseInt(cb.dataset.id));
            saveProducts(ids, program);
        }
        
        function saveProducts(ids, program) {
            const saveBtn = event.target;
            saveBtn.disabled = true;
            saveBtn.textContent = '⏳ Saving...';
            
            fetch(API_SAVE_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ ids: ids })
            })
            .then(resp => resp.json())
            .then(data => {
                if (data.success) {
                    showStatus('success', `${data.savedCount} products saved successfully!`);
                    loadPendingProducts();
                } else {
                    showStatus('error', data.error || 'Failed to save products');
                }
            })
            .catch(err => {
                showStatus('error', 'Network error: ' + err);
            })
            .finally(() => {
                saveBtn.disabled = false;
                saveBtn.textContent = '✓ Approve & Save Selected';
            });
        }
                
        document.getElementById('fetchBtn').addEventListener('click', fetchNewProducts);
        document.getElementById('refreshBtn').addEventListener('click', loadPendingProducts);
                
        if (!getToken()) {
            window.location.href = 'rms_api_login.php';
        } else {
            loadPendingProducts();
        }
    </script>
</body>
</html>
