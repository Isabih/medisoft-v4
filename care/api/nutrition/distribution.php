<?php
/**
 * care/api/nutrition/distribution.php — the distribution ledger (requirements §2.4, D6).
 *   GET  ?patient_id=N   the host dispensings of nutrition products for this patient (last 90 days) that are not
 *                        yet in the ledger: what a ledger row can be attached to.
 *   POST                 enrolment_id, order_id, funder, criteria_code, tracnet. Product, date and quantity are
 *                        read from the host order — one hand-out, one stock movement, one ledger row.
 * The product must have been dispensed through the host (Treatment), which moves the stock; this file never does.
 */
require_once __DIR__ . '/_init.php';

$words = nut_catalogue()['product_keywords']['words'];
$like = '(' . implode(' OR ', array_fill(0, count($words), 'UPPER(p.description) LIKE ?')) . ')';
$likeArgs = array_map(fn($w) => '%' . $w . '%', $words);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $pid = (int) ($_GET['patient_id'] ?? 0);
    $st = $dbh->prepare("SELECT o.order_id, DATE(o.`date`) AS d, o.item AS product_id, p.description AS product, o.quantity
        FROM orders o JOIN products p ON p.prod_id = o.item
        LEFT JOIN nut_distribution n ON n.order_id = o.order_id
        WHERE o.client_id = ? AND o.type = 'med' AND (o.deleted IS NULL OR o.deleted = 0) AND n.id IS NULL
          AND o.`date` >= DATE_SUB(CURDATE(), INTERVAL 90 DAY) AND $like
        ORDER BY o.`date` DESC LIMIT 50");
    $st->execute([$pid, ...$likeArgs]);
    hz_ok(['orders' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

nut_method('POST');
$b = hz_body();
$e = nut_require_enrolment($dbh, $b['enrolment_id'] ?? 0);
if ((int) $e['arm'] !== NUT_ARM_MALNUTRITION) hz_fail('The distribution ledger is for the Malnutrition programme');
$funder = nut_code($b['funder'] ?? null, 'funders');
$crit = nut_code($b['criteria_code'] ?? null, 'criteria');
if (!$funder) hz_fail('Purchased under is required');
if (!$crit) hz_fail('Met criteria is required');

$st = $dbh->prepare("SELECT o.order_id, o.client_id, DATE(o.`date`) AS d, o.item, o.quantity, o.deleted
    FROM orders o JOIN products p ON p.prod_id = o.item WHERE o.order_id = ? AND o.type = 'med' AND $like");
$st->execute([(int) ($b['order_id'] ?? 0), ...$likeArgs]);
$o = $st->fetch(PDO::FETCH_ASSOC);
if (!$o) hz_fail('Choose a dispensing of a nutrition product (Treatment) first');
if ((int) $o['client_id'] !== (int) $e['patient_id']) hz_fail('That dispensing is for another patient');
if ((int) $o['deleted'] !== 0) hz_fail('That dispensing was cancelled');

$dbh->prepare('INSERT INTO nut_distribution (enrolment_id, patient_id, dist_date, product_id, order_id, funder, tracnet, criteria_code, quantity, user_id)
               VALUES (?,?,?,?,?,?,?,?,?,?)')
    ->execute([$e['id'], $e['patient_id'], $o['d'], (int) $o['item'], (int) $o['order_id'], $funder, nut_str($b['tracnet'] ?? null, 40),
               $crit, (float) $o['quantity'], nut_user()]);
hz_ok(['id' => (int) $dbh->lastInsertId()]);
