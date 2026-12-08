<?php require_once __DIR__ . '/../config/vendor_assets.php'; // 8 Dec 2026: local copies of Bootstrap/jQuery/SweetAlert2/Tom Select ?><!DOCTYPE html>
<html lang="en">
<?php
// 2026-09-25: "Change password" - split out of care/myaccount.php into its own
// page so My Account's Profile card could make room for the read-only RHIE
// profile fields (phone/email/gender/license/qualification) without crowding
// the password form into the same view. Linked from myaccount.php's "Password"
// card. Same guard pattern and the same session-scoped save endpoint
// (api/save_myaccount.php, hz_action=password) as before this split - only the
// page it lives on and the page it redirects back to changed.
error_reporting(1 | 0);
session_start();

if (empty($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}
$idletime = 900;
if (isset($_SESSION['timeout']) && (time() - $_SESSION['timeout']) > $idletime) {
    header("Location: ../logout.php");
    exit;
}
$_SESSION['timeout'] = time();

// Same generic default as myaccount.php - this page isn't part of any one
// worklist queue, so $service/$hz_adult only feed sections/sidebar.php's
// "Worklist" link a sensible default (OPD).
$service  = isset($_GET['service']) ? (int) $_GET['service'] : 1;
$hz_adult = true;

include __DIR__ . '/../link.php';
include __DIR__ . '/../link_base_url.php';

if (empty($_SESSION['user_id'])) {
    header("Location: ../logout.php");
    exit;
}

$hz_ok  = isset($_GET['ok'])  ? (string) $_GET['ok']  : '';
$hz_err = isset($_GET['err']) ? (string) $_GET['err'] : '';

// 2026-09-25: same $hz_embed support as myaccount.php (see the long comment
// there) - lets this page be reached from inside the "My Account" popup
// (its "Change password" button links here with ?embed=1) and stay inside
// that popup rather than dropping back to a full page: the sidebar/topbar
// include below is skipped, the "Back to My Account" link and the form's
// hidden hz_embed field carry the flag onward.
$hz_embed = isset($_GET['embed']) && $_GET['embed'] === '1';
?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src="<?= ms_vendor('bootstrap-js') ?>"></script>
    <script src="<?= ms_vendor('jquery') ?>"></script>
    <link rel="stylesheet" href="css/hearts.css?v=114">
    <title>Change Password</title>
</head>

<body class="hz-body">
    <div class="hz-app">
        <?php if (!$hz_embed): ?>
        <?php require_once __DIR__ . '/sections/sidebar.php'; ?>
        <?php endif; ?>
        <div class="hz-main">
            <?php if (!$hz_embed): ?>
            <?php
            $hz_module    = 'Account';
            $hz_nav_title = 'Change Password';
            require_once __DIR__ . '/sections/navbar.php';
            ?>
            <?php endif; ?>
            <div class="hz-content">
                <div class="hz-acct-wrap">

                    <?php if ($hz_ok === '2'): ?>
                        <div class="hz-acct-msg is-ok"><i class="fas fa-check-circle"></i> Password changed.</div>
                    <?php elseif ($hz_err === 'pw'): ?>
                        <div class="hz-acct-msg is-err"><i class="fas fa-exclamation-circle"></i> Current password is incorrect.</div>
                    <?php elseif ($hz_err === 'match'): ?>
                        <div class="hz-acct-msg is-err"><i class="fas fa-exclamation-circle"></i> New password and confirmation don&rsquo;t match.</div>
                    <?php elseif ($hz_err !== ''): ?>
                        <div class="hz-acct-msg is-err"><i class="fas fa-exclamation-circle"></i> Nothing was saved - please try again.</div>
                    <?php endif; ?>

                    <div class="hz-acct-card">
                        <h2>Change password</h2>
                        <p class="hz-acct-sub"><a href="myaccount.php<?= $hz_embed ? '?embed=1' : '' ?>"><i class="fas fa-arrow-left"></i> Back to My Account</a></p>
                        <form method="post" action="api/save_myaccount.php" autocomplete="off">
                            <input type="hidden" name="hz_action" value="password">
                            <?php if ($hz_embed): ?><input type="hidden" name="hz_embed" value="1"><?php endif; ?>
                            <div class="hz-acct-grid">
                                <div class="hz-acct-f">
                                    <label for="hzAcctCur">Current password</label>
                                    <input type="password" id="hzAcctCur" class="form-control" name="currentpsw" required autocomplete="current-password">
                                </div>
                                <div></div>
                                <div class="hz-acct-f">
                                    <label for="hzAcctPw1">New password</label>
                                    <input type="password" id="hzAcctPw1" class="form-control" name="pw" required autocomplete="new-password">
                                </div>
                                <div class="hz-acct-f">
                                    <label for="hzAcctPw2">Confirm new password</label>
                                    <input type="password" id="hzAcctPw2" class="form-control" name="pw2" required autocomplete="new-password">
                                </div>
                            </div>
                            <div class="hz-acct-foot">
                                <button type="submit" class="hz-btn hz-btn-primary"><i class="fas fa-key"></i> Change password</button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </div>
</body>
</html>
