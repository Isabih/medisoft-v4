<?php
    /**
     * api/cashier/invoice/registerDette.php
     *
     * Registers a debt against a receipt, inserts borrower details into dettes2,
     * marks the original receipt as a debt, and creates reimbursement entries
     * using the new receipts/orders schema. Automatically records the logged-in user.
     *
     * @package MedisoftV2\Api\Cashier\Invoice
     */

     // 1) Ensure session
     if (session_status() === PHP_SESSION_NONE) {
         session_start();
     }

     header('Content-Type: application/json');
     require_once __DIR__ . '/../../../config/db.php';

     /**
      * Send JSON response and exit.
      *
      * @param string $status 'success' or 'error'
      * @param mixed  $data   payload or error message
      */
     function sendResponse(string $status, $data): void {
         echo json_encode(['status' => $status, 'data' => $data]);
         exit;
     }

     // Only POST allowed
     if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
         sendResponse('error', 'Invalid request method. Use POST.');
     }

     // Decode JSON body
     $input = json_decode(file_get_contents('php://input'), true) ?: [];

     // Extract & trim inputs
     $receiptId = trim($input['receipt']   ?? '');
     $clientId  = trim($input['client_id'] ?? '');
     $amount    = $input['amount']         ?? null;
     $paid      = $input['dispo']          ?? null;
     $date      = trim($input['date']      ?? '');
     $pdate     = trim($input['pdate']     ?? '');

     // Borrower details
     $nid       = trim($input['nid']       ?? '');
     $tel       = trim($input['tel']       ?? '');
     $district  = trim($input['district']  ?? '');
     $sector    = trim($input['sector']    ?? '');
     $cell      = trim($input['cell']      ?? '');
     $village   = trim($input['village']   ?? '');

     $errors = [];

     // Validation
     if ($receiptId === '') {
         $errors[] = 'Missing field: receipt';
     }
     if ($clientId === '') {
         $errors[] = 'Missing field: client_id';
     }
     if ($amount === null || !is_numeric($amount) || $amount <= 0) {
         $errors[] = 'Invalid field: amount must be a number > 0';
     }
     if ($paid === null || !is_numeric($paid) || $paid < 0) {
         $errors[] = 'Invalid field: dispo must be a number ≥ 0';
     }
     if ($date === '') {
         $errors[] = 'Missing field: date';
     }
     if ($pdate === '') {
         $errors[] = 'Missing field: pdate';
     }

     if (!empty($errors)) {
         sendResponse('error', implode('; ', $errors));
     }

    // 2) Determine logged-in user
    $loggedInName = isset($_SESSION['name'])
        ? trim($_SESSION['name'])
        : 'Unknown User';

    $user = htmlspecialchars($loggedInName, ENT_QUOTES, 'UTF-8');
    $reste  = $amount - $paid;
    $period = date('F-Y', strtotime($date));

    try {
        $pdo->beginTransaction();

        // 3) Verify receipt exists
        $stmt = $pdo->prepare("SELECT order_id FROM receipts WHERE receipt_id = :rid AND deleted = 0");
        $stmt->execute(['rid' => $receiptId]);
        $orig = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$orig) {
            throw new Exception('Original receipt not found.');
        }

        // 4) Verify client exists
        $stmt = $pdo->prepare("SELECT client_id FROM clients WHERE client_id = :cid");
        $stmt->execute(['cid' => $clientId]);
        if (!$stmt->fetchColumn()) {
            throw new Exception('Client not found.');
        }

        // 5) Insert into dettes2
        $d = $pdo->prepare("
            INSERT INTO dettes2
                (client_id, receipt_id, nid, tel, district, sector, cell, village,
                 total, paid, reste, pdate, period, date, user)
            VALUES
                (:cid, :rid, :nid, :tel, :district, :sector, :cell, :village,
                 :total, :paid, :reste, :pdate, :period, :date, :user)
        ");
        $d->execute([
            'cid'      => $clientId,
            'rid'      => $receiptId,
            'nid'      => $nid,
            'tel'      => $tel,
            'district' => $district,
            'sector'   => $sector,
            'cell'     => $cell,
            'village'  => $village,
            'total'    => $amount,
            'paid'     => $paid,
            'reste'    => $reste,
            'pdate'    => $pdate,
            'period'   => $period,
            'date'     => $date,
            'user'     => $user,
        ]);

        // 6) Mark original receipt as debt
        $u = $pdo->prepare("
            UPDATE receipts
               SET active = 2,
                   why    = 'Registered debt by {$user}'
             WHERE receipt_id = :rid
        ");
        $u->execute(['rid' => $receiptId]);

        // 7) Create reimbursement order
        $o = $pdo->prepare("
            INSERT INTO orders
                (client_id, item, type, quantity, unityp, date, period, status, insured, user, deleted)
            VALUES
                (:cid, 'Remboursement-dette', 'Remboursement', 1, :paid, :date, :period, 'done', 0, :user, 0)
        ");
        $o->execute([
            'cid'    => $clientId,
            'paid'   => $paid,
            'date'   => $date,
            'period' => $period,
            'user'   => $user,
        ]);
        $newOrderId = $pdo->lastInsertId();

        // 8) Create new receipt for reimbursement
        $r2 = $pdo->prepare("
            INSERT INTO receipts
                (client_id, order_id, receipt_date, active, printed, why, deleted)
            VALUES
                (:cid, :oid, :date, 1, 0, 'Debt repayment by {$user}', 0)
        ");
        $r2->execute([
            'cid'  => $clientId,
            'oid'  => $newOrderId,
            'date' => $date,
        ]);

        $pdo->commit();
        sendResponse('success', 'Debt registered successfully.');

    } catch (Exception $e) {
        $pdo->rollBack();
        sendResponse('error', $e->getMessage());
    }
