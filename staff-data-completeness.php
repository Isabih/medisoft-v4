<?php
// 2026-09-26: one-off admin utility, requested directly ("Check those: Name,
// role, phone, email, gender, license number and qualification. if these are
// missing display in percentage what is missing"). Not linked from any menu;
// reached by typing this file's URL directly. Guarded the same way
// usercontrolx.php (the existing "Staff & RHIE Profiles" panel) is, since it
// reads the same table and the same fields.
//
// 2026-09-26 (later): first version showed one aggregate "% missing" per
// FIELD across the whole `users` table. The user's follow-up ("the admin
// have nothing ... display 0% when the user have all that is 100%") made
// clear the ask is PER STAFF MEMBER instead - each account's own profile
// completeness (0% = none of these 7 fields filled in, 100% = all of them
// filled in) - so this now lists every user by name/role with their own
// percentage, worst (least complete) first.
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/link2.php';

if (empty($_SESSION['name'])) {
    header('Location: login.php');
    exit;
}

$post = $_SESSION['post'] ?? '';
if (!in_array($post, ['accountant', 'titulaire', 'admin'], true)) {
    header('Location: no.php');
    exit;
}

$conn = (new Database())->connect();

// Same information_schema check UserRhieModel::columnExists() already uses -
// the RHIE profile columns (email/gender/license_number/qualification_code)
// are not guaranteed to exist on every facility DB (see
// MEDISOFT_CODEBASE_SKILL.md §15). fullname/post/contact are the always-
// present columns per that same model, so they are not gated behind this
// check.
function hz_dc_column_exists(PDO $conn, string $column): bool
{
    static $cache = [];
    if (isset($cache[$column])) {
        return $cache[$column];
    }
    $stmt = $conn->prepare(
        'SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $stmt->execute(['users', $column]);

    return $cache[$column] = (int) $stmt->fetchColumn() > 0;
}

$fieldLabels = [
    'fullname'           => 'Name',
    'post'               => 'Role',
    'contact'            => 'Phone',
    'email'              => 'Email',
    'gender'             => 'Gender',
    'license_number'     => 'License number',
    'qualification_code' => 'Qualification',
];
$alwaysPresent = ['fullname', 'post', 'contact'];

// Which of the 7 fields actually exist as columns on THIS facility's DB -
// same set for every row, computed once.
$trackedColumns = [];
$skippedLabels = [];
foreach ($fieldLabels as $column => $label) {
    if (in_array($column, $alwaysPresent, true) || hz_dc_column_exists($conn, $column)) {
        $trackedColumns[] = $column;
    } else {
        $skippedLabels[] = $label;
    }
}

$select = implode(', ', array_merge(['id'], $trackedColumns));
$stmt = $conn->query("SELECT {$select} FROM users");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

$totalTracked = count($trackedColumns);
$staff = [];
foreach ($users as $u) {
    $filled = 0;
    foreach ($trackedColumns as $c) {
        $v = $u[$c] ?? null;
        if ($v !== null && trim((string) $v) !== '') {
            $filled++;
        }
    }
    $pct = $totalTracked > 0 ? round(($filled / $totalTracked) * 100, 1) : 0.0;
    $staff[] = [
        'fullname' => (string) ($u['fullname'] ?? ''),
        'post'     => (string) ($u['post'] ?? ''),
        'pct'      => $pct,
    ];
}

// Least-complete profiles first, so the accounts most needing attention are
// at the top; ties broken alphabetically by name.
usort($staff, function (array $a, array $b): int {
    return $a['pct'] <=> $b['pct'] ?: strcasecmp($a['fullname'], $b['fullname']);
});

function hz_dc_bar_class(float $pct): string
{
    if ($pct >= 80) {
        return 'hzdc-good';
    }
    if ($pct >= 40) {
        return 'hzdc-mid';
    }

    return 'hzdc-bad';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Staff profile completeness — Medisoft</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  body { background:#f4f6f8; padding:2.5rem 1rem; }
  .hzdc-card { max-width:720px; margin:0 auto; background:#fff; border-radius:.75rem;
               box-shadow:0 1px 4px rgba(0,0,0,.08); padding:2rem; }
  .hzdc-bar { height:8px; border-radius:4px; background:#e9ecef; overflow:hidden; }
  .hzdc-bar > div { height:100%; }
  .hzdc-bar .hzdc-good { background:#198754; }
  .hzdc-bar .hzdc-mid { background:#fd7e14; }
  .hzdc-bar .hzdc-bad { background:#dc3545; }
  .hzdc-row { padding:.75rem 0; border-bottom:1px solid #eee; }
  .hzdc-row:last-child { border-bottom:none; }
  .hzdc-pct { font-variant-numeric: tabular-nums; font-weight:600; }
  .hzdc-name { font-weight:500; }
  .hzdc-role { font-size:.8rem; color:#6c757d; }
</style>
</head>
<body>
  <div class="hzdc-card">
    <h1 class="h4 mb-1">Staff profile completeness</h1>
    <p class="text-muted small mb-1">
      For each staff account, the percentage of these <?= $totalTracked ?> fields
      that are filled in: <?= htmlspecialchars(implode(', ', array_map(fn ($c) => $fieldLabels[$c], $trackedColumns))) ?>.
      0% = none of them are filled in; 100% = all of them are.
    </p>
    <?php if ($skippedLabels): ?>
      <p class="text-muted small mb-4 fst-italic">
        Not tracked on this facility's database, so left out of the percentage:
        <?= htmlspecialchars(implode(', ', $skippedLabels)) ?>.
      </p>
    <?php else: ?>
      <div class="mb-4"></div>
    <?php endif; ?>

    <?php foreach ($staff as $s): $cls = hz_dc_bar_class($s['pct']); ?>
      <div class="hzdc-row d-flex align-items-center justify-content-between gap-3">
        <div class="flex-shrink-0" style="width:14rem;">
          <div class="hzdc-name"><?= htmlspecialchars($s['fullname'] !== '' ? $s['fullname'] : '(no name)') ?></div>
          <div class="hzdc-role"><?= htmlspecialchars($s['post']) ?></div>
        </div>
        <div class="flex-grow-1 hzdc-bar">
          <div class="<?= $cls ?>" style="width: <?= max($s['pct'], $s['pct'] > 0 ? 3 : 0) ?>%;"></div>
        </div>
        <div class="hzdc-pct flex-shrink-0" style="width:4rem; text-align:right;"><?= $s['pct'] ?>%</div>
      </div>
    <?php endforeach; ?>
    <?php if (!$staff): ?>
      <p class="text-muted">No staff accounts found.</p>
    <?php endif; ?>

    <a href="usercontrolx.php" class="btn btn-sm btn-outline-secondary mt-4">&larr; Back to Staff &amp; RHIE Profiles</a>
  </div>
</body>
</html>
