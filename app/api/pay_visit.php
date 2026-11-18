<?php
// app/api/pay_visit.php
//
// Payment of one patient visit from the Invoice step of the care modal (every consultation).
//   GET  ?action=quote&client_id=&date=[&all=1]
//        The visit exactly as make_receipt.php reports it, plus "pay": what is due after the payment rules
//        (app/logics/visit_payment.php), the rules that apply, whether the visit can be paid, and the
//        patient's phone for Irembo.
//   POST {action:"pay", client_id, date, service, method:"CASH"|"IREMBO", received?, phone?}
//        Applies the rules, posts the TM / ambulance-TM orders, then pays through Complete::insertTmAndReceipt()
//        (the class behind Billing Details):
//          CASH    -> receipt issued at once (change is returned when the amount received is sent)
//          IREMBO  -> an Irembo invoice is created; the browser opens the Irembo window and, once Irembo
//                     confirms, calls confirm_irembo_payment.php, which issues the receipt.
//
// Every amount is worked out here from the database; nothing the browser sends decides what is charged.
// Requires a logged-in user.

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

function vp_out(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($_SESSION['valid_user'])) {
    vp_out(['status' => 'error', 'message' => 'Your session expired. Sign in again.'], 401);
}

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../logics/visit_payment.php';

$in = json_decode((string) file_get_contents('php://input'), true);
$in = is_array($in) ? $in : [];
$action   = (string) ($in['action'] ?? $_GET['action'] ?? '');
$clientId = (int) ($in['client_id'] ?? $_GET['client_id'] ?? 0);
$date     = trim((string) ($in['date'] ?? $_GET['date'] ?? ''));
$all      = !empty($in['all'] ?? $_GET['all'] ?? '');

if ($clientId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    vp_out(['status' => 'error', 'message' => 'A patient and a visit date are required.'], 400);
}
if (!in_array($action, ['quote', 'pay'], true)) {
    vp_out(['status' => 'error', 'message' => 'Unknown action.'], 400);
}

