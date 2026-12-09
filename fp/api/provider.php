<?php
/* =============================================================================
   /api/provider.php  (7 Dec 2026)
   GET - the signed-in provider, as the Follow-up form prints it: full name,
         qualification (users.qualification_code, else the post), licence number
         and the drawn signature kept in users.signature
         ("image=data:image/png;base64,...&user=.."). Only the signed-in user's own row
         is read; nothing is written.
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('GET');

$id = current_provider_id();
$out = ['userId' => $id, 'name' => current_provider_name(), 'qualification' => null,
        'license' => null, 'signature' => null];

if ($id !== null) {
    $cols = [];
    foreach (['fullname', 'post', 'qualification_code', 'license_number', 'signature'] as $c) {
        if (fp_table_has_column('users', $c)) $cols[] = $c;
    }
    if ($cols) {
        $st = db()->prepare('SELECT ' . implode(', ', $cols) . ' FROM users WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        $u = $st->fetch() ?: [];
        if (!empty($u['fullname'])) $out['name'] = trim((string)$u['fullname']);
        $q = trim((string)($u['qualification_code'] ?? ''));
        if ($q === '') $q = ucfirst(trim((string)($u['post'] ?? ($_SESSION['post'] ?? ''))));
        $out['qualification'] = $q !== '' ? $q : null;
        $lic = trim((string)($u['license_number'] ?? ''));
        $out['license'] = $lic !== '' ? $lic : null;
        /* stored as "image=data:image/png;base64,...": hand back the data URL only, and only an image one */
        $sig = trim((string)($u['signature'] ?? ''));
        if (strpos($sig, 'image=') === 0) $sig = substr($sig, 6);
        /* it is stored as the form string that sent it ("image=...&user=14"): keep the picture only */
        $amp = strpos($sig, '&');
        if ($amp !== false) $sig = substr($sig, 0, $amp);
        if (preg_match('#^data:image/(png|jpe?g|gif|webp);base64,[A-Za-z0-9+/=\s]+$#', $sig)) $out['signature'] = $sig;
    }
}

json_ok($out);
