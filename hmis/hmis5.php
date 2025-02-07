<?php 
include('../link.php');
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon"/>
<link href="dist/css/style.min.css" rel="stylesheet">
<!--<link href="css.css" rel="stylesheet" type="text/css" media="screen" />-->
<title>.::HMIS::.</title>
<body>
  <br>
  <center>
    <table border="1">
      <tr style="background-color:#111;color:#ccc;text-align:center;">
        <th rowspan="3">No</th>
        <!-- <th rowspan="">DIAG ID</th> -->
        <th rowspan="3">DIAGNOSTICS</th>
        <th colspan="6">OPD</th>
      </tr>
      <tr style="background-color:#111;color:#ccc;text-align:center;">
        <!-- <th></th> -->
        <th colspan="3">Male</th>
        <th colspan="3">Female</th>
      </tr>
      <tr style="background-color:#111;color:#ccc;text-align:center;">
        <!-- <th></th> -->
        <th>5 - 19</th>
        <th>20 - 39</th>
        <th>40 +</th>
        <th>5 - 19</th>
        <th>20 - 39</th>
        <th>40 +</th>
      </tr>
      <?php
        // $i = 0;
        // $diag = mysqli_query($link,"SELECT french FROM `diags`");
        // if (!$diag) {
        //   die('Error ' . mysqli_error($link));
        // }
        // while ($row_diag = mysqli_fetch_array($diag, MYSQLI_ASSOC)) {
        //   echo $id = $row_diag['id'];
        //   $iddd = $row_diag['d'];
        //   // $dia_id = $row_diag['diagnostic'];
        //   $dia_id  ='Otitis externa, unspecified/ Otite externe, non specifiee';
        //   $r = "SELECT DISTINCT french,id,COUNT(DISTINCT id) AS d FROM `diags` WHERE `french` LIKE '$dia_id' ";
        //   $rt = mysqli_query($link, $r);
        //   if (!$rt) {
        //     die('Error ' . mysqli_error($link));
        //   }
        //   while ($row = mysqli_fetch_array($rt, MYSQLI_ASSOC)) {
        //     $i++;
        //     $idd = $row['d'];
        //     $d = $row['french'];
        //     // if($idd == $id){
        //       echo '<tr>';
        //       echo '<td>' . $i . '</td>';
        //       echo '<td>' . $idd . '</td>';
        //       echo '<td>' . $d . '</td>';
        //       echo '<td colspan="6"></td></tr>';
        //     // }
        //   }
        // }
      ?>
  </center>
</body>
<?php
$i=0;
$r="SELECT DISTINCT french,diags.id FROM diags,diag_client,clients WHERE clients.client_id=diag_client.client_id AND diags.id=diag_client.diag_id AND diags.french!='' AND (datediff(diag_client.date,age) >= 1770) AND diag_client.date BETWEEN '$d1' AND '$d2' ORDER BY french ";
$rt=mysqli_query($link,$r);
if(!$rt){die('Error '.mysqli_error($link));}
while($row = mysqli_fetch_array($rt, MYSQLI_ASSOC))
                 {	
                   $i++;
                   $id=$row['id'];                   
                   $d=$row['french'];
                 echo '<tr>';               
                 echo '<td>'.$i.'</td>';                   
                 echo '<td>'.$d.'</td>';  

                  $ra="SELECT count(diag_id) AS c FROM diags,diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.diag_id=diags.id AND diag_id=$id AND sex='M' AND datediff(diag_client.date,age) >= 1770 AND datediff(diag_client.date,age) <= 6939 AND diag_client.date BETWEEN '$d1' AND '$d2'";
                  $rta=mysqli_query($link,$ra);
                  if(!$rta){die('Error '.mysqli_error($link));}
                  while($rowa = mysqli_fetch_array($rta, MYSQLI_ASSOC))
                                  {	                                    
                                    $t=$rowa['c'];                                    
                                    echo '<td>'.$t.'</td>';
                                  }

                  $ra="SELECT count(diag_id) AS c FROM diags,diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.diag_id=diags.id AND diag_id=$id AND sex='M' AND datediff(diag_client.date,age) >= 7305 AND datediff(diag_client.date,age) <= 14244 AND diag_client.date BETWEEN '$d1' AND '$d2'";
                  $rta=mysqli_query($link,$ra);
                  if(!$rta){die('Error '.mysqli_error($link));}
                  while($rowa = mysqli_fetch_array($rta, MYSQLI_ASSOC))
                                  {	                                    
                                    $t=$rowa['c'];                                    
                                    echo '<td>'.$t.'</td>';
                                  }                          

                  $ra="SELECT count(diag_id) AS c FROM diags,diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.diag_id=diags.id AND diag_id=$id AND sex='M' AND datediff(diag_client.date,age) >= 14610 AND diag_client.date BETWEEN '$d1' AND '$d2'";
                  $rta=mysqli_query($link,$ra);
                  if(!$rta){die('Error '.mysqli_error($link));}
                  while($rowa = mysqli_fetch_array($rta, MYSQLI_ASSOC))
                                  {	                                    
                                    $t=$rowa['c'];                                    
                                    echo '<td>'.$t.'</td>';
                                  }         
                                  
                                  
                  $ra="SELECT count(diag_id) AS c FROM diags,diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.diag_id=diags.id AND diag_id=$id AND sex='F' AND datediff(diag_client.date,age) >= 1770 AND datediff(diag_client.date,age) <= 6939 AND diag_client.date BETWEEN '$d1' AND '$d2'";
                  $rta=mysqli_query($link,$ra);
                  if(!$rta){die('Error '.mysqli_error($link));}
                  while($rowa = mysqli_fetch_array($rta, MYSQLI_ASSOC))
                                  {	                                    
                                    $t=$rowa['c'];                                    
                                    echo '<td>'.$t.'</td>';
                                  }

                  $ra="SELECT count(diag_id) AS c FROM diags,diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.diag_id=diags.id AND diag_id=$id AND sex='F' AND datediff(diag_client.date,age) >= 7305 AND datediff(diag_client.date,age) <= 14244 AND diag_client.date BETWEEN '$d1' AND '$d2'";
                  $rta=mysqli_query($link,$ra);
                  if(!$rta){die('Error '.mysqli_error($link));}
                  while($rowa = mysqli_fetch_array($rta, MYSQLI_ASSOC))
                                  {	                                    
                                    $t=$rowa['c'];                                    
                                    echo '<td>'.$t.'</td>';
                                  }                          

                  $ra="SELECT count(diag_id) AS c FROM diags,diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.diag_id=diags.id AND diag_id=$id AND sex='F' AND datediff(diag_client.date,age) >= 14610 AND diag_client.date BETWEEN '$d1' AND '$d2'";
                  $rta=mysqli_query($link,$ra);
                  if(!$rta){die('Error '.mysqli_error($link));}
                  while($rowa = mysqli_fetch_array($rta, MYSQLI_ASSOC))
                                  {	                                    
                                    $t=$rowa['c'];                                    
                                    echo '<td>'.$t.'</td>';
                                  }                                  
                 
                echo '</tr>';
                }
?>
</center>
</body>
</html>