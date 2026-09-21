<?php
session_start();
include('../../link.php');
if (!$_SESSION['valid_user']) {
	header("Location: ../../login.php");
	exit;
}
require_once __DIR__ . '/../sections/lab_shell.php';
require_once __DIR__ . '/php/lab_registers.php';

$today = date('Y-m-d');
$date1 = lab_date($_GET['date1'] ?? '', $today);
$date2 = lab_date($_GET['date2'] ?? '', $today);
if ($date1 > $date2) { $t = $date1; $date1 = $date2; $date2 = $t; }
$isToday = ($date1 === $today && $date2 === $today);
$periodLabel = $date1 === $date2 ? date('d M Y', strtotime($date1)) : date('d M', strtotime($date1)) . ' to ' . date('d M Y', strtotime($date2));

$catalogue = lab_reg_catalogue($link);            // every laboratory examination
$counts    = lab_reg_counts($link, $date1, $date2); // results per examination in the period
$presets   = lab_reg_presets();

/* Presets: keep only examinations that exist in this catalogue, count entries. */
foreach ($presets as $k => $p) {
	$ids = array_values(array_filter($p['acts'], function ($id) use ($catalogue) { return isset($catalogue[$id]); }));
	$presets[$k]['ids'] = $ids;
	$presets[$k]['tests'] = array_map(function ($id) use ($catalogue) { return $catalogue[$id]['act']; }, $ids);
	$presets[$k] += lab_reg_entries($link, $ids, $date1, $date2);
}
$presets = array_filter($presets, function ($p) { return $p['ids']; });

/* Picker: pre-check the examinations of a preset or of an explicit list (from "Change tests"). */
$preRaw  = $_GET['tests'] ?? [];
$preIds  = array_map('intval', is_array($preRaw) ? $preRaw : explode(',', (string) $preRaw));
$preKey  = (string) ($_GET['reg'] ?? '');
if (!$preIds && $preKey !== '' && isset($presets[$preKey])) $preIds = $presets[$preKey]['ids'];
$preIds  = array_flip(array_filter($preIds));
$preTitle = trim((string) ($_GET['title'] ?? ($preKey !== '' && isset($presets[$preKey]) ? $presets[$preKey]['name'] : '')));

/* Catalogue grouped by family for the picker. */
$families = [];
foreach ($catalogue as $a) { $families[$a['family']][] = $a; }
$order = ['Haematology', 'Parasitology', 'Biochemistry', 'Bacteriology', 'Serology', 'Molecular', 'Immunology', 'Microbiology', 'Other'];
uksort($families, function ($a, $b) use ($order) { return array_search($a, $order) <=> array_search($b, $order); });
$periodResults = array_sum($counts);

