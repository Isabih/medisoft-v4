<?php
/**
 * Can the pharmacy actually dispense these medicines?
 *
 * The protocol suggestions used to carry hard-coded stock figures, and a medicine
 * the facility does not stock at all looked identical to one it has on the shelf —
 * the nurse only found out at "Send to pharmacy", if at all. This answers the
 * question with the SAME function that decides the real push
 * (ncd_resolve_rx_product), so the badge on the card and what the pharmacy
 * receives can never disagree.
 *
 * GET  ?items=Amlodipine|5 mg|Tablet;Lisinopril|10 mg|Tablet
 * POST {"items":[{"name":"Amlodipine","dose":"5 mg","form":"Tablet"}, ...]}
 *
 * -> { ok:true, data:[ { name, dose, available, reason, message, prod_id,
 *                        product, stock } ] }
 */
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';
require_once __DIR__ . '/../includes/ncd_orders_bridge.php';

safe_endpoint(function (): void {
    require_method(['GET', 'POST']);

    $items = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = request_json();
        foreach ((array) ($body['items'] ?? []) as $it) {
            $items[] = ['name' => (string) ($it['name'] ?? ''), 'dose' => (string) ($it['dose'] ?? ''), 'form' => (string) ($it['form'] ?? '')];
        }
    } else {
        foreach (array_filter(explode(';', (string) query_param('items'))) as $chunk) {
            $parts = explode('|', $chunk);
            $items[] = ['name' => trim($parts[0] ?? ''), 'dose' => trim($parts[1] ?? ''), 'form' => trim($parts[2] ?? '')];
        }
    }
    $items = array_values(array_filter($items, static fn($i) => $i['name'] !== ''));
    if (!$items) { json_response(['ok' => true, 'data' => []]); }
    if (count($items) > 40) { $items = array_slice($items, 0, 40); }

    $pdo = db();
    $m = ncd_medisoft_conn();
    // No Medisoft link: report unknown rather than claiming everything is stocked.
    if (!$m) {
        json_response(['ok' => true, 'data' => array_map(static fn($i) => $i + [
            'available' => null, 'reason' => 'medisoft_unreachable', 'message' => null,
            'prod_id' => null, 'product' => null, 'stock' => null,
        ], $items)]);
    }

    $out = [];
    foreach ($items as $i) {
        $res = ncd_resolve_rx_product($pdo, $m, [
            'drug_name' => $i['name'], 'dose' => $i['dose'], 'form' => $i['form'], 'medication_id' => null,
        ]);
        $row = $i + ['available' => false, 'reason' => null, 'message' => null,
                     'prod_id' => null, 'product' => null, 'stock' => null];
        if (!empty($res['ok'])) {
            $pid = (int) $res['prod_id'];
            $q = mysqli_query($m, "SELECT description, qtty FROM " . MEDISOFT_DB . ".products WHERE prod_id = $pid");
            $p = $q ? mysqli_fetch_assoc($q) : null;
            $row['available'] = true;
            $row['prod_id']   = $pid;
            $row['product']   = $p['description'] ?? null;
            $row['stock']     = isset($p['qtty']) ? (float) $p['qtty'] : null;
        } else {
            $row['reason']  = (string) ($res['reason'] ?? 'unavailable');
            $row['message'] = (string) ($res['message'] ?? '');
        }
        $out[] = $row;
    }
    json_response(['ok' => true, 'data' => $out]);
}, 'medication-availability');
