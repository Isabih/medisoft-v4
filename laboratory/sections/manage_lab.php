<?php
if (isset($_POST['sms'])) {
  $code = $_POST['clid'];
  $defper = "SELECT * FROM patients where patient_id = '$code'";
  $retvalper = mysqli_query($link, $defper);
  if (!$retvalper) {
    die('Could not get data: ' . mysqli_error($link));
  }
  $data = mysqli_fetch_array($retvalper, MYSQLI_ASSOC);
  $phone = "+25" . $data['tel'];
  $sender = "MM CLINIC";
  $name = $data['beneficiary'];
  $message = "Hello " . $name . " Your results are available....."; //ASCII UTF-8              
  include("../include/sms.php");
  $defper = "INSERT INTO sms (client_id,phone) VALUES ($code,$phone)";
  $retvalper = mysqli_query($link, $defper);
  if (!$retvalper) {
    die('Could not get data:6 ' . mysqli_error($link));
  }
}


if (isset($_POST['laboratory_id'])) {
  $labo_name = $_POST['act_name'];
  $labo_id = $_POST['laboratory_id'];
  $code = $_POST['code'];
  $date = $_POST['date'];
  if ($labo_id != 234) {
    mysqli_query($link, "DELETE FROM `lab_results` WHERE `act`='$labo_name' AND client_id=$code AND date='$date'");
    mysqli_query($link, "DELETE FROM `sms` WHERE `phone` LIKE '%$phone%' AND client_id=$code AND `date` LIKE '%$date%'");
  } else {
    mysqli_query($link, "DELETE FROM `lab_results` WHERE `act` IN ('234',269,270,271,273,274,276,277,278,282,283,284,285,286,287,288,289,290,291,318,691) AND client_id=$code AND date='$date'");
    mysqli_query($link, "DELETE FROM `sms` WHERE `phone` LIKE '%$phone%' AND client_id=$code AND `date` LIKE '%$date%'");
  }
}
?>
<script>
  function getlabo(int, typ) {
    if (window.XMLHttpRequest) {
      // code for IE7+, Firefox, Chrome, Opera, Safari
      xmlhttp = new XMLHttpRequest();
    } else {
      // code for IE6, IE5
      xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }
    xmlhttp.onreadystatechange = function() {
      if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
        document.getElementById("suggesstion-box-" + typ).innerHTML = xmlhttp.responseText;
        // console.log('xmlhttp.responseText');
        // document.getElementById("suggesstion-box").innerText=xmlhttp.responseText;
        // document.getElementById("suggesstion-box").innerHTML=xmlhttp.responseText;
      }
    }
    xmlhttp.open("GET", "../search-co/labsearch.php?keyword=" + int, true);
    xmlhttp.send();
  }

  function selectCountrylab(data) {
    // alert(data);
    document.getElementById("search-box-labo").value = data;
    document.getElementById("suggesstion-box-labo").style.display = 'none';
  }
</script>
<?php
function identification($code, $date)
{
  global $link;
?>
  <div class="card-header">
    <div class="row">
      <div class="col-md-8 col-lg-9 d-flex flex-row bd-highlight mb-3 border border-danger rounded bg-name">
        <?php
        client_identity($code, $date);
        ?>
      </div>
      <div class="col-md-1 col-lg-1">
        <a href="../examin/lab_result.php?date=<?= $date ?>&cid=<?= $code ?>" class="btn btn-outline-dark float-right" role="button" onclick="openModal()" target="_blank">Print</a>
      </div>
      <div class="col-md-1 col-lg-1">

      </div>
    </div>

  </div>
<?php
}

function text_input($col, $placeholder, $label, $flex, $footer, $type, $insu, $code, $date)
{
?>
  <div class="col-md-<?= $col; ?> mt-2" style="display: <?= $flex; ?>;">
    <input type="text" class="form-control border border-success" id="search-box-<?= $type; ?>" oninput="get<?= $type; ?>(this.value,'<?= $type; ?>')" name="<?= $type; ?>" placeholder="<?= $placeholder; ?>" />
    &nbsp;<label for="name" class="mt-2"><?= $label; ?></label>
    <input type="hidden" value="<?php echo $code; ?>" name="code" />
    <input type="hidden" value="<?php echo $insu; ?>" name="insu" />
    <input type="hidden" value="<?php echo $date; ?>" name="date" />
  </div>
  <?php if ($footer == "footer") { ?>
    <div class="col-md-1 mt-2">
      <button type="submit" class="btn btn-primary">OK</button>
    </div>
  <?php } ?>
  &nbsp;<div id="suggesstion-box-<?= $type; ?>"></div>
<?php
}

