<?php require_once __DIR__ . '/config/user_privileges.php'; ms_require_page('users'); /* 9 Dec 2026: User privileges (tab on this page) */ ?>
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/link2.php';

// 25 Nov 2026: link2.php does not run the database auto migration (link.php does), so this screen runs it itself:
// any pending db/migrations/*.sql - e.g. 2026_11_25_users_columns.sql (every users column this screen needs) - is applied
// once, silently, before the users are listed. Cheap when nothing is pending (one small state-file read).
if (!defined('MEDISOFT_NO_AUTO_MIGRATE') && is_file(__DIR__ . '/db/auto_migrate.php')) {
    try {
        require_once __DIR__ . '/db/auto_migrate.php';
        $ucDb = (new Database())->connect();
        if ($ucDb instanceof PDO) medisoft_auto_migrate($ucDb);
    } catch (Throwable $e) {
        error_log('[usercontrolx auto migrate] ' . $e->getMessage());
    }
}

if (empty($_SESSION['name'])) {
    header('Location: login.php');
    exit;
}

$post = $_SESSION['post'] ?? '';
if (!in_array($post, ['accountant', 'titulaire', 'admin', 'manager'], true)) {
    header('Location: no.php');
    exit;
}

$isDirector = isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] === 1;
// Service access follows the same authority as the existing User Control screen.
$canManageServiceAccess = in_array(strtolower((string) $post), ['accountant', 'titulaire', 'admin', 'manager'], true);
$userDisplayName = htmlspecialchars((string) ($_SESSION['name'] ?? 'User'), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>User Control — Medisoft</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon">
  <link rel="stylesheet" href="users/css/user-control.css?v=20261119a">
  <link rel="stylesheet" href="users/css/user-privileges.css?v=<?= @filemtime(__DIR__ . '/users/css/user-privileges.css') ?: 1 ?>">
<?php require_once __DIR__ . '/lang/i18n_tag.php'; ?>
</head>
<body class="uc-standalone">

<nav class="uc-topbar no-print">
  <div class="container-fluid px-3 px-lg-4 d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center gap-3">
      <img src="img/medisoft.jpeg" alt="Medisoft" class="uc-logo">
      <div>
        <div class="uc-topbar-title">User Control Panel</div>
        <div class="uc-topbar-user"><?= $userDisplayName ?></div>
      </div>
    </div>
    <div class="d-flex align-items-center gap-2">
      <span data-ms-lang-slot></span>
      <a href="applicationsx.php" class="btn btn-outline-light btn-sm"><i class="bi bi-grid"></i> Applications</a>
      <a href="homex.php" class="btn btn-outline-light btn-sm"><i class="bi bi-house"></i> Home</a>
      <a href="logout.php" class="btn btn-light btn-sm text-danger"><i class="bi bi-power"></i> Logout</a>
    </div>
  </div>
</nav>

<div class="uc-page">
  <div class="container-fluid px-3 px-lg-4">
    <div class="uc-shell">
      <header class="uc-header">
        <div>
          <h1 class="uc-title"><i class="bi bi-people-fill me-2"></i>Staff &amp; RHIE Profiles</h1>
          <p class="uc-subtitle">Manage nurse/doctor details used on transfers — name, phone, email, license, qualification, gender</p>
        </div>
      </header>

      <div class="uc-cards">
        <div class="uc-card" style="--card-accent:#0b5ed7">
          <div class="uc-card-label">Total Users</div>
          <div class="uc-card-value" id="ucTotal">0</div>
        </div>
        <div class="uc-card" style="--card-accent:#198754">
          <div class="uc-card-label">Nurses / Midwives</div>
          <div class="uc-card-value" id="ucNurses">0</div>
        </div>
        <div class="uc-card" style="--card-accent:#0dcaf0">
          <div class="uc-card-label">Doctors</div>
          <div class="uc-card-value" id="ucDoctors">0</div>
        </div>
        <div class="uc-card" style="--card-accent:#6f42c1">
          <div class="uc-card-label">With License</div>
          <div class="uc-card-value" id="ucLicense">0</div>
        </div>
        <div class="uc-card" style="--card-accent:#fd7e14">
          <div class="uc-card-label">With Phone</div>
          <div class="uc-card-value" id="ucPhone">0</div>
        </div>
        <div class="uc-card" style="--card-accent:#084298">
          <div class="uc-card-label">With Email</div>
          <div class="uc-card-value" id="ucEmail">0</div>
        </div>
        <div class="uc-card uc-card-off" style="--card-accent:#dc3545" title="Accounts that cannot sign in">
          <div class="uc-card-label">Deactivated</div>
          <div class="uc-card-value" id="ucInactive">0</div>
        </div>
      </div>

      <ul class="nav nav-tabs uc-tabs" id="userControlTabs" role="tablist">
        <li class="nav-item" role="presentation">
          <button class="nav-link active" id="tab-new-btn" data-bs-toggle="tab" data-bs-target="#tabNewUser" type="button" role="tab">New User</button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link" id="tab-existing-btn" data-bs-toggle="tab" data-bs-target="#tabExisting" type="button" role="tab">Existing Users</button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link" id="tab-inactive-btn" data-bs-toggle="tab" data-bs-target="#tabInactive" type="button" role="tab">Deactivated Users <span class="badge text-bg-secondary ms-1" id="inactiveCount">0</span></button>
        </li>
        <?php if (ms_can('users_manage')): /* 9 Dec 2026: moved here from Settings -> User privileges */ ?>
        <li class="nav-item" role="presentation">
          <button class="nav-link" id="tab-privileges-btn" data-bs-toggle="tab" data-bs-target="#tabPrivileges" type="button" role="tab"><i class="bi bi-person-lock me-1"></i>User Privileges</button>
        </li>
        <?php endif; ?>
        <?php /* 19 Nov 2026: Verification Access tab hidden (kept for later)
        <li class="nav-item" role="presentation">
          <button class="nav-link" id="tab-verify-btn" data-bs-toggle="tab" data-bs-target="#tabVerification" type="button" role="tab">Verification Access</button>
        </li>
        */ ?>
      </ul>

      <div class="tab-content uc-body" id="userControlTabContent">
        <div class="tab-pane fade show active" id="tabNewUser" role="tabpanel">
          <div id="newUserAlert" class="alert d-none"></div>
          <form id="newUserForm" class="uc-form">
            <div class="row g-3">
              <div class="col-md-6 col-lg-4">
                <label class="form-label" for="newFullname">Full Name *</label>
                <input type="text" class="form-control" id="newFullname" name="fullname" required>
              </div>
              <div class="col-md-6 col-lg-4">
                <label class="form-label" for="newPost">Role *</label>
                <select class="form-select" id="newPost" name="post" required>
                  <?php if ($isDirector): ?>
                    <option value="titulaire">Director</option>
                    <option value="accountant">Accountant</option>
                  <?php endif; ?>
                  <option value="reception">Reception</option>
                  <option value="caissiere">Caissière</option>
                  <option value="Verification">Verification</option>
                  <option value="laboratin">Laboratin</option>
                  <option value="pharmacist">Pharmacist</option>
                  <option value="doctor">Doctor</option>
                  <option value="dentist">Dentist</option>
                  <option value="midwife">Midwife</option>
                  <option value="nurse" selected>Nurse</option>
                  <!-- 18 Dec 2026: saved as "paramedical" / "social"; at sign-in they get a nurse's access (authentificating.php) -->
                  <option value="paramedical">Paramedical</option>
                  <option value="social">Social worker</option>
                  <option value="manager">Data Manager</option>
                  <option value="other">Other</option>
                </select>
              </div>
              <div class="col-md-6 col-lg-4">
                <label class="form-label" for="newUsername">Username *</label>
                <input type="text" class="form-control" id="newUsername" name="username" required autocomplete="off">
              </div>
              <div class="col-md-6 col-lg-4">
                <label class="form-label" for="newPassword">Password *</label>
                <input type="password" class="form-control" id="newPassword" name="password" required autocomplete="new-password">
              </div>
              <div class="col-md-6 col-lg-4">
                <label class="form-label" for="newPasswordConfirm">Confirm Password *</label>
                <input type="password" class="form-control" id="newPasswordConfirm" name="password_confirm" required>
              </div>
              <div class="col-md-6 col-lg-4">
                <label class="form-label" for="newContact">Nurse / Staff Phone</label>
                <input type="text" class="form-control" id="newContact" name="contact" maxlength="10" placeholder="0781234567">
              </div>
              <div class="col-md-6 col-lg-4">
                <label class="form-label" for="newEmail">Email</label>
                <input type="email" class="form-control" id="newEmail" name="email" placeholder="nurse@facility.rw">
              </div>
              <div class="col-md-6 col-lg-4">
                <label class="form-label" for="newGender">Gender</label>
                <select class="form-select" id="newGender" name="gender">
                  <option value="">Select</option>
                  <option value="M">Male</option>
                  <option value="F">Female</option>
                </select>
              </div>
              <div class="col-md-6 col-lg-4">
                <label class="form-label" for="newLicense">License Number</label>
                <input type="text" class="form-control" id="newLicense" name="license_number" placeholder="MDC-RW-12345">
              </div>
              <div class="col-md-6 col-lg-4">
                <label class="form-label" for="newQualification">Qualification</label>
                <input type="text" class="form-control" id="newQualification" name="qualification_code" placeholder="MD, RN, BScN">
              </div>
              <div class="col-md-6 col-lg-4">
                <label class="form-label" for="newSpecialty">Specialty</label>
                <input type="text" class="form-control" id="newSpecialty" name="specialty_code" placeholder="NEUROLOGY">
              </div>
            </div>
            <div class="mt-4">
              <button type="submit" class="btn btn-primary px-4"><i class="bi bi-person-plus me-1"></i> Create User</button>
            </div>
          </form>
        </div>

        <div class="tab-pane fade" id="tabExisting" role="tabpanel">
          <div id="existingAlert" class="alert d-none"></div>
          <div class="uc-search-bar">
            <input type="search" id="userSearch" class="form-control" placeholder="Search by name, username or role...">
            <button type="button" id="userSearchBtn" class="btn btn-primary"><i class="bi bi-search me-1"></i> Search</button>
          </div>
          <div class="uc-table-wrap">
            <table class="table table-striped table-hover uc-table mb-0">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Name</th>
                  <th>Role</th>
                  <th>Username</th>
                  <th>Phone</th>
                  <th>Email</th>
                  <th>License</th>
                  <th>Qualification</th>
                  <th>Gender</th>
                  <th>RHIE</th>
                  <th>Signature</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody id="usersTableBody">
                <tr><td colspan="12" class="text-center text-muted py-4">Loading users...</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="tab-pane fade" id="tabInactive" role="tabpanel">
          <div id="inactiveAlert" class="alert d-none"></div>
          <p class="text-muted small mb-2">Deactivated accounts cannot sign in. Reactivate one to let the person work again.</p>
          <div class="uc-table-wrap">
            <table class="table table-striped table-hover uc-table mb-0">
              <thead>
                <tr><th>#</th><th>Name</th><th>Role</th><th>Username</th><th>Phone</th><th>Deactivated on</th><th>Action</th></tr>
              </thead>
              <tbody id="inactiveTableBody">
                <tr><td colspan="7" class="text-center text-muted py-4">Loading...</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <?php if (ms_can('users_manage')): ?>
        <!-- 9 Dec 2026: User Privileges (users/js/user-privileges.js, users/api/privileges.php, rules config/user_privileges.php) -->
        <div class="tab-pane fade" id="tabPrivileges" role="tabpanel">
          <div id="upPane">
            <p class="text-muted small mb-2">What each user can open and do in Medisoft. Everyone starts with the access of their role; a user changes only when their privileges are saved here.
              An unticked module is hidden from Applications and its pages are blocked; an unticked action is refused by the server.</p>
            <div id="upNotReady" class="up-note warn mb-3 d-none"><i class="bi bi-exclamation-triangle"></i> The privileges tables are being created by the automatic database update. Reload this page in a moment.</div>
            <div class="up-grid">
              <div class="card up-users">
                <div class="card-header d-flex justify-content-between align-items-center">
                  <h5><i class="bi bi-people"></i> Users</h5><span class="small text-muted" id="upCount"></span>
                </div>
                <div class="card-body">
                  <div class="up-find">
                    <input type="search" class="form-control form-control-sm" id="upSearch" placeholder="Search name or role..." autocomplete="off">
                    <select class="form-select form-select-sm" id="upFilter" style="max-width:130px">
                      <option value="all">All</option><option value="cust">Customised</option><option value="active">Active</option>
                    </select>
                  </div>
                  <div class="up-list" id="upList"><div class="up-empty">Loading&hellip;</div></div>
                </div>
              </div>
              <div class="card">
                <div class="card-body" id="upEditor"><div class="up-empty"><i class="bi bi-person-lock fs-3"></i><br>Choose a user on the left.</div></div>
              </div>
            </div>
          </div>
        </div>
        <?php endif; ?>

        <?php /* 19 Nov 2026: Verification Access hidden
        <div class="tab-pane fade" id="tabVerification" role="tabpanel">
          <iframe src="veraccess.php" title="Verification Access" class="uc-verify-frame"></iframe>
        </div>
        */ ?>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title"><i class="bi bi-person-badge me-2"></i>Edit RHIE Profile — <span id="editFullname"></span></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="editUserAlert" class="alert d-none"></div>
        <form id="editUserForm">
          <input type="hidden" name="user_id" id="editUserId">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Phone</label>
              <input type="text" class="form-control" name="contact" id="editContact" maxlength="10" placeholder="0781234567">
            </div>
            <div class="col-md-6">
              <label class="form-label">Email</label>
              <input type="email" class="form-control" name="email" id="editEmail">
            </div>
            <div class="col-md-6">
              <label class="form-label">Gender</label>
              <select class="form-select" name="gender" id="editGender">
                <option value="">Select</option>
                <option value="M">Male</option>
                <option value="F">Female</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">License Number</label>
              <input type="text" class="form-control" name="license_number" id="editLicense">
            </div>
            <div class="col-md-6">
              <label class="form-label">Qualification</label>
              <input type="text" class="form-control" name="qualification_code" id="editQualification">
            </div>
            <div class="col-md-6">
              <label class="form-label">Specialty</label>
              <input type="text" class="form-control" name="specialty_code" id="editSpecialty">
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="saveEditUserBtn">Save Profile</button>
      </div>
    </div>
  </div>
</div>

<script>window.USER_CONTROL_BASE = "users/api/"; window.CAN_MANAGE_SERVICE_ACCESS = <?= $canManageServiceAccess ? 'true' : 'false' ?>;</script>
<div class="modal fade" id="moduleAccessModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header bg-dark text-white"><h5 class="modal-title"><i class="bi bi-shield-lock me-2"></i>Service Access — <span id="accessFullname"></span></h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="hidden" id="accessUserId">
      <div id="accessAlert" class="alert d-none"></div>
      <p class="small text-muted">Selected-only access hides ungranted services from Clinical Services and blocks HIV Care entry. Existing users remain unrestricted until you choose Selected modules only.</p>
      <div class="form-check mb-2"><input class="form-check-input" type="radio" name="accessScope" id="accessAll" value="all"><label class="form-check-label" for="accessAll"><strong>All modules</strong> — preserve normal access</label></div>
      <div class="form-check mb-3"><input class="form-check-input" type="radio" name="accessScope" id="accessSelected" value="selected"><label class="form-check-label" for="accessSelected"><strong>Selected modules only</strong> — grant only the checked services below</label></div>
      <div id="accessModuleList" class="row g-2"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="button" class="btn btn-primary" id="saveModuleAccessBtn">Save service access</button></div>
  </div></div>
</div>
<!-- Staff signature: draw / view / remove (2026-10-14) -->
<div class="modal fade" id="signatureModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title"><i class="bi bi-pen me-2"></i>Signature — <span id="sigFullname"></span></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="sigAlert" class="alert d-none"></div>
        <div id="sigCurrentWrap" class="mb-3 d-none">
          <div class="small text-muted mb-1">Signature on file</div>
          <div class="uc-sig-current"><img id="sigCurrent" alt="Current signature"></div>
        </div>
        <div class="small text-muted mb-1" id="sigDrawLabel">Sign in the box below (mouse, finger or pen)</div>
        <canvas id="sigCanvas" class="uc-sig-canvas" width="460" height="180"></canvas>
        <input type="hidden" id="sigUserId">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-danger me-auto d-none" id="sigRemoveBtn">Remove signature</button>
        <button type="button" class="btn btn-outline-secondary" id="sigClearBtn">Clear</button>
        <button type="button" class="btn btn-primary" id="sigSaveBtn">Save signature</button>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<style>/* 17 Dec 2026: rename a user from the list - small pencil beside the name (as in Global tarification) */
#usersTableBody .nm-edit { display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; margin-left: 4px; padding: 0; border: 0; border-radius: 4px; background: transparent; color: #6B7280; cursor: pointer; vertical-align: -2px; opacity: .45; transition: opacity .12s, background .12s, color .12s; }
#usersTableBody tr:hover .nm-edit, #usersTableBody .nm-edit:focus-visible { opacity: 1; }
#usersTableBody .nm-edit:hover { background: #E1ECF9; color: #1D5FC4; }
#usersTableBody .nm-in { width: 210px; max-width: 100%; height: 30px; padding: 2px 8px; border: 1px solid #2C7BE5; border-radius: 4px; font-weight: 600; font-size: 13px; }
#usersTableBody .nm-in.bad { border-color: #DC2626; background: #FEF2F2; }
#usersTableBody .nm-ok, #usersTableBody .nm-cancel { width: 26px; height: 26px; margin-left: 3px; padding: 0; border: 1px solid #CFD8E3; border-radius: 4px; background: #fff; cursor: pointer; vertical-align: middle; }
#usersTableBody .nm-ok { color: #16A34A; } #usersTableBody .nm-cancel { color: #DC2626; }
#usersTableBody .nm-msg { display: block; font-size: 11px; color: #DC2626; margin-top: 2px; }
</style>
<script src="users/js/user-control.js?v=<?= @filemtime(__DIR__ . '/users/js/user-control.js') ?: '20261217' ?>"></script>
<?php if (ms_can('users_manage')): ?><script src="users/js/user-privileges.js?v=<?= @filemtime(__DIR__ . '/users/js/user-privileges.js') ?: 1 ?>"></script><?php endif; ?>
</body>
</html>
