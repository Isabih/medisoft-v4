<?php

require __DIR__ . '/_bootstrap.php';

$pdo->exec('CREATE TABLE IF NOT EXISTS stock_suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(40) NULL,
    contact VARCHAR(150) NULL,
    notes VARCHAR(255) NULL,
    created_by INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_supplier_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

if ((int) $pdo->query('SELECT COUNT(*) FROM stock_suppliers')->fetchColumn() === 0) {
    $hist = $pdo->query("SELECT DISTINCT TRIM(from_to) AS n FROM stock
                         WHERE from_to IS NOT NULL AND TRIM(from_to) <> '' AND received > 0
                           AND from_to NOT IN ('Distribution', 'Loss')")->fetchAll();
    $ins = $pdo->prepare('INSERT IGNORE INTO stock_suppliers (name) VALUES (?)');
    foreach ($hist as $h) { $ins->execute([$h['n']]); }
}

$action = (string) param('action', '');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    ok($pdo->query('SELECT id, name, phone, contact, notes FROM stock_suppliers ORDER BY name')->fetchAll());
}

require_stock_manager();

if ($action === 'add') {
    $name    = trim((string) param('name', ''));
    $phone   = trim((string) param('phone', ''));
    $contact = trim((string) param('contact', ''));
    $notes   = trim((string) param('notes', ''));
    if ($name === '')            fail('Enter the supplier name');
    if (mb_strlen($name) > 150)  fail('Name is too long');

    $dup = $pdo->prepare('SELECT id, name FROM stock_suppliers WHERE LOWER(name) = LOWER(?)');
    $dup->execute([$name]);
    if ($d = $dup->fetch()) fail('"' . $d['name'] . '" is already registered', 409, ['code' => 'duplicate', 'existing' => $d]);

    $st = $pdo->prepare('INSERT INTO stock_suppliers (name, phone, contact, notes, created_by) VALUES (?,?,?,?,?)');
    $st->execute([$name, $phone ?: null, $contact ?: null, $notes ?: null, $ME['id'] ?: null]);
    ok(['id' => (int) $pdo->lastInsertId(), 'name' => $name, 'phone' => $phone, 'contact' => $contact, 'notes' => $notes], ['message' => 'Supplier saved']);
}

fail('Unknown action');
