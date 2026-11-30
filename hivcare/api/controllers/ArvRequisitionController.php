<?php
/**
 * ARV requisitions from the HIV care pharmacy to the central store.
 *
 * Writes the SAME shared req/req_code tables the Medisoft dispense counter
 * uses, so every ARV requisition appears in the storekeeper's queue at
 * medisoft/pharmacy/stock/index.php#Requisitions untouched - the store
 * confirm step then increments products.qtty exactly as it does for the
 * general pharmacy.
 *
 * The catalog is restricted to the ARV formulary (descriptions matching the
 * ARV Stock Dashboard drug keys) so the HIV pharmacy cannot requisition
 * general medicines through this screen.
 *
 *   GET  arv-requisitions?action=current            requisition being prepared (+lines)
 *   GET  arv-requisitions?action=products&q=text    ARV products with counter qty + store balance
 *   GET  arv-requisitions?action=low                ARVs running low at the counter, suggested qty
 *   GET  arv-requisitions?action=pending            sent, awaiting store confirmation
 *   GET  arv-requisitions?action=lines&req_number=N lines of any requisition (read-only)
 *   POST arv-requisitions?action=add     {req_number, date, comment, product, qtty}
 *   POST arv-requisitions?action=update  {req_number, product, qtty}
 *   POST arv-requisitions?action=remove  {req_number, product}
 *   POST arv-requisitions?action=send    {req_number}
 */
class ArvRequisitionController
{
    private function pdo(): PDO
    {
        return hiv_pdo();
    }

    private function userId(): int
    {
        return (int) ($_SESSION['user_id'] ?? 0);
    }

    /** Canonical ARV formulary - same keys as the stock dashboard. */
    public static function arvDrugs(): array
    {
        return [
            'TDF/3TC/DTG', 'ABC/3TC + DTG', 'TDF/3TC/EFV', 'ABC/3TC + EFV',
            'AZT/3TC/ATV/r', 'AZT/3TC/LPV/r', 'AZT/3TC/DTG', 'TDF/3TC/ATV/r',
            'TDF/3TC/LPV/r', 'ABC/3TC/ATV/r', 'ABC/3TC/LPV/r',
            'DRV/r + DTG + optimized NRTIs', 'RAL/ETV/DRV/r',
            'AZT + NVP', 'AZT + 3TC + NVP', 'NVP prophylaxis', 'Cotrimoxazole'
        ];
    }

