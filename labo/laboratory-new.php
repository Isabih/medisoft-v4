<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta http-equiv="refresh" content="">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon"/>
    <link href="css.css" rel="stylesheet" type="text/css" media="screen" />
    
    <script type="text/javascript" src="highslide/highslide-with-html.js"></script>
    <link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
    <link rel="stylesheet" href="styles.css">
    <script src="http://code.jquery.com/jquery-latest.min.js" type="text/javascript"></script>
    <script src="../script.js"></script>
    <title> .::Laboratory::. </title>
    <style>
      .button {
        border:hidden;
        display: inline-block;
        border-radius: 4px;
        background-color:#069;
        color: #FFFFFF;
        text-align: center;
        font-size: 16px;
        padding: 7px;
        width: auto;
        transition: all 0.5s;
        cursor: pointer;
        margin: 2px;
      }
      .button span {
        cursor: pointer;
        display: inline-block;
        position: relative;
        transition: 0.5s;
      }
      .button span:after {
        content: '»';
        position: absolute;
        opacity: 0;
        top: 0;
        right: -20px;
        transition: 0.5s;
      }
      .button:hover span {
        padding-right: 25px;
      }
      .button:hover span:after {
        opacity: 1;
        right: 0;
      }
      input, select{border: 1px solid #069;  height:22px; padding-left:30px;  font-size:16px;}
      tr:hover{ border:5px solid #BDF;}
    </style>
  </head>
  <body>
    <?php 
      error_reporting(E_ERROR | E_PARSE);
      session_start();
      if(!$_SESSION['valid_user']){
        header("Location: ../login.php");
        exit;
      } 
      include('../link.php');
    ?>
    <div  style="width:519px;overflow:auto; height:712px; box-shadow: 0px 0px 5px 0px #000; border: 1px solid #09F; position:absolute; background-color:#EBEBEB; left: 20px; top: 50px;">
      <div  style=" width:100% overflow:auto; box-shadow: 0px 0px 0px 0px #000; border: 0px solid #09F; position:absolute; background-color:#FFF; left: 0px; top: 5px;">
        <form action="laboratory-new.php" method="post">
          <input  type="text" placeholder="Insurance code, name," style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" autocomplete="off" name="client" size="30" />
          <button class="button"  >Search</button>
        </form>
        <?php
          if(isset($_POST['client2']))
          {
            include('../find_musa_refresh_new.php');
          }
          if(isset($_POST['client']))
          {					   
            $code=$_POST['client'];
            $defper = "SELECT * FROM patients WHERE insurance_code='$code' OR patient_id='$code' OR beneficiary LIKE'%$code%'  LIMIT 1";
            $retvalper = mysqli_query($link,$defper);
            if(! $retvalper )
            {
              die('Could not get data: ' . mysqli_error($link));
            }    
            while($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
            {
              $id=$defrowper['client_id'];
            }
            if(!empty($id))
            include('../find_existing_new.php');	
            else
            include('../find_musa_new.php');
          }
        ?>
        <br />
      </div>
    </div>  
    <div style="background-color:#CAE4FF; border-radius: 10px 10px 10px 10px; border: 1px solid #F00; font-size:20px; width:580px; height:33px; position:absolute; left: 1000px; top: 10px;">
      <?php
        if(isset($_POST['code']))
        {
          $code=$_POST['code'];
          $date=$_POST['date'];
          $period=date("F-Y", strtotime($date));
          $_SESSION['period']=$period;
          $last = "SELECT DISTINCT *  FROM patients WHERE insurance_code='$code' OR patient_id='$code'";
          $retval_last = mysqli_query($link,$last);
          if(! $retval_last )
          {
            die('Could not get data: ' . mysqli_error($link));
          }    
          while($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC))
          {
            $id=$rowlast['client_id'];
            $categorie=$rowlast['categorie'];
            $insu=$rowlast['insurance'];
            $cname=$rowlast['beneficiary'];
            echo '<b>&nbsp;&nbsp;&nbsp;<font size="3">'.ucfirst($rowlast['beneficiary']).'</b>-';
            echo $rowlast['famille'];
            echo '('.$rowlast['insurance'].')--->'.$date.'---&nbsp;<b><i>CODE:</i><font color="#FF0000">'.$id.' </font>&nbsp;&nbsp;CAT:'.$categorie.'</font></b>';
            break;
          }
          if (empty($id))
					{
            header("Location: ../home.php");
            exit;
					}
        }
        else 
        {
          $last = "SELECT * FROM patients WHERE insurance_code='$insurance_code' AND user='$user' ORDER BY client_id DESC LIMIT 1 ";
          $retval_last = mysqli_query($link,$last);
          if(! $retval_last )
          {
            die('Could not get data: ' . mysqli_error($link));
          }    
          while($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC))
          {
            $id=$rowlast['client_id'];
            $categorie=$rowlast['categorie'];
            $insu=$rowlast['insurance'];
            $cname=$rowlast['beneficiary'];
            echo '<b><font size="3">'.ucfirst($rowlast['beneficiary']).'</b>-';
            echo $rowlast['famille'];
            echo '('.$rowlast['insurance'].')--->'.$date.'---&nbsp;<b><i>CODE:</i><font color="#FF0000">'.$id.'</font>&nbsp;&nbsp;&nbsp;&nbsp;CAT:'.$categorie.' </font></b>';
            break;
          }
        }
      ?> 
    </div>
    <br />
    <iframe style="position:absolute; overflow:hidden; background-color:#EBEBEB; left: 1000px; top: 50px; width: 578px; height: 712px;" src="tabs-new.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>"></iframe>
    <div class="menu1" style="position:absolute; left: 21px; top: 13px; background-color:#BDF; border-radius: 10px 10px 10px 10px; padding-bottom:6px; padding-top:2px;" ><a href="../logout.php"><img title="Logout" style="position:absolute; left: 133px; top: 2px; " src="../img/logout.png" /></a><?php   echo'&nbsp;Bonjour '.$_SESSION['name'].'!&nbsp;' ?></div>
    <iframe src="waiting-listx.php" style="width:419px;overflow:auto; height:712px; box-shadow: 0px 0px 5px 0px #000; border: 1px solid #09F; position:absolute; background-color:#EBEBEB; left: 560px; top: 50px;"></iframe>
  </body>
</html>