<?php
error_reporting(E_PARSE | E_ERROR);
include(__DIR__ . '/../link.php');
session_start();
if (!$_SESSION['name']) {
  header("Location: login.php");
  exit;
}
////////////////////////
$idletime = 900;
if (isset($_SESSION['timeout'])) {
  $session_life = time() - $_SESSION['timeout'];
  if ($session_life > $idletime) {
    header("Location: logout.php");
  }
}
$_SESSION['timeout'] = time();
/////////////////////
$name = $_SESSION['name'];
$usr = $_SESSION['name'];
$select_query = "SELECT * FROM users WHERE fullname='$usr'";
$select_query_run = mysqli_query($link, $select_query);
if (!$select_query_run) {
  die('Error in the SELECT query' . mysqli_error($link));
}
while ($rowx = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC)) {
  $use_id = $rowx['id'];
}
?>
<?php
/*$msg=$_GET['msg'];
$idc=$_GET['id'];
if(isset($_POST['code']))
{
$code=$_POST['code']; 
$fullname=$_POST['fullname']; 
$a=mysqli_query ($link,"INSERT INTO clients (musa_code, noms) 
                               VALUES ('$code', '$fullname')");
if(!$a)
{  die('Could not Insert data: '.mysqli_error($link));  }
}*/
?>
<?php
$pid = $_GET['product'];
$msg = $_GET['msg'];
if (isset($_POST['recfrom'])) {
  $prod_id = $_POST['product'];
  $date = $_POST['date'];
  $recfrom = $_POST['recfrom'];
  $batchno = $_POST['batchno'];
  $expdate = $_POST['expdate'];
  if (!empty($_POST['received'])) {
    $received = $_POST['received'];
  } else {
    $received = 0;
  }
  /*if(!empty($_POST['issued']))
{$issued=$_POST['issued'];}else{$issued=0;}
$balance=$_POST['balance'];	*/
  $observ = $_POST['observ'];
  $user = $_POST['user'];
  $PA = $_POST['PA'];
  $PV = $PA + (20 * $PA) / 100;
  $q = mysqli_query($link, "UPDATE consommables SET unit_price =$PV, date='$date', verified=0 WHERE id =$prod_id");
  if (!$q) {
    die("Could not Select data: " . mysqli_error($link));
  }

  $qry = "SELECT * FROM stock_consum WHERE consum_id=$prod_id ORDER BY stock_id DESC LIMIT 1";
  $qry_run = mysqli_query($link, $qry);
  if (!$qry_run) {
    die("Could not Select data: " . mysqli_error($link));
  }
  if (mysqli_num_rows($qry_run) > 0) {
    while ($row = mysqli_fetch_assoc($qry_run)) {
      //$bchno=$row['batchno'];
      //$exdte=$row['expdate'];
      $bala = $row['balance'];
      $balance = $bala + $received;
      $z = mysqli_query($link, "INSERT INTO stock_consum(consum_id,date,from_to,batchno,expdate,received,balance,observation,user) VALUES ($prod_id,'$date','$recfrom','$batchno','$expdate',$received,$balance,'$observ','$user')");
      if (! $z) {
        die('Could not Insert data: ' . mysqli_error($link));
      }
      $msge = 'Added Successfully !';
      header('location:fiche-stockconsum1.php?product=' . $prod_id . '&msg=' . $msge);
    }
  } else {
    $zi = mysqli_query($link, "INSERT INTO stock_consum(consum_id,date,from_to,batchno,expdate,received,balance,observation,user) VALUES ($prod_id,'$date','$recfrom','$batchno','$expdate',$received,$received,'$observ','$user')");
    if (! $zi) {
      die('Could not Insert data: ' . mysqli_error($link));
    }
    $msge = 'Added Successfully !';
    header('location:fiche-stockconsum1.php?product=' . $prod_id . '&msg=' . $msge);
  }
  /*//////////////////////////////////////Inventory////////////////////////////////////////////////////
 $datei=date('d-m-Y');
 $mf=date('m',strtotime($date));
 $de=date('d',strtotime($date));
 $lastde=date('t',strtotime($date));

 $qry="SELECT DISTINCT prod_id FROM stock";
		  $qry_run=mysqli_query($link,$qry);
		  if(!$qry_run){die("Could not Select data: ".mysqli_error($link));}	
		  while($row=mysqli_fetch_assoc($qry_run))
		  {		
            $prid=$row['prod_id'];
					  $qr="SELECT * FROM stock WHERE prod_id=$prid ORDER BY stock_id DESC LIMIT 1";
					  $qr_run=mysqli_query($link,$qry);
					  if(!$qr_run){die("Could not Select data: ".mysqli_error($link));}				
					  while($rw=mysqli_fetch_assoc($qr_run))
					  {		
						$bchn=$rw['batchno'];
						$exdt=$rw['expdate'];
						$balan=$rw['balance'];  
if(($mf==4 or $mf==6 or $mf==9 or $mf==11) && $de==30)
  {
	   $q="SELECT * FROM stock WHERE prod_id=$prid AND date='$datei' AND from_to='Inventory' ORDER BY stock_id DESC";
	   $qr=mysqli_query($link,$q);
	   if(!$qr){die("Could not Select data: ".mysqli_error($link));}
	   if(mysqli_num_rows($qr)>0)
	   {}else{
$iz=mysqli_query($link,"INSERT INTO stock(prod_id,date,from_to,batchno,expdate,balance,user) VALUES ($prid,'$datei','Inventory',$bchn,'$exdt',$balan,'$user')"); 
 if(! $iz ){  die('Could not Insert data: ' . mysqli_error($link)); }   	
		     }
  }	
  	
if(($mf==1 or $mf==3 or $mf==5 or $mf==7 or $mf==8 or $mf==10 or $mf==12) && $de==31)
{
	   $q="SELECT * FROM stock WHERE prod_id=$prid AND date='$datei' AND from_to='Inventory' ORDER BY stock_id DESC";
	   $qr=mysqli_query($link,$q);
	   if(!$qr){die("Could not Select data: ".mysqli_error($link));}
	   if(mysqli_num_rows($qr)>0)
	   {}else{
$iz=mysqli_query($link,"INSERT INTO stock(prod_id,date,from_to,batchno,expdate,balance,user) VALUES ($prid,'$datei','Inventory',$bchn,'$exdt',$balan,'$user')"); 
 if(! $iz ){  die('Could not Insert data: ' . mysqli_error($link)); }  
	   		 }
}

if($mf==2 && $lastde==28 && $de==28)
{
	   $q="SELECT * FROM stock WHERE prod_id=$prid AND date='$datei' AND from_to='Inventory' ORDER BY stock_id DESC";
	   $qr=mysqli_query($link,$q);
	   if(!$qr){die("Could not Select data: ".mysqli_error($link));}
	   if(mysqli_num_rows($qr)>0)
	   {}else{	
$iz=mysqli_query($link,"INSERT INTO stock(prod_id,date,from_to,batchno,expdate,balance,user) VALUES ($prid,'$datei','Inventory',$bchn,'$exdt',$balan,'$user')"); 
 if(! $iz ){  die('Could not Insert data: ' . mysqli_error($link)); }   	
	   		 }
}	

if($mf==2 && $lastde==29 && $de==29)
{
	   $q="SELECT * FROM stock WHERE prod_id=$prid AND date='$datei' AND from_to='Inventory' ORDER BY stock_id DESC";
	   $qr=mysqli_query($link,$q);
	   if(!$qr){die("Could not Select data: ".mysqli_error($link));}
	   if(mysqli_num_rows($qr)>0)
	   {}else{	
$iz=mysqli_query($link,"INSERT INTO stock(prod_id,date,from_to,batchno,expdate,balance,user) VALUES ($prid,'$datei','Inventory',$bchn,'$exdt',$balan,'$user')"); 
 if(! $iz ){  die('Could not Insert data: ' . mysqli_error($link)); } 
	   		 }
}						 
					  }
		  }
/////////////////////////////////////End-Inventory/////////////////////////////////////////////////*/
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<title>.::Mutuelle de santé</title>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../style.css" type="text/css" media="screen" />
  <script type="text/javascript" src="../highslide/highslide-with-html.js"></script>
  <link rel="stylesheet" type="text/css" href="../highslide/highslide.css" />

  <script type="text/javascript">
    hs.graphicsDir = '../highslide/graphics/';
    hs.outlineType = 'rounded-white';
    hs.wrapperClassName = 'draggable-header';
  </script>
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
  <script type="text/javascript" src="script.js"></script>

  <script>
    function getVote(int) {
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
      xmlhttp.open("GET", "sec.php?district=" + int, true);
      xmlhttp.send();
    }


    function getVote1(int) {
      if (window.XMLHttpRequest) {
        // code for IE7+, Firefox, Chrome, Opera, Safari
        xmlhttp = new XMLHttpRequest();
      } else { // code for IE6, IE5
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
      }
      xmlhttp.onreadystatechange = function() {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
          document.getElementById("poll1").innerHTML = xmlhttp.responseText;
        }
      }
      xmlhttp.open("GET", "datedetails.php?date=" + int, true);
      xmlhttp.send();
    }

    function getVote2(int) {
      if (window.XMLHttpRequest) {
        // code for IE7+, Firefox, Chrome, Opera, Safari
        xmlhttp = new XMLHttpRequest();
      } else { // code for IE6, IE5
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
      }
      xmlhttp.onreadystatechange = function() {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
          document.getElementById("poll2").innerHTML = xmlhttp.responseText;
        }
      }
      xmlhttp.open("GET", "clid.php?codec=" + int, true);
      xmlhttp.send();
    }

    function getVote3(int) {
      if (window.XMLHttpRequest) {
        // code for IE7+, Firefox, Chrome, Opera, Safari
        xmlhttp = new XMLHttpRequest();
      } else { // code for IE6, IE5
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
      }
      xmlhttp.onreadystatechange = function() {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
          document.getElementById("poll3").innerHTML = xmlhttp.responseText;
        }
      }
      xmlhttp.open("GET", "districs.php?codec=" + int, true);
      xmlhttp.send();
    }

    function getVote4(int) {
      if (window.XMLHttpRequest) {
        // code for IE7+, Firefox, Chrome, Opera, Safari
        xmlhttp = new XMLHttpRequest();
      } else { // code for IE6, IE5
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
      }
      xmlhttp.onreadystatechange = function() {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
          document.getElementById("poll4").innerHTML = xmlhttp.responseText;
        }
      }
      xmlhttp.open("GET", "ages.php?age=" + int, true);
      xmlhttp.send();
    }

    function stringleng(inputtxt) {
      var field = inputtxt.value;
      if (isNaN(field)) {
        alert("Please Enter a valid date !");
        return false;
        document.form1.date.focus();
      }
    }
  </script>
  <!--<link href="../css.css" rel="stylesheet" type="text/css" media="screen" />-->
  <style>
    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #069;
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

    .contentx {
      width: 785px;
      opacity: 1;
      background-image: url(../images/content2.png);
      background-repeat: no-repeat;
      background-color: #FFF;
      position: absolute;
      left: 58px;
      top: 14px;
      box-shadow: 0px 0px 0px #888888;
      padding: 2px;
      margin: 1px 0;
      border: 0px solid #000;
      box-shadow: inset 5px 5px 5px rgba(0, 0, 0, .2);
      border-radius: 0px 0px 0px 0px;
      -webkit-box-shadow: inset 0 1px 4px rgba(0, 0, 0, .2);
      -webkit-border-radius: 10px;
      border-color: #000;
      box-shadow: 0px 0px 5px #000;
      height: 306px;
      overflow: auto;
    }

    input,
    select {
      border: 1px solid #069;
      height: 22px;
      padding-left: 30px;
      font-size: 16px;
    }

    input.xyz {
      border: 1px solid #069;
      height: 22px;
      padding-left: 2px;
      font-size: 16px;
    }
  </style>