try {
    $pdo = (new Database())->connect();
    $patient = vp_patient($pdo, $clientId);
    if (!$patient) {
        vp_out(['status' => 'error', 'message' => 'Patient not found.'], 404);
    }
    $insu = strtoupper(trim((string) ($patient['insurance'] ?? ''))) ?: 'PRIVE';
    $cat  = vp_cat($patient);

    /* the visit's lines and totals, from the one place that already knows the billing rules (make_receipt.php).
       It is included once per request (it declares its own functions) and its JSON is captured. */
    $_GET = ['client_id' => (string) $clientId, 'date' => $date, 'insu' => $insu, 'cat' => (string) $cat] + ($all ? ['all' => '1'] : []);
    ob_start();
    include __DIR__ . '/make_receipt.php';
    $billing = json_decode((string) ob_get_clean(), true);
    header('Content-Type: application/json; charset=utf-8');   // make_receipt.php set it too; keep ours explicit
    if (!is_array($billing) || ($billing['status'] ?? '') !== 'success') {
        vp_out(['status' => 'error', 'message' => 'The invoice could not be read: ' . ($billing['message'] ?? 'unexpected answer')], 500);
    }

    $plan   = vp_plan($billing, $insu, $cat);
    $reason = vp_block_reason($billing, $plan);

    /* ---------------- quote ---------------- */
    if ($action === 'quote') {
        $last = null;   // the receipt of this visit (how it was paid), shown once the visit is settled
        try {
            $rs = $pdo->prepare("SELECT receipt_id, irembo_status, irembo_invoice FROM receipts
                                 WHERE client_id = ? AND receipt_date = ? AND deleted = 0 AND active > 0 ORDER BY receipt_id DESC LIMIT 1");
            $rs->execute([$clientId, $date]);
            if ($row = $rs->fetch(PDO::FETCH_ASSOC)) {
                $last = ['receipt_id' => (string) $row['receipt_id'],
                         'method'     => (int) $row['irembo_status'] === 1 ? 'IREMBO' : 'CASH',
                         'invoice'    => (string) ($row['irembo_invoice'] ?? '')];
            }
        } catch (Throwable $e) {
            error_log('pay_visit: receipt lookup: ' . $e->getMessage());
        }
        $billing['last_receipt']        = $last;
        $billing['total_tm_booked']     = $billing['total_tm'];       // what is already on the visit
        $billing['total_global_booked'] = $billing['total_global'];
        $billing['total_tm']            = $plan['total_tm'];          // what the patient is going to be charged
        $billing['total_global']        = $plan['due'];
        /* a ticket line already on the visit with 0 Frw (an earlier attempt that was never paid): paying raises it to the
           ticket amount instead of adding a second one, and the panels say so */
        $zeroTicket = false;
        if ($plan['ticket_pending']) {
            $zt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE client_id = ? AND date = ? AND item = ? AND type = 'TM' AND deleted = 0");
            $zt->execute([$clientId, $date, 'TM-' . $insu]);
            $zeroTicket = (int) $zt->fetchColumn() > 0;
        }
        $billing['pay'] = [
            'ticket_zero_order' => $zeroTicket,
            'can_pay'        => $reason === '',
            'reason'         => $reason,
            'due'            => $plan['due'],
            'insu'           => $insu,
            'cat'            => $cat,
            'ticket_pending' => $plan['ticket_pending'],
            'ticket_amount'  => $plan['ticket_amount'],
            'rules'          => $plan['rules'],
            'phone'          => vp_phone($patient['tel'] ?? '') ?? '',
            'patient'        => (string) ($patient['beneficiary'] ?? ''),
        ];
        vp_out($billing);
    }

    /* ---------------- pay ---------------- */
    $method = strtoupper(trim((string) ($in['method'] ?? '')));
    if (!in_array($method, ['CASH', 'IREMBO'], true)) {
        vp_out(['status' => 'error', 'message' => 'Choose Cash or Irembo.'], 422);
    }
    if ($reason !== '') {
        vp_out(['status' => 'error', 'message' => $reason], 409);
    }
    $due = $plan['due'];
    $dueFrw = vp_frw($due);
    $change = null;
    if ($method === 'CASH' && isset($in['received']) && $in['received'] !== '') {
        $received = (float) $in['received'];
        if ($received + 0.0001 < $due) {
            vp_out(['status' => 'error', 'message' => 'The amount received is less than the ' . $dueFrw . ' Frw due.'], 422);
        }
        $change = round($received - $due, 2);
    }
    $phone = '0780000000';
    if ($method === 'IREMBO') {
        if ($dueFrw <= 0) {
            vp_out(['status' => 'error', 'message' => 'Nothing to pay by Irembo: the amount due is 0 Frw. Use Cash to close the visit.'], 422);
        }
        /* The panels no longer ask for a payer phone (hidden 2026-11-01). The Irembo invoice only needs a contact
           number: a valid one sent by the browser, else the patient's own number, else the default Billing Details uses. */
        $phone = vp_phone($in['phone'] ?? '') ?? vp_phone($patient['tel'] ?? '') ?? '0780000000';
    }
    $service = (int) ($in['service'] ?? 0);
    $userId  = (string) ($_SESSION['user_id'] ?? '');
    if ($service <= 0 || $userId === '') {
        vp_out(['status' => 'error', 'message' => 'The service or the signed-in user is missing.'], 400);
    }

    /* the fields Billing Details posts to insert_tm_and_receipt.php, but worked out here */
    $_POST = [
        'client_id'      => (string) $clientId,
        'insu'           => $insu,
        'date'           => $date,
        'service'        => (string) $service,
        'user'           => $userId,
        'cat'            => (string) $cat,
        'tm_type'        => 'TM',
        'tm_item'        => 'TM-' . $insu,
        'unityp'         => (string) $plan['tm_post'],        // the TM ticket / patient share, 0 when none applies
        'ambulance'      => (string) $plan['amb_post'],
        'total_due'      => (string) $dueFrw,
        'payment_type'   => $method,
        'customer_name'  => (string) ($patient['beneficiary'] ?? ''),
        'customer_phone' => $phone,
    ];
    define('IREMBO_API_AS_LIBRARY', true);                    // load class Complete without its own request router
    require_once __DIR__ . '/insert_tm_and_receipt.php';
    header('Content-Type: application/json; charset=utf-8');
    $res = (new Complete())->insertTmAndReceipt();

    if (($res['status'] ?? '') !== 'success') {
        vp_out(['status' => 'error', 'message' => (string) ($res['message'] ?? 'The payment was not accepted.')], 422);
    }
    $res['method']  = $method;
    $res['due']     = $dueFrw;
    $res['change']  = $change;
    $res['ticket_added'] = $plan['ticket_pending'];
    vp_out($res, 200);
} catch (Throwable $e) {
    error_log('pay_visit: ' . $e->getMessage());
    vp_out(['status' => 'error', 'message' => 'The payment could not be processed. Nothing was charged.'], 500);
}
