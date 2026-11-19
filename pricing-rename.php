<?php
/* =============================================================================
   pricing-rename.php — rename an item of the price lists (pricingx.php)
   -----------------------------------------------------------------------------
   POST  kind = med | conso | act      id = row id      name = new name
   Replies "ok" (plain text) or "Error: ..." / "Unauthorized".
   Only the NAME changes: price, "changed today" date and the verified flag are
   left alone. Needs a signed-in session, same as the other tarif endpoints.

     med   -> products.description   (full_desc follows only if it was equal)
     conso -> consommables.name_consommable
     act   -> acts.act               (act_old keeps the original wording)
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
$name = trim((string)($_POST['name'] ?? ''));
$name = preg_replace('/\s+/u', ' ', $name);

if ($id <= 0 || $name === '' || mb_strlen($name) > 250) {
    http_response_code(400);
    exit('Error: invalid name');
}

switch ($kind) {
    case 'med':
        $sql = "UPDATE products
                   SET full_desc = IF(full_desc IS NULL OR full_desc = '' OR full_desc = description, ?, full_desc),
                       description = ?
                 WHERE prod_id = ?";
        $types = 'ssi'; $args = [$name, $name, $id];
        break;
    case 'conso':
        $sql = "UPDATE consommables SET name_consommable = ? WHERE id = ?";
        $types = 'si'; $args = [$name, $id];
        break;
    case 'act':
        $sql = "UPDATE acts SET act = ? WHERE act_id = ?";
        $types = 'si'; $args = [$name, $id];
        break;
    default:
        http_response_code(400);
        exit('Error: unknown list');
}

$stmt = mysqli_prepare($link, $sql);
if (!$stmt) {
    http_response_code(500);
    exit('Error: ' . mysqli_error($link));
}
mysqli_stmt_bind_param($stmt, $types, ...$args);
if (!mysqli_stmt_execute($stmt)) {
    http_response_code(500);
    exit('Error: ' . mysqli_stmt_error($stmt));
}
mysqli_stmt_close($stmt);
echo 'ok';
