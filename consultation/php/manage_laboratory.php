<script>
    function insertData(i) {
      var inputResult = document.getElementById("dataResult" + i).value;
      // var inputComment = document.getElementById("dataComment" + i).value;
      var inputComment = encodeURIComponent(document.getElementById("dataComment" + i).value);
      var inputId = document.getElementById("dataId").value;
      var inputDate = document.getElementById("dataDate").value;
      var inputAct = document.getElementById("dataAct" + i).value;
      var inputService = document.getElementById("dataService").value;
      var inputUser = document.getElementById("dataUser").value;
    //   alert(i + '--' + inputResult + '--' + inputComment + '--' + inputId + '--' + inputDate + '--' + inputAct + '--' + inputUser);
      var xhr = new XMLHttpRequest();
      xhr.open("POST", "./php/process.php", true);
      xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");

      xhr.onreadystatechange = function() {
        if (xhr.readyState == 4 && xhr.status == 200) {
          // Display the response from the server
          // document.getElementById("status").innerHTML = xhr.responseText; 
        //   alert(xhr.responseText);
          refreshInputData(inputId, inputDate, inputAct, i, 'comment_result');
          refreshSmsresult(inputId, inputDate, inputAct, i, 'msg_result');
        }
      };
      var requestData = "dataResult=" + inputResult + "&dataComment=" + inputComment + "&dataId=" + inputId + "&dataDate=" + inputDate + "&dataAct=" + inputAct + "&dataUser=" + inputUser + "&dataService=" + inputService;

      // Send data to the server
      xhr.send(requestData);
    }

    function refreshInputData(id, date, item, i, type) {

      var xhr = new XMLHttpRequest();
      xhr.open("POST", "php/manage_card_refresh.php", true);
      xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
      // alert(id + '~~' +  date + '~~' + item + '~~' + type + '~~' + type);

      xhr.onreadystatechange = function() {
        if (xhr.readyState == 4 && xhr.status == 200) {
          document.getElementById("cmt_result" + i).innerHTML = xhr.responseText; // Display the response from the server
          // console.log(xhr.responseText);
        }
      };
      var requestData = "type=" + type + "&code=" + id + "&date=" + date + "&item=" + item;
      // Send data to the server
      xhr.send(requestData);
    }

    function refreshSmsresult(id, date, item, i, type) {

      var xhr = new XMLHttpRequest();
      xhr.open("POST", "php/manage_card_refresh.php", true);
      xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
      // alert(id + '~~' +  date + '~~' + item + '~~' + type + '~~' + type);

      xhr.onreadystatechange = function() {
        if (xhr.readyState == 4 && xhr.status == 200) {
          document.getElementById("sms_result").innerHTML = xhr.responseText; // Display the response from the server
          // console.log(xhr.responseText);
        }
      };
      var requestData = "type=" + type + "&code=" + id + "&date=" + date + "&item=" + item;
      // Send data to the server
      xhr.send(requestData);
    }
</script>
<script type="text/javascript" src="../js/jquery.js"></script>
<script type="text/javascript" src="../bootstrap/js/bootstrap.js"></script>
<!-- <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css"> -->
<?php

function examin($link, $code, $date, $service)
{
  //global $link, $code, $date;
  if(empty($date))
  $date = date("Y-m-d");
  $lab = 0;
  $lab_not = 0; //lab not covered by the insurance 
  $i = 0;
  $total = 0; 

  $retval = mysqli_query($link, "SELECT acts.act,unityp,user,act_id,item,unit_label,less_unit,great_unit,time,orders.insured FROM acts, orders WHERE  acts.act_id=orders.item AND orders.client_id=$code AND orders.date='$date' AND orders.type='laboratoire' AND item ='8' ORDER BY time ASC ");
  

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
        // echo $i.'-';
        if ($i % 2 == 0)
          normal_input($rowz, '#D9FFD9', $code, $date, $service, $nurse, $i, $items); // sections manage laboratory
        else
          normal_input($rowz, '#FFF', $code, $date, $service, $nurse, $i, $items); // sections manage laboratory
  
      }

    } else {
      $i++;
    //   echo $i.'-';
      if ($i % 2 == 0)
        normal_input($row, '#D9FFD9', $code, $date, $service, $nurse, $i, $items); // sections manage laboratory
      else
        normal_input($row, '#FFF', $code, $date, $service, $nurse, $i, $items); // sections manage laboratory
    }
  }

}


