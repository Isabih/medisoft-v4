<?php require_once __DIR__ . '/../config/vendor_assets.php'; // 8 Dec 2026: local copies of Bootstrap/jQuery/SweetAlert2/Tom Select ?><!DOCTYPE html>
<html lang="en">
<?php
// 2026-09-25: "My Account" - a self-service profile page for the currently
// logged-in user, linked from the HEARTS top bar's user badge
// (care/sections/navbar.php's .hz-user, now an <a>). Request: "create a user
// profile" -> clarified with the user as "a page so the logged-in user can
// view/edit their own profile", not a new-staff-account form (that already
// exists at usercontrolx.php, admin-only).
//
// Deliberately NOT reusing the existing root-level userprofile.php /
// changepassword.php pair: while building this, both were found to have a
// live IDOR/SQL-injection hole - userprofile.php decides "whose profile" from
// a `?user=` GET parameter (never checked against the session), and
// changepassword.php trusts a same-named hidden `user_id` POST field for
// which row to UPDATE. Any logged-in user can view AND change (password
// included) any OTHER user's account by editing the URL or that hidden
// field. That pair was left as-is (other pages may still link to it, and
// fixing a shared legacy flow is a bigger, separate change) but is flagged in
// the project doc's Gotchas section. This page and its save endpoint
// (api/save_myaccount.php) only ever read/write the row for
// $_SESSION['user_id'] - never a client-supplied id - and every query is a
// prepared statement.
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

// This page isn't part of any one worklist queue, so there's no real ?service=
// context - service/hz_adult here only feed sections/sidebar.php's "Worklist"
// link a sensible default (OPD), matching the queue most staff use.
$service   = isset($_GET['service']) ? (int) $_GET['service'] : 1;
$hz_adult  = true;

include __DIR__ . '/../link.php';
include __DIR__ . '/../link_base_url.php';

$hz_uid = (int) ($_SESSION['user_id'] ?? 0);
if ($hz_uid <= 0) {
    header("Location: ../logout.php");
    exit;
}

