<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt Document - Health Center</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #2c5aa0;
            padding-bottom: 20px;
        }

        .header h1 {
            color: #2c5aa0;
            margin: 10px 0;
            font-size: 24px;
            text-transform: uppercase;
        }

        .header h2 {
            color: #333;
            margin: 5px 0;
            font-size: 18px;
        }

        .header .logo {
            width: 80px;
            height: 80px;
            background: #2c5aa0;
            border-radius: 50%;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: bold;
        }

        .date-section {
            text-align: center;
            margin: 20px 0;
            background: #e8f4f8;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #2c5aa0;
        }

        .date-section h2 {
            color: #2c5aa0;
            margin: 0;
            font-size: 20px;
        }

        .receipt-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 14px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            overflow: hidden;
        }

        .receipt-table th {
            background: linear-gradient(135deg, #2c5aa0, #1e3d6f);
            color: white;
            padding: 15px 10px;
            text-align: left;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .receipt-table td {
            padding: 12px 10px;
            border-bottom: 1px solid #eee;
            vertical-align: top;
        }

        .receipt-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .receipt-table tr:hover {
            background-color: #f0f8ff;
            transition: background-color 0.3s ease;
        }

        .total-row {
            background-color: #e8f4f8 !important;
            font-weight: bold;
        }

        .final-total-row {
            background: linear-gradient(135deg, #2c5aa0, #1e3d6f) !important;
            color: white !important;
            font-weight: bold;
            font-size: 16px;
        }

        .final-total-row td {
            border-bottom: none !important;
        }

        .signatures {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 40px;
            padding-top: 30px;
            border-top: 2px solid #eee;
        }

        .signature-section {
            padding: 20px;
            border: 2px dashed #ccc;
            border-radius: 8px;
            background: #fafafa;
        }

        .signature-section h3 {
            color: #2c5aa0;
            margin: 0 0 15px 0;
            font-size: 16px;
            text-transform: uppercase;
        }

        .signature-line {
            border-bottom: 2px solid #333;
            height: 40px;
            margin: 10px 0;
        }

        .error-message {
            background: #ffebee;
            color: #c62828;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #c62828;
            margin: 20px 0;
            display: none;
        }

        .success-message {
            background: #e8f5e8;
            color: #2e7d32;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #2e7d32;
            margin: 20px 0;
        }

        .item-details {
            font-size: 12px;
            line-height: 1.4;
        }

        .item-details div {
            margin: 2px 0;
            padding: 2px 5px;
            background: #f0f8ff;
            border-radius: 3px;
            display: inline-block;
            margin-right: 5px;
            margin-bottom: 3px;
        }

        .currency {
            color: #2c5aa0;
            font-weight: bold;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .container {
                box-shadow: none;
                border-radius: 0;
                padding: 20px;
            }

            .receipt-table tr:hover {
                background-color: transparent !important;
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }

            .receipt-table {
                font-size: 12px;
            }

            .receipt-table th,
            .receipt-table td {
                padding: 8px 5px;
            }

            .signatures {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <?php
        // Enhanced error reporting and handling
        error_reporting(E_ALL);
        ini_set('display_errors', 1);
        ini_set('memory_limit', '512M');
        ini_set('max_execution_time', 300);

        // Initialize variables
        $ds = '';
        $hc = '';
        $date = isset($_POST['date']) ? $_POST['date'] : date('Y-m-d');
        $errors = array();
        $success_messages = array();

        // Database connection check
        if (!isset($link) || !$link) {
            $errors[] = "Database connection not established. Please check your connection settings.";
        }

        // Function to safely execute queries with error handling
        function safe_query($link, $query, $error_context = '')
        {
            if (!$link) {
                return false;
            }

            $result = mysqli_query($link, $query);
            if (!$result) {
                global $errors;
                $errors[] = "Database error in $error_context: " . mysqli_error($link);
                return false;
            }
            return $result;
        }

        // Get address information with error handling
        try {
            if (isset($link) && $link) {
                $med1 = "SELECT * FROM address LIMIT 1";
                $retvalmed1 = safe_query($link, $med1, 'address lookup');

                if ($retvalmed1 && mysqli_num_rows($retvalmed1) > 0) {
                    $rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC);
                    $ds = $rowmed1['district'] ?? 'UNKNOWN DISTRICT';
                    $hc = $rowmed1['hc'] ?? 'UNKNOWN HC';
                } else {
                    $ds = 'DISTRICT NOT FOUND';
                    $hc = 'HEALTH CENTER NOT FOUND';
                    $errors[] = "Address information not found in database.";
                }
            }
        } catch (Exception $e) {
            $errors[] = "Error retrieving address information: " . $e->getMessage();
        }

        // Enhanced debt function with error handling
        function dette($date1, $link)
        {
            if (!$link) {
                return 0;
            }

            $date1 = mysqli_real_escape_string($link, $date1);
            $products = "SELECT SUM(reste) AS total_dette FROM dettes2 WHERE date = '$date1'";
            $retval = safe_query($link, $products, 'debt calculation');

            if (!$retval) {
                return 0;
            }

            $row = mysqli_fetch_array($retval, MYSQLI_ASSOC);
            return $row['total_dette'] ?? 0;
        }

        // Display errors if any
        if (!empty($errors)) {
            echo '<div class="error-message">';
            echo '<strong>Errors detected:</strong><ul>';
            foreach ($errors as $error) {
                echo '<li>' . htmlspecialchars($error) . '</li>';
            }
            echo '</ul></div>';
        }
        ?>

        <div class="header">
            <div class="logo">RW</div>
            <h1>Republic of Rwanda</h1>
            <h2>Ministry of Health</h2>
            <h2><?php echo htmlspecialchars(strtoupper($ds)); ?> District</h2>
            <h2><?php echo htmlspecialchars(strtoupper($hc)); ?> Health Center</h2>
        </div>

        <div class="date-section">
            <h2>RELEVE DE CAISSE DU <?php echo htmlspecialchars($date); ?></h2>
        </div>

        <table class="receipt-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Client Name</th>
                    <th>Client Code</th>
                    <th>Receipt ID</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>User</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $i = 0;
                $gtot = 0;
                $receipts = array();
                // Only proceed if database connection exists
                if (isset($link) && $link) {
                    $date_escaped = mysqli_real_escape_string($link, $date);

                    // Fixed ACTS query
                    $acts_query = "SELECT 
                            cda.receipt_id,
                            cda.client_id,
                            cda.receipt_date,
                            cda.act AS item_name,
                            cda.order_type AS type,
                            cda.quantity,
                            cda.unityp,
                            (cda.quantity * cda.unityp) AS item_total,
                            p.beneficiary AS client_name,
                            '' AS user_name
                        FROM cashier_details_acts_view cda
                        LEFT JOIN patients p ON p.patient_id = cda.client_id
                        WHERE cda.receipt_date = '$date_escaped'
                    ";

                    // Fixed TM query
                    $tm_query = "SELECT 
                            ctm.receipt_id,
                            ctm.client_id,
                            ctm.tm_date AS receipt_date,
                            ctm.item AS item_name,
                            ctm.type,
                            ctm.quantity,
                            ctm.unityp,
                            (ctm.quantity * ctm.unityp) AS item_total,
                            p.beneficiary AS client_name,
                            '' AS user_name
                        FROM cashier_details_create_TM_view ctm
                        LEFT JOIN patients p ON p.patient_id = ctm.client_id
                        WHERE ctm.tm_date = '$date_escaped'
                    ";

                    $prod_query = "SELECT 
                            cdp.receipt_id,
                            cdp.client_id,
                            cdp.receipt_date AS receipt_date,
                            cdp.item AS item_name,
                            cdp.order_type as type,
                            cdp.quantity,
                            cdp.unityp,
                            (cdp.quantity * cdp.unityp) AS item_total,
                            p.beneficiary AS client_name,
                            '' AS user_name
                        FROM cashier_details_products_view cdp
                        LEFT JOIN patients p ON p.patient_id = cdp.client_id
                        WHERE cdp.receipt_date = '$date_escaped'
                    ";

                    $musa_query = "SELECT
                        r.receipt_id,
                        r.receipt_date,
                        o.client_id,
                        o.order_id,
                        o.item,
                        o.type,
                        o.quantity,
                        o.unityp,
                        o.status,
                        o.date AS order_date,
                        o.insured AS order_insured,
                        ip.categorie,
                        ip.percentage,
                        i.insurance,
                        (o.quantity * o.unityp) AS item_total,
                        CASE 
                            WHEN o.item = 'TM-MUSA' THEN 'TM-MUSA'
                            ELSE COALESCE(c.name_consommable, a.act)
                        END AS item_name,
                        p.beneficiary AS client_name,
                        '' AS user_name
                    FROM orders o
                    LEFT JOIN receipts r ON r.order_id = o.order_id
                    LEFT JOIN patients p ON p.patient_id = o.client_id
                    LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
                    LEFT JOIN insurances i ON i.id = ip.insu_id
                    LEFT JOIN consommables c ON c.id = o.item
                    LEFT JOIN acts a ON a.act_id = o.item
                    WHERE r.deleted = 0
                    AND o.deleted = 0
                    AND o.unityp > 0
                    AND (
                        o.insured = 0
                        OR i.insurance = 'MUSA'
                    )
                    AND o.date = '$date_escaped'

                    ";
                    // Execute queries with error handling
                    $acts_result = safe_query($link, $acts_query, 'ACTS data retrieval');
                    $tm_result = safe_query($link, $tm_query, 'TM data retrieval');
                    $prod_result = safe_query($link, $prod_query, 'Product data retrieval');
                    $musa_result = safe_query($link, $musa_query, 'MUSA data retrieval');

                    // Process ACTS results
                    if ($acts_result) {
                        while ($row = mysqli_fetch_array($acts_result, MYSQLI_ASSOC)) {
                            $client_id = $row['client_id'];
                            if (!isset($receipts[$client_id])) {
                                $receipts[$client_id] = array(
                                    'client_id' => $client_id,
                                    'client_name' => $row['client_name'] ?? 'Unknown Client',
                                    'items' => array(),
                                    'total' => 0
                                );
                            }
                            $receipts[$client_id]['items'][] = array(
                                'name' => $row['item_name'],
                                'type' => $row['type'],
                                'quantity' => $row['quantity'],
                                'unityp' => $row['unityp'],
                                'total' => $row['item_total'],
                                'receipt_id' => $row['receipt_id']
                            );
                            $receipts[$client_id]['total'] += $row['item_total'];
                        }
                    }

                    // Process TM results
                    if ($tm_result) {
                        while ($row = mysqli_fetch_array($tm_result, MYSQLI_ASSOC)) {
                            $client_id = $row['client_id'];
                            if (!isset($receipts[$client_id])) {
                                $receipts[$client_id] = array(
                                    'client_id' => $client_id,
                                    'client_name' => $row['client_name'] ?? 'Unknown Client',
                                    'items' => array(),
                                    'total' => 0
                                );
                            }
                            $receipts[$client_id]['items'][] = array(
                                'name' => $row['item_name'],
                                'type' => $row['type'],
                                'quantity' => $row['quantity'],
                                'unityp' => $row['unityp'],
                                'total' => $row['item_total'],
                                'receipt_id' => $row['receipt_id']
                            );
                            $receipts[$client_id]['total'] += $row['item_total'];
                        }
                    }

                    // Process Product results
                    if ($prod_result) {
                        while ($row = mysqli_fetch_array($prod_result, MYSQLI_ASSOC)) {
                            $client_id = $row['client_id'];
                            if (!isset($receipts[$client_id])) {
                                $receipts[$client_id] = array(
                                    'client_id' => $client_id,
                                    'client_name' => $row['client_name'] ?? 'Unknown Client',
                                    'items' => array(),
                                    'total' => 0
                                );
                            }
                            $receipts[$client_id]['items'][] = array(
                                'name' => $row['item_name'],
                                'type' => $row['type'],
                                'quantity' => $row['quantity'],
                                'unityp' => $row['unityp'],
                                'total' => $row['item_total'],
                                'receipt_id' => $row['receipt_id']
                            );
                            $receipts[$client_id]['total'] += $row['item_total'];
                        }
                    }

                    // Process MUSA results
                    if ($musa_result) {
                        while ($row = mysqli_fetch_array($musa_result, MYSQLI_ASSOC)) {
                            $client_id = $row['client_id'];
                            if (!isset($receipts[$client_id])) {
                                $receipts[$client_id] = array(
                                    'client_id' => $client_id,
                                    'client_name' => $row['client_name'] ?? 'Unknown Client',
                                    'items' => array(),
                                    'total' => 0
                                );
                            }
                            $receipts[$client_id]['items'][] = array(
                                'name' => $row['item_name'],
                                'type' => $row['type'],
                                'quantity' => $row['quantity'],
                                'unityp' => $row['unityp'],
                                'total' => $row['item_total'],
                                'receipt_id' => $row['receipt_id']
                            );
                            $receipts[$client_id]['total'] += $row['item_total'];
                        }
                    }
                }

                // Display receipt data
                foreach ($receipts as $client_id => $data) {
                    $i++;
                    echo '<tr>';
                    echo '<td>' . $i . '</td>';
                    echo '<td>' . htmlspecialchars($data['client_name']) . '</td>';
                    echo '<td>' . htmlspecialchars($data['client_id']) . '</td>';
                    echo '<td>';
                    // List unique receipt IDs
                    $ids = array_unique(array_column($data['items'], 'receipt_id'));
                    echo htmlspecialchars(implode(', ', $ids));
                    echo '</td>';
                    echo '<td class="item-details">';
                    foreach ($data['items'] as $item) {
                        if ($item['type'] == 'TM') {
                            echo '<div>-' . htmlspecialchars($item['name']) . ' (' .
                                $item['quantity'] . 'x' . $item['unityp'] . ')x10% = ' .
                                number_format($item['total'], 0) . ' FRW</div><br>';
                        } else {
                            echo '<div>-' . $item['name'] . ' (' .
                                $item['quantity'] . 'x' . $item['unityp'] . ' = ' .
                                number_format($item['total'], 0) . ' FRW)</div><br>';
                        }
                    }
                    echo '</td>';
                    echo '<td class="currency">' . number_format($data['total'], 0) . ' FRW</td>';
                    echo '<td></td>';
                    echo '</tr>';
                    $gtot += $data['total'];
                }

                // Calculate debt
                $debt = 0;
                if (isset($link) && $link) {
                    $debt = dette($date, $link);
                }
                ?>

                <tr class="total-row">
                    <td colspan="5"><strong>Total en Caisse</strong></td>
                    <td class="currency"><strong><?php echo number_format($gtot, 0); ?> FRW</strong></td>
                    <td></td>
                </tr>
                <tr class="total-row">
                    <td colspan="5"><strong>Dette</strong></td>
                    <td class="currency"><strong><?php echo number_format($debt, 0); ?> FRW</strong></td>
                    <td></td>
                </tr>
                <tr class="final-total-row">
                    <td colspan="5"><strong>TOTAL GENERAL</strong></td>
                    <td><strong><?php echo number_format($gtot + $debt, 0); ?> FRW</strong></td>
                    <td></td>
                </tr>
            </tbody>
        </table>

        <div class="signatures">
            <div class="signature-section">
                <h3>Nom, prénom et Signature du Caissier(ère)</h3>
                <div class="signature-line"></div>
                <div class="signature-line"></div>
            </div>

            <div class="signature-section">
                <h3>Nom, prénom et Signature du Comptable</h3>
                <div class="signature-line"></div>
                <div class="signature-line"></div>
            </div>

            <div class="signature-section">
                <h3>Nom, prénom et Signature du Titulaire</h3>
                <div class="signature-line"></div>
                <div class="signature-line"></div>
            </div>
        </div>
    </div>
</body>

</html>