function nfs_details($i, $code, $date)
{
  global $link;

  $retvalpricex = mysqli_query($link, "SELECT * FROM acts WHERE act_id IN (269,270,271,273,274,276,277,278,282,283,284,285,286,287,288,289,290,291,318,691)");
  if (!$retvalpricex) {
    die('Could not get data: ' . mysqli_error($link));
  }
  while ($rowpx = mysqli_fetch_array($retvalpricex, MYSQLI_ASSOC)) {
    $act = $rowpx['act'];
    $com = "SELECT * FROM lab_results WHERE lab_results.client_id='$code' AND lab_results.date='$date' AND act='$act'";
    $com_run = mysqli_query($link, $com);
    if (!$com_run) {
      die('Could not get data:' . mysqli_error($link));
    }
    if (mysqli_num_rows($com_run) > 0) {
      while ($rws = mysqli_fetch_array($com_run, MYSQLI_ASSOC)) {
        $result = $rws['result'];
        $lab_id = $rws['result_id'];
        $lb = ($rws['unit_label'] == '0.0-0.0 unit') ? '' : $rws['unit_label'];
        $lu = ($rws['less_unit'] == 0) ? '' : $rws['less_unit'];
        $lg = ($rws['great_unit'] == 0) ? '' : $rws['great_unit'];
        if ($rowpx['act_id'] == '234') {
          echo "<div class=\"col-md-3 rounded bg-light m-1 p-2\" style='text-align: left'>";
          echo $rowpx['act'];
          echo "</div>";
        } else {
          echo "<div class=\"col-md-3 rounded bg-light m-1 p-2\" style='text-align: left;display:flex;'>";
          echo '-' . $rowpx['act'] . '(<font color="#0033FF">' . $result . '</font>) ' . $lb;
          // . $lu . ' - ' . $lg . ' ' 
          echo '<form action="" method="post">
          <input type="hidden" value="' . $code . '" name="code" />
          <input type="hidden" value="' . date('Y-m-d') . '" name="date" />
          ';
          echo '<input type="hidden" name="sympto_id" value="' . $lab_id . '">';
          echo '<input class="m-2" type="image" src="../img/del.png" style=" border:0px solid #FFF;">';
          echo '</form>';
          echo "</div>";
        }
      }
    } else {
      if ($rowpx['act_id'] == '234') {
        echo "<div class=\"col-md-3 rounded bg-light m-1 p-2\" style='text-align: left'>";
        echo $rowpx['act'];
        echo "</div>";
      } else {
        echo "<div class=\"col-md-3 rounded bg-light m-1 p-2\" style='text-align: left'>";
        echo '-' . $rowpx['act'];
        echo "</div>";
      }
      //   }
    }
  }
}

