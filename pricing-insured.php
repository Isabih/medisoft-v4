<?php
/* =============================================================================
   pricing-insured.php — set an item's Insured flag Yes / No (pricingx.php)
   -----------------------------------------------------------------------------
   POST  kind = med | conso | act      id = row id      insured = 1 | 0
   Replies "ok" (plain text) or "Error: ..." / "Unauthorized".
   Only the insured flag changes: price, the "changed today" date and the
   verified flag are left alone. Needs a signed-in session, like the other
   tarif endpoints.

     med   -> products.insured      (prod_id)
     conso -> consommables.insured  (id)
     act   -> acts.insured          (act_id)
   ============================================================================= */
session_start();
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

if (empty($_SESSION['valid_user']) && empty($_SESSION['name'])) {
    exit('Unauthorized');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Error: POST only');
}

include(__DIR__ . '/link.php');

$kind = (string)($_POST['kind'] ?? '');
$id   = (int)($_POST['id'] ?? 0);
$ins  = (string)($_POST['insured'] ?? '');

if ($id <= 0 || ($ins !== '0' && $ins !== '1')) {
    http_response_code(400);
    exit('Error: invalid value');
}

switch ($kind) {
    case 'med':   $sql = "UPDATE products SET insured = ? WHERE prod_id = ?"; break;
    case 'conso': $sql = "UPDATE consommables SET insured = ? WHERE id = ?"; break;
    case 'act':   $sql = "UPDATE acts SET insured = ? WHERE act_id = ?"; break;
    default:
        http_response_code(400);
        exit('Error: unknown list');
}

$stmt = mysqli_prepare($link, $sql);
if (!$stmt) {
    http_response_code(500);
    exit('Error: ' . mysqli_error($link));
}
mysqli_stmt_bind_param($stmt, 'si', $ins, $id);
if (!mysqli_stmt_execute($stmt)) {
    http_response_code(500);
    exit('Error: ' . mysqli_stmt_error($stmt));
}
mysqli_stmt_close($stmt);
echo 'ok';