    private function arvProductIds(PDO $pdo): array
    {
        static $ids = null;
        if ($ids === null) {
            $in = implode(',', array_fill(0, count(self::arvDrugs()), '?'));
            $st = $pdo->prepare("SELECT prod_id, description FROM products WHERE description IN ($in)");
            $st->execute(self::arvDrugs());
            $ids = [];
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $ids[(int) $row['prod_id']] = $row['description'];
            }
        }
        return $ids;
    }

    private function facilityId(PDO $pdo): int
    {
        $st = $pdo->prepare('SELECT service_id FROM internal WHERE location = ? LIMIT 1');
        $st->execute(['Main']);
        $v = $st->fetchColumn();
        if ($v === false) {
            $v = $pdo->query('SELECT service_id FROM internal ORDER BY service_id LIMIT 1')->fetchColumn();
        }
        return $v === false ? 1 : (int) $v;
    }

    private function storeBalances(PDO $pdo): array
    {
        static $map = null;
        if ($map === null) {
            $map = [];
            $st = $pdo->query('SELECT s.prod_id, s.balance FROM stock s
                               JOIN (SELECT prod_id, MAX(stock_id) AS last_id FROM stock GROUP BY prod_id) t ON t.last_id = s.stock_id');
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $map[(int) $r['prod_id']] = (int) $r['balance'];
            }
        }
        return $map;
    }

    private function storeBalance(PDO $pdo, int $prodId): ?int
    {
        $map = $this->storeBalances($pdo);
        return array_key_exists($prodId, $map) ? $map[$prodId] : null;
    }

    /* The requisition this user is working on: their latest one; a fresh
       number once the store confirmed it. Numbers come from the global
       sequence (shared with the general counter) but lines are owned per
       user, so concurrent preparation never mixes. */
    private function currentHeader(PDO $pdo): array
    {
        $uid = $this->userId();
        $st = $pdo->prepare('SELECT req_number, MAX(confirmed) AS confirmed, MAX(confirm_dist) AS sent, MIN(date) AS date, MAX(comment) AS comment
                             FROM req_code WHERE user_id = ? GROUP BY req_number ORDER BY MAX(time) DESC, req_number DESC LIMIT 1');
        $st->execute([$uid]);
        $last = $st->fetch(PDO::FETCH_ASSOC);

        $nextNumber = (int) $pdo->query('SELECT COALESCE(MAX(req_number), 0) + 1 FROM req_code')->fetchColumn();

        if (!$last) {
            return ['req_number' => $nextNumber, 'is_new' => true, 'date' => date('Y-m-d'), 'comment' => '', 'sent' => false, 'confirmed' => false];
        }
        if ((int) $last['confirmed'] > 0) {
            return ['req_number' => max($nextNumber, (int) $last['req_number'] + 1), 'is_new' => true, 'date' => date('Y-m-d'), 'comment' => '', 'sent' => false, 'confirmed' => false];
        }
        return ['req_number' => (int) $last['req_number'], 'is_new' => false, 'date' => $last['date'], 'comment' => (string) $last['comment'],
                'sent' => (int) $last['sent'] > 0, 'confirmed' => false];
    }

    private function linesOf(PDO $pdo, int $reqNumber): array
    {
        $st = $pdo->prepare('SELECT DISTINCT r.prod_id, r.prev_qtty, r.order_qtty, r.date, p.description, p.qtty AS counter_qty
                             FROM req r JOIN products p ON p.prod_id = r.prod_id
                             WHERE r.req_number = ? AND r.user_id = ? ORDER BY p.description');
        $st->execute([$reqNumber, $this->userId()]);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $x) {
            $out[] = [
                'prod_id' => (int) $x['prod_id'],
                'description' => $x['description'],
                'prev_qtty' => (int) $x['prev_qtty'],
                'order_qtty' => (int) $x['order_qtty'],
                'counter_qty' => (int) $x['counter_qty'],
                'store_balance' => $this->storeBalance($pdo, (int) $x['prod_id'])
            ];
        }
        return $out;
    }

    public function handle()
    {
        $pdo = $this->pdo();
        $action = (string) ($_GET['action'] ?? $_POST['action'] ?? 'current');

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            if ($action === 'current') {
                $h = $this->currentHeader($pdo);
                $h['lines'] = $h['is_new'] ? [] : $this->linesOf($pdo, $h['req_number']);
                $h['units'] = array_sum(array_column($h['lines'], 'order_qtty'));
                HivDatabase::json($h);
            }

            if ($action === 'products') {
                $q = trim((string) ($_GET['q'] ?? ''));
                $rows = [];
                foreach ($this->arvProductIds($pdo) as $pid => $desc) {
                    if ($q !== '' && stripos($desc, $q) === false) continue;
                    $st = $pdo->prepare('SELECT qtty, urg_qty FROM products WHERE prod_id = ?');
                    $st->execute([$pid]);
                    $p = $st->fetch(PDO::FETCH_ASSOC) ?: ['qtty' => 0, 'urg_qty' => 0];
                    $rows[] = [
                        'prod_id' => $pid,
                        'description' => $desc,
                        'counter_qty' => (int) $p['qtty'],
                        'urg_qty' => (int) $p['urg_qty'],
                        'store_balance' => $this->storeBalance($pdo, $pid)
                    ];
                }
                usort($rows, fn($a, $b) => strcmp($a['description'], $b['description']));
                HivDatabase::json(['ok' => true, 'data' => $rows]);
            }

            if ($action === 'low') {
                $ids = array_keys($this->arvProductIds($pdo));
                if (!$ids) HivDatabase::json(['ok' => true, 'data' => [], 'count' => 0]);
                $in = implode(',', array_fill(0, count($ids), '?'));
                $low = $pdo->prepare("SELECT prod_id, description, qtty, urg_qty FROM products
                                      WHERE prod_id IN ($in) AND qtty <= IF(urg_qty > 0, urg_qty, 3) ORDER BY qtty ASC LIMIT 60");
                $low->execute($ids);
                $rows = [];
                foreach ($low->fetchAll(PDO::FETCH_ASSOC) as $x) {
                    $threshold = (int) ($x['urg_qty'] > 0 ? $x['urg_qty'] : 3);
                    $rows[] = [
                        'prod_id' => (int) $x['prod_id'],
                        'description' => $x['description'],
                        'counter_qty' => (int) $x['qtty'],
                        'urg_qty' => $threshold,
                        'suggested' => max($threshold * 2, $threshold - (int) $x['qtty'] + $threshold),
                        'store_balance' => $this->storeBalance($pdo, (int) $x['prod_id'])
                    ];
                }
                HivDatabase::json(['ok' => true, 'data' => $rows, 'count' => count($rows)]);
            }

            if ($action === 'pending') {
                $st = $pdo->prepare('SELECT rc.req_number, MIN(rc.date) AS date, MAX(rc.comment) AS comment, MAX(rc.confirmed) AS confirmed,
                                            (SELECT COUNT(*) FROM req r WHERE r.req_number = rc.req_number AND r.user_id = rc.user_id) AS line_count,
                                            (SELECT COALESCE(SUM(order_qtty), 0) FROM req r WHERE r.req_number = rc.req_number AND r.user_id = rc.user_id) AS units
                                     FROM req_code rc
                                     WHERE rc.user_id = ? AND rc.confirm_dist = 1
                                     GROUP BY rc.req_number, rc.user_id
                                     ORDER BY rc.req_number DESC LIMIT 50');
                $st->execute([$this->userId()]);
                HivDatabase::json(['ok' => true, 'data' => $st->fetchAll(PDO::FETCH_ASSOC)]);
            }

            if ($action === 'lines') {
                $reqNo = (int) ($_GET['req_number'] ?? 0);
                if ($reqNo <= 0) HivDatabase::fail('Missing requisition number');
                HivDatabase::json(['ok' => true, 'data' => $this->linesOf($pdo, $reqNo)]);
            }

            HivDatabase::fail('Unknown action', 404);
        }

        /* ---------------------------------------------------------- writes */
        $input = HivDatabase::input();
        $arvIds = $this->arvProductIds($pdo);

        if ($action === 'add') {
            $reqNo = (int) ($input['req_number'] ?? 0);
            $prod = (int) ($input['product'] ?? 0);
            $qtty = max(0, (int) ($input['qtty'] ?? 0));
            $date = hiv_date($input['date'] ?? null);
            $comment = trim((string) ($input['comment'] ?? ''));
            if ($reqNo <= 0 || $prod <= 0) HivDatabase::fail('Missing requisition or product');
            if (!isset($arvIds[$prod])) HivDatabase::fail('Only ARV formulary products can be requisitioned here');
            if ($qtty <= 0) HivDatabase::fail('Quantity is required');
            $uid = $this->userId();

            /* same guard as the legacy counter: do not order more than the
               store holds, where the store ledger tracks the product */
            $balance = $this->storeBalance($pdo, $prod);
            if ($balance !== null && $qtty > $balance) {
                HivDatabase::fail('The store only holds ' . $balance . ' of this product - reduce the quantity');
            }

            $dup = $pdo->prepare('SELECT req_id FROM req WHERE req_number = ? AND prod_id = ? AND user_id = ?');
            $dup->execute([$reqNo, $prod, $uid]);
            if ($dup->fetchColumn()) HivDatabase::fail('This product is already on the requisition - update its quantity instead');

            $cur = $pdo->prepare('SELECT qtty FROM products WHERE prod_id = ?');
            $cur->execute([$prod]);
            $prevQtty = (int) $cur->fetchColumn();

            $pdo->prepare('INSERT INTO req (req_id, req_number, prod_id, prev_qtty, order_qtty, date, user_id) VALUES (1, ?, ?, ?, ?, ?, ?)')
                ->execute([$reqNo, $prod, $prevQtty, $qtty, $date, $uid]);
            $pdo->prepare('INSERT INTO req_code (req_number, facility_id, prod_id, period, date, time, comment, user_id) VALUES (?,?,?,?,?,?,?,?)')
                ->execute([$reqNo, $this->facilityId($pdo), $prod, date('M-Y', strtotime($date)), $date, date('Y-m-d H:i:s'), $comment, $uid]);

            HivDatabase::json(['ok' => true, 'message' => 'Line added']);
        }

        if ($action === 'update') {
            $reqNo = (int) ($input['req_number'] ?? 0);
            $prod = (int) ($input['product'] ?? 0);
            $qtty = max(0, (int) ($input['qtty'] ?? 0));
            if ($reqNo <= 0 || $prod <= 0) HivDatabase::fail('Missing requisition or product');
            $chk = $pdo->prepare('SELECT MAX(confirmed) FROM req WHERE req_number = ? AND prod_id = ? AND user_id = ?');
            $chk->execute([$reqNo, $prod, $this->userId()]);
            if ((int) $chk->fetchColumn() === 1) HivDatabase::fail('This requisition is already confirmed');
            $balance = $this->storeBalance($pdo, $prod);
            if ($balance !== null && $qtty > $balance) {
                HivDatabase::fail('The store only holds ' . $balance . ' of this product - reduce the quantity');
            }
            $pdo->prepare('UPDATE req SET order_qtty = ? WHERE req_number = ? AND prod_id = ? AND user_id = ?')
                ->execute([$qtty, $reqNo, $prod, $this->userId()]);
            HivDatabase::json(['ok' => true, 'message' => 'Quantity updated']);
        }

        if ($action === 'remove') {
            $reqNo = (int) ($input['req_number'] ?? 0);
            $prod = (int) ($input['product'] ?? 0);
            if ($reqNo <= 0 || $prod <= 0) HivDatabase::fail('Missing requisition or product');
            $pdo->prepare('DELETE FROM req WHERE req_number = ? AND prod_id = ? AND user_id = ?')
                ->execute([$reqNo, $prod, $this->userId()]);
            $pdo->prepare('DELETE FROM req_code WHERE req_number = ? AND prod_id = ? AND user_id = ?')
                ->execute([$reqNo, $prod, $this->userId()]);
            HivDatabase::json(['ok' => true, 'message' => 'Line removed']);
        }

        if ($action === 'send') {
            $reqNo = (int) ($input['req_number'] ?? 0);
            if ($reqNo <= 0) HivDatabase::fail('Missing requisition number');
            $cnt = $pdo->prepare('SELECT COUNT(*) FROM req WHERE req_number = ? AND user_id = ?');
            $cnt->execute([$reqNo, $this->userId()]);
            if ((int) $cnt->fetchColumn() === 0) HivDatabase::fail('The requisition has no lines');
            $pdo->prepare('UPDATE req_code SET confirm_dist = 1 WHERE req_number = ? AND user_id = ?')
                ->execute([$reqNo, $this->userId()]);
            HivDatabase::json(['ok' => true, 'message' => 'Requisition sent to the store']);
        }

        HivDatabase::fail('Unknown action', 404);
    }
}