function card_output_labo($title, $code)
{
  global $link;
?>
  <div class="card-header">
    <div class="row">
      <?= $title ?>
    </div>
  </div>
  <div class="card-body">
    <div class="row">
      <?php
      $i = 0;
      $date = date('Y-m-d');
      $products = "SELECT act,unityp,act_id,item_id FROM acts, orders WHERE  acts.act_id=orders.item_id AND act_id NOT IN (269,270,271,273,274,276,277,278,282,283,284,285,286,287,288,289,290,291,318,691) AND type='LABORATOIRE' AND client_id=$code AND orders.date='$date' AND orders.active=1 ORDER BY time ASC ";
      $retval = mysqli_query($link, $products);

      if (!$retval) {
        die('Could not get data6: ' . mysqli_error($link));
      }
      while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        $ac = $row['act'];
        $actid = $row['act_id'];
        $result = $row['item_id'];
        
        if ($actid == 234) {
          nfs_details($i, $code, $date);
          echo "<div class=\"col-md-11 rounded bg-light m-1 p-2\" style='text-align: left;display:flex;'>";
          echo $ac . '';
          echo '<form action="" method="post">
          <input type="hidden" value="' . $code . '" name="code" />
          <input type="hidden" value="' . date('Y-m-d') . '" name="date" />
          ';
          echo '<input type="hidden" name="act_name" value="' . $ac . '">';
          echo '<input type="hidden" name="laboratory_id" value="' . $actid . '">';
          echo '<input class="m-2" type="image" src="../img/del.png" style=" border:0px solid #FFF;">';
          echo '</form>';
          echo "</div>";
        } else {
          echo "<div class=\"col-md-11 rounded bg-light m-1 p-2\" style='text-align: left;display:flex;'>";
          echo $ac . '';

          $query = mysqli_query($link, "SELECT act_id,lab_results.date,lab_results.act,result_id,result,less_unit,great_unit,unit_label FROM lab_results,acts WHERE lab_results.client_id=$code AND lab_results.act='$ac' AND lab_results.date ='$date'");
          if (!$query) {
            die('Could not get data7: ' . mysqli_error($link));
          }
          while ($result = mysqli_fetch_array($query)) {
            $re = $result['result'];
            $acts = $result['act'];
            $act_ids = $result['act_id'];
            $date1 = $result['date'];
            $lab_id = $result['result_id'];
            $lb = ($result['unit_label'] == '0.0-0.0 unit') ? '' : $result['unit_label'];
            $lu = ($result['less_unit'] == 0) ? '' : $result['less_unit'];
            $lg = ($result['great_unit'] == 0) ? '' : $result['great_unit'];
          }
          echo '(';
          if ($row['act_id'] == 36)
            result_blood_group($re);
          else {
            echo '<font color="#0033FF">';
            $res_query = mysqli_query($link, "SELECT result FROM lab_results WHERE act='$ac' AND client_id=$code AND date ='$date'");
            while ($result_q = mysqli_fetch_array($res_query)) {
              $encoded_string = str_replace("+", "%20", $re);
              $decoded_string = urldecode($encoded_string);
              $act = str_replace("%20", " ", $decoded_string);
              echo $act;
            }
          }
          echo '</font>) ' . $lb;
          // . $lu . ' - ' . $lg . ' ' 
          echo '<form action="" method="post">
            <input type="hidden" value="' . $code . '" name="code" />
            <input type="hidden" value="' . date('Y-m-d') . '" name="date" />
            ';
          echo '<input type="hidden" name="act_name" value="' . $ac . '">';
          echo '<input type="hidden" name="laboratory_id" value="' . $actid . '">';
          echo '<input class="m-2" type="image" src="../img/del.png" style=" border:0px solid #FFF;">';
          echo '</form>';
          echo "</div>";
        }
      }

      ?>
    </div>
  </div>
<?php
}

function card_laboratory($link, $insu, $code, $date)
{
?>
  <div class="card-body">
    <div class="row">
      <form method="post" action="">
        <div class="row">
          <?php
          text_input(10, 'Examens de Labo', '', 'flex', 'footer', 'labo', $insu, $code, $date);
          ?>
          <div class="col-md-12 mb-4">
            <form action="" method="POST">
              <br>
              <?php
              if (!empty($code)) {

                // $defper = "SELECT * FROM sms WHERE client_id=$code";
                // $retvalper = mysqli_query($link, $defper);
                // if (!$retvalper) {
                //   die('Could not get data:6 ' . mysqli_error($link));
                // }
                // if (mysqli_num_rows($retvalper) > 0) {
                // } else {
                  // while($t=mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
                  // $dat=$t['date'];
                  // $cid=$t['client_id'];
                  // $da=date('Y-m-d', strtotime($dat));
                  // if($cid==$id && $da==$date){

                  // if (!$sock = @fsockopen('www.google.com', 80)) {
                  //   echo '<font color="red"><b>No internet connection! Check your connection and try again.</b></font>';
                  // } else {
                    ?>
                    <input type="hidden" name="sms">
                    <?php
                    // $defpera = "SELECT * FROM lab_results,clients where lab_results.client_id=clients.client_id AND lab_results.client_id = '$code' AND lab_results.date='$date'";
                    // $retvalpera = mysqli_query($link,$defpera);
                    // if(! $retvalpera ){ die('Could not get data: ' . mysqli_error($link)); }  
                    // $dat = mysqli_fetch_array($retvalpera, MYSQLI_ASSOC);
                    // $pho=$dat['tel'];
                    // if(mysqli_num_rows($retvalpera)>0){
                    // 	if(!$sock=@fsockopen('www.google.com',80)){
                    // 		echo '<font color="red"><b>No internet connection! Check your connection and try again.</b></font>';
                    // 	}else{
                    // if(strlen($pho)==10){
                    // 	$defp = "SELECT * FROM sms where client_id = '$code' AND date='$date'";
                    // 	$retvalp = mysqli_query($link,$defp);
                    // 	if(! $retvalp ){ die('Could not get data: ' . mysqli_error($link)); }  
                    // 	if(mysqli_num_rows($retvalp)>0){
                    // 		echo '<font color="Blue"><b>Message sent Successfully!</b></font>';
                    // 	}else{
                    ?>
                    <!-- <button type="submit" class="btn btn-success">SEND SMS</button> -->
                    <?php //}}else{
                    // echo '<font color="red"><b><u>'.$pho.'</u> Client\'s Phone number incorrect.</b></font>';
                    // }}} 
                    ?>
                    <input type="hidden" name="clid" value="<?= $code ?>">
                    <!-- <button type="submit" class="btn btn-success">SEND SMSes</button> -->
                    <!-- <input type="submit" value="SMS" class="button2"> -->
                    <?php
                  // }
                // }
              }
              ?>

            </form>
          </div>
          <?php
          echo '<div class="border border-secondary mt-4 rounded">';
          examin($link, $code, $date);
          echo '<div>';

          ?>
        </div>
      </form>
    </div>
  </div>
<?php
}

