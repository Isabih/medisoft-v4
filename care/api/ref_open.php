<?php
/**
 * ref_open.php — serve one guideline document from care/data/refs so the
 * consultation page can open it in a modal without leaving the visit.
 *
 * The rule file names a document; this resolves that name INSIDE the refs
 * folder and nowhere else. The name is never used as a path: it is stripped
 * to its basename, joined to the folder, and the resolved real path is then
 * checked to be under the folder's own real path. A name with a slash, a
 * "..", a null byte or a symlink pointing outside is refused before anything
 * is opened.
 *
 * Read-only. It writes nothing and it lists nothing: a document that is not
 * in the folder gets a plain 404 that says which file is missing, so the
 * clinician sees "that guideline is not installed" instead of a blank frame.
 *
 *   GET doc  the file name exactly as the rule file gives it
 */

session_start();
if (empty($_SESSION['valid_user'])) {
    http_response_code(401);
    header('Content-Type: text/plain; charset=utf-8');
    exit("Not logged in\n");
}

$REFS = dirname(__DIR__) . '/data/refs';
$name = (string) ($_GET['doc'] ?? '');

function hz_ref_stop($code, $msg)
{
    http_response_code($code);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    echo '<!doctype html><meta charset="utf-8"><title>Document not available</title>'
       . '<style>body{margin:0;font:14px/1.55 system-ui,Segoe UI,Roboto,sans-serif;color:#1f2933;'
       . 'display:flex;align-items:center;justify-content:center;min-height:100vh;background:#f7f9fb}'
       . 'div{max-width:34em;padding:24px;text-align:center}b{display:block;margin-bottom:.5em;font-size:15px}'
       . 'code{background:#eef2f6;padding:.1em .35em;border-radius:3px}</style>'
       . '<div>' . $msg . '</div>';
    exit;
}

if ($name === '' || strpos($name, "\0") !== false) {
    hz_ref_stop(400, '<b>No document was asked for.</b>');
}

/* the name is a name, never a path */
$base = basename(str_replace('\\', '/', $name));
if ($base === '' || $base === '.' || $base === '..' || $base !== $name) {
    hz_ref_stop(400, '<b>That is not a document name.</b>References name a file in the reference folder, not a path.');
}

$full = $REFS . '/' . $base;
$real = realpath($full);
$rootReal = realpath($REFS);
if ($real === false || $rootReal === false || strncmp($real, $rootReal . DIRECTORY_SEPARATOR, strlen($rootReal) + 1) !== 0 || !is_file($real)) {
    hz_ref_stop(404,
        '<b>This guideline is not installed on this server.</b>'
      . 'The suggestion points at <code>' . htmlspecialchars($base, ENT_QUOTES, 'UTF-8') . '</code>, '
      . 'which has to be placed in the reference folder by whoever owns the clinical content here. '
      . 'Until it is there, the prompt stands on its own and this link has nothing to open.');
}

$ext = strtolower(pathinfo($real, PATHINFO_EXTENSION));
$types = [
    'pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
    'gif' => 'image/gif', 'webp' => 'image/webp', 'svg' => 'image/svg+xml',
    'txt' => 'text/plain; charset=utf-8', 'md' => 'text/plain; charset=utf-8',
    'html' => 'text/html; charset=utf-8', 'htm' => 'text/html; charset=utf-8',
];
if (!isset($types[$ext])) {
    hz_ref_stop(415, '<b>This file cannot be shown here.</b>Only PDFs, images and text are opened in the panel.');
}

header('Content-Type: ' . $types[$ext]);
header('Content-Length: ' . filesize($real));
header('Content-Disposition: inline; filename="' . $base . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=600');
readfile($real);