// 2026-09-25: added contact/email/gender/license_number/qualification_code -
// the same "RHIE profile" columns usercontrolx.php's admin-only edit modal
// already manages (users/models/UserRhieModel.php). Shown here as plain
// read-only display fields only (per the request: "display this information
// in user profile") - self-service editing of these stays out of scope; an
// admin still changes them via User Management.
//
// 2026-09-25 (fix): these RHIE columns are not guaranteed to exist on every
// facility DB (each health centre has its own `users` table - see the
// project doc's multi-database model) - hard-coding all of them in one SELECT
// threw "Unknown column 'email'" on a DB that hasn't had that migration run
// yet. UserRhieModel.php already handles this the same way (its own
// columnExists() check) for the admin-only edit screen, so this mirrors that
// pattern rather than assuming every column is there.
function hz_users_column_exists(PDO $dbh, string $column): bool
{
    static $cache = [];
    if (array_key_exists($column, $cache)) {
        return $cache[$column];
    }
    $stmt = $dbh->prepare(
        'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $stmt->execute(['users', $column]);
    return $cache[$column] = (int) $stmt->fetchColumn() > 0;
}

$hz_optional_cols = ['contact', 'email', 'gender', 'license_number', 'qualification_code'];
$hz_present_cols  = array_values(array_filter(
    $hz_optional_cols,
    function ($c) use ($dbh) { return hz_users_column_exists($dbh, $c); }
));
$hz_select = implode(', ', array_merge(['id', 'fullname', 'post', 'username'], $hz_present_cols)) . ', `1qts`, `2qts`';

$hz_stmt = $dbh->prepare("SELECT {$hz_select} FROM users WHERE id = ?");
$hz_stmt->execute([$hz_uid]);
$hz_me = $hz_stmt->fetch(PDO::FETCH_ASSOC);
if (!$hz_me) {
    // The session points at a user row that no longer exists - bounce to login
    // rather than render a page with nothing to show.
    header("Location: ../logout.php");
    exit;
}

// A column that doesn't exist on this facility DB just wasn't selected above -
// fill it in as null so every template reference below (contact/email/gender/
// license_number/qualification_code) can keep using the same
// "!== '' && !== null -> placeholder" check without knowing which of these
// actually exist here.
foreach ($hz_optional_cols as $hz_c) {
    if (!array_key_exists($hz_c, $hz_me)) {
        $hz_me[$hz_c] = null;
    }
}

// M/F stored in the DB (same values usercontrolx.php's gender <select> writes) -> a readable label.
$hz_gender_map = ['M' => 'Male', 'F' => 'Female'];
$hz_gender_label = $hz_gender_map[$hz_me['gender'] ?? ''] ?? ($hz_me['gender'] ?? '');

$hz_ok  = isset($_GET['ok'])  ? (string) $_GET['ok']  : '';
$hz_err = isset($_GET['err']) ? (string) $_GET['err'] : '';

// 2026-09-25: "Display the profile in pop up" - the topbar user badge
// (care/sections/navbar.php's .hz-user) now opens this same page inside a
// modal instead of navigating away (see js/account-modal.js). The modal's
// body is a plain <iframe src="myaccount.php?embed=1">, not markup fetched
// and re-injected into the host page's DOM, specifically so every relative
// path below (api/save_myaccount.php, change-password.php) keeps resolving
// against THIS page's own URL exactly as it would on a normal full-page
// load - nothing about the forms/links below needed to change for that.
// embed=1 only skips the sidebar/topbar include two blocks down (the modal
// already frames this content, so a second nested copy of the whole HEARTS
// shell would just waste space) - the .hz-app/.hz-main/.hz-content wrapper
// stays, so every .hz-app-scoped style below (links, headings, box-sizing)
// still applies the same way it does on the full page.
//
// 2026-09-25 (later still): "Display these information only, then add a
// link to access change password" - asked while looking at the popup, and
// confirmed (via a clarifying question) as popup-only: the full page
// (myaccount.php opened directly, not embedded) keeps the Username field,
// the Password card and the Security Questions card exactly as before.
// Inside the popup, $hz_embed now ALSO hides the Username-edit form and the
// Security Questions card entirely - not just the sidebar/topbar - leaving
// only the read-only profile fields plus a single plain link to
// change-password.php, so the popup stays a quick-glance summary rather
// than a second full settings page. $hz_embed still carries into that link
// (?embed=1) so the password page it opens stays embedded too.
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
    <link rel="stylesheet" href="css/hearts.css?v=114"> <!-- v114 2026-09-25: adds the .hz-acctmodal-* popup classes (js/account-modal.js) in navbar.php -->
    <title>My Account</title>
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
            $hz_nav_title = 'My Account';
            require_once __DIR__ . '/sections/navbar.php';
            ?>
            <?php endif; ?>
            <div class="hz-content">
                <div class="hz-acct-wrap">

                    <?php if ($hz_ok === '1'): ?>
                        <div class="hz-acct-msg is-ok"><i class="fas fa-check-circle"></i> Saved.</div>
                    <?php elseif ($hz_err === 'email'): ?>
                        <div class="hz-acct-msg is-err"><i class="fas fa-exclamation-circle"></i> That email address is not valid - nothing was saved.</div>
                    <?php elseif ($hz_err === 'phone'): ?>
                        <div class="hz-acct-msg is-err"><i class="fas fa-exclamation-circle"></i> The phone number may contain only digits (a leading + is allowed), 7 to 20 characters - nothing was saved.</div>
                    <?php elseif ($hz_err === 'user'): ?>
                        <div class="hz-acct-msg is-err"><i class="fas fa-exclamation-circle"></i> That username is already taken.</div>
                    <?php elseif ($hz_err !== ''): ?>
                        <div class="hz-acct-msg is-err"><i class="fas fa-exclamation-circle"></i> Nothing was saved - please try again.</div>
                    <?php endif; ?>

                    <div class="hz-acct-card">
                        <h2>Profile</h2>
                        <p class="hz-acct-sub">Name and role are set by an administrator (User Management). Fill in or correct your phone, email, gender, license number and qualification below, then click <b>Save my details</b>.<?= $hz_embed ? '' : ' You can change your username further down.' ?></p>
                        <!-- 16 Dec 2026: phone, email, gender, license number and qualification are now filled in by the user here
                             (they were read-only, so blank ones could only be fixed by an admin). Saved by api/save_myaccount.php
                             (hz_action=details), always to the signed-in user's own row. Name and role stay admin-only. -->
                        <form method="post" action="api/save_myaccount.php" autocomplete="off" id="hzAcctDetails">
                            <input type="hidden" name="hz_action" value="details">
                            <?php if ($hz_embed): ?><input type="hidden" name="hz_embed" value="1"><?php endif; ?>
                            <div class="hz-acct-grid">
                                <div class="hz-acct-f">
                                    <label for="hzAcctName">Name</label>
                                    <input type="text" id="hzAcctName" class="form-control" value="<?= htmlspecialchars($hz_me['fullname'] ?? '') ?>" disabled>
                                </div>
                                <div class="hz-acct-f">
                                    <label for="hzAcctRole">Role</label>
                                    <input type="text" id="hzAcctRole" class="form-control" value="<?= htmlspecialchars($hz_me['post'] ?? '') ?>" disabled>
                                </div>
                                <?php if (in_array('contact', $hz_present_cols, true)): ?>
                                <div class="hz-acct-f">
                                    <label for="hzAcctPhone">Phone number</label>
                                    <input type="tel" id="hzAcctPhone" class="form-control" name="contact" maxlength="20" inputmode="tel" placeholder="e.g. 0788123456"
                                           pattern="[+0-9 ]{7,20}" title="Digits only (a leading + is allowed), 7 to 20 characters"
                                           value="<?= htmlspecialchars((string) ($hz_me['contact'] ?? '')) ?>">
                                </div>
                                <?php endif; ?>
                                <?php if (in_array('email', $hz_present_cols, true)): ?>
                                <div class="hz-acct-f">
                                    <label for="hzAcctEmail">Email</label>
                                    <input type="email" id="hzAcctEmail" class="form-control" name="email" maxlength="120" placeholder="name@example.com"
                                           value="<?= htmlspecialchars((string) ($hz_me['email'] ?? '')) ?>">
                                </div>
                                <?php endif; ?>
                                <?php if (in_array('gender', $hz_present_cols, true)): ?>
                                <div class="hz-acct-f">
                                    <label for="hzAcctGender">Gender</label>
                                    <select id="hzAcctGender" class="form-control" name="gender">
                                        <option value="">— Select —</option>
                                        <option value="F"<?= ($hz_me['gender'] ?? '') === 'F' ? ' selected' : '' ?>>Female</option>
                                        <option value="M"<?= ($hz_me['gender'] ?? '') === 'M' ? ' selected' : '' ?>>Male</option>
                                    </select>
                                </div>
                                <?php endif; ?>
                                <?php if (in_array('license_number', $hz_present_cols, true)): ?>
                                <div class="hz-acct-f">
                                    <label for="hzAcctLicense">License number</label>
                                    <input type="text" id="hzAcctLicense" class="form-control" name="license_number" maxlength="64" placeholder="Council license number"
                                           value="<?= htmlspecialchars((string) ($hz_me['license_number'] ?? '')) ?>">
                                </div>
                                <?php endif; ?>
                                <?php if (in_array('qualification_code', $hz_present_cols, true)): ?>
                                <div class="hz-acct-f">
                                    <label for="hzAcctQual">Qualification</label>
                                    <input type="text" id="hzAcctQual" class="form-control" name="qualification_code" maxlength="32" list="hzAcctQualList" placeholder="e.g. Nurse A1"
                                           value="<?= htmlspecialchars((string) ($hz_me['qualification_code'] ?? '')) ?>">
                                    <datalist id="hzAcctQualList">
                                        <option value="Nurse A0"><option value="Nurse A1"><option value="Nurse A2"><option value="Midwife A0"><option value="Midwife A1">
                                        <option value="Medical Doctor"><option value="Laboratory Technician"><option value="Pharmacist"><option value="Physiotherapist">
                                        <option value="Mental Health"><option value="Accountant"><option value="Data Manager">
                                    </datalist>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="hz-acct-foot" style="margin-top:14px;">
                                <button type="submit" class="hz-btn hz-btn-primary"><i class="fas fa-save"></i> Save my details</button>
                            </div>
                        </form>
                        <?php if ($hz_embed): ?>
                        <!-- 2026-09-25 (later still): popup-only simplification - just a plain
                             link to the password page here, no username field, no separate
                             Password/Security Questions cards (see the header comment above). -->
                        <p class="hz-acct-sub" style="margin-top:16px;"><a href="change-password.php?embed=1"><i class="fas fa-key"></i> Change password</a></p>
                        <?php else: ?>
                        <form method="post" action="api/save_myaccount.php" autocomplete="off">
                            <input type="hidden" name="hz_action" value="profile">
                            <div class="hz-acct-grid">
                                <div class="hz-acct-f">
                                    <label for="hzAcctUser">Username</label>
                                    <input type="text" id="hzAcctUser" class="form-control" name="username" maxlength="60" required
                                           value="<?= htmlspecialchars($hz_me['username'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="hz-acct-foot">
                                <button type="submit" class="hz-btn hz-btn-primary"><i class="fas fa-save"></i> Save username</button>
                            </div>
                        </form>
                        <?php endif; ?>
                    </div>

                    <?php if (!$hz_embed): ?>
                    <div class="hz-acct-card">
                        <h2>Password</h2>
                        <p class="hz-acct-sub">Change the password you use to sign in.</p>
                        <a href="change-password.php" class="hz-btn hz-btn-primary"><i class="fas fa-key"></i> Change password</a>
                    </div>

                    <div class="hz-acct-card">
                        <h2>Security questions</h2>
                        <p class="hz-acct-sub">Used to verify it&rsquo;s you if a password ever needs to be reset. Leave an answer blank to keep the one already saved.</p>
                        <form method="post" action="api/save_myaccount.php" autocomplete="off">
                            <input type="hidden" name="hz_action" value="secret">
                            <div class="hz-acct-grid">
                                <div class="hz-acct-f">
                                    <label for="hzAcctQ1">1st question</label>
                                    <input type="text" id="hzAcctQ1" class="form-control" name="q1" maxlength="190"
                                           value="<?= htmlspecialchars($hz_me['1qts'] ?? '') ?>">
                                </div>
                                <div class="hz-acct-f">
                                    <label for="hzAcctA1">1st answer</label>
                                    <input type="text" id="hzAcctA1" class="form-control" name="a1" maxlength="190"
                                           placeholder="Leave blank to keep the current answer" autocomplete="off">
                                </div>
                                <div class="hz-acct-f">
                                    <label for="hzAcctQ2">2nd question</label>
                                    <input type="text" id="hzAcctQ2" class="form-control" name="q2" maxlength="190"
                                           value="<?= htmlspecialchars($hz_me['2qts'] ?? '') ?>">
                                </div>
                                <div class="hz-acct-f">
                                    <label for="hzAcctA2">2nd answer</label>
                                    <input type="text" id="hzAcctA2" class="form-control" name="a2" maxlength="190"
                                           placeholder="Leave blank to keep the current answer" autocomplete="off">
                                </div>
                            </div>
                            <div class="hz-acct-foot">
                                <button type="submit" class="hz-btn hz-btn-primary"><i class="fas fa-save"></i> Save security questions</button>
                            </div>
                        </form>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>
</body>
</html>