function pos_neg($i)
{
?>
  <select class="form-control is-valid rounded" id="dataResult<?= $i; ?>" name="dataResult" oninput="insertDataSelect(<?= $i; ?>)" name="result" required>
    <option value=""></option>
    <option value="Positif">Positif</option>
    <option value="Negatif">Negatif</option>
    <option value="999">Others</option>
  </select>
<?php
}

function groupe($i)
{
?>
  <select class="form-control rounded border border-primary" id="dataResult<?= $i; ?>" name="dataResult" oninput="insertData(<?= $i; ?>)" onblur="refresh()" required>
    <option value=""></option>
    <option value="1"> A-&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</option>
    <option value="2"> A+</option>
    <option value="3"> B-</option>
    <option value="4"> B+</option>
    <option value="5"> AB-</option>
    <option value="6"> AB+</option>
    <option value="7"> O-</option>
    <option value="8"> O+</option>
  <?php
}

function result_blood_group($result)
{
  if ($result == 1) {
    echo '<font color="#0033FF">A-</font>)';
  }
  if ($result == 2) {
    echo '<font color="#0033FF">A+</font>';
  }
  if ($result == 3) {
    echo '<font color="#0033FF">B-</font>';
  }
  if ($result == 4) {
    echo '<font color="#0033FF">B+</font>';
  }
  if ($result == 5) {
    echo '<font color="#0033FF">AB-</font>';
  }
  if ($result == 6) {
    echo '<font color="#0033FF">AB+</font>';
  }
  if ($result == 7) {
    echo '<font color="#0033FF">O-</font>';
  }
  if ($result == 8) {
    echo '<font color="#0033FF">0+</font>';
  }
}

function warning_input($row, $flex, $id, $date, $ac, $nurse, $i)
{
  // $num=1;
  ?>
    <div class="row">
      <div class="col m-3 d-inline-flex">
        <div class="col-md-2 pt-2">
          <label for="exampleInput" class="form-label" style="text-align:center;"><?= $row['act'] ?></label>
        </div>
        <div class="col-md-2">
          <input value="" type="text" class="form-control is-invalid rounded" id="dataResult<?= $i; ?>" name="dataResult" oninput="insertData(<?= $i; ?>)">
          <input type="hidden" id="dataId" name="dataId" value="<?= $id ?>" oninput="insertData()">
          <input type="hidden" id="dataDate" name="dataDate" value="<?= $date ?>" oninput="insertData()">
          <input type="hidden" id="dataAct<?= $i; ?>" name="dataAct" value="<?= $ac ?>" oninput="insertData()">
          <input type="hidden" id="dataUser" name="dataUser" value="<?= $nurse ?>" oninput="insertData()">
        </div>

        <div class="col-md-2 bg-black mr-3 pt-2">
          <?= $row['unit_label'] ?>
        </div>
        <div class="col-md-3 bg-black mr-3 pt-2">
          <?php //= $nurse 
          ?>
        </div>
        <!-- <div class="col-md-2">

            <button type="submit" class="btn btn-primary">Submit</button>
          </div> -->

      </div>
    </div>
  <?php
}

