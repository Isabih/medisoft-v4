<?php
/**
 * Attachments (document scans, staff documents).
 *
 *   POST file.php?res=documents&id=N      multipart, field "file"   attach (replaces the previous one)
 *   GET  file.php?res=documents&id=N      download (the uploads folder is closed to the web, files only leave through here)
 *   POST file.php?res=documents&id=N&action=remove   detach
 * Allowed: pdf, jpg, png, doc(x), xls(x), txt, up to 8 MB. Stored under a random name outside any guessable path.
 */
require __DIR__ . '/_bootstrap.php';

$R = adm_resources();
$key = (string) param('res', '');
if (!isset($R[$key]) || empty($R[$key]['file'])) fail('This kind of record has no attachment');
$r = $R[$key]; $t = $r['t'];
$id = (int) param('id', 0);
if ($id <= 0) fail('Missing id');
$dir = __DIR__ . '/../uploads';

$st = $pdo->prepare('SELECT id, file_name, file_path FROM ' . $t . ' WHERE id = ? AND deleted = 0');
$st->execute([$id]);
$row = $st->fetch();
if (!$row) fail('Not found', 404);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    gate_resource($r, false);
    if (!$row['file_path']) fail('No attachment', 404);
    $path = $dir . '/' . basename($row['file_path']);
    if (!is_file($path)) fail('The file is missing on the server', 404);
    $ext = strtolower(pathinfo($row['file_name'], PATHINFO_EXTENSION));
    $types = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'txt' => 'text/plain'];
    header_remove('Content-Type');
    header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: ' . (isset($types[$ext]) ? 'inline' : 'attachment') . '; filename="' . str_replace(['"', "\r", "\n"], '', $row['file_name']) . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

gate_resource($r, true);
$unlink = function () use ($dir, $row) { if ($row['file_path'] && is_file($dir . '/' . basename($row['file_path']))) @unlink($dir . '/' . basename($row['file_path'])); };

if ((string) param('action', '') === 'remove') {
    $unlink();
    $pdo->prepare('UPDATE ' . $t . ' SET file_name = NULL, file_path = NULL, updated_by = ? WHERE id = ?')->execute([$ME['id'], $id]);
    ok(['id' => $id], ['message' => 'Attachment removed']);
}

if (empty($_FILES['file']) || !is_array($_FILES['file'])) fail('Choose a file to attach');
$f = $_FILES['file'];
if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) fail('The file is too large (8 MB at most)');
if ($f['error'] !== UPLOAD_ERR_OK) fail('The upload failed (code ' . (int) $f['error'] . ')');
if ($f['size'] > ADM_UPLOAD_MAX) fail('The file is too large (8 MB at most)');
$name = trim(preg_replace('/[\x00-\x1F\x7F\\\\\/]+/', '', (string) $f['name']));
$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
if (!in_array($ext, ADM_UPLOAD_EXT, true)) fail('Not an accepted file type. Use: ' . implode(', ', ADM_UPLOAD_EXT));
if (!is_dir($dir) && !mkdir($dir, 0775, true)) fail('The uploads folder cannot be created', 500);

$stored = bin2hex(random_bytes(16)) . '.' . $ext;
if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $stored)) fail('The file could not be saved on the server', 500);
$unlink();
$pdo->prepare('UPDATE ' . $t . ' SET file_name = ?, file_path = ?, updated_by = ? WHERE id = ?')->execute([mb_substr($name, 0, 250), $stored, $ME['id'], $id]);
ok(['id' => $id, 'file_name' => $name], ['message' => 'File attached']);
