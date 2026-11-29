<?php
/* app/api/support/chat.php - 29 Nov 2026. Online support chat (Reception sidebar panel).
   GET  ?action=list           this user's last 30 messages (and tries to send any pending ones)
   POST action=send, message   keeps the message and e-mails it to the support address
   Login required; one message every 5 seconds at most; 2000 characters at most. */
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$out = function (array $a, int $code = 200) { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; };
if (empty($_SESSION['valid_user'])) $out(['ok' => false, 'message' => 'Please log in again'], 401);
$username = (string) $_SESSION['valid_user'];
$fullname = (string) ($_SESSION['name'] ?? $_SESSION['fullname'] ?? $username);
session_write_close();

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../support/SupportMail.php';

try {
    $db = (new Database())->connect();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    if (is_file(__DIR__ . '/../../../db/auto_migrate.php')) {   // creates support_messages on a new database
        try { require_once __DIR__ . '/../../../db/auto_migrate.php'; medisoft_auto_migrate($db); } catch (Throwable $e) {}
    }
    $action = (string) ($_POST['action'] ?? $_GET['action'] ?? 'list');

    /* 29 Nov 2026: the sender (users: fullname, email, contact) and the facility (address: hc, district, province, fosaid) */
    $sender = ['fullname' => $fullname, 'email' => '', 'contact' => ''];
    try {
        $us = $db->prepare("SELECT fullname, email, contact FROM users WHERE username = ? LIMIT 1");
        $us->execute([$username]);
        if ($u = $us->fetch(PDO::FETCH_ASSOC)) {
            $sender = ['fullname' => trim((string) $u['fullname']) ?: $fullname, 'email' => trim((string) $u['email']), 'contact' => trim((string) $u['contact'])];
        }
    } catch (Throwable $e) {}
    $fac = ['name' => '', 'fosaid' => ''];
    try {
        $a = $db->query("SELECT hc, district, province, fosaid FROM address WHERE address_id = 1")->fetch(PDO::FETCH_ASSOC) ?: [];
        $hc = trim((string) ($a['hc'] ?? ''));
        $fac['name'] = trim(($hc !== '' ? $hc . ' Health Center' : '') . (!empty($a['district']) ? ', ' . trim((string) $a['district']) . ' district' : '') . (!empty($a['province']) ? ', ' . trim((string) $a['province']) : ''), ', ');
        $fac['fosaid'] = trim((string) ($a['fosaid'] ?? ''));
    } catch (Throwable $e) {}
    $whoLine = $sender['fullname'] . ($sender['contact'] !== '' ? ' - tel ' . $sender['contact'] : '');

    if ($action === 'send') {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') $out(['ok' => false, 'message' => 'POST only'], 405);
        $msg = trim((string) ($_POST['message'] ?? ''));
        $msg = preg_replace("/\r\n?/", "\n", $msg);
        if ($msg === '') $out(['ok' => false, 'message' => 'Write a message first'], 400);
        if (mb_strlen($msg) > 2000) $out(['ok' => false, 'message' => 'The message is too long (2000 characters at most)'], 400);
        $last = $db->prepare("SELECT MAX(created_at) FROM support_messages WHERE username = ?");
        $last->execute([$username]);
        $lt = $last->fetchColumn();
        if ($lt && strtotime((string) $lt) > time() - 5) $out(['ok' => false, 'message' => 'Please wait a few seconds before sending again'], 429);

        $page = substr((string) ($_POST['page'] ?? ''), 0, 250);
        $db->prepare("INSERT INTO support_messages (username, fullname, sender_email, facility, fosaid, page, message, email_to, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())")
           ->execute([$username, $whoLine, $sender['email'], $fac['name'], $fac['fosaid'], $page, $msg, SupportMail::to()]);
    }
    /* messages written before these details were kept get them before they are sent */
    try {
        $db->prepare("UPDATE support_messages SET fullname = ?, sender_email = ?, facility = ?, fosaid = ? WHERE username = ? AND status = 'pending' AND (sender_email = '' OR fosaid = '')")
           ->execute([$whoLine, $sender['email'], $fac['name'], $fac['fosaid'], $username]);
    } catch (Throwable $e) {}

    [$sent, $failed, $err] = SupportMail::flush($db, 10);

    $st = $db->prepare("SELECT id, message, status, created_at, sent_at FROM support_messages WHERE username = ? ORDER BY id DESC LIMIT 30");
    $st->execute([$username]);
    $rows = array_reverse($st->fetchAll(PDO::FETCH_ASSOC));
    $pending = 0;
    foreach ($rows as $r) if ($r['status'] !== 'sent') $pending++;
    $out([
        'ok' => true,
        'to' => SupportMail::to(),
        'configured' => SupportMail::configured(),
        'sender' => ['name' => $sender['fullname'], 'email' => $sender['email'], 'facility' => $fac['name'], 'fosaid' => $fac['fosaid']],
        'pending' => $pending,
        'note' => $pending ? (SupportMail::configured() ? 'Waiting for the internet - it will be sent automatically' : 'Saved - it will be e-mailed once the support e-mail settings are filled in') : '',
        'messages' => $rows,
    ]);
} catch (Throwable $e) {
    error_log('[support chat] ' . $e->getMessage());
    $out(['ok' => false, 'message' => 'Could not reach the support chat right now'], 500);
}
