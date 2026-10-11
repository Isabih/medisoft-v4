
<?php

function examin($link, $code, $date, $service)
{
  //global $link, $code, $date;

  if (empty($date))
    $date = date("Y-m-d");
  $lab = 0;
  $lab_not = 0; //lab not covered by the insurance 
  $i = 0;
  $total = 0;

  // fetch status from settings that 

  $settings_stmt = mysqli_query($link, "SELECT status FROM settings WHERE service = 22");
  while ($setting_row = mysqli_fetch_array($settings_stmt, MYSQLI_ASSOC)) {
    $settings = $setting_row['status'];
  }

  $retval = mysqli_query($link, "SELECT acts.act,acts.rhic ,unityp,orders.user,act_id,item,unit_label,less_unit,great_unit,time,orders.insured 
  FROM acts, orders WHERE  acts.act_id=orders.item AND orders.client_id=$code AND orders.date='$date' AND orders.type='laboratoire' 
  AND item NOT IN (234) AND orders.deleted = 0 ORDER BY time ASC 
  ");

  if (!$retval) {
    die('Could not get data: 1' . mysqli_error($link));
  }

  while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
    if ($row['insured'] == '1')
      $lab += $row['unityp']; //calculation for insured services  
    else
      $lab_not += $row['unityp']; //calculation for not insured services 
    $type = 'laboratoire';
    $unitp = $row['unityp'];
    $items = $row['item'];
    $acts = $row['act_id'];
    $ac = $row['act'];
    $nu = $row['user'];
    $nur = mysqli_query($link, "SELECT * FROM users WHERE id=$nu");
    while ($rownu = mysqli_fetch_array($nur, MYSQLI_ASSOC)) {
      $nurse = $rownu['fullname'];
    }

    $query = mysqli_query($link, "SELECT * FROM lab_results WHERE client_id='$code' AND exam_id='$acts' AND date ='$date'");
    if (mysqli_num_rows($query) < 0) {
      while ($rowz = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $i++;
        if ($i % 2 == 0)
          normal_input($rowz, '#D9FFD9', $code, $date, $service, $nurse, $i, $items); // sections manage laboratory
        else
          normal_input($rowz, '#FFF', $code, $date, $service, $nurse, $i, $items); // sections manage laboratory

      }
    } else {
      if ($row['rhic'] == "RLTC-HEMA-095" AND $settings == 1) {
        $extraActs = [500,501,502,503,504,505,506,507,508,509,510,511,512,513,514,515,516,517,518,519,520,521,522,523,524];

        foreach ($extraActs as $act_id) {
          // fetch the act row
          $i++;
          $stmtAct = mysqli_query($link, "SELECT * FROM acts WHERE act_id = $act_id");
          while ($actRow = mysqli_fetch_array($stmtAct, MYSQLI_ASSOC)) {
            $nurse = ""; // No nurse for these extra acts
            // render UI for each exam
            if ($i % 2 == 0)
              normal_input($actRow, '#D9FFD9', $code, $date, $service, $nurse, $i, $act_id);
            else
              normal_input($actRow, '#FFF', $code, $date, $service, $nurse, $i, $act_id);
          }
        }
      } else {
        $i++;
        if ($i % 2 == 0)
          normal_input($row, '#D9FFD9', $code, $date, $service, $nurse, $i, $items); // sections manage laboratory
        else
          normal_input($row, '#FFF', $code, $date, $service, $nurse, $i, $items); // sections manage laboratory
      }
    }
  }
}
