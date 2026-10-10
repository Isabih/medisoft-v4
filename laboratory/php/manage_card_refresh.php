<?php
/* AJAX partials for the results page - session guard + typed inputs. */
require_once __DIR__ . '/lab_auth.php';
include __DIR__ . '/../../link.php';
require_once __DIR__ . '/lab_view_helpers.php';
include __DIR__ . '/manage_laboratory.php';
include __DIR__ . '/../sections/manage_laboratory.php';

$type    = (string) ($_POST['type'] ?? '');
$code    = (int) ($_POST['code'] ?? 0);
$item    = (int) ($_POST['item'] ?? 0);
$date    = lab_date($_POST['date'] ?? '', '');
$insu    = trim((string) ($_POST['insu'] ?? ''));
$service = (int) ($_POST['service'] ?? 0);

if ($code <= 0 || $date === '') {
  http_response_code(400);
  exit;
}

/* Re-render the requested-examinations list (after an exam is added). */
if ($type == 'consum') {
  echo '<div id="laboratory_res" class="lab-list">';
  examin($link, $code, $date, $service); // php manage laboratory
  echo '</div>';
}

/* Re-render one saved-result cell (after a result is saved). */
if ($type == 'comment_result' && $item > 0) {
  result($link, $code, $date, $item); // sections manage laboratory
}

/* Re-render the footer actions (Complete / SMS) after a result is saved. */
if ($type == 'msg_result') {
  echo '<form action="" method="post">';
  discharge($link, $code, $date);
  sending_sms($link, $code, $date);
  echo '</form>';
}
