<?php
/* Exam catalogue typeahead - session guard + prepared statement. */
require_once __DIR__ . '/../php/lab_auth.php';
require_once("dbcontroller.php");
require_once(__DIR__ . '/../php/lab_view_helpers.php');

$keyword = trim((string) ($_REQUEST["keyword"] ?? ''));
if ($keyword === '') {
    exit;
}

$like = '%' . $keyword . '%';
$stmt = $link->prepare("SELECT act_id, act, rhic FROM acts WHERE act LIKE ? AND type='laboratoire' ORDER BY act");
$stmt->bind_param('s', $like);
$stmt->execute();
$res = $stmt->get_result();

$n = 0;
while ($country = $res->fetch_assoc()) {
    $n++;
    echo '<div class="ta-item" role="option" data-act="' . lab_h($country["act"]) . '" data-actid="' . lab_h($country["act_id"]) . '">'
       . (!empty($country["rhic"]) ? '<span class="code">' . lab_h($country["rhic"]) . '</span>' : '')
       . '<span>' . lab_h($country["act"]) . '</span></div>';
}
if ($n === 0) {
    echo '<div class="ta-status">No examination matches "' . lab_h($keyword) . '"</div>';
}
