<?php
include __DIR__ . '/../../link.php';
include __DIR__ . '/manage_laboratory.php';
include __DIR__ . '/../sections/manage_laboratory.php';

if (isset($_POST['type']) && $_POST['type'] == 'consum') {

  $type = $_POST['type'];
  $code = $_POST['code'];
  $insu = $_POST['insu'];
  $date = $_POST['date'];
  $service = $_POST['service'];
  // echo $type.'=='.$code.'=='.$insu.'=='.$date.'=='.$service;
?>
  <!-- <div class="col-md-11 my-4" style="display: flex;">
    <input type="text" class="form-control border border-success p-2" id="search-box-<?= $type; ?>" oninput="get<?= $type; ?>(this.value,'<?= $type; ?>',<?= $code; ?>,'<?= $insu; ?>','<?= $date; ?>',<?= $service; ?>)" name="<?= $type; ?>" placeholder="Examens de Labo" required />
    &nbsp;<label for="name" class="mt-2"></label>
    <input type="hidden" value="<?= $code; ?>" name="code" />
    <input type="hidden" value="<?= $insu; ?>" name="insu" />
    <input type="hidden" value="<?= $date; ?>" name="date" />
    <input type="hidden" value="<?= $service; ?>" name="service" />
  </div>
  <div id="suggesstion-box-<?= $type; ?>"></div> -->
<?php
  echo '<div class="col-md-11 border border-secondary rounded bg-light" id="laboratory_res">';
  examin($link, $code, $date, $service); // php manage laboratory
  echo '</div>';
}

if (isset($_POST['type']) && $_POST['type'] == 'comment_result') {
  $code = $_POST['code'];
  $item = $_POST['item'];
  $date = $_POST['date'];
  $result = mysqli_query($link, "SELECT comment,pos_neg_result,exam_id FROM lab_results WHERE client_id='$code' AND date='$date' AND exam_id=$item");
  while ($rowres = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
    if ($rowres['pos_neg_result'] == 3 || $rowres['pos_neg_result'] == 1) {
      if ($rowres['pos_neg_result'] == 3)
        echo '<font size=+1 color=#006600>Negatif</font>';
      elseif ($rowres['pos_neg_result'] == 1)
        echo '<font size=+1 color=#FF0000>Positif</font>';
    } else {
      if ($rowres['exam_id'] == 14 || $rowres['exam_id'] == 241)
        echo '<font size=+1 color=#FF00FF>' . $rowres['comment'] . '</font>';
      elseif ($rowres['pos_neg_result'] == 4)
        echo '<font size=+1 color=#0033FF>Not Done</font>';
      else
        echo '<font size=+1 color=#0033FF>' . $rowres['comment'] . '</font>';
    }
  }
}

if (isset($_POST['type']) && $_POST['type'] == 'msg_result') {
  $code = $_POST['code'];
  $item = $_POST['item'];
  $date = $_POST['date'];
  echo '<form action="" method="post" class="d-flex">';
  discharge($link, $code, $date);
  sending_sms($link, $code, $date);
  echo '</form>';
}
