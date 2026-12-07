<?php
/**
 * sections/worklist-anc.php — the ANC worklist (service 2), included by worklist.php when hz_is_anc_service().
 * 6 Oct 2026 (Festus: "the same worklist as localhost/anc"): the reference app's Worklist page itself —
 * Today's queue (Awaited · Arrived/in flow · Visits completed · ANC 1st contacts · High risk; flag chips;
 * status & risk filters; Auto-flagged rail) and Needs attention (risk-axis cards, action pills, trimester /
 * risk / EDD / sort filters) — rendered by js/anc-dash.js (reference app.js, patched) over Medisoft data
 * (api/anc_dashboard.php). Rows open the patient modal; "Open care" / "Open record" go to cpn.php.
 * The earlier hand-built version (13 Sep) is worklist-anc.php.2026-10-06.bak.
 * #hash hints: #queue · #queue-high · #queue-booked · #attention · #attention-overdue … (from the dashboard).
 */
$hz_anc_view = 'worklist';
?>
<link rel="stylesheet" href="css/anc-dash.css?v=2">
<link rel="stylesheet" href="css/anc-worklist.css?v=1">
<script>window.ANC_VIEW = "worklist"; window.HZ_USER = <?= json_encode((string) ($_SESSION['name'] ?? '')) ?>;</script>
<?php include __DIR__ . '/ancdash-body.php'; ?>
<script src="vendor/jspdf.umd.min.js"></script>
<script src="vendor/jspdf.plugin.autotable.min.js"></script>
<script src="js/anc-logic.js?v=1"></script>
<script src="js/anc-api.js?v=4"></script>
<script src="js/anc-dash.js?v=10"></script>
