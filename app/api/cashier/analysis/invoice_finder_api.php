<?php
session_start();
require_once __DIR__ . '/../../../controllers/cashier/ReceiptController.php';
require_once __DIR__ . '/../../../models/cashier/ReceiptModel.php';


require_once __DIR__ . '/../../../../link2.php';


header('Content-Type: application/json');

$db = (new Database())->connect();

$controller = new ReceiptController($db);

$action = $_GET['action'] ?? '';

/* 15 Dec 2026: Register debt, Cancel receipt and the Irembo invoice number are kept for the accountant, the titulaire,
   the data manager (post "manager") and the admin. Same list as journal/invoice_finder.php (the buttons). */
$IF_EDIT_POSTS = ['accountant', 'titulaire', 'manager', 'admin'];
if (in_array($action, ['registerDebt', 'cancel', 'setIrembo'], true)) {
    if (empty($_SESSION['valid_user'])) {
        http_response_code(401);
        echo json_encode(["success" => false, "message" => "Your session has ended. Sign in again."]);
        exit;
    }
    if (!in_array(strtolower(trim((string) ($_SESSION['post'] ?? ''))), $IF_EDIT_POSTS, true)) {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Only the accountant, the titulaire, the data manager or the admin can do this."]);
        exit;
    }
}

if ($action == "list") {
    $date = $_GET['date'] ?? date('Y-m-d');
    $page = $_GET['page'] ?? 1;

    echo json_encode(
        $controller->listByDate($date, $page)
    );
}

if ($action == "find") {
    $receipt = $_GET['receipt'];

    $found = $controller->findReceipt($receipt);
    /* 15 Dec 2026: the Irembo invoice number of the receipt (and whether it is cancelled), for the "Irembo invoice" button */
    if (is_array($found) && !empty($found['header'])) {
        try {
            $st = $db->prepare("SELECT MAX(NULLIF(irembo_invoice, '')) inv, MAX(irembo_status) st,
                                       MAX(CASE WHEN deleted = 2 OR active = 0 THEN 1 ELSE 0 END) cancelled
                                FROM receipts WHERE receipt_id = ?");
            $st->execute([$receipt]);
            $ir = $st->fetch(PDO::FETCH_ASSOC) ?: [];
            $found['irembo'] = ['invoice' => (string) ($ir['inv'] ?? ''), 'status' => (int) ($ir['st'] ?? 0), 'cancelled' => (int) ($ir['cancelled'] ?? 0)];
        } catch (Throwable $e) {
            $found['irembo'] = null;
        }
    }
    echo json_encode($found);
}

/* 15 Dec 2026: set or correct the Irembo invoice number of a receipt (Invoice finder > "Irembo invoice").
   POST json {receipt, invoice}. 12 digits starting with 88, as every Irembo bill number; not already on another
   receipt; not on a cancelled receipt. An empty number removes it (the receipt is then counted as cash again).
   Each change is kept in receipt_irembo_invoice_log (db/migrations/2026_12_15_receipt_irembo_invoice_log.sql). */
if ($action == "setIrembo") {
    $fail = function ($msg, $code = 400) { http_response_code($code); echo json_encode(["success" => false, "message" => $msg]); exit; };
    if (empty($_SESSION['valid_user'])) $fail("Your session has ended. Sign in again.", 401);
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') $fail("Use POST.", 405);

    $in = json_decode(file_get_contents("php://input"), true) ?: [];
    $receipt = (int) ($in['receipt'] ?? 0);
    $invoice = preg_replace('/\s+/', '', (string) ($in['invoice'] ?? ''));
    if ($receipt <= 0) $fail("Missing receipt number.");
    if ($invoice !== '' && !preg_match('/^88\d{10}$/', $invoice)) $fail("An Irembo invoice number has 12 digits and starts with 88.");

    try {
        $st = $db->prepare("SELECT MAX(NULLIF(irembo_invoice, '')) inv, MAX(irembo_status) st, COUNT(*) n,
                                   MAX(CASE WHEN deleted = 2 OR active = 0 THEN 1 ELSE 0 END) cancelled
                            FROM receipts WHERE receipt_id = ?");
        $st->execute([$receipt]);
        $cur = $st->fetch(PDO::FETCH_ASSOC);
        if (!$cur || (int) $cur['n'] === 0) $fail("Receipt #$receipt was not found.", 404);
        if ((int) $cur['cancelled'] === 1) $fail("Receipt #$receipt is cancelled: its Irembo invoice cannot be changed.");
        $old = (string) ($cur['inv'] ?? '');
        if ($old === $invoice) { echo json_encode(["success" => true, "unchanged" => true, "invoice" => $invoice, "message" => "No change"]); exit; }

        if ($invoice !== '') {
            $du = $db->prepare("SELECT receipt_id FROM receipts WHERE irembo_invoice = ? AND receipt_id <> ? LIMIT 1");
            $du->execute([$invoice, $receipt]);
            $other = $du->fetchColumn();
            if ($other) $fail("Invoice $invoice is already on receipt #$other.", 409);
        }

        $newStatus = $invoice === '' ? 0 : 1;
        $db->beginTransaction();
        $up = $db->prepare("UPDATE receipts SET irembo_invoice = ?, irembo_status = ? WHERE receipt_id = ?");
        $up->execute([$invoice === '' ? null : $invoice, $newStatus, $receipt]);
        try {
            $lg = $db->prepare("INSERT INTO receipt_irembo_invoice_log (receipt_id, old_invoice, new_invoice, old_status, new_status, changed_by) VALUES (?, ?, ?, ?, ?, ?)");
            $lg->execute([$receipt, $old === '' ? null : $old, $invoice === '' ? null : $invoice, (int) ($cur['st'] ?? 0), $newStatus,
                          (string) ($_SESSION['name'] ?? $_SESSION['valid_user'])]);
        } catch (Throwable $e) {
            error_log('[invoice_finder] receipt_irembo_invoice_log: ' . $e->getMessage());   // table not created yet: the change still saves
        }
        $db->commit();
        echo json_encode(["success" => true, "invoice" => $invoice, "old" => $old, "status" => $newStatus,
                          "message" => $invoice === '' ? "Irembo invoice removed" : "Irembo invoice saved"]);
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        $fail("Could not save: " . $e->getMessage(), 500);
    }
    exit;
}
if ($action == "getClientInfo") {

    $client_id = $_GET['client_id'] ?? null;

    echo json_encode(
        $controller->getClientInfo($client_id)
    );
}
if ($action == "registerDebt") {

    $data = [
        "receipt"   => $_POST['receipt'],
        "client_id" => $_POST['client_id'],
        "nid"       => $_POST['nid'],
        "tel"       => $_POST['tel'],
        "district"  => $_POST['district'],
        "sec"       => $_POST['sec'],
        "cell"      => $_POST['cell'],
        "village"   => $_POST['village'],
        "amount"    => $_POST['amount'],
        "dispo"     => $_POST['dispo'],
        "date"      => $_POST['date'],
        "pdate"     => $_POST['pdate'],
        "user"      => $_SESSION['name']
    ];

    echo json_encode(
        $controller->registerDebt($data)
    );
}
if ($action == "cancel") {

    $data = json_decode(file_get_contents("php://input"), true);

    $receipt = $data['receipt'] ?? null;
    $reason  = $data['why'] ?? null;

    if (!$receipt || !$reason) {
        echo json_encode([
            "success" => false,
            "message" => "Missing receipt or reason"
        ]);
        exit;
    }

    $result = $controller->cancelReceipt($receipt, $reason);

    echo json_encode($result);
    exit;
}