lab_shell_head([
	'title'    => 'Register report',
	'subtitle' => 'Printable registers built from the laboratory catalogue. Pick a ready-made register or choose the examinations yourself. The register opens in a preview you can print or download as PDF.',
	'active'   => 'register',
	'base'     => '../',
]);
?>
      <div class="panel lab-report">
        <form action="manage_exam_report.php" method="get" class="ll-toolbar" id="regForm">
          <div class="field sm">
            <label>Period</label>
            <div class="date-wrap<?= $isToday ? '' : ' is-on' ?>">
              <input type="date" name="date1" id="date1" value="<?= lab_h($date1) ?>" aria-label="From">
              <span class="muted">to</span>
              <input type="date" name="date2" id="date2" value="<?= lab_h($date2) ?>" aria-label="To">
            </div>
          </div>
          <div class="field sm">
            <label>Quick pick</label>
            <div class="ll-presets">
              <button type="button" data-preset="today">Today</button>
              <button type="button" data-preset="week">This week</button>
              <button type="button" data-preset="month">This month</button>
              <button type="button" data-preset="lastmonth">Last month</button>
            </div>
          </div>
          <button class="btn btn-primary" type="submit" style="height:34px">Show</button>
          <span class="muted small ml-auto"><b class="tnum"><?= $periodResults ?></b> results recorded, <?= lab_h($periodLabel) ?></span>
        </form>

        <div class="reg-grid">
          <?php foreach ($presets as $key => $p): ?>
          <div class="reg-card<?= $p['entries'] ? '' : ' is-empty' ?>">
            <div class="reg-name"><?= lab_h($p['name']) ?></div>
            <div class="reg-exams" title="<?= lab_h(implode(', ', $p['tests'])) ?>"><?= lab_h(implode(', ', array_slice($p['tests'], 0, 4))) . (count($p['tests']) > 4 ? ' and ' . (count($p['tests']) - 4) . ' more' : '') ?></div>
            <div class="reg-stats">
              <div class="reg-stat"><b class="tnum"><?= $p['entries'] ?></b><span><?= $p['entries'] === 1 ? 'entry' : 'entries' ?></span></div>
              <div class="reg-stat"><b class="tnum"><?= $p['patients'] ?></b><span><?= $p['patients'] === 1 ? 'patient' : 'patients' ?></span></div>
              <div class="reg-stat"><b class="tnum"><?= count($p['ids']) ?></b><span>tests</span></div>
            </div>
            <div class="reg-actions">
              <button type="button" class="btn <?= $p['entries'] ? 'btn-primary' : '' ?> small" data-reg-open="register.php?reg=<?= lab_h($key) ?>&amp;date1=<?= lab_h($date1) ?>&amp;date2=<?= lab_h($date2) ?>" data-reg-title="<?= lab_h($p['name']) ?>"><span class="h-icon" data-icon="file"></span> Open</button>
              <button type="button" class="btn small" data-pick="<?= lab_h(implode(',', $p['ids'])) ?>" data-pick-title="<?= lab_h($p['name']) ?>">Customise</button>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="panel lab-report reg-picker" id="regPicker">
        <div class="panel-header">
          <h2>Choose the examinations yourself</h2>
          <span class="sub">Tick the tests to print side by side. Counts are results in the period.</span>
        </div>
        <form action="register.php" method="get" id="pickForm">
          <input type="hidden" name="date1" value="<?= lab_h($date1) ?>">
          <input type="hidden" name="date2" value="<?= lab_h($date2) ?>">
          <div class="toolbar reg-picker-bar">
            <div class="field sm reg-title">
              <label for="regTitle">Register name</label>
              <input type="text" id="regTitle" name="title" value="<?= lab_h($preTitle) ?>" placeholder="Custom register" maxlength="60">
            </div>
            <div class="search">
              <span class="h-icon" data-icon="search"></span>
              <input id="pickSearch" placeholder="Filter examinations" autocomplete="off" aria-label="Filter examinations">
              <button class="clear" type="button" aria-label="Clear">×</button>
            </div>
            <div class="reg-pick-tools ml-auto">
              <button type="button" class="btn small" data-pick-all="1">Select all</button>
              <button type="button" class="btn small" data-pick-all="0">Clear</button>
              <span class="muted small" id="pickCount"></span>
              <button type="submit" class="btn btn-primary" id="pickOpen"><span class="h-icon" data-icon="file"></span> Open register</button>
            </div>
          </div>
          <div class="reg-families">
            <?php foreach ($families as $fam => $acts): ?>
            <div class="reg-family" data-family="<?= lab_h($fam) ?>">
              <div class="reg-family-head">
                <label class="reg-family-name"><input type="checkbox" data-family-toggle> <?= lab_h($fam) ?></label>
                <span class="muted small"><?= count($acts) ?></span>
              </div>
              <div class="reg-tests">
                <?php foreach ($acts as $a): $n = $counts[$a['act_id']] ?? 0; ?>
                <label class="reg-test-opt<?= $n ? '' : ' is-empty' ?>" data-text="<?= lab_h(strtolower($a['act'] . ' ' . $a['rhic'])) ?>">
                  <input type="checkbox" name="tests[]" value="<?= $a['act_id'] ?>"<?= isset($preIds[$a['act_id']]) ? ' checked' : '' ?>>
                  <span class="reg-test-name"><?= lab_h($a['act']) ?></span>
                  <?php if ($a['rhic'] !== ''): ?><span class="mono reg-test-code"><?= lab_h($a['rhic']) ?></span><?php endif; ?>
                  <span class="reg-test-n tnum" title="Results in the period"><?= $n ?></span>
                </label>
                <?php endforeach; ?>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </form>
      </div>

      <!-- Register preview: the register page embedded, with print and PDF -->
      <div class="modal-overlay" id="regModal" role="dialog" aria-modal="true" aria-hidden="true">
        <div class="modal wide reg-modal">
          <div class="modal-header plain">
            <div class="hd-body"><h2 id="regModalTitle">Register</h2><div class="pat-sub" id="regModalSub"><?= lab_h($periodLabel) ?></div></div>
            <button class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button>
          </div>
          <div class="modal-body reg-modal-body"><div class="reg-modal-loading" id="regLoading">Loading the register</div><iframe id="regFrame" title="Register preview"></iframe></div>
          <div class="modal-footer">
            <div class="left"><a class="btn" id="regFull" href="#"><span class="h-icon" data-icon="external"></span> Open as a page</a></div>
            <button class="btn" type="button" id="regCsv"><span class="h-icon" data-icon="download"></span> CSV</button>
            <button class="btn" type="button" id="regPrint"><span class="h-icon" data-icon="print"></span> Print</button>
            <button class="btn btn-primary" type="button" id="regPdf"><span class="h-icon" data-icon="file"></span> Download PDF</button>
          </div>
        </div>
      </div>
<?php lab_shell_foot(['base' => '../']); ?>
