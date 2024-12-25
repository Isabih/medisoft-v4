<!DOCTYPE html
  PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <link href="css.css" rel="stylesheet" type="text/css" media="screen" />
  <script type="text/javascript" src="highslide/highslide-with-html.js"></script>
  <link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
  <script type="text/javascript">
    hs.graphicsDir = 'highslide/graphics/';
    hs.outlineType = 'rounded-white';
    hs.wrapperClassName = 'draggable-header';
  </script>
  <title>.::CLIENTS</title>
  <style>
    .blink {
      animation: blinkingText 1.2s infinite;
    }

    @keyframes blinkingText {
      0% {
        background-color: #ff0;
      }

      49% {
        background-color: #ff0;
      }

      60% {
        background-color: transparent;
      }

      99% {
        background-color: transparent;
      }

      100% {
        background-color: #ff0;
      }
    }
  </style>

  <?php

  session_start();
  error_reporting(0);
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
  }

  ?>

  <?php
  include('link.php');
  //   session_start();
  if (!$_SESSION['name']) {
    header("Location: login.php");
    exit;
  }
  $name = $_SESSION['name'];
  $usr = $_SESSION['name'];
  $select_query = "SELECT * FROM users WHERE fullname='$usr'";
  $select_query_run = mysqli_query($link, $select_query);

  if ($select_query_run) {
    if (mysqli_num_rows($select_query_run) > 0) {
      $row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);

      $use_id = $row['id'];
      $fullname = $row['fullname'];
      $post = $row['post'];
      $username = $row['username'];
      $password = $row['password'];
      $levels = $row['levels'];
    } else {
      die('Error in the SELECT query' . mysqli_error($link));
    }
  }

  ?>
</head>

<body>
  <!--<div class="all_container">
<div class="show">
</div>
<div class="liguini">
<div class="img1">
</div>-->
  <div class="show">
    <div style="position:absolute;">
      <!--<div class="menu1"><a href="home.php"><img  style="position:absolute; left: 210px; top: -13px;" src="img/home.png"  alt="Saisie"  /></a></div>
