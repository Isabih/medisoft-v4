<?php
/* =============================================================================
   fp/hmis-report.php
   Printable HMIS "XVIII. Family Planning / Planification familiale" monthly
   table (Health Center HMIS Monthly Report, version 2025_02, page 16), filled
   from the fp_ tables via api/hmis.php so staff can copy the numbers straight
   into the official return - same row numbers, same row order, same columns.

   Layout rules taken from the official form:
     * Section A: 14 numbered method rows x 5 indicator columns. Injectables,
       implants and condoms are PRODUCT rows (3-5, 6-7, 10-11).
     * Row 2 (combined oral contraceptives) has no PPFP cell - it is shaded.
     * Section B: 5 numbered rows x 3 age bands (15-19, 20-24, 25+).
     * Vasectomy / tubal ligation has no row on the form; it goes in the notes.

   Reporting integrity: a figure the record cannot evidence prints "-" or
   "not captured", never 0. A zero is a claim.
   Requires a signed-in Medisoft session.
   ============================================================================= */
if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
if (empty($_SESSION['user_id'])) { header('Location: ../login.php'); exit; }
$fp_post = strtolower(trim((string)($_SESSION['post'] ?? '')));
if (!in_array($fp_post, ['nurse', 'midwife', 'doctor', 'admin', 'titulaire', 'manager', 'accountant'], true)) {
    http_response_code(403);
    exit('<p style="font-family:sans-serif;margin:40px;">Your Medisoft account ('
        . htmlspecialchars($fp_post ?: 'no post')
        . ') does not have access to the FP report. Ask the administrator if you need it.</p>');
}
$month = preg_match('/^\d{4}-\d{2}$/', $_GET['month'] ?? '') ? $_GET['month'] : date('Y-m');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>HMIS XVIII - Family Planning monthly report</title>
<style>
  /* Faithful to the official docx: Gill Sans MT 9pt, 0.5pt black borders on
     every cell, the section title as a black row inside the table, exact
     column widths, A4 portrait with the form's narrow margins. */
  @page { size: A4 portrait; margin: 0.46cm 0.46cm 0.6cm 0.46cm; }
  html, body { margin: 0; padding: 0; }
  body { font-family: "Gill Sans MT", "Gill Sans", "Trebuchet MS", Calibri, Arial, sans-serif; font-size: 9pt; color: #000; padding: 0.46cm; }
  .form-head { display: flex; justify-content: space-between; font-size: 8pt; color: #444; margin-bottom: 3pt; }
  .bar { display: flex; gap: 8px; align-items: center; margin: 4pt 0 8pt; font-size: 9pt; }
  .bar input { padding: 3px 6px; font-size: 9pt; font-family: inherit; }
  .bar button { padding: 4px 12px; font-size: 9pt; cursor: pointer; font-family: inherit; }
  .gen { font-size: 8pt; color: #444; }

  table { border-collapse: collapse; table-layout: fixed; font-size: 9pt; }
  th, td { border: 0.5pt solid #000; padding: 2pt 4pt; vertical-align: top; text-align: left; font-weight: 400; }
  #fp-table  { width: 19.86cm; }
  #age-table { width: 19.51cm; margin-top: 10pt; }

  /* the black section bar is the table's first row, spanning every column */
  th.title { background: #000; color: #fff; font-size: 12pt; font-weight: 700; padding: 4pt 6pt; height: 0.5cm; }
  th.title i { font-size: 9pt; font-weight: 700; font-style: italic; }

  th.hdr, th.hdr2 { line-height: 1.2; }
  th.hdr b { display: block; font-weight: 400; }        /* the form's header text is regular weight */
  th.hdr i { font-style: normal; }                      /* French runs in the header are not italic on the form */
  th.methods { font-weight: 700; }
  td.n { text-align: left; }
  td.lbl i { font-size: 8pt; font-style: italic; }      /* French row labels: 8pt italic, as in the docx */
  td.num { text-align: center; }
  td.na  { background: #BEBEBE; }                       /* exact fill from the docx */
  td.dash { color: #555; }
  sup.fn { font-size: 7pt; }
  #fp-table tr.r { height: 0.62cm; }                    /* compact: the form's 0.9cm is for handwriting */
  #age-table tr.r { height: 0.62cm; }
  #age-table th.band { text-align: left; }

  .notes { margin: 8pt 0 0; padding-left: 12pt; font-size: 7.5pt; color: #333; width: 19.86cm; box-sizing: border-box; }
  .notes li { margin-bottom: 1pt; }
  .form-foot { display: flex; justify-content: space-between; width: 19.86cm; font-size: 8pt; color: #666; margin-top: 8pt; border-top: 1.5pt solid #c9a0a0; padding-top: 2pt; }
  @media print { .bar { display: none; } body { padding: 0; } }
</style>
</head>
<body>
<div class="form-head"><span>HMIS</span><span>Health Center HMIS Monthly Report</span><span id="gen" class="gen"></span></div>

<div class="bar">
  <label for="month">Reporting month:</label>
  <input type="month" id="month" value="<?= htmlspecialchars($month) ?>">
  <button type="button" onclick="window.print()">Print</button>
  <span class="gen" id="facility"></span>
</div>

<table id="fp-table">
  <colgroup>
    <col style="width:1.11cm"><col style="width:6.99cm"><col style="width:2.54cm"><col style="width:2.54cm"><col style="width:2.54cm"><col style="width:1.91cm"><col style="width:2.22cm">
  </colgroup>
  <tr><th class="title" colspan="7">XVIII. Family Planning / <i>Planification familiale</i></th></tr>
  <tr>
    <th>A</th><th class="methods">Methods</th>
    <th class="hdr"><b>New Acceptors in the program / <i>Nouveaux (elles) Acceptant(es) dans le programme</i></b></th>
    <th class="hdr"><b>PPFP uptake (Before discharge)/ <i>PF en postpartum avant la sortie de maternité</i></b></th>
    <th class="hdr"><b>New Users of FP methods / <i>Nouveaux (elles) Utilisateurs(trices) de la méthode de PF</i></b></th>
    <th class="hdr"><b>Stopped FP Method / <i>Arrêt de la méthode PF</i></b></th>
    <th class="hdr"><b>Active users at end of month / <i>Utilisateur/trice à la fin du mois</i></b></th>
  </tr>
</table>

<table id="age-table">
  <colgroup>
    <col style="width:0.64cm"><col style="width:10.63cm"><col style="width:2.38cm"><col style="width:2.54cm"><col style="width:3.32cm">
  </colgroup>
  <tr>
    <th class="methods">B</th><th class="methods">Summary by age</th>
    <th class="band">15-19 Yrs/ Ans</th>
    <th class="band">20 – 24 Yrs/ Ans</th>
    <th class="band">25yrs and above</th>
  </tr>
</table>

<ul class="notes" id="notes"></ul>
<div class="form-foot"><span>Version 2025_02</span><span>Page 16</span></div>

<script>
/* The 14 rows of form XVIII, in the form's order and numbering.
   `key` is the report key api/hmis.php returns (product-level for rows 3-5,
   6-7, 10-11). `unknownOf` marks the first row of a split family: consultations
   saved without a product are counted there and footnoted. `noPpfp` shades the
   cell the official form shades. */
var HMIS_ROWS = [
  { n: 1,  en: 'Oral Contraceptives, progestative', fr: 'Contraceptifs oraux, progestatif', key: 'pp' },
  { n: 2,  en: 'Oral Contraceptives, combined',     fr: 'Contraceptifs oraux, combiné',     key: 'pc', noPpfp: true },
  { n: 3,  en: 'Injectables (Depo-Provera)',        fr: 'Injectables (Depo-Provera)',       key: 'inj_depo',     unknownOf: 'inj' },
  { n: 4,  en: 'Injectables_DMPA-SC',               fr: 'Injectables_DMPA SC',              key: 'inj_dmpasc' },
  { n: 5,  en: 'Injectables(norristerat)',           fr: '',                                 key: 'inj_nor' },
  { n: 6,  en: 'Implants/Implanon NXT',             fr: '',                                 key: 'imp_implanon', unknownOf: 'imp' },
  { n: 7,  en: 'Implants/Jadelle',                  fr: '',                                 key: 'imp_jadelle' },
  { n: 8,  en: 'IUD_Copper',                        fr: 'DIU',                              key: 'cu' },
  { n: 9,  en: 'IUD_Hormonal',                      fr: '',                                 key: 'lng' },
  { n: 10, en: 'Male condoms',                      fr: 'Préservatifs masculins',           key: 'bar_male',     unknownOf: 'bar' },
  { n: 11, en: 'Female condoms',                    fr: 'Préservatifs féminins',            key: 'bar_female' },
  { n: 12, en: 'Cycle beads',                       fr: 'MJF (Collier)',                    key: 'col' },
  { n: 13, en: 'Lactational amenorrhea (LAM)',      fr: 'MAMA',                             key: 'mama' },
  { n: 14, en: 'Auto-observation',                  fr: '',                                 key: 'mao' }
];
var METRICS = ['newAcceptors', 'ppfp', 'newUsers', 'stopped', 'activeEnd'];

var AGE_ROWS = [
  { n: 1, en: 'New Acceptors in the program by age group (All methods)', fr: 'Nouveaux (elles) Acceptant (es) dans le programme', src: 'newAcceptors' },
  { n: 2, en: 'Received emergency contraceptives',                       fr: 'ont reçu les contraceptives d\'urgence',           src: 'emergencyContraceptives' },
  { n: 3, en: 'Received post abortion family planning',                  fr: 'ont reçu la PF après avortement',                  src: 'postAbortionFp' },
  { n: 4, en: 'Women accompanied by their partners during family planning service', fr: '',                                     src: 'partnerAccompanied' },
  { n: 5, en: 'Current active user of Modern contraceptive',             fr: '',                                                 src: 'activeModernUsers' }
];

function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }
function label(en, fr) { return esc(en) + (fr ? '/ <i>' + esc(fr) + '</i>' : ''); }

function load(month) {
  fetch('api/hmis.php?month=' + encodeURIComponent(month))
    .then(function (r) {
      if (r.status === 401) { window.location.href = '../login.php'; throw new Error('auth'); }
      return r.json();
    })
    .then(function (b) {
      if (!b.ok) throw new Error(b.error || 'API error');
      var d = b.data;
      document.getElementById('gen').textContent = (d.generatedAt || '') + (d.generatedBy ? ' · ' + d.generatedBy : '');
      var f = d.facility || {};
      document.getElementById('facility').textContent = d.month + ' · ' + ([f.name, f.district, f.province].filter(Boolean).join(', ') || 'facility not set in Medisoft');

      /* Product-level figures; fall back to family totals for older payloads
         (which then land on the family's first row, still footnoted). */
      var P = d.products || {};
      var unrec = d.unrecordedProduct || {};
      var footnotes = [];

      var t = document.getElementById('fp-table');
      while (t.rows.length > 2) t.deleteRow(2);
      HMIS_ROWS.forEach(function (row) {
        var m = P[row.key] || (d.products ? null : d.methods[row.key]) || null;
        var extra = null;
        if (row.unknownOf) {
          extra = P[row.unknownOf + '_unknown'] || null;
          if (extra && unrec[row.unknownOf]) {
            footnotes.push(unrec[row.unknownOf] + ' ' + row.unknownOf.replace('inj', 'injectable').replace('imp', 'implant').replace('bar', 'condom') +
              ' client(s) have no product recorded; their figures are counted on row ' + row.n + '.');
          }
        }
        var cells = METRICS.map(function (k) {
          if (k === 'ppfp' && row.noPpfp) return '<td class="num na"></td>';
          var v = (m ? Number(m[k] || 0) : 0) + (extra ? Number(extra[k] || 0) : 0);
          return '<td class="num">' + v + '</td>';
        }).join('');
        var tr = t.insertRow(-1); tr.className = 'r';
        tr.innerHTML = '<td class="n">' + row.n + '</td><td class="lbl">' + label(row.en, row.fr) +
          (row.unknownOf && extra && unrec[row.unknownOf] ? ' <sup class="fn">*</sup>' : '') + '</td>' + cells;
      });

      /* Section B - all five rows of the official form. A row the consultation
         form cannot evidence prints "not captured", never 0: a zero would
         assert the event did not happen, which the record cannot show. */
      var ageSrc = d.age || { newAcceptors: d.ages };
      var a = document.getElementById('age-table');
      while (a.rows.length > 1) a.deleteRow(1);
      AGE_ROWS.forEach(function (row) {
        var v = ageSrc[row.src];
        var tr = a.insertRow(-1); tr.className = 'r';
        if (!v) {
          tr.innerHTML = '<td class="n">' + row.n + '</td><td class="lbl">' + label(row.en, row.fr) +
            ' <span style="color:#555;font-size:7.5pt;">(not captured by the form)</span></td>' +
            '<td class="num dash">&ndash;</td><td class="num dash">&ndash;</td><td class="num dash">&ndash;</td>';
          return;
        }
        tr.innerHTML = '<td class="n">' + row.n + '</td><td class="lbl">' + label(row.en, row.fr) + '</td>' +
          '<td class="num">' + (v['15-19'] || 0) + '</td>' +
          '<td class="num">' + (v['20-24'] || 0) + '</td>' +
          '<td class="num">' + (v['25+'] || 0) +
          (v.unknown ? ' <span style="color:#555;font-size:7.5pt;">(+' + v.unknown + ' unknown age)</span>' : '') + '</td>';
      });

      /* CCV is not on the form: notes only, and only when there is something to say */
      var ccv = (d.methods || {}).ccv;
      var ccvNote = '';
      if (ccv && METRICS.some(function (k) { return Number(ccv[k] || 0) > 0; })) {
        ccvNote = 'Vasectomy / tubal ligation this month (no row on form XVIII): new acceptors ' + (ccv.newAcceptors || 0) +
          ', new users ' + (ccv.newUsers || 0) + ', active at month end ' + (ccv.activeEnd || 0) + '.';
      }

      document.getElementById('notes').innerHTML =
        footnotes.map(function (n) { return '<li>* ' + esc(n) + '</li>'; }).join('') +
        (ccvNote ? '<li>' + esc(ccvNote) + '</li>' : '') +
        (d.notes || []).map(function (n) { return '<li>' + esc(n) + '</li>'; }).join('');
    })
    .catch(function (e) {
      if (e.message !== 'auth') {
        document.getElementById('notes').innerHTML = '<li style="color:#b91c1c;">Failed to load: ' + esc(e.message) + '</li>';
      }
    });
}

document.getElementById('month').addEventListener('change', function (e) {
  if (e.target.value) load(e.target.value);
});
load(document.getElementById('month').value);
</script>
</body>
</html>
