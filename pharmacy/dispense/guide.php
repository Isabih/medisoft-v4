<?php
/**
 * A one page guide for the dispensing counter. Meant to be printed and pinned up next to the computer.
 * Read only, no database: it just explains the screen. Reached from the sidebar, or directly at guide.php.
 */
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['valid_user'])) { header('Location: ../../login.php'); exit; }
$v = '20260915u';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Quick guide - Dispensing - Medisoft</title>
<link rel="icon" href="../../img/favicon.ico">
<link rel="stylesheet" href="../assets/css/variables.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/css/base.css?v=<?= $v ?>">
<link rel="stylesheet" href="../assets/css/components.css?v=<?= $v ?>">
<link rel="stylesheet" href="module.css?v=<?= $v ?>">
<style>
  body { background: #F4F5F7; }
  .sheet { max-width: 860px; margin: 18px auto 40px; background: #fff; border: 1px solid #DCE0E7; padding: 26px 30px 30px; }
  .sheet h1 { font-size: 24px; font-weight: 700; margin: 0 0 2px; }
  .sheet .lead { color: var(--muted); font-size: 13px; margin: 0 0 18px; }
  .g-bar { display: flex; gap: 8px; align-items: center; max-width: 860px; margin: 14px auto 0; }
  .g-bar .spacer { flex: 1; }
  .g-step { display: grid; grid-template-columns: 34px 1fr; gap: 14px; padding: 13px 0; border-top: 1px solid var(--border); }
  .g-step:first-of-type { border-top: 0; }
  .g-num { width: 30px; height: 30px; border-radius: 50%; background: var(--primary); color: #fff; display: grid; place-items: center; font-weight: 700; }
  .g-step h2 { font-size: 15px; font-weight: 700; margin: 4px 0 4px; }
  .g-step p { margin: 0 0 4px; font-size: 13.5px; line-height: 1.5; }
  .g-step .small { font-size: 12.5px; color: var(--muted); }
  .g-keys { display: flex; flex-wrap: wrap; gap: 6px 10px; margin-top: 7px; }
  .g-keys span { font-size: 12px; color: var(--muted); }
  .g-note { display: grid; grid-template-columns: 22px 1fr; gap: 10px; padding: 11px 13px; margin-top: 12px; border-radius: var(--r-md); font-size: 13px; line-height: 1.5; }
  .g-note.warn { background: var(--warning-bg); color: #8a5200; }
  .g-note.info { background: var(--gray-bg); color: var(--text); }
  .g-note div > b:first-child { display: block; margin-bottom: 1px; }
  .g-foot { margin-top: 18px; padding-top: 12px; border-top: 1px solid var(--border); font-size: 12px; color: var(--muted); }
  @media print {
    body { background: #fff; }
    .no-print, .g-bar { display: none !important; }
    .sheet { border: 0; margin: 0; padding: 0; max-width: none; }
    .g-step { break-inside: avoid; }
  }
</style>
</head>
<body>

<div class="g-bar no-print">
  <a class="btn" href="index.php"><span class="h-icon" data-icon="arrow-left"></span> Back to the queue</a>
  <span class="spacer"></span>
  <button class="btn btn-primary" onclick="window.print()"><span class="h-icon" data-icon="print"></span> Print this page</button>
</div>

<div class="sheet">
  <h1>Dispensing medicines</h1>
  <p class="lead">Quick guide for the pharmacy counter. Print it and keep it by the computer.</p>

  <div class="g-step">
    <div class="g-num">1</div>
    <div>
      <h2>Take the next patient</h2>
      <p>The queue fills up on its own as doctors and nurses prescribe. The card at the top shows whoever has
        waited longest and has already paid. Press <kbd>Enter</kbd>, or click <b>Dispense now</b>.</p>
      <p class="small">To take someone else, click their row. The up and down arrows move through the list.
        For a prescription from another day, use <b>Not in the list?</b> on the right.</p>
      <div class="g-keys"><span><kbd>Enter</kbd> open the next patient</span><span><kbd>&uarr;</kbd> <kbd>&darr;</kbd> move</span><span><kbd>/</kbd> search</span></div>
    </div>
  </div>

  <div class="g-step">
    <div class="g-num">2</div>
    <div>
      <h2>Check what you are giving</h2>
      <p>Each medicine shows how to take it, how much was prescribed, and how much is at the counter.
        The <b>Give</b> box already holds the prescribed quantity, so when you give everything there is
        nothing to type.</p>
      <p>Giving less? Press the minus button or type the number. What you keep back stays at the counter.
        <b>Give all</b> puts the line back to the full quantity.</p>
      <div class="g-keys"><span><kbd>Enter</kbd> jump to the next quantity</span><span><kbd>Esc</kbd> back to the queue</span></div>
    </div>
  </div>

  <div class="g-step">
    <div class="g-num">3</div>
    <div>
      <h2>Confirm and move on</h2>
      <p>The green button says how many units you are handing over. Click it, then answer <b>Yes, hand over</b>.
        Everything is recorded: the medicines leave the counter stock and the visit is marked as done.</p>
      <p>After that the screen offers <b>Next patient</b>, so you never have to go back to the list.</p>
      <div class="g-keys"><span><kbd>Ctrl</kbd> + <kbd>Enter</kbd> confirm</span><span><kbd>N</kbd> next patient</span></div>
    </div>
  </div>

  <div class="g-note warn">
    <span class="h-icon" data-icon="alert"></span>
    <div><b>The patient has not paid</b>
      Send them to reception. You cannot confirm until it is paid, and the screen checks again by itself
      every minute, so just come back to them afterwards. Only an administrator or the titulaire can hand
      over medicines that are not paid, and the system records that they did.</div>
  </div>

  <div class="g-note info">
    <span class="h-icon" data-icon="print"></span>
    <div><b>MUSA patients</b>
      When the visit needs the MUSA fiche, a <b>Print MUSA fiche</b> button appears in the Confirm box.
      It prints the same fiche as before.</div>
  </div>

  <div class="g-note info">
    <span class="h-icon" data-icon="list"></span>
    <div><b>The other pages</b>
      <b>History</b> shows what was handed over, day by day. <b>Reports</b> has the consumption, inventory,
      losses and the requisition you send to the store. <b>Stock</b> is the medicine store itself.</div>
  </div>

  <div class="g-note info">
    <span class="h-icon" data-icon="external"></span>
    <div><b>If something is not right</b>
      The old screen is still there: <b>Classic screen</b> at the bottom of the menu on the left. Nothing was
      removed, so you can always fall back to it and tell the team what went wrong.</div>
  </div>

  <div class="g-foot">Medisoft, pharmacy dispensing. Printed from <b>pharmacy/dispense/guide.php</b>.</div>
</div>

<script src="../assets/js/icons.js?v=<?= $v ?>"></script>
<script>if (window.Icons) Icons.hydrate(document.body);</script>
</body>
</html>