function normal_input($row, $bg, $id, $date, $service, $nurse, $i, $item)
{
  $lb = ($row['unit_label'] == '0.0-0.0 unit') ? '' : $row['unit_label'];
  $lu = ($row['less_unit'] == 0) ? '' : $row['less_unit'];
  $lg = ($row['great_unit'] == 0) ? '' : $row['great_unit'];
  global $link;

  ?>
    <div class="row"  style="font-size:12px;">
      <div class="col m-1 d-inline-flex" style="background-color: <?= $bg; ?>;">
        <div class="col-md-2 m-1">
            <?php
              if ($item == '8') {
                echo $i.'-<label for="exampleInput" class="form-label" style="text-align:center;">'.$row['act'].'</label>';
                pos_neg($i);
            ?>           
            <input value="" height="145" type="hidden" class="form-control rounded border border-primary" id="dataComment<?= $i; ?>" name="dataComment" placeholder="Comment" oninput="insertData(<?= $i; ?>)">           
        </div>          
          <?php } ?>
          <input type="hidden" id="dataId" name="dataId" value="<?= $id ?>" oninput="insertData()">
          <input type="hidden" id="dataDate" name="dataDate" value="<?= $date ?>" oninput="insertData()">
          <input type="hidden" id="dataAct<?= $i; ?>" name="dataAct" value="<?= $item ?>" oninput="insertData()">
          <input type="hidden" id="dataService" name="dataService" value="<?= $service ?>" oninput="insertData()">
          <input type="hidden" id="dataUser" name="dataUser" value="<?= $nurse ?>" oninput="insertData()">

        <div class="col-md-2 bg-black mx-3 pt-2" id="cmt_result<?= $i; ?>">
          <?php 
        //   result($link,$id,$date,$item); 
        //   echo $lu . ' - ' . $lg ;?>
        <!-- </div> -->
        <!-- <div class="col-md-3 bg-black mr-3 pt-2"> -->
          <?//=  $item;//$lu . ' - ' . $lg . ' ' . ?>
        </div>
      </div>
    </div>
    <!-- <div class="col-md-3 m-2 d-flex" id="sms_result"> -->
        <?php  ?>
        <!-- <form action="?code=<?=$code?>&service=<?=$service?>&pending=<?=$pending?>&insu=<?=$insu?>" method="post" class="d-flex"> -->
            <?php
            // discharge($link, $code, $date);
            ?>
        <!-- </form>
        <form action="?code=<?=$code?>&service=<?=$service?>&pending=<?=$pending?>&insu=<?=$insu?>&date=<?=$date?>" method="post" class="d-flex"> -->
            <?php
            // sending_sms($link, $code, $date)
            ?>
        <!-- </form> -->

        <!-- </div> -->
  <?php
}

