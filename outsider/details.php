<?php
   error_reporting(1|0);
   session_start();
   if(!$_SESSION['valid_user']){
      header("Location: login.php");
      exit;
   } 
?>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
   <meta http-equiv="refresh" content="">
   <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
   <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
   <link href="css.css" rel="stylesheet" type="text/css" media="screen" />
   <!--popup iframe settings -->
   <script type="text/javascript" src="highslide/highslide-with-html.js"></script>
   <link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
   <link rel="stylesheet" href="styles.css">
   <script src="http://code.jquery.com/jquery-latest.min.js" type="text/javascript"></script>
   <script src="script.js"></script>
   <script>
      function getVote(int, id, date) {
         if (window.XMLHttpRequest) {
            // code for IE7+, Firefox, Chrome, Opera, Safari
            xmlhttp = new XMLHttpRequest();
         } else { // code for IE6, IE5
            xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
         }
         xmlhttp.onreadystatechange = function() {
            if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
               document.getElementById("poll").innerHTML = xmlhttp.responseText;
            }
         }
         console.log('hello');
         xmlhttp.open("GET", "details/orderdelete.php?product=" + int + "&id=" + id + "&date=" + date, true);
         xmlhttp.send();
      }
   </script>
   <title>.::DETAILS::.</title>
   <style>
      .blink {
         animation: blinkingText 1.2s infinite;
      }

      @keyframes blinkingText {
         0% {
            background-color: #f00;
         }

         49% {
            background-color: #f00;
         }

         60% {
            background-color: transparent;
         }

         99% {
            background-color: transparent;
         }

         100% {
            background-color: #f00;
         }
      }

      /* ///////////////////////////POP UP/////////////////////////////////////////////////////// */
      /* Button used to open the contact form - fixed at the bottom of the page */
      .open-button {
         background-color: #555;
         color: white;
         padding: 16px 20px;
         border: none;
         cursor: pointer;
         opacity: 0.8;
         position: absolute;
         bottom: 23px;
         right: 28px;
         width: 280px;
      }

      /* The popup form - hidden by default */
      .form-popup {
         display: none;
         position: absolute;
         bottom: 0;
         right: 15px;
         border: 3px solid #f1f1f1;
         z-index: 9;
      }

      /* Add styles to the form container */
      .form-container {
         max-width: 300px;
         padding: 10px;
         background-color: white;
         /* background-color:#C2E7FC; */
      }

      /* Full-width input fields */
      .form-container input[type=text],
      .form-container input[type=password] {
         width: 70%;
         padding: 5px;
         margin: 5px 0 12px 0;
         border: none;
         background: #f1f1f1;
      }

      /* When the inputs get focus, do something */
      .form-container input[type=text]:focus,
      .form-container input[type=password]:focus {
         background-color: #ddd;
         outline: none;
      }

      /* Set a style for the submit/login button */
      .form-container .btn {
         background-color: #069;
         color: white;
         padding: 16px 20px;
         border: none;
         cursor: pointer;
         width: 40%;
         margin-bottom: 10px;
         opacity: 0.8;
      }

      .btn1 {
         background-color: #069;
         color: white;
         display: none;
         /* padding: 16px 20px; */
         border: none;
         cursor: pointer;
         /* width: 40%; */
         margin-bottom: 10px;
         /* opacity: 0.8; */
      }

      /* Add a red background color to the cancel button */
      .form-container .cancel {
         background-color: red;
      }

      .cancel1 {
         background-color: red;
      }

      /* Add some hover effects to buttons */
      .form-container .btn:hover,
      .open-button:hover {
         opacity: 1;
      }

      /* //////////////////////////////////////////////////////////////////////////////////////////// */
   </style>
   <?php

      $idletime = 900;
      if (isset($_SESSION['timeout'])) {
         $session_life = time() - $_SESSION['timeout'];
         if ($session_life > $idletime) {
            header("Location: logout.php");
         }
      }
      $_SESSION['timeout'] = time();
      /////////////////////
      include('link.php');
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
   <?php
      error_reporting(E_ERROR | E_PARSE);
      $loss = 0;
      if (isset($_POST['loss'])) {
         $loss = $_POST['loss'];
      }
      $status = "SELECT COUNT(total) AS bkp  FROM orders WHERE total=0 ";
      $retval_status = mysqli_query($link, $status);
      if (!$retval_status) {
         die('Could not get data: 1' . mysqli_error($link));
      }
      while ($rowstatus = mysqli_fetch_array($retval_status, MYSQLI_ASSOC)) {
         $bkp = $rowstatus['bkp'];
      }
      // if ($bkp >= 30) {
      //    include('bkp.php');
      // }

      $user = $_SESSION['user'];
      if (isset($_POST['insurance_code']) && ($_POST['beneficiary'])) {
         $insurance = $_POST['insurance'];
         $date = $_POST['date'];
         $district = $_POST['district'];
         $section = $_POST['section'];
         if (empty($_POST['section'])) {
            $section = $_POST['section2'];
         }
         $sector = $_POST['sector'];
         $cell = $_POST['cell'];
         $village = $_POST['village'];
         $insurance_code = $_POST['insurance_code'];
         $categorie = $_POST['categorie']; //new 
         $famille = $_POST['famille']; //new       
         $beneficiary = $_POST['beneficiary'];
         $ageday = $_POST['d'];
         $agemonth = $_POST['m'];
         $ageyear = $_POST['age'];
         $age = $ageyear . '-' . $agemonth . '-' . $ageday;
         // $age=$ageyear;
         $sex = $_POST['sex'];
         $serie = $_POST['serie'];
         $adherent = $_POST['adherent'];
         $department_aff = $_POST['department_aff'];
         $police = $_POST['police'];
         $period = date("F-Y", strtotime($date));
         $user = $_SESSION['name'];
         $chef = $_POST['chef']; //new

         if ($insurance == 'MUSA') {
            $last = "SELECT * FROM clients WHERE beneficiary='$beneficiary' AND age='$age' AND insurance='$insurance' AND insurance_code='$insurance_code' AND sex='$sex'";
            $retval_last = mysqli_query($link, $last);
            if (!$retval_last) {
               die('Could not get data: 2' . mysqli_error($link));
            }
            if ($rowlast = mysqli_num_rows($retval_last) > 0) {
               $res = mysqli_fetch_assoc($retval_last);
               $idc = $res['client_id'];
               $sexx = $res['sex'];
               if ($sexx == 'M') {
                  $msg = 'Client already exist! His id is: ' . $idc;
               } else {
                  $msg = 'Client already exist! Her id is: ' . $idc;
               }
               header('location:musa.php?msg=' . $msg);
            } else {
               mysqli_query($link, "INSERT INTO clients (district,section,sector,cellule,village, insurance, insurance_code, categorie, famille, chef, beneficiary, serie,adherent, department_aff, age, sex, police, date, mois,user) 
                                    VALUES ('$district','$section','$sector','$cell','$village','$insurance','$insurance_code', '$categorie', '$famille', '$chef', '$beneficiary','$serie', '$adherent', '$department_aff', '$age', '$sex','$police','$date','$period','$user')");
            }
         } else {
            $p = mysqli_query($link, "INSERT INTO clients (district,section,sector,cellule,village,insurance,insurance_code,categorie,famille,chef,beneficiary,serie,adherent, department_aff,age,sex,police,date,mois,user) VALUES ('$district','$section','$sector','$cell','$village','$insurance','$insurance_code','$categorie','$famille', '$chef', '$beneficiary','$serie', '$adherent', '$department_aff', '$age', '$sex','$police','$date','$period','$user')");
            if (!$p) {
               die('Could not insert data: 3' . mysqli_error($link));
            }
         }
      }
      $_SESSION['period'] = $period;
      $_SESSION['date'] = $date;

   ?>
</head>

<body>
   <div class="all_container">
      <div class="show"> </div>
      <div class="liguini">
         <div class="img1"> </div>
         <div class="show">
            <div style="position:absolute;">
               <div style="position: absolute; width: 700px; border:0px; top:10px; height: 66px; left:0px;">
                  <?php
                  if (isset($_POST['code']) || ($_GET['code1'])) {
                     if (isset($_POST['code'])) {
                        $code = $_POST['code'];
                        $date = $_POST['date'];
                     } else {
                        $code = $_GET['code1'];
                        $date = $_GET['date'];
                     }
                  }
                  //3£££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££333

                  //3££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££££
                  if ($loss == 0) {
                     if (isset($_POST['code']) || ($_GET['code1'])) {
                        if (isset($_POST['code'])) {
                           $code = $_POST['code'];
                           $date = $_POST['date'];
                           $zid = "SELECT orders.checked FROM orders WHERE orders.client_id='$code' AND orders.date='$date' LIMIT 1";
                           $retvalid = mysqli_query($link, $zid);
                           if (!$retvalid) {
                              die('Error: ' . mysqli_error($link));
                           }
                           while ($rowid = mysqli_fetch_array($retvalid, MYSQLI_ASSOC)) {
                              $checked = $rowid['checked'];
                              if ($checked == 0) {
                  ?>
                                 <a style="color:white;" href="details/orderdelete.php?id=<?php echo $code; ?>&date=<?php echo $date; ?>" onmouseover="getVote(this.value,<?php echo $code; ?>,<?php echo date('Ymd', strtotime($date)); ?>)" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
                                    <img src="img/edit1.png" width="20" height="20" />Modifier
                                 </a>
                              <?php  }
                           }
                        } else {
                           $code = $_GET['code1'];
                           $date = $_GET['date'];
                           $zid = "SELECT orders.checked FROM orders WHERE orders.client_id='$code' AND orders.date='$date' LIMIT 1";
                           $retvalid = mysqli_query($link, $zid);
                           if (!$retvalid) {
                              die('Error: ' . mysqli_error($link));
                           }
                           while ($rowid = mysqli_fetch_array($retvalid, MYSQLI_ASSOC)) {
                              $checked = $rowid['checked'];
                              if ($checked == 0) {
                              ?>
                                 <a style="color:white;" href="details/orderdelete.php?id=<?php echo $code; ?>&date=<?php echo $date; ?>" onmouseover="getVote(this.value,<?php echo $code; ?>,<?php echo date('Ymd', strtotime($date)); ?>)" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
                                    <img src="img/edit1.png" width="20" height="20" />Modifier
                                 </a>
                           <?php
                              }
                           }
                        }
                     } else {
                        $lasti = "SELECT * FROM clients ORDER BY client_id DESC LIMIT 1";
                        $retval_lasti = mysqli_query($link, $lasti);
                        if (!$retval_lasti) {
                           die('Could not get data: 2' . mysqli_error($link));
                        }
                        while ($rowlasti = mysqli_fetch_assoc($retval_lasti)) {
                           $code = $rowlasti['client_id'];
                           ?>
                           <a style="color:white;" href="details/orderdelete.php?id=<?php echo $code; ?>&date=<?php echo $date; ?>" onmouseover="getVote(this.value,<?php echo $code; ?>,<?php echo date('Ymd', strtotime($date)); ?>)" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
                              <img src="img/edit1.png" width="20" height="20" />Modifier
                           </a>
                  <?php
                        }
                     }
                  }
                  ?>
                  <font color="#FFFFFF">
                     &nbsp;&nbsp;&nbsp;
                     <img src="img/pricing.png" width="20" height="20" /> TARIF RAPIDE[
                     <a style="color:white;" href="tarif.php" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
                        Medicaments
                     </a>
                     ||
                     <a style="color:white;" href="tarif-conso.php" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
                        Consommables</a>
                     ||<a style="color:white;" href="tarif-acts.php" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
                        Actes Medicales
                     </a></a>
                     ]
                  </font>
               </div>

               <div class="menu1"><a href="homex.php"><img style="position:absolute; left: 210px; top: -13px;" src="img/home.png" alt="Saisie" /></a></div>
               <div class="menu1"><a href="applicationsx.php"><img style="position:absolute; left: 250px; top: -13px; " src="img/app.png" /></a></div>
               <div class="menu1"><a href="logout.php"><img style="position:absolute; left: 280px; top: -13px; " src="img/logout.png" /></a></div>
               <div class="menu1"><a href="inbox.php" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )"><img style="position:absolute; left: 310px; top: -13px; " src="img/coment2.png" />
                     <?php
                     $products = "SELECT count(msg) AS msgs FROM messages,users WHERE users.id=messages.from_id AND messages.to_id='$use_id' AND ifread=0 ORDER BY msg_date DESC";
                     $retval = mysqli_query($link, $products);
                     if (!$retval) {
                        die('Could not get data: 4' . mysqli_error($link));
                     }
                     while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                        $msgs = $row['msgs'];
                        if ($msgs > 0) {
                           echo '<span class="blink" style="position:absolute; left: 330px; top: -22px; background-color:#FF0; border-radius:60%; ">';
                           echo $msgs;
                           echo '</span>';
                        }
                     }
                     ?>
                  </a>
               </div>
            </div>
         </div>
      </div>
      <!--<form action="" method="POST" id="poll" style="position:absolute;z-index:1;background-color:#0C9;"></form>-->
      <div style="width:1289px; opacity: 1; background-image:url(images/content2.png); background-repeat:no-repeat; background-color:#FFF; position:absolute; left:-152px; top: 54px; box-shadow: 0px 0px 40px #888888; padding: 2px; margin: 1px 0; border: 1px solid #000; box-shadow: inset 15px 15px 15px rgba(0,0,0,.2); border-radius: 0px 0px 0px 0px; -webkit-box-shadow: inset 0 1px 4px rgba(0,0,0,.2); -webkit-border-radius: 5px; border-color:#000; box-shadow: 0px 0px 20px #000; height: 819px; overflow:auto;">
         <div style="background-color:#CAE4FF;border-radius:10px 10px 10px 10px;border:1px solid #F00;font-size:20px;width:888px;height:43px;position:absolute;left: 4px; top: 27px;">
            <?php
            if (isset($_POST['code']) || ($_GET['code1'])) {
               if (isset($_POST['code'])) {
                  $code = $_POST['code'];
                  $date = $_POST['date'];
               } else {
                  $code = $_GET['code1'];
                  $date = $_GET['date'];
               }
               $period = date("F-Y", strtotime($date));
               $_SESSION['period'] = $period;
               /////////////////////////////////////check for debts////////////////////////////////////////////////
               $med = "SELECT * FROM dettes2,clients WHERE clients.client_id=dettes2.client_id AND dettes2.client_id='$code'  AND reste>0 ";
               $rtvalmed = mysqli_query($link, $med);
               if (!$rtvalmed) {
                  die('Could not get data: 5' . mysqli_error($link));
               }
               if (mysqli_num_rows($rtvalmed) > 0) {
                  $res = mysqli_fetch_array($rtvalmed, MYSQLI_ASSOC);
                  echo '<script>alert("This client has a debt of ' . abs($res['reste']) . 'Rwf")</script>';
                  echo '<div class="blink" style="position:absolute; background-color:#F00; box-shadow: 0px 0px 7px 0px #F00; width:200px; border: 1px solid #red; left: 1080px; top: -10px;">This client has a debt of &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;' . abs($res['reste']) . 'Rwf</div>';
               }
               ///////////////////////////////////////////////////////////////////////////////////////////////////
               $last = "SELECT DISTINCT *  FROM clients WHERE insurance_code='$code' OR client_id='$code'";
               $retval_last = mysqli_query($link, $last);
               if (!$retval_last) {
                  die('Could not get data: 6' . mysqli_error($link));
               }
               while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
                  $id = $rowlast['client_id'];
                  $categorie = $rowlast['categorie'];
                  $insu = $rowlast['insurance'];
                  $cname = $rowlast['beneficiary'];
                  $agez = $rowlast['age'];
                  echo '<b>' . $rowlast['beneficiary'] . '</b>-';
                  echo $rowlast['famille'];
                  echo '(' . $rowlast['insurance'] . ')----->' . $date . '---&nbsp;<b><i>CODE:</i><font color="#FF0000">' . $id . ' </font>&nbsp;&nbsp;&nbsp;&nbsp;CAT:' . $categorie . '</b>';
                  break;
               }
               if (empty($id)) {
                  header("Location: homex.php");
                  exit;
               }
            } else {
               $last = "SELECT * FROM clients WHERE insurance_code='$insurance_code' AND user='$user' ORDER BY client_id DESC LIMIT 1 ";
               $retval_last = mysqli_query($link, $last);
               if (!$retval_last) {
                  die('Could not get data: 7' . mysqli_error($link));
               }
               while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
                  $id = $rowlast['client_id'];
                  $categorie = $rowlast['categorie'];
                  $insu = $rowlast['insurance'];
                  $cname = $rowlast['beneficiary'];
                  echo '<b>' . $rowlast['beneficiary'] . '</b>-';
                  echo $rowlast['famille'];
                  echo '(' . $rowlast['insurance'] . ')----->' . $date . '---&nbsp;<b><i>CODE:</i><font color="#FF0000">' . $id . '</font>&nbsp;&nbsp;&nbsp;&nbsp;CAT:' . $categorie . ' </b>';
                  break;
               }
            }
            ?>
         </div> <br /><br /><br />
         <h3></h3>
         <div style="width:1282px;height:390px;box-shadow:0px 0px 5px 0px #000;border:1px solid #09F;position:absolute;background-color:#EBEBEB;left:6px;top:105px;">