function normal_input($row, $bg, $id, $date, $ac, $nurse, $i, $item)
{
  $lb = ($row['unit_label'] == '0.0-0.0 unit') ? '' : $row['unit_label'];
  $lu = ($row['less_unit'] == 0) ? '' : $row['less_unit'];
  $lg = ($row['great_unit'] == 0) ? '' : $row['great_unit'];
  ?>
    <div class="row">
      <div class="col m-1 d-inline-flex" style="background-color: <?= $bg; ?>;">
        <div class="col-md-3 pt-2">
          <label for="exampleInput" class="form-label" style="text-align:center;"><?= $row['act'] ?></label>
        </div>
        <div class="col-md-3 m-1">
          <?php
          if ($item == '36') {
            groupe($i);
          } else {
          ?>
            <input value="" height="145" type="text" class="form-control rounded border border-primary" id="dataResult<?= $i; ?>" name="dataResult" oninput="insertData(<?= $i; ?>)">
          <?php } ?>
          <input type="hidden" id="dataId" name="dataId" value="<?= $id ?>" oninput="insertData()">
          <input type="hidden" id="dataDate" name="dataDate" value="<?= $date ?>" oninput="insertData()">
          <input type="hidden" id="dataAct<?= $i; ?>" name="dataAct" value="<?= $ac ?>" oninput="insertData()">
          <input type="hidden" id="dataUser" name="dataUser" value="<?= $nurse ?>" oninput="insertData()">
          <input type="hidden" id="dataComment" name="dataComment" value="none" oninput="insertData()">

        </div>
        <div class="col-md-2 bg-black mr-3 pt-2">
          <?= $lu . ' - ' . $lg . ' ' . $lb; ?>
        </div>
        <div class="col-md-3 bg-black mr-3 pt-2">
          <?php //= $nurse 
          ?>
        </div>
      </div>
    </div>
  <?php
}

function success_input($row, $bg, $id, $date, $ac, $nurse, $i)
{
  ?>
    <div class="row">
      <div class="col m-1 d-inline-flex " style="background-color: <?= $bg; ?>;">
        <div class="col-md-2 pt-2">
          <label for="exampleInput" class="form-label" style="text-align:center;"><?= $row['act'] ?></label>
        </div>
        <div class="col-md-2">
          <input value="" type="text" class="form-control is-valid rounded" id="dataResult<?= $i; ?>" name="dataResult" oninput="insertData(<?= $i; ?>)">
          <input type="hidden" id="dataId" name="dataId" value="<?= $id ?>" oninput="insertData()">
          <input type="hidden" id="dataDate" name="dataDate" value="<?= $date ?>" oninput="insertData()">
          <input type="hidden" id="dataAct<?= $i; ?>" name="dataAct" value="<?= $ac ?>" oninput="insertData()">
          <input type="hidden" id="dataUser" name="dataUser" value="<?= $nurse ?>" oninput="insertData()">
          <input type="hidden" id="dataComment" name="dataComment" value="none" oninput="insertData()">
        </div>
        <div class="col-md-2 bg-black mr-3 pt-2">
          <?= $row['unit_label'] ?>
        </div>
        <div class="col-md-3 bg-black mr-3 pt-2">
          <?php //= $nurse 
          ?>
        </div>

        <!-- <div class="col-md-2">

            <button type="submit" class="btn btn-primary">Submit</button>
          </div> -->

      </div>
    </div>
  <?php
}

function other_exams($row, $bg, $id, $date, $ac, $nurse, $i, $item)
{
  ?>
    <div class="row">
      <div class="col m-1 d-inline-flex " style="background-color: <?= $bg; ?>;">
        <div class="col-md-3 pt-2">
          <label for="exampleInput" class="form-label" style="text-align:left;"><?= $row['act'] ?></label>
        </div>
        <div class="col-md-3">
          <?php
          if ($item == '96') {
            groupe($i);
          } else {
            pos_neg($i);
          }
          ?>

          <input type="hidden" id="dataId" name="dataId" value="<?= $id ?>" oninput="insertDataSelect()">
          <input type="hidden" id="dataDate" name="dataDate" value="<?= $date ?>" oninput="insertDataSelect()">
          <input type="hidden" id="dataAct<?= $i; ?>" name="dataAct" value="<?= $ac ?>" oninput="insertDataSelect()">
          <input type="hidden" id="dataUser" name="dataUser" value="<?= $nurse ?>" oninput="insertDataSelect()">
        </div>
        <div class="col-md-3 bg-black mr-3 pt-1">
          <input value="" type="text" class="form-control is-valid rounded" id="dataComment<?= $i; ?>" name="dataComment" oninput="insertDataSelect(<?= $i; ?>)" placeholder="Comment">
        </div>
        <div class="col-md-3 bg-black mr-3 pt-2">
          <?php //= $nurse 
          ?>
        </div>

        <!-- <div class="col-md-2">

            <button type="submit" class="btn btn-primary">Submit</button>
          </div> -->

      </div>
    </div>
  <?php
}
  ?>