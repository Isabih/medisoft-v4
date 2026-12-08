<?php require_once __DIR__ . '/../config/vendor_assets.php'; // 8 Dec 2026: local copies of Bootstrap/jQuery/SweetAlert2/Tom Select ?><!DOCTYPE html>
<html>
<head>
    <title>Medisoft ANC - Server Diagnostic</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        .test-section { margin: 20px 0; padding: 15px; border: 1px solid #ccc; }
    </style>
</head>
<body>
    <h1>Medisoft ANC - Server Diagnostic</h1>
    
    <div class="test-section">
        <h3>Server Information</h3>
        <p><strong>Host:</strong> <?= $_SERVER['HTTP_HOST'] ?? 'Unknown' ?></p>
        <p><strong>Server IP:</strong> <?= $_SERVER['SERVER_ADDR'] ?? 'Unknown' ?></p>
        <p><strong>Client IP:</strong> <?= $_SERVER['REMOTE_ADDR'] ?? 'Unknown' ?></p>
        <p><strong>User Agent:</strong> <?= $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown' ?></p>
        <p><strong>Request URI:</strong> <?= $_SERVER['REQUEST_URI'] ?? 'Unknown' ?></p>
    </div>

    <div class="test-section">
        <h3>Database Connection Test</h3>
        <?php
        try {
            require_once __DIR__ . '/../link2.php';
            $db = new Database();
            $pdo = $db->connect();
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users LIMIT 1");
            $stmt->execute();
            $result = $stmt->fetch();
            echo '<p class="success">✓ Database connection successful</p>';
            echo '<p class="info">Users table accessible: ' . ($result['count'] ?? 0) . ' records found</p>';
        } catch (Exception $e) {
            echo '<p class="error">✗ Database connection failed: ' . $e->getMessage() . '</p>';
        }
        ?>
    </div>

    <div class="test-section">
        <h3>Session Test</h3>
        <?php
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        echo '<p class="info">Session ID: ' . session_id() . '</p>';
        echo '<p class="info">Session Status: ' . (session_status() === PHP_SESSION_ACTIVE ? 'Active' : 'Inactive') . '</p>';
        ?>
    </div>

    <div class="test-section">
        <h3>API Connectivity Test</h3>
        <button onclick="testAPI()">Test ANC API</button>
        <div id="api-result"></div>
    </div>

    <script src="<?= ms_vendor('jquery') ?>"></script>
    <script>
        function testAPI() {
            const apiUrl = '../anc/api/test_cors.php';
            $('#api-result').html('<p class="info">Testing API...</p>');
            
            $.ajax({
                url: apiUrl,
                type: 'GET',
                dataType: 'json',
                crossDomain: true,
                timeout: 10000
            }).done(function(resp) {
                if (resp.status === 'success') {
                    $('#api-result').html('<p class="success">✓ API connection successful</p><pre>' + JSON.stringify(resp, null, 2) + '</pre>');
                } else {
                    $('#api-result').html('<p class="error">✗ API returned error: ' + resp.message + '</p>');
                }
            }).fail(function(xhr, status, error) {
                $('#api-result').html('<p class="error">✗ API connection failed: ' + error + '</p><p>Status: ' + status + '</p><p>Response: ' + xhr.responseText + '</p>');
            });
        }
    </script>
</body>
</html>