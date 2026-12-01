<?php
session_start();
include(__DIR__ . '/../../link.php');
if (!$_SESSION['valid_user']) {
  header("Location: ../../login.php");
  exit;
}
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
error_reporting(E_ERROR | E_PARSE);
require_once __DIR__ . '/../sections/lab_shell.php';
include "php/manage_other_exam.php";

$choice = isset($_POST['item_id']) && $_POST['item_id'] !== '' ? (string) (int) $_POST['item_id'] : '';
$date1  = lab_date($_POST['date1'] ?? '');
$date2  = lab_date($_POST['date2'] ?? '');
$ran    = isset($_POST['item_id']) && !empty($choice) && !empty($date1) && !empty($date2);

lab_shell_head([
  'title'    => 'Report by exam',
  'subtitle' => 'Line listing of one examination with the patient\'s diagnostic and complaint, for programme reports.',
  'active'   => 'byexam',
  'base'     => '../',
  'actions'  => '<button class="btn" type="button" id="btnExcel"' . ($ran ? '' : ' disabled title="Show a report first"') . '><span class="h-icon" data-icon="download"></span> Export Excel</button>'
              . '<button class="btn" type="button" data-action="print"><span class="h-icon" data-icon="print"></span> Print</button>',
]);
?>
      <div class="panel lab-report">
        <div class="toolbar">
          <form action="" method="post" class="lab-filter">
            <div class="field sm lab-exam-pick">
              <?php
              $products = mysqli_query($link, "SELECT DISTINCT act,act_id
                  FROM lab_results lr
                  INNER JOIN acts a ON lr.exam_id = a.act_id
                  WHERE a.type='laboratoire' ORDER BY act ASC");
              echo '<select name="item_id" id="item_id" aria-label="Examination">';
              echo '<option value="" selected>Select the examination</option>';
              if (!$products) {
                die('Could not get data: ' . mysqli_error($link));
              }
              while ($row = mysqli_fetch_array($products, MYSQLI_ASSOC)) {
                echo '<option value="' . lab_h($row['act_id']) . '"' . ((string) $row['act_id'] === (string) $choice ? ' selected' : '') . '>' . lab_h($row['act']) . '</option>';
              }
              echo '</select>';
              ?>
            </div>
            <div class="date-wrap<?= ($date1 !== date('Y-m-d') || $date2 !== date('Y-m-d')) ? ' is-on' : '' ?>">
              <span class="date-label">Period</span>
              <input type="date" name="date1" value="<?= lab_h($date1) ?>" aria-label="From">
              <span class="muted">to</span>
              <input type="date" name="date2" value="<?= lab_h($date2) ?>" aria-label="To">
            </div>
            <button class="btn btn-primary" type="submit">Show</button>
          </form>
          <div class="search ml-auto">
            <span class="h-icon" data-icon="search"></span>
            <input id="searchInput" placeholder="Filter lines" autocomplete="off">
            <button class="clear" type="button" aria-label="Clear">×</button>
          </div>
        </div>

        <?php if (isset($_POST['item_id']) && !$ran): ?>
          <div class="panel-body"><div class="alert-box warn"><span class="h-icon" data-icon="alert"></span><div><b>Select an examination first</b>The report needs one examination and a period.</div></div></div>
        <?php endif; ?>

        <?php if ($ran): ?>
          <div class="lab-report-title"><?php heading($link, $choice, $date1, $date2); ?></div>
        <?php endif; ?>

        <div class="table-wrap">
          <table class="tbl compact lab-lines">
            <thead><?php title(); ?></thead>
            <tbody id="tableBody">
              <?php
              if ($ran) {
                exrep4($link, $choice, $date1, $date2);
              } else {
                echo '<tr><td colspan="16"><div class="table-empty"><span class="h-icon" data-icon="activity"></span><span>Choose an examination and a period, then press Show.</span></div></td></tr>';
              }
              ?>
            </tbody>
          </table>
        </div>
      </div>
<?php
/* 1 Dec 2026: Export Excel - the lines shown (after the filter box), one line per result with its day, opens in Excel */
$examName = '';
if ($ran && ($r = mysqli_query($link, 'SELECT act FROM acts WHERE act_id = ' . (int) $choice))) $examName = trim((string) (mysqli_fetch_row($r)[0] ?? ''));
$jsFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$excelJs = '<script>(function () {
  var b = document.getElementById("btnExcel"); if (!b) return;
  b.addEventListener("click", function () {
    var q = function (v) { v = String(v == null ? "" : v); if (/^0\\d+$/.test(v)) v = \'="\' + v + \'"\'; return \'"\' + v.replace(/"/g, \'""\') + \'"\'; };   // keeps the 0 of phone numbers
    var clean = function (t) { return t.replace(/\\u00a0/g, " ").replace(/\\s+/g, " ").trim(); };
    var head = Array.prototype.map.call(document.querySelectorAll(".lab-lines thead tr:first-child td, .lab-lines thead tr:first-child th"), function (c) { return clean(c.textContent); });
    var lines = [[' . json_encode('Report by exam: ' . $examName . ' (' . $date1 . ' to ' . $date2 . ')', $jsFlags) . '], [], ["Date"].concat(head)];
    var day = "";
    document.querySelectorAll("#tableBody tr").forEach(function (tr) {
      var td = tr.querySelectorAll("td");
      if (td.length === 1) { var t = clean(td[0].textContent); if (/^\\d{4}-\\d{2}-\\d{2}$/.test(t)) day = t; return; }
      if (td.length < 10 || tr.offsetParent === null) return;
      lines.push([day].concat(Array.prototype.map.call(td, function (c) {
        return clean(c.innerHTML.replace(/<br\\s*\\/?>/gi, " ").replace(/<[^>]+>/g, "").replace(/&nbsp;/g, " ").replace(/&amp;/g, "&").replace(/&lt;/g, "<").replace(/&gt;/g, ">").replace(/&quot;/g, \'"\').replace(/&#0?39;/g, "\'"));
      })));
    });
    var csv = "\\uFEFF" + lines.map(function (l) { return l.map(q).join(","); }).join("\\r\\n");
    var a = document.createElement("a");
    a.href = URL.createObjectURL(new Blob([csv], { type: "text/csv;charset=utf-8" }));
    a.download = ' . json_encode(preg_replace('/[^A-Za-z0-9]+/', '_', 'Report_by_exam_' . ($examName !== '' ? $examName : $choice)) . '_' . $date1 . '_' . $date2 . '.csv', $jsFlags) . ';
    document.body.appendChild(a); a.click(); a.remove();
    setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
  });
})();</script>';
lab_shell_foot(['base' => '../', 'scripts' => $excelJs]); ?>
