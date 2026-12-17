<?php
// 2026-09-25: save endpoint for care/myaccount.php ("My Account"). Every UPDATE
// below is scoped to $_SESSION['user_id'] - never to a client-supplied id - by
// design: the sibling legacy flow (root userprofile.php + changepassword.php)
// trusts a `?user=` GET param and a hidden `user_id` POST field respectively for
// "whose row", which lets any logged-in user read or rewrite any OTHER user's
// account (password included) just by editing the URL/hidden field. See
// myaccount.php's header comment and the project doc's Gotchas section for the
// full story - not fixed here, this endpoint just doesn't repeat that mistake.
error_reporting(1 | 0);
session_start();

if (empty($_SESSION['valid_user'])) {
    header('Location: ../../login.php');
    exit;
}

require_once __DIR__ . '/../../link.php';   // supplies $dbh (PDO)

$hz_uid    = (int) ($_SESSION['user_id'] ?? 0);
$hz_action = isset($_POST['hz_action']) ? (string) $_POST['hz_action'] : '';

// 2026-09-25: the "My Account" popup (js/account-modal.js) posts these same
// forms from inside an <iframe> pointed at myaccount.php?embed=1 /
// change-password.php?embed=1 - each form carries that along as a hidden
// hz_embed=1 field so the redirect below lands back on an embed=1 page too,
// keeping the result (and its flash message) inside the popup instead of
// bouncing the iframe out to a full, un-embedded page.
function hz_myaccount_embed_qs()
{
    return (isset($_POST['hz_embed']) && $_POST['hz_embed'] === '1') ? '&embed=1' : '';
}

function hz_myaccount_back($qs)
{
    header('Location: ../myaccount.php?' . $qs . hz_myaccount_embed_qs());
    exit;
}

// 2026-09-25: password changes now live on their own page (care/change-password.php,
// split out of myaccount.php so its Profile card had room for the read-only RHIE
// fields) - so a password result redirects back there instead of to myaccount.php.
function hz_password_back($qs)
{
    header('Location: ../change-password.php?' . $qs . hz_myaccount_embed_qs());
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $hz_uid <= 0) {
    $hz_action === 'password' ? hz_password_back('err=bad') : hz_myaccount_back('err=bad');
}

if ($hz_action === 'profile') {
    $username = trim((string) ($_POST['username'] ?? ''));
    if ($username === '') {
        hz_myaccount_back('err=bad');
    }

    // Username must stay unique across staff - the same assumption login.php's
    // "WHERE username = ?" lookup already depends on.
    $dupe = $dbh->prepare('SELECT id FROM users WHERE username = ? AND id != ?');
    $dupe->execute([$username, $hz_uid]);
    if ($dupe->fetch()) {
        hz_myaccount_back('err=user');
    }

    $upd = $dbh->prepare('UPDATE users SET username = ? WHERE id = ?');
    $upd->execute([$username, $hz_uid]);
    $_SESSION['valid_user'] = $username;   // keep the session's own copy in sync
    hz_myaccount_back('ok=1');
}

/* 16 Dec 2026: the user fills in their own phone, email, gender, license number and qualification (My Account).
   Only the signed-in user's own row; only the columns that exist on this facility database; name and role stay
   admin-only (User Management). An empty field is saved as empty (the user cleared it). */
if ($hz_action === 'details') {
    $limits = ['contact' => 20, 'email' => 120, 'gender' => 20, 'license_number' => 64, 'qualification_code' => 32];
    $vals = [];
    foreach ($limits as $col => $max) {
        if (!array_key_exists($col, $_POST)) continue;
        $vals[$col] = mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $_POST[$col])), 0, $max);
    }
    if (isset($vals['contact']) && $vals['contact'] !== '' && !preg_match('/^\+?[0-9 ]{7,20}$/', $vals['contact'])) {
        hz_myaccount_back('err=phone');
    }
    if (isset($vals['email']) && $vals['email'] !== '' && !filter_var($vals['email'], FILTER_VALIDATE_EMAIL)) {
        hz_myaccount_back('err=email');
    }
    if (isset($vals['gender']) && !in_array($vals['gender'], ['', 'M', 'F'], true)) {
        hz_myaccount_back('err=bad');
    }
    $exists = $dbh->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
    $sets = []; $args = [];
    foreach ($vals as $col => $v) {
        $exists->execute(['users', $col]);
        if ((int) $exists->fetchColumn() === 0) continue;   // this facility database has no such column yet
        $sets[] = "`$col` = ?";
        $args[] = $v === '' ? null : $v;
    }
    if ($sets) {
        $args[] = $hz_uid;
        $dbh->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($args);
    }
    hz_myaccount_back('ok=1');
}

if ($hz_action === 'secret') {
    $q1 = trim((string) ($_POST['q1'] ?? ''));
    $q2 = trim((string) ($_POST['q2'] ?? ''));
    $a1 = trim((string) ($_POST['a1'] ?? ''));
    $a2 = trim((string) ($_POST['a2'] ?? ''));

    // The form never echoes an existing answer back (it's a secret), so a blank
    // answer field means "keep whatever is already saved for that one", not
    // "clear it" - only overwrite the answers that were actually typed.
    if ($a1 !== '' && $a2 !== '') {
        $upd = $dbh->prepare('UPDATE users SET `1qts` = ?, `1ans` = ?, `2qts` = ?, `2ans` = ? WHERE id = ?');
        $upd->execute([$q1, $a1, $q2, $a2, $hz_uid]);
    } elseif ($a1 !== '') {
        $upd = $dbh->prepare('UPDATE users SET `1qts` = ?, `1ans` = ?, `2qts` = ? WHERE id = ?');
        $upd->execute([$q1, $a1, $q2, $hz_uid]);
    } elseif ($a2 !== '') {
        $upd = $dbh->prepare('UPDATE users SET `1qts` = ?, `2qts` = ?, `2ans` = ? WHERE id = ?');
        $upd->execute([$q1, $q2, $a2, $hz_uid]);
    } else {
        $upd = $dbh->prepare('UPDATE users SET `1qts` = ?, `2qts` = ? WHERE id = ?');
        $upd->execute([$q1, $q2, $hz_uid]);
    }
    hz_myaccount_back('ok=1');
}

if ($hz_action === 'password') {
    $cur = (string) ($_POST['currentpsw'] ?? '');
    $pw1 = (string) ($_POST['pw'] ?? '');
    $pw2 = (string) ($_POST['pw2'] ?? '');

    if ($pw1 === '' || $pw1 !== $pw2) {
        hz_password_back('err=match');
    }

    $row = $dbh->prepare('SELECT password FROM users WHERE id = ?');
    $row->execute([$hz_uid]);
    $current = $row->fetchColumn();

    // Same MD5 scheme login.php/authentificating.php already use for every
    // account - not changed here (modernizing the hash is a separate, larger
    // change: it would need to happen at login time too, see the project doc's
    // Gotchas section).
    if ($current === false || md5($cur) !== $current) {
        hz_password_back('err=pw');
    }

    $upd = $dbh->prepare('UPDATE users SET password = ? WHERE id = ?');
    $upd->execute([md5($pw1), $hz_uid]);
    hz_password_back('ok=2');
}

hz_myaccount_back('err=bad');
