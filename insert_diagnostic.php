<?php
/* insert_diagnostic.php  (POST diagnostic=...)  (12 Nov 2026)
   Adds one diagnosis to the `diagnostic` table (the secondary diagnosis list) for second_diagnostic.php, which posted
   here although this file was never on this machine. Answers an HTML alert that the page shows as it is. A diagnosis
   that already exists (same text, any case) is not added twice. Needs a signed-in user. */
session_start();
if (empty($_SESSION['valid_user'])) {
    http_response_code(401);
    echo '<div class="alert alert-danger">Your session expired. Sign in again.</div>';
    exit;
}
include(__DIR__ . '/link.php');
mysqli_set_charset($link, 'utf8mb4');

$diag = trim((string) ($_POST['diagnostic'] ?? ''));
$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
if ($diag === '') { echo '<div class="alert alert-danger">Diagnostic field cannot be empty.</div>'; exit; }
if (mb_strlen($diag) > 250) { echo '<div class="alert alert-danger">That diagnostic is too long (250 characters at most).</div>'; exit; }

$st = mysqli_prepare($link, 'SELECT 1 FROM diagnostic WHERE LOWER(diagnostic) = LOWER(?) LIMIT 1');
mysqli_stmt_bind_param($st, 's', $diag);
mysqli_stmt_execute($st);
mysqli_stmt_store_result($st);
$exists = mysqli_stmt_num_rows($st) > 0;
mysqli_stmt_close($st);
if ($exists) { echo '<div class="alert alert-warning">&ldquo;' . $h($diag) . '&rdquo; is already in the list.</div>'; exit; }

$ins = mysqli_prepare($link, 'INSERT INTO diagnostic (diagnostic) VALUES (?)');
mysqli_stmt_bind_param($ins, 's', $diag);
if (mysqli_stmt_execute($ins)) echo '<div class="alert alert-success">&ldquo;' . $h($diag) . '&rdquo; was added.</div>';
else echo '<div class="alert alert-danger">The diagnostic could not be saved.</div>';
mysqli_stmt_close($ins);