</head>

<body>
  <div class="all_container">
    <div class="show"></div>
    <!--<div class="liguini">
<div class="img1"></div>-->
    <div class="show">
      <div style="position:absolute;">
        <!--<div class="menu1"><a href="../home.php"><img  style="position:absolute; left: 210px; top: -13px;" src="../img/home.png"  alt="Saisie"  /></a></div>
<div class="menu1"><a href="../applications.php"><img  style="position:absolute; left: 250px; top: -13px; " src="../img/app.png"  /></a></div>
      <div class="menu1"><a href="../logout.php"><img  style="position:absolute; left: 280px; top: -13px; " src="../img/logout.png" /></a></div>
       <div class="menu1"><a href="../inbox.php" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )"><img  style="position:absolute; left: 310px; top: -13px; " src="../img/coment2.png" />
      <?php
      /*$products="SELECT count(msg) AS msgs FROM messages,users WHERE users.id=messages.from_id AND messages.to_id='$use_id' AND ifread=0 ORDER BY msg_date DESC";
        $retval = mysqli_query($link,$products);
        if(! $retval )
           { die('Could not get data: ' . mysqli_error($link));  }                         
         while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                 {								 			 
						$msgs=$row['msgs'];
						if($msgs>0)
						{
							echo'<span class="blink" style="position:absolute; left: 330px; top: -22px; background-color:#FF0; border-radius:60%; ">';
							echo $msgs;
							echo'</span>';
						}						
				 }
*/      ?>
      </a></div>-->
        <?php
        /*$noon=date('12:00:00');
$evening=date('17:30:00');
$now=date('H:i:s');
if($now>$noon && $now<$evening)
{ echo'<br>Bon Apres-midi '.$_SESSION['name'].'!'; }
elseif($now>$evening)
{ echo'<br>Bonsoir '.$_SESSION['name'].'!'; }
else
{ echo'<br>Bonjour '.$_SESSION['name'].'!'; }*/
        ?>
      </div>
    </div>
  </div>
  <div class="contentx">
    <div style="width: 231px; height: 24px; position: absolute; background-color: #F00; border-radius: 10px 10px 0px 0px; left: 546px; top: 27px;"> &nbsp;&nbsp;<b>NEW STOCK</b>
      <div style="background-color: #C2E7FC; border: 1px solid #09F; box-shadow: 0px 0px 5px 0px #000; border-radius: 5px 5px 5px 5px; width: 766px; height: 250px; position: absolute; left: -534px; top: 25px;">
        <center><br />
          <form method="POST" action="fiche-stockconsum1.php?product=<?php echo $pid ?>" name="form1">
            <table>
              <tr>
                <td align="right"><strong>Date</strong></td>
                <td><input type="text" size="10" value="<?php echo date('Y-m-d') ?>" placeholder="" name="date" autofocus="autofocus" /></td>
                <div id="poll1"></div>
              </tr>
              <!-- <tr>
   <td align="right">District(MUSA)</td><td>   
   
  </td>
   </tr>
   <tr>
   <td align="right">Section(MUSA)</td><td><div id="poll"></div></td>
   </tr>
   <tr bgcolor="">
   <td align="right">Location</td><td>   
   <select name="department_aff">   
   <option value="Z">Zone</option>
   <option value="HZ">Hors Zone</option>
   <option value="HD">Hors District</option>  
   </select>   
   </td>
   </tr>
   <tr>
   <td align="right">District(Patient)</td>
   <td>
   <?php
    /* $products = "SELECT distrcode, distrname FROM district";
    echo '<select  name="districtp" onchange="getVote3(this.value)" required>';
    echo'<option  value="">------------</option>';
	//echo'<option  value="">Ngoma</option>';
        $retval = mysqli_query($link,$products);
        if(! $retval )
           {  die('Could not get data: ' . mysqli_error($link));  }                        
         while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                 {  echo'<option  value="'.$row['distrname'].'">'.$row['distrname'].'</option>'; }     
   echo '</select>';   */
    ?>
   </td>
   </tr>
   <tr>
   <td align="right">Sector(Patient)</td><td><div id="poll3"></div></td>
   </tr>-->
              <tr>
                <td align="right">Received From</td>
                <td><input type="text" size="50" placeholder="" name="recfrom" required /></td>
              </tr>
              <tr>
                <td align="right"><strong>Batch No</strong></td>
                <td><input type="text" size="50" placeholder="" name="batchno" required /></td>
              </tr>
              <tr>
                <td align="right">Expiry Date</td>
                <td><input autocomplete="off" type="text" value="<?php echo date('Y-m-d') ?>" size="50" name="expdate" required /></td>
              </tr>
              <tr>
                <td align="right"><strong>Qty (Received)</strong></td>
                <td><input type="text" size="50" placeholder="" name="received" /></td>
              </tr>
              <!--<tr>
   <td align="right">Qty (Issued)</td><td><input autocomplete="off" type="text" size="50" placeholder="" name="issued" /></td>
   </tr>
   <tr>-->
              <?php
              $products = "SELECT unit_price FROM consommables WHERE id=$pid";
              $retval = mysqli_query($link, $products);
              if (! $retval) {
                die('Could not get data: ' . mysqli_error($link));
              }
              while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                $pvz = $row['unit_price'];
                $paz = round($pvz / 1.2, 2);
              }
              ?>
              <td align="right">Prix d'achat</td>
              <td><input autocomplete="off" type="text" value="<?php echo $paz; ?>" size="50" placeholder="" name="PA" /></td>
              </tr>
              <tr>
                <td align="right"><strong>Observation</strong></td>
                <td><input autocomplete="off" type="text" size="50" placeholder="" name="observ" /></td>
              </tr>
              <!--<tr>
   <td align="right">Age</td><td> <select name="age" onchange="getVote4(this.value)">
   <option value=""></option>
   <?php /*$age=0; 
   for ($age=date('Y');$age>=date('Y')-100;$age--) 
         { echo '<option value="'.$age.'">'.$age.' </option>';  }	*/
    ?>                  
         </select></td>
   </tr>      
   <tr>
  <td align="right">Sexe</td><td><select name="sex"><option value=""></option><option value="F">Female</option><option value="M">Male</option></select></td>
   </tr>       -->
              <tr>
                <td></td>
                <td>
                  <input type="hidden" name="product" value="<?php echo $pid; ?>" />
                  <input type="hidden" name="user" value="<?php echo $use_id; ?>" />
                  <button class="button"><span>Ajouter</span></button>
                  <font color="#009900" size="+1"><?php echo $msg; ?></font>
                </td>
              </tr>
            </table>
          </form>
        </center>
      </div>
    </div><br /><br /><br />
    <h3></h3>
    <iframe src="sync.php" style="position:100px; border: 0px solid #069;  left:500px;  height:100px; width:100px;"></iframe>
  </div>
  <!--<form action="details.php" method="post" target="_parent">-->
  <div id="poll2" style="position:absolute; border: 0px solid #069;  left:820px;  height:100px; width:120px; top:50px"></div>
  <!--</form>
<div id="overv">
<img id="icon" src="../img/warn.png" width="40" height="34" />
<h3 id="ov"><font color="#000">RE-STOCK</font></h3>
<p>&nbsp;</p>
</div>-->
  <div id="footer"></div>
  </div>
  <script type="text/javascript" src="../string-length.js"></script>
</body>

</html>