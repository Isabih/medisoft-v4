<?php
/**
 * GET care/api/nutrition/catalogue.php — the lists the nutrition pages need, in one call:
 * the catalogue (care/config/nut-catalogue.json), the host services (for "referred from"), and the host
 * products that look like nutrition products (the gap list, requirements D6). Read only.
 */
require_once __DIR__ . '/_init.php';

$services = $dbh->query('SELECT id, service FROM services ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);

$cat = nut_catalogue();
$words = $cat['product_keywords']['words'];
$where = implode(' OR ', array_fill(0, count($words), 'UPPER(description) LIKE ?'));
$st = $dbh->prepare("SELECT prod_id, description FROM products WHERE $where ORDER BY description LIMIT 100");
$st->execute(array_map(fn($w) => '%' . $w . '%', $words));

hz_ok([
    'catalogue' => $cat,
    'services' => array_map(fn($s) => ['id' => (int) $s['id'], 'name' => $s['service']], $services),
    'products' => array_map(fn($p) => ['id' => (int) $p['prod_id'], 'name' => $p['description']], $st->fetchAll(PDO::FETCH_ASSOC)),
]);
