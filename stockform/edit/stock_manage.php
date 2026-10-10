<?php
  if (isset($_POST['sto'])) {
    $stock_id = $_POST['stock_id'];
    if($_POST['received'] == null)
    $received =0;
    else
    $received = $_POST['received'];
    $issued = $_POST['issued'];
    $balance = $_POST['balance'];
  
    echo $stock_id.'..'.$received;
  
    $sql = "UPDATE stock SET received=$received, issued='$issued', balance='$balance' WHERE stock_id=$stock_id";
    if ($link->query($sql) === TRUE) {
      echo "Record updated successfully";
    } else {
      echo "Error updating record: " . $link->error;
    }
  }

  function consum_info($prod_id)
  {
    global $link;
    ?>
    <table cellspacing="0" style="border-collapse:collapse; width:100%;" border="1" cellpadding="0">
      <tr>
        <?php
        $info = "SELECT * FROM infoconsum WHERE consum_id=$prod_id ";
        $retvalinfo = mysqli_query($link, $info);
        if (!$retvalinfo) {
          die('Could not get data: ' . mysqli_error($link));
        }
        if (mysqli_num_rows($retvalinfo) > 0) {
          while ($rowinfo = mysqli_fetch_array($retvalinfo, MYSQLI_ASSOC)) {
            $prod_code = $rowinfo['prod_code'];
            $max_stock = $rowinfo['max_stock'];
            $emop = $rowinfo['emop'];
            $unit_issue = $rowinfo['unit_issue'];
            $storage_cond = $rowinfo['storage_cond'];
          }
        } else {
          echo '<font color="red" size="2px">No Product info </font>';
        ?>
          <a style="background-color:#fff; font-size:12px;" href="fiche-stock-consum.php?product=<?php echo $prod_id ?>" onclick="return hs.htmlExpand(this, { objectType:'iframe', width:950, height:400} )"><span class="blink">Click Here To Enter Product Information<span></a>
        <?php } ?>
        <th style="width:8%;height:24px;">Maximum Stock</th>
        <th><?php echo $max_stock; ?></th>
      </tr>
      <tr>
        <th style="width:8%;height:24px;">Emergency Order Points</th>
        <th colspan="" style="width:8%"><?php echo $emop; ?></th>
      </tr>
    </table>
    <?php
  }

  function medecine_info($prod_id)
  {
    global $link;
    ?>
    <table cellspacing="0" style="border-collapse:collapse; width:100%;" border="1" cellpadding="0">
      <tr>
        <?php
          $info = "SELECT * FROM infomed WHERE prod_id=$prod_id ";
          $retvalinfo = mysqli_query($link,$info);
          if(! $retvalinfo )
          { die('Could not get data: ' . mysqli_error($link));  }     
          if(mysqli_num_rows($retvalinfo)>0)
          {
            while($rowinfo = mysqli_fetch_array($retvalinfo, MYSQLI_ASSOC))
            {
              $prod_code=$rowinfo['prod_code'];
              $max_stock=$rowinfo['max_stock'];
              $emop=$rowinfo['emop'];
              $unit_issue=$rowinfo['unit_issue'];
              $storage_cond=$rowinfo['storage_cond'];                              
            }
          }else {
            echo '<font color="red" size="2px">No Product info </font>';
            ?>
            <a style="background-color:#fff; font-size:12px;" href="fiche-stock-consum.php?product=<?php echo $prod_id ?>" onclick="return hs.htmlExpand(this, { objectType:'iframe', width:950, height:400} )"><span class="blink">Click Here To Enter Product Information<span></a>
            <?php 
          } 
        ?>
        <th style="width:8%;height:24px;">Maximum Stock</th>
        <th><?php echo $max_stock; ?></th>
      </tr>
      <tr>
        <th style="width:8%;height:24px;">Emergency Order Points</th>
        <th colspan="" style="width:8%"><?php echo $emop; ?></th>
      </tr>
    </table>
    <?php
  }

  function product_info($prod_code,$prod_id,$unit_issue,$storage_cond){
    global $link;
    ?>
    <table cellspacing="0" style="border-collapse:collapse; width:97%;" border="1" cellpadding="0">
      <tr>
        <th colspan="" style="height:24px;">Product code</th>
        <th><?php echo $prod_code.''.$prod_id; ?></th>
      </tr>
      <tr>
        <th colspan="" style="height:24px;">Product description (Name, Dosage Form)</th>
        <?php
        $qry = "SELECT * FROM consommables WHERE id=$prod_id";
        $qry_run = mysqli_query($link, $qry);
        if (!$qry_run) {
          die("Could not Select data: " . mysqli_error($link));
        }
        while ($row = mysqli_fetch_assoc($qry_run)) {
          echo '<th style="height:24px;">' . strtoupper($row['name_consommable']) . '</th>';
        }
        ?>
      </tr>
      <tr>
        <th colspan="" style="height:24px;">Unit of Issue </th>
        <th colspan="" style="width:8%"><?php echo $unit_issue; ?></th>
      </tr>
      <tr>
        <th colspan="" style="width:3%;height:24px;">Storage Condition </th>
        <th colspan=""><?php echo $storage_cond ?></th>
      </tr>
    </table>
    <?php
  }

  function product_info_med($prod_code,$prod_id,$unit_issue,$storage_cond){
    global $link;
    ?>
    <table cellspacing="0" style="border-collapse:collapse; width:97%;" border="1" cellpadding="0">
      <tr>
        <th colspan="" style="height:24px;">Product code</th>
        <th><?php echo $prod_code; ?></th>
      </tr>
      <tr>
        <th colspan="" style="height:24px;">Product description (Name, Dosage Form)</th>
        <?php 
        $qry="SELECT * FROM products WHERE prod_id=$prod_id";
        $qry_run=mysqli_query($link,$qry);
        if(!$qry_run){die("Could not Select data: ".mysqli_error($link));}
        while($row=mysqli_fetch_assoc($qry_run))
        {                       
          echo'<th style="height:24px;">'.strtoupper($row['description']).'</th>';
        }
        ?>
      </tr>
      
      <tr>
        <th colspan="" style="height:24px;">Unit of Issue </th>
        <th colspan="" style="width:8%"><?php echo $unit_issue; ?></th>
      </tr>
      <tr>
        <th colspan="" style="width:3%;height:24px;">Storage Condition </th>
        <th colspan=""><?php echo $storage_cond ?></th>
      </tr>
    </table>
    <?php
  }

  function titles(){
    ?>
    <tr>
      <th rowspan="2">Date</th>
      <th rowspan="2" style="width:16%">Receveived from/ Issued to</th>
      <th rowspan="2">Batch number </th>
      <th rowspan="2">Expiry date</th>
      <th colspan="3" style="text-align:center;">Quantity</th>
      <th rowspan="2" style="width:8%">Month of stock</th>
      <th rowspan="2">Signature</th>
      <th rowspan="2">Observation</th>
    </tr>
    <tr>
      <th>Received</th>
      <th>Issued</th>
      <th>Balance</th>
    </tr>
    <tr>
      <th style="width:8%;height:24px;"></th>
      <th>Balance carried forward</th>
      <th></th>
      <th></th>
      <th></th>
      <th></th>
      <th></th>
      <th></th>
      <th></th>
      <th></th>
    </tr>
    <?php
  }

  function data_stock($prod_id,$table,$id){
    global $link;

    $qry = "SELECT stock_id,date,from_to,batchno,expdate,received,issued,balance,observation 
    FROM $table WHERE $id=$prod_id";
    $qry_run = mysqli_query($link, $qry);
    if (!$qry_run) {
      die("Could not Select data: " . mysqli_error($link));
    }
    while ($row = mysqli_fetch_assoc($qry_run)) {
      if ($row['from_to'] == 'Distribution') {
        echo '<tr style="color:blue;">';
      } elseif ($row['from_to'] == 'Inventory') {
        echo '<tr style="color:red;">';
      } elseif ($row['from_to'] == 'Loss') {
        echo '<tr style="color:#4C0;">';
      } else {
        echo '<tr>';
      }
      $dat=$row['date'];
      echo '<th style="height:24px;">' . $row['date'] . '</th>
      <th>' . $row['from_to'] . '</th>
      <th>' . $row['batchno'] . '</th>
      <th>' . $row['expdate'] . '</th>
      <form method="post" action="">
      
      <th><input type="text" size="4" style="margin:1px;" name="received" value="' . $row['received'] . '"></th>
      <th><input type="text" size="4" style="margin:1px;" name="issued" value="' . $row['issued'] . '"></th>
      <th><input type="text" size="4" style="margin:1px;" name="balance" value="' . $row['balance'] . '"></th>'; 
      echo'<th>';
      echo"<input type='hidden' size='4' name='stock_id' value='" . $row["stock_id"] . "'>
      <button type='submit' name='sto'>Update</button>";
      echo'</th>
      </form>
      ';
      // echo'</th>';
      echo'<th></th>
      <th></th>
      <th>' . $row['observation'] . '</th>
      </tr>';
    }
  }

  function monthly_report($prod_id,$table,$id){
    global $link;
    $d1=7;
    $jul = '2023-'.$d1.'-01';
    $jul2 = '2023-07-31';
    ?>
    <tr >
      <th colspan="10">
        <br>
        <table cellspacing="0" style="border-collapse:collapse; width:100%;" border="1" cellpadding="0">
          <tr>
            <th rowspan="2"><br>&nbsp; MONTHLY <br>&nbsp; CONSUMPTION <br>&nbsp;</th>
            <th>&nbsp; January   : <?php month($prod_id,'2023-01-01','2023-01-31',$table,$id)?></th>
            <th>&nbsp; February  : <?php month($prod_id,'2023-02-01','2023-02-28',$table,$id)?></th>
            <th>&nbsp; March  : <?php month($prod_id,'2023-03-01','2023-03-31',$table,$id)?></th>
            <th>&nbsp; April  : <?php month($prod_id,'2023-04-01','2023-04-30',$table,$id)?></th>
            <th>&nbsp; May  : <?php month($prod_id,'2023-05-01','2023-05-31',$table,$id)?></th>
            <th>&nbsp; June  : <?php month($prod_id,'2023-06-01','2023-06-30',$table,$id)?></th>
          </tr>
          <tr>
            <th>&nbsp; July  : <?php month($prod_id,$jul,'2023-07-31',$table,$id)?></th>
            <th>&nbsp; August  : <?php month($prod_id,'2023-08-01','2023-08-31',$table,$id)?></th>
            <th>&nbsp; September  : <?php month($prod_id,'2023-09-01','2023-09-30',$table,$id)?></th>
            <th>&nbsp; October  : <?php month($prod_id,'2023-10-01','2023-10-31',$table,$id)?></th>
            <th>&nbsp; November  : <?php month($prod_id,'2023-11-01','2023-11-30',$table,$id)?></th>
            <th>&nbsp; December  : <?php month($prod_id,'2023-12-01','2023-12-31',$table,$id)?></th>
          </tr>
        </table>
        <br>
      </th>
    </tr>
    <?php
  }

  function month($prod_id,$d1,$d30,$table,$id){
    global $link;
    $issued=0;
    $qry = "SELECT * FROM $table WHERE $id=$prod_id AND date BETWEEN '$d1' AND '$d30'";
    $qry_run = mysqli_query($link, $qry);
    if (!$qry_run) {
      die("Could not Select data: " . mysqli_error($link));
    }
    while ($rowmonth = mysqli_fetch_assoc($qry_run)) {
      $issued +=$rowmonth['issued'];
    }
    echo $issued;
  }

?>