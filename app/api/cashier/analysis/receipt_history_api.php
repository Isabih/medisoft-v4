<?php
// app/api/cashier/analysis/receipt_history_api.php
//
// Receipt history of one patient (journal/receipt_history.php, "Historic" under Souches).
//   ?action=patients&q=<text>                       patients matching a name / code (id prefix) / NID / UPID / card no.
//   ?action=history&client_id=<id>[&from=&to=]      every receipt of that patient, newest first
//
// Read-only. Amounts follow the cashier receipt (ReceiptModel::getReceiptFullInfo): only the
// patient-paid lines (orders.insured = 0) of active, non-deleted order lines, and the same
// act exclusions. Unlike that method, each line is counted once.

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['valid_user'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Session expired. Sign in again.']);
    exit;
}

require_once __DIR__ . '/../../../../link2.php';

const RH_EXCLUDED_ACTS = [10, 11, 12, 113, 114, 115, 110, 111, 112, 127, 125, 124, 126, 133, 130, 131, 132];
const RH_MAX_LINES     = 5000;

function rh_out(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function rh_date($s): ?string
{
    $s = trim((string) $s);
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) ? $s : null;
}

try {
    $db = (new Database())->connect();
    $action = $_GET['action'] ?? '';

    /* ---------- patient search ---------- */
    if ($action === 'patients') {
        $q = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($q) < 2) {
            rh_out(['ok' => true, 'data' => []]);
        }
        $stmt = $db->prepare("
            SELECT DISTINCT p.patient_id, p.beneficiary, p.nida, p.tel,
                   TIMESTAMPDIFF(YEAR, p.age, CURDATE()) AS age,
                   CASE WHEN p.sex = 1 THEN 'M' ELSE 'F' END AS sex,
                   i.insurance, u.upid
            FROM patients p
            LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
            LEFT JOIN upid_patients u ON u.patient_id = p.patient_id
            WHERE p.beneficiary LIKE :byname
               OR p.patient_id LIKE :byid
               OR p.nida LIKE :bynida
               OR p.insurance_code LIKE :bycode
               OR p.num_affiliation LIKE :byaffil
               OR u.upid LIKE :byupid
               OR p.tel LIKE :bytel
            ORDER BY (p.patient_id = :exact) DESC, p.beneficiary ASC
            LIMIT 20");
        $stmt->bindValue(':byname', '%' . $q . '%');
        $stmt->bindValue(':exact', ctype_digit($q) ? (int) $q : 0, PDO::PARAM_INT);   // an exact patient code is listed first
        $stmt->bindValue(':byid', $q . "%");   // patient code = patient_id, prefix match like the OPD search
        $stmt->bindValue(':bycode', $q . "%");
        $stmt->bindValue(':byaffil', $q . "%");
        $stmt->bindValue(':bynida', $q . '%');
        $stmt->bindValue(':byupid', $q . '%');
        $stmt->bindValue(':bytel', $q . '%');
        $stmt->execute();
        rh_out(['ok' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    /* ---------- history of one patient ---------- */
    if ($action === 'history') {
        $clientId = (int) ($_GET['client_id'] ?? 0);
        if ($clientId <= 0) {
            rh_out(['ok' => false, 'message' => 'client_id is required'], 400);
        }
        $from = rh_date($_GET['from'] ?? '');
        $to   = rh_date($_GET['to'] ?? '');

        $pt = $db->prepare("
            SELECT p.patient_id, p.beneficiary, p.nida, p.tel, i.insurance, u.upid
            FROM patients p
            LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
            LEFT JOIN upid_patients u ON u.patient_id = p.patient_id
            WHERE p.patient_id = ? LIMIT 1");
        $pt->execute([$clientId]);
        $patient = $pt->fetch(PDO::FETCH_ASSOC);
        if (!$patient) {
            rh_out(['ok' => false, 'message' => 'Patient not found'], 404);
        }

        $sql = "
            SELECT r.receipt_id, r.receipt_date, r.irembo_status, r.irembo_invoice,
                   o.type, o.item, o.quantity, o.unityp,
                   u.fullname AS cashier,
                   c.name_consommable, pr.description AS product_name, a.act AS act_name
            FROM receipts r
            JOIN orders o ON o.order_id = r.order_id
            LEFT JOIN users u ON o.user = u.id
            LEFT JOIN consommables c ON o.item = c.id AND o.type = 'consommable'
            LEFT JOIN products pr ON o.item = pr.prod_id AND o.type = 'med'
            LEFT JOIN acts a ON o.item = a.act_id
                 AND o.type IN ('soins','ambulance','consultation','laboratoire','hospitalisation')
            WHERE r.client_id = :cid
              AND r.active > 0
              AND o.deleted = 0
              AND o.insured = 0";
        $params = [':cid' => $clientId];
        if ($from) { $sql .= " AND r.receipt_date >= :from"; $params[':from'] = $from; }
        if ($to)   { $sql .= " AND r.receipt_date <= :to";   $params[':to']   = $to; }
        $sql .= " ORDER BY r.receipt_date DESC, r.receipt_id DESC LIMIT " . RH_MAX_LINES;

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        $insurance = (string) ($patient['insurance'] ?? '');
        $receipts = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $type = $row['type'];
            $qty  = (float) $row['quantity'];
            $unit = (float) $row['unityp'];
            $line = $qty * $unit;
            $name = null;

            if ($type === 'consommable') {
                $name = $row['name_consommable'];
            } elseif ($type === 'med') {
                $name = $row['product_name'];
            } elseif ($type === 'TM') {
                $name = $row['item'] === 'TM-MUSA' ? 'TM-MUSA'
                      : ($insurance !== 'MUSA' ? 'TM-' . $insurance : 'TM-Ambulance');
            } elseif (in_array($type, ['soins', 'ambulance', 'consultation', 'laboratoire', 'hospitalisation'], true)) {
                if (!in_array((int) $row['item'], RH_EXCLUDED_ACTS, true)) {
                    $name = $row['act_name'];
                }
            }
            if ($name === null || $name === '') {
                continue;
            }

            $id = (string) $row['receipt_id'] . '|' . $row['receipt_date'];
            if (!isset($receipts[$id])) {
                $receipts[$id] = [
                    'receipt' => (string) $row['receipt_id'],
                    'date'    => $row['receipt_date'],
                    'cashier' => (string) ($row['cashier'] ?? ''),
                    // same rule as the Souches relevé: Irembo when irembo_status = 1, otherwise cash
                    'method'  => (int) $row['irembo_status'] === 1 ? 'IREMBO' : 'CASH',
                    'invoice' => (string) ($row['irembo_invoice'] ?? ''),
                    'debt'    => null,
                    'items'   => [],
                    'total'   => 0.0,
                ];
            }
            $receipts[$id]['items'][] = ['name' => $name, 'qty' => $qty, 'unit' => $unit, 'line' => $line];
            $receipts[$id]['total']  += $line;
            if ($receipts[$id]['cashier'] === '' && !empty($row['cashier'])) {
                $receipts[$id]['cashier'] = (string) $row['cashier'];
            }
        }
        /* Debts (dettes2): one row per receipt, "reste" is what is still owed. Skipped quietly if
           the table is missing, so the history still loads. */
        try {
            $ds = $db->prepare("SELECT receipt_id, total, paid, reste FROM dettes2 WHERE client_id = ?");
            $ds->execute([$clientId]);
            $debts = [];
            while ($d = $ds->fetch(PDO::FETCH_ASSOC)) {
                $debts[(string) $d['receipt_id']] = ['total' => (float) $d['total'], 'paid' => (float) $d['paid'], 'reste' => (float) $d['reste']];
            }
            foreach ($receipts as &$rc) {
                if (isset($debts[$rc['receipt']])) { $rc['debt'] = $debts[$rc['receipt']]; }
            }
            unset($rc);
        } catch (Throwable $e) {
            error_log('receipt_history: dettes2 not read: ' . $e->getMessage());
        }

        $receipts = array_values($receipts);

        $grand = 0.0;
        foreach ($receipts as $r) { $grand += $r['total']; }

        $addr = $db->query("SELECT district, hc FROM address LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: ['district' => null, 'hc' => null];

        rh_out([
            'ok'       => true,
            'patient'  => $patient,
            'address'  => $addr,
            'from'     => $from,
            'to'       => $to,
            'count'    => count($receipts),
            'total'    => $grand,
            'receipts' => $receipts,
        ]);
    }

    rh_out(['ok' => false, 'message' => 'Unknown action'], 400);
} catch (Throwable $e) {
    rh_out(['ok' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
