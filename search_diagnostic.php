<?php
/* search_diagnostic.php?term=  (12 Nov 2026)
   The diagnoses of the `diagnostic` table (the secondary diagnosis list) that contain the typed text, as a JSON array
   of strings, for the "Second Diagnostic" report page (second_diagnostic.php). That page called this file but it was
   never on this machine, so searching answered 404. Read only; needs a signed-in user. */
session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['valid_user'])) { http_response_code(401); echo '[]'; exit; }
include(__DIR__ . '/link.php');
mysqli_set_charset($link, 'utf8mb4');

$term = trim((string) ($_GET['term'] ?? ''));
$out = [];
if ($term !== '') {
    $like = '%' . $term . '%';
    $st = mysqli_prepare($link, 'SELECT diagnostic FROM diagnostic WHERE diagnostic LIKE ? ORDER BY diagnostic LIMIT 15');
    mysqli_stmt_bind_param($st, 's', $like);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($r = mysqli_fetch_assoc($res)) $out[] = $r['diagnostic'];
    mysqli_stmt_close($st);
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);