function discharge($link,$id, $date){
    if(isset($_POST['discharge'])){
      $code = $_POST['code'];
      $date = $_POST['date'];
      $sql="UPDATE orders SET discharge=2 where date='$date' and client_id=$code";
      if ($link->query($sql) === TRUE) {
        echo "";
      } else {
        echo "Error updating record: " . $link->error;
      }
    }
  ?>
    <input type="hidden" value="<?=$id?>" name="code">
    <input type="hidden" value="<?=$date?>" name="date">
    <button class="btn btn-warning m-1" name="discharge" type="submit">Complete</button>
  <?php
  }

  function sending_sms($link,$id, $date){
    if(isset($_POST['sms'])){
      $code = $_POST['code'];
      if(empty($date))
      $date = date("Y-m-d");
      $sql="UPDATE orders SET discharge=2 where date='$date' and client_id=$code";
      if ($link->query($sql) === TRUE) {
        echo "";
      } else {
        echo "Error updating record: " . $link->error;
      }
      $defper = "SELECT * FROM clients where client_id = '$code'";
      $retvalper = mysqli_query($link,$defper);
      if(! $retvalper ){ die('Could not get data: ' . mysqli_error($link)); }                     
      $data = mysqli_fetch_array($retvalper, MYSQLI_ASSOC);
       $phone = "+25".$data['tel']; 
      $sender = "Remera HC";
      $name= $data['beneficiary'];
      $message = $name.", Ibisubizo byawe byabonetse wabisanga kwa muganga wakwakiriye. Murakoze!....."; //ASCII UTF-8
      include("../include/sms.php"); 
      $defper = "INSERT INTO sms (client_id,phone,date) VALUES ($code,$phone,'$date')";
      $retvalper = mysqli_query($link,$defper);
      if( !$retvalper ){ die('Could not get data:6 ' . mysqli_error($link)); }  
    }
    echo'<input type="hidden" name="sms">';
    echo'<input type="hidden" value="'.$id.'" name="code">';
    $defpera = "SELECT * FROM lab_results,clients where lab_results.client_id=clients.client_id AND lab_results.client_id = '$id' AND lab_results.date='$date'";
    $retvalpera = mysqli_query($link,$defpera);
    if(! $retvalpera ){ die('Could not get data: ' . mysqli_error($link)); }  
    $dat = mysqli_fetch_array($retvalpera, MYSQLI_ASSOC);
    if(!empty($dat['exam_id']))
    $pho=$dat['tel'];
    if(mysqli_num_rows($retvalpera)>0){
      if(!$sock=@fsockopen('www.google.com',80)){
        echo '<button class="btn btn-danger m-1" type="submit"><del>no internet</del></button>';
      }else{
        if(strlen($pho)==10){
          $defp = "SELECT * FROM sms where client_id = '$id' AND date='$date'";
          $retvalp = mysqli_query($link,$defp);
          if(! $retvalp ){ die('Could not get data: ' . mysqli_error($link)); }  
          if(mysqli_num_rows($retvalp)>0){
            echo '<span class="btn btn-light text-info"><b>Message sent!</b></span>';
          }else{
            echo'<button class="btn btn-secondary m-1" name="submit" type="submit">SEND SMS</button>';
          }
        }else{
          echo '<span class="btn btn-light text-danger"><u>'.$pho.'</u> incorrect phone.</span>';
        }
      }
    } 
  }

function pos_neg($i)
{
?>
  <select class="form-control rounded border border-primary" id="dataResult<?= $i; ?>" name="dataResult" oninput="insertData(<?= $i; ?>)" required>
    <option value=""></option>
    <option value="1">Positif</option>
    <option value="3">Negatif</option>
    <option value="2">Others</option>
    <option value="4">Not Done</option>
  </select>
<?php
}

function result($link,$code,$date,$item)
{
  $result = mysqli_query($link, "SELECT comment,pos_neg_result,exam_id FROM lab_results WHERE client_id='$code' AND date='$date' AND exam_id=$item");
  while ($rowres = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
    // if($rowres['pos_neg_result']!=1 || $rowres['pos_neg_result']!=3)
    if($rowres['pos_neg_result']==3 || $rowres['pos_neg_result']==1){
      if($rowres['pos_neg_result'] == 3)
      echo '<font size=+1 color=#006600>Negatif</font>';
      elseif($rowres['pos_neg_result'] == 1)
      echo '<font size=+1 color=#FF0000>Positif</font>';
    }else{
      if($rowres['exam_id'] == 14 || $rowres['exam_id'] == 241)
      echo '<font size=+1 color=#FF00FF>'.$rowres['comment'].'</font>';
      elseif($rowres['pos_neg_result'] == 4)
      echo '<font size=+1 color=#0033FF>Not Done</font>';
      else
      echo '<font size=+1 color=#0033FF>'.$rowres['comment'].'</font>';
    }
  }
}