<div style="position:absolute; border-radius: 0px 0px 0px 0px;  width:166px; border: 1px solid #09F; height:25px; background-color:red; left: 1120px; top: -30px;"><img src="img/find.png" width="24" height="24"/><a style="color:white;" href="find.php" onclick="return hs.htmlExpand(this,{objectType:'iframe'})">Find a patient</a></div> <br />
<?php
$today=date('Y-m-d');
$med = "SELECT * FROM signatures WHERE client_id=$id AND date='$date'";
        $rtvalmed = mysqli_query($link,$med);
        if(! $rtvalmed )
           {  die('Could not get data: 314' . mysqli_error($link));   }    
	  	if(mysqli_num_rows($rtvalmed)==0)
		{			
?>
<a href="docs/index.php?id=<?php echo $id; ?>&date=<?php echo $date; ?>"  onclick="return hs.htmlExpand(this,{objectType:'iframe'})"><div class="blink2" style="z-index:1;position:absolute;background-color:#F00;box-shadow:0px 0px 7px 0px #F00;width:550px;text-align:center;left:680px;top:15px;">Click To Upload Clients Signature &nbsp;<font color=""><br>NB: NI ICYAHA GIHANWA N'AMATEGEKO GUSINYIRA UNDI MUNTU</font>&nbsp;&nbsp;&nbsp;&nbsp;</div></a>
<?php }else{ ?>
<a href="docs/index_edit.php?id=<?php echo $id; ?>&date=<?php echo $date; ?>"  onclick="return hs.htmlExpand(this,{objectType:'iframe',height:800})"><div style="z-index:1;position:absolute; background-color:#0F0;box-shadow:0px 0px 7px 0px #00F;width:550px;left:680px;top:15px;text-align:center;">Click To Update Clients Signature &nbsp;<font color=""><br>NB: NI ICYAHA GIHANWA N'AMATEGEKO GUSINYIRA UNDI MUNTU</font>&nbsp;&nbsp;&nbsp;&nbsp;</div></a>
<?php } ?>
            <iframe style="position:absolute; overflow:hidden; background-color:#FFF; left: -1px; top: 7px; width: 1278px; height: 298px;" src="details/tabs.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>"></iframe>
            <div style="position:absolute;border-radius:0px 200px 10px 10px;width:266px;border:1px solid #09F;height:25px;background-color:#FFF;left: 1px; top: 309px;"><b>FACTURE</b></div>
            <iframe style="position:absolute; overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: -4px; top: 338px; width: 1285px; height: 369px;" src="details/invoice.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&categorie=<?php echo $categorie; ?>&date=<?php echo $date; ?>&period=<?php echo $period; ?>&uid=<?php echo $use_id; ?>"></iframe>
         </div>
         <div style="position:absolute; background-color:#F00; box-shadow: 0px 0px 7px 0px #F00; width:auto; border: 1px solid #red; left: 901px; top: 32px;">
            <form method="" action="homex.php">
               <button class="button"><span> SUIVANT/NEXT</span></button>
            </form>
         </div>
      </div>
      <?php
      ////////////////////////////////////////voucher-numbering//////////////////////////////////////////////////   
      $az = mysqli_query($link, "SELECT DISTINCT voucher_no FROM orders WHERE client_id='$id' AND period='$period' AND date='$date' AND insured=1");
      if (!$az) {
         die('Could not Insert data: 8' . mysqli_error($link));
      }
      while ($rowv = mysqli_fetch_array($az, MYSQLI_ASSOC)) {
         $numb = $rowv['voucher_no'];
      }

      if ($insu == 'MUSA') {
         echo '<iframe style="position:absolute; border: 1px solid #F00; height: 50px; width: 178px; background-color: #FFF; top:292px; left:500px;" src="details/numbering.php?id=' . $id . '&date=' . $date . '&insu=' . $insu . '"></iframe>';
      }

      ////////////////////////////////////////end-of-voucher-numbering//////////////////////////////////////////////////
      ?>
   </div>
   <!-- <button class="button" style="opacity:0.8;background-color:#555;position:absolute;top:180px;left:400px;height:50px" onclick="openForm()">Date of birth</button> -->
   <?php
   $_SESSION['id'] = $id;
   $_SESSION['date'] = $date;
   $_SESSION['cname'] = $cname;
   $_SESSION['insurance'] = $insu;
   ?>
   <!-- /////////////////////////POP UP//////////////////////////////////////////// -->

   <!-- <div class="form-popup" id="myForm" style="background-color:#C2E7FC; "> -->
   <iframe src="details/popop.php?age=<?php echo $agez; ?>&code=<?php echo $code; ?>&date=<?php echo $date; ?>" class="form-popup" id="myForm" frameborder="0" style="background-color:#C2E7FC;position:absolute;top:60px;height:280px;"></iframe>
   <button id="btn1" type="button" class="btn1 cancel1" style="position:absolute;top:40px;height:20px;width:20px;right:20px;z-index:1;padding-top:2px;padding-left:2px;" onclick="closeForm()">x</button>
   <!-- </div> -->
   <!-- ////////////////////////////////////////////////////////////////////// -->
   <script>
      function openForm() {
         document.getElementById("myForm").style.display = "block";
         document.getElementById("btn1").style.display = "block";
      }

      function closeForm() {
         document.getElementById("myForm").style.display = "none";
         document.getElementById("btn1").style.display = "none";
      }
   </script>
</body>

</html>