<div class="menu1"><a href="applications.php"><img  style="position:absolute; left: 250px; top: -13px; " src="img/app.png"  /></a></div>
      <div class="menu1"><a href="logout.php"><img  style="position:absolute; left: 280px; top: -13px; " src="img/logout.png" /></a></div>
    <div class="menu1"><a href="inbox.php" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )"><img  style="position:absolute; left: -170px; top: -13px; " src="img/coment2.png" />
        <?php
        $products = "SELECT count(msg) AS msgs FROM messages,users WHERE users.id=messages.from_id AND messages.to_id = '$use_id' AND ifread=0 ORDER BY msg_date DESC  ";
        $retval = mysqli_query($link, $products);
        if (!$retval) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
          $msgs = $row['msgs'];
          if ($msgs > 0) {
            echo '<span class="blink" style="position:absolute; left: -150px; top: -22px; background-color:#FF0; border-radius:60%; ">';
            echo $msgs;
            echo '</span>';
          }
        }
        ?>
        </a>
      </div>-->
      <?php
      /*$noon=date('12:00:00');
$evening=date('17:30:00');
$now=date('H:i:s');
if($now>$noon && $now<$evening)
{
echo'<br>Bon Apres-midi <a style="color:white;" href="userprofile.php?user='.$_SESSION['name'].'">'.ucwords($_SESSION['name']).'</a> !'; 
}
elseif($now>$evening)
{
echo'<br>Bonsoir <a style="color:white;" href="userprofile.php?user='.$_SESSION['name'].'">'.ucwords($_SESSION['name']).'</a> !'; 
}
else
{
echo'<br>Bonjour <a style="color:white;" href="userprofile.php?user='.$_SESSION['name'].'">'.ucwords($_SESSION['name']).'</a> !'; 
 } 
*/
      ?>

    </div>
  </div>
  <!--</div>-->
  <!--<div class="content"><br /><br /><br />-->
  <h3></h3>
  <div
    style=" width:100%; overflow:auto; box-shadow: 0px 0px 0px 0px #000; border: 0px solid #09F; position:absolute; background-color:#FFF; left: 4px; top: 35px;">
    <div
      style="position:absolute; border-radius: 0px 200px 10px 10px;  width:250px; border: 1px solid #09F; height:25px; background-color:#BDF; left: 0px; top: -27px;">
      <b>HISTORIQUE DU CLIENT</b>
    </div>
    <table width="0" bgcolor="#CCCCCC" border="0" cellspacing="0" cellpadding="0">
      <!--<form action="histor.php" method="post">
  <tr>
    <td><strong>CODE DU CLIENT </strong></td>
    <td><input  type="text" style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="client" size="30" /></td>
    <td>
    </td>
    <td><button class="button" ><span>Ok </span></button></td>
  </tr>
 </form>-->
    </table>
    <hr />

    <?php
    /*if(isset($_GET['client']))
{*/
    //$code=60668;
    $code = $_GET['client'];
    $defper = "SELECT DISTINCT client_id, insurance, insurance_code, beneficiary FROM clients WHERE insurance_code='$code' OR client_id='$code' ";
    $retvalper = mysqli_query($link, $defper);
    if (!$retvalper) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
      $id = $defrowper['client_id'];
      echo '<b style="text-transform:uppercase;">' . $defrowper['beneficiary'] . '  -  ' . $defrowper['insurance_code'] . ' [' . $defrowper['insurance'] . '] -#' . $id
        . '</b>';
      echo '<hr>';
      echo '<table width="0"  border="1" cellspacing="0" cellpadding="0">
              <tr bgcolor="#CCCCCC" >
              <td><center>DATES&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</center></td>
						 <td><center>SIGNES VITEAUX&nbsp;&nbsp;</center></td>
						 <td><center>DOB&nbsp;&nbsp;</center></td>
						 <td><center>SEX&nbsp;&nbsp;</center></td>
						 <td><center>SERVICE&nbsp;&nbsp;</center></td>
						 <td><center>CONSULTATION</center></td>
						 <td><center>DIAGNOSIS</center></td>						
						 <td><center>SECOND DIAGNOSIS</center></td>						
						 <td><center>PLAINT</center></td>						
             <td><center>LAB-EXAMS & RESULTS</center></td>
             <td><center>MEDICINES</center></td>
						 <td><center>CONSUMMABLES</center></td>
						 <td><center>MEDICAL ACTS</center></td>
						 <td><center>MEDICAL HISTORY</center></td>
						 <td><center>USER</center></td>
						 <td><center>HOSPITALISATION</center></td>';

      $defper1 = "SELECT DISTINCT service, date FROM orders WHERE client_id=$id ORDER BY date DESC ";
      $retvalper1 = mysqli_query($link, $defper1);
      if (!$retvalper1) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($defrowper1 = mysqli_fetch_array($retvalper1, MYSQLI_ASSOC)) {
        $dat = $defrowper1['date'];
        $serv = $defrowper1['service'];
        switch ($serv) {
          case "1":
            $service1 = 'OPD ADULTS';
            break;
          case "2":
            $service1 = 'CPN';
            break;
          case "3":
            $service1 = 'IPD';
            break;
          case "4":
            $service1 = 'PF';
            break;
          case "5":
            $service1 = 'Maternity';
            break;
          case "6":
            $service1 = 'ARV';
            break;
          case "7":
            $service1 = 'OPD KIDS';
            break;
          case "8":
            $service1 = 'SURGERY';
            break;
          case "9":
            $service1 = 'DENTISTRY';
            break;
          case "10":
            $service1 = 'NCDs';
            break;
          case "11":
            $service1 = 'MENTAL HEALTH';
            break;
          case "12":
            $service1 = 'BABYL';
            break;
          case "13":
            $service1 = 'OPHTALMOLOGY';
            break;
          case "14":
            $service1 = 'ULTRA-SOUND';
            break;
          case "15":
            $service1 = 'PHYSIOTHERAPY';
            break;
          default:
        }
        echo '<tr>';
        echo '<td>' . $defrowper1['date'] . '</td>';
        // -------------------Beneficiary------------------
        // echo '<td>';
        $dob = "SELECT beneficiary,insurance,age, sex, famille FROM clients WHERE client_id=$id";
        $dobs = mysqli_query($link, $dob);

        if (!$dobs) {
          die('Could not get data: ' . mysqli_error($link));
        }

        while ($dobse = mysqli_fetch_array($dobs, MYSQLI_ASSOC)) {
          $ben = $dobse['beneficiary'];
          $sex = $dobse['sex'];
          $age = $dobse['age'];
          $famille = $dobse['sex'];
          $insu = $dobse['insurance'];

        }
        //  echo '<td>' .$ben. '</td>';
    
        //--------------------------------------------------------SIGNES VITEAUX---------------------------------------------------------------------//								   
        echo '<td>';
        $defper = "SELECT indicator_id, value, comment FROM evaluations_old WHERE indicator_id IN(37, 38, 8, 7, 45) AND date='$dat' AND client_id=$id";
        $retvalper = mysqli_query($link, $defper);

        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }

        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          if ($defrowper['indicator_id'] == 37) {
            echo 'Temperature: ' . htmlspecialchars($defrowper['value']) . '<br><hr>';
          } elseif ($defrowper['indicator_id'] == 38) {
            echo 'Oxygen: ' . htmlspecialchars($defrowper['value']) . '<br><hr>';
          } elseif ($defrowper['indicator_id'] == 7) {
            echo 'Poids: ' . htmlspecialchars($defrowper['value']) . '<br><hr>';
          } elseif ($defrowper['indicator_id'] == 8) {
            echo 'Taille: ' . htmlspecialchars($defrowper['value']) . '<br><hr>';
          } elseif ($defrowper['indicator_id'] == 45) {
            echo 'Tension: ' . htmlspecialchars($defrowper['comment']) . '<br><hr>';
          }
        }
        echo '</td>';

        //-------------------------------------- DOB AND SEX -------------------------
    

        echo '<td>' . $age . '</td>';
        echo '<td>' . $sex . '</td>';
        echo '<td>' . $service1 . '</td>';
        // echo '<td>'.$insu.'</td>';
    
        //--------------------------------------------------------CONSULTATION---------------------------------------------------------------------//								   
        echo '<td>';
        $defper = "SELECT * FROM orders,acts WHERE orders.date='$dat' AND orders.item=acts.act_id AND orders.client_id=$id AND orders.type='consultation' ORDER BY item ASC ";
        $retvalper = mysqli_query($link, $defper);
        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          echo ' - ' . $defrowper['act'] . '<br>';
        }
        echo '</td>';

        //--------------------------------------------------------DIAGNOSIS---------------------------------------------------------------------//								   
        echo '<td>';
        $defper = "SELECT DISTINCT english FROM orders,diag_client,diags WHERE diags.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date='$dat' AND orders.client_id=$id ORDER BY diags.english DESC ";
        $retvalper = mysqli_query($link, $defper);
        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          echo ' - ' . $defrowper['english'] . '<br>';
        }
        echo '</td>';
        // -----------------------------------------------SECOND DIAGNOSIS------------------------------------------------								   
        echo '<td>';
        $defper = "SELECT DISTINCT diagnostic FROM orders,diag_client_s,diagnostic WHERE diagnostic.id=diag_client_s.diag_id AND diag_client_s.client_id=orders.client_id AND diag_client_s.date='$dat' AND orders.client_id=$id ORDER BY diagnostic.diagnostic DESC ";
        $retvalper = mysqli_query($link, $defper);
        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          echo ' - ' . $defrowper['diagnostic'] . '<br>';
        }
        echo '</td>';

        //
    
        //--------------------------------------------------------PLAINT---------------------------------------------------------------------//								   
        echo '<td>';
        $defper = "SELECT DISTINCT comment FROM evaluations_old WHERE evaluations_old.indicator_id=9 AND evaluations_old.date='$dat' AND evaluations_old.client_id=$id ORDER BY evaluations_old.comment DESC ";
        $retvalper = mysqli_query($link, $defper);
        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          echo ' - ' . $defrowper['comment'] . '<br>';
        }
        echo '</td>';

        //--------------------------------------------------------LABORATOIRE---------------------------------------------------------------------//								   								   
        echo '<td>';
        $defper = "SELECT DISTINCT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.date='$dat' AND orders.type='laboratoire' ORDER BY orders.item ASC ";
        $retvalper = mysqli_query($link, $defper);
        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          $itm = $defrowper['act'];
          //////////////
          //if($defrowper12['exam_id']=='')
          $defperx = "SELECT DISTINCT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.date='$dat' AND orders.type='laboratoire' AND item NOT IN(SELECT act FROM lab_results,acts WHERE lab_results.exam_id=acts.act_id AND lab_results.date='$dat' AND lab_results.client_id=$id)";
          $retvalperx = mysqli_query($link, $defperx);
          if (!$retvalperx) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($defrowperx = mysqli_fetch_array($retvalperx, MYSQLI_ASSOC)) {
            //echo ')<br>';
            $itmx = $defrowperx['act'];
          }
          if ($itmx != $itm) {
            $ax = $itm;
            $rt = "SELECT act,pos_neg_result FROM lab_results,acts WHERE lab_results.exam_id=acts.act_id AND lab_results.date='$dat' AND lab_results.client_id=$id AND acts.act='$ax'";
            $rtz = mysqli_query($link, $rt);
            if (!$rtz) {
              die('Could not get data: ' . mysqli_error($link));
            }
            while ($dtz = mysqli_fetch_array($rtz, MYSQLI_ASSOC)) {
              $pos = $dtz['pos_neg_result'];
            }
            echo ' - ' . $defrowper['act'] . '  ---  Result ( <font color="#FF00FF">' . $pos . '</font>)<br> ';
          } else {
            ////////////*/													
            echo ' - ' . $defrowper['act'] . '  ---  Result (  ';

            $defper12 = "SELECT DISTINCT * FROM lab_results,acts WHERE lab_results.exam_id=acts.act_id AND lab_results.client_id=$id AND lab_results.date='$dat' AND acts.act='$itm'";
            $retvalper12 = mysqli_query($link, $defper12);
            if (!$retvalper12) {
              die('Could not get data: ' . mysqli_error($link));
            }
            while ($defrowper12 = mysqli_fetch_array($retvalper12, MYSQLI_ASSOC)) {
              //echo $defrowper12['exam_id'];
              if ($defrowper12['pos_neg_result'] == 0) {
                echo '<font color="#006600">Negatif</font>';
              } elseif ($defrowper12['pos_neg_result'] == 1) {
                echo '<font color="#FF0000">Positif</font>';
              } elseif ($defrowper12['pos_neg_result'] == 2) {
                echo '<font color="#0033FF">' . $defrowper12['comment'] . '</font>';
              }
            }
            echo ')<br>';
          }
        }
        echo '</td>';

        //--------------------------------------------------------MEDICINES---------------------------------------------------------------------//								   								   
        echo '<td>';
        $defper = "SELECT * FROM orders,products WHERE orders.date='$dat' AND orders.client_id=$id AND orders.item=products.prod_id AND orders.type='med' ORDER BY orders.item ASC ";
        $retvalper = mysqli_query($link, $defper);
        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          echo ' - ' . $defrowper['description'] . ' --- (Qtty =' . $defrowper['quantity'] . ')<br>';
        }
        echo '</td>';

        //--------------------------------------------------------CONSUMMABLES---------------------------------------------------------------------//										  
        echo '<td>';
        $defper = "SELECT * FROM orders,consommables WHERE orders.date='$dat' AND orders.client_id=$id AND orders.item=consommables.id AND orders.type='consommable' ORDER BY item ASC ";
        $retvalper = mysqli_query($link, $defper);
        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          echo ' - ' . $defrowper['name_consommable'] . ' --- (Qtty =' . $defrowper['quantity'] . ')<br>';
        }
        echo '</td>';

        //--------------------------------------------------------SOINS---------------------------------------------------------------------//										  
        echo '<td>';
        $defper = "SELECT * FROM orders,acts WHERE orders.date='$dat' AND orders.client_id=$id AND orders.item=acts.act_id AND orders.type='soins' ORDER BY item ASC";
        $retvalper = mysqli_query($link, $defper);
        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          echo ' - ' . $defrowper['act'] . ' --- (Qtty =' . $defrowper['quantity'] . ')<br>';
        }
        echo '</td>';
        //--------------------------------------------------------dr's not---------------------------------------------------------------------//										  
        echo '<td>';
        // $defper = "SELECT * FROM orders,doctors_notes WHERE orders.date='$dat' AND doctors_notes.client_id=$id ";
        // $retvalper = mysqli_query($link, $defper);
        // if (!$retvalper) {
        //   die('Could not get data: ' . mysqli_error($link));
        // }
        // while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
        //   echo ' - ' . $defrowper['note'] . ')<br>';
        // }
        $defper = "SELECT DISTINCT doctors_notes.client_id, doctors_notes.note FROM orders INNER JOIN doctors_notes ON orders.client_id = doctors_notes.client_id
           WHERE orders.date = ? AND doctors_notes.client_id = ?";

        $stmt = mysqli_prepare($link, $defper);

        mysqli_stmt_bind_param($stmt, "si", $dat, $id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        if (!$result) {
          die('Could not get data: ' . mysqli_error($link));
        }

        while ($defrowper = mysqli_fetch_assoc($result)) {
          echo ' - ' . htmlspecialchars($defrowper['note']) . ')<br>';
        }




        echo '</td>';
        //--------------------------------------------------------USER---------------------------------------------------------------------//										  
    
        echo '<td>';

        $defper = "SELECT DISTINCT diag_client.user,  diags.english FROM orders,diag_client,diags WHERE diags.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date  AND diag_client.date='$dat' AND orders.client_id=$id  ORDER BY diags.english DESC ";

        $retvalper = mysqli_query($link, $defper);
        if (!$retvalper) {
          die('Could not get data4: ' . mysqli_error($link));
        }
        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          echo ' - ' . $defrowper['user'] . '<br>';
        }
        echo '</td>';
        //--------------------------------------------------------HOSPITALISATION---------------------------------------------------------------------//										  
        echo '<td>';
        $defper = "SELECT * FROM orders,acts WHERE orders.date='$dat' AND orders.client_id=$id AND orders.item=acts.act_id AND orders.type='hospitalisation' ORDER BY item ASC";
        $retvalper = mysqli_query($link, $defper);
        if (!$retvalper) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
          echo ' - ' . $defrowper['act'] . ' --- (';
          if ($defrowper['quantity'] > 1) {
            echo $defrowper['quantity'] . ' days)<br>';
          } else {
            echo $defrowper['quantity'] . ' day)<br>';
          }
        }
        echo '</td>';
        echo '</tr>';
      }
      echo '</table>';
    }
    ?>
    <br />
  </div>
  </div>
</body>

</html>