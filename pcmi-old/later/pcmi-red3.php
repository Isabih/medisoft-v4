<?php include('../link.php')?>
<?php 
    error_reporting(E_ERROR | E_PARSE);
    session_start();
    if(!$_SESSION['valid_user']){
        header("Location: login.php");
        exit;
    } 
    ////////////////////////
    // $idletime=900;
    // if(isset($_SESSION['timeout'])){
	// $session_life = time() - $_SESSION['timeout'];
	// if($session_life > $idletime){
	// 	 header("Location: logout.php");
	// }
    // }
    // $_SESSION['timeout'] = time();	
    /////////////////////
    if($_SESSION['nurse']=='nurse' || $_SESSION['phar']=='pharmacist' || $_SESSION['acc']=='accountant' || $_SESSION['titu']=='titulaire' || $_SESSION['adm']=='admin')
    {   
    $service=$_GET['service'];
    switch($service)
    {
    case"1":
	$service1='OPD ADULTS';
	break;
  case"2":
	$service1='CPN';
	break;
  case"3":
	$service1='Dophthalmology';
	break;
  case"4":
	$service1='PF';
	break;
  case"5":
	$service1='Maternity';
	break;
  case"6":
	$service1='ARV';
    break;					   
  case"7":
    $service1='OPD KIDS';
    break;	
  case"8":
    $service1='SURGERY';
    break;
  case"9":
    $service1='DENTISTRY';
    break;	
  case"10":
    $service1='NCDs';
    break;	
  case"11":
    $service1='MENTAL HEALTH';
    break;	
  case"12":
    $service1='CIRCONCISION';
    break;	
 default:
  //echo "No Insurance";
    }				
    $name=$_SESSION['name'];
    $usr=$_SESSION['name'];
    $select_query = "SELECT * FROM users WHERE fullname='$usr'";
		$select_query_run = mysqli_query($link,$select_query);		
		if($select_query_run)
		{
			if(mysqli_num_rows($select_query_run) > 0)
			{
				$row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC);				
				$use_id=$row['id'];
				$fullname=$row['fullname'];
				$post=$row['post'];
				$username=$row['username'];
				$password=$row['password']; 
				$levels=$row['levels'];
			}
			else
			{ die('Error in the SELECT query' . mysqli_error($link)); }
		}
?>
<?php    
    if(isset($_POST['client']))
    {					   
    $code=$_POST['client'];
    $defper = "SELECT * FROM clients WHERE insurance_code='$code' OR client_id='$code' OR beneficiary LIKE'%$code%'  LIMIT 1";
            $retvalper = mysqli_query($link,$defper);
            if(! $retvalper )
            {  die('Could not get data: ' . mysqli_error($link));   }                            
            while($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
                    {  $id=$defrowper['client_id'];   }
    }
?>
<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="refresh" content="">
        <link rel="icon" type="image/png" sizes="16x16" href="../img/favicon-16x16.png">
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <link href="../css.css" rel="stylesheet" type="text/css" media="screen" />    
        <link href="../accordion.css" rel="stylesheet" type="text/css" media="screen" />
        <script type="text/javascript" src="../highslide/highslide-with-html.js"></script>
        <link rel="stylesheet" type="text/css" href="../highslide/highslide.css" />    
        <!-- Custom CSS -->
        <link href="../dist/css/style.min.css" rel="stylesheet">
        <title> .::CONSULTATION::. </title>  
        <script type="text/javascript">
            hs.graphicsDir = 'highslide/graphics/';
            hs.outlineType = 'rounded-white';
            hs.wrapperClassName = 'draggable-header';
        </script>    
        <script>
            function getVote(int,id,date,service) {
            if (window.XMLHttpRequest) {
            // code for IE7+, Firefox, Chrome, Opera, Safari
            xmlhttp=new XMLHttpRequest();
            } else {  // code for IE6, IE5
            xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
            }
            xmlhttp.onreadystatechange=function() {
            if (xmlhttp.readyState==4 && xmlhttp.status==200) {
            document.getElementById("poll").innerHTML=xmlhttp.responseText;
            }
            }
            xmlhttp.open("GET","test.php?product="+int+"&id="+id+"&date="+date+"&service="+service,true);
            xmlhttp.send();
            }
        </script>
        <script src="../js/jquery.js"></script>
        <script>
            // function autoRefresh(service) {	
            //     var x = 1;
            //     $.ajax({		 		
            //         url: "co-waiting-list.php",
            //         type: "GET",
            //         data: "service="+service,
            //         success: function (data) {
            //             $("#form_output").html(data);
            //             // console.log(data);
            //         },
            //         error: function (jXHR, textStatus, errorThrown) {
            //             alert(errorThrown);
            //         }
            //     }); // AJAX Get Jquery statment   
            //     //},3600);
            // }

            function run(service,id,date) {	
                window.location="pcmi.php?service="+service+"&code="+id+"&date="+date;
            }	

            function checkthis(type,date,value,name,client,comment){
                if(type=='text' || type=='textarea' || type=='date' || type=='select-one'){
                    $.ajax({		 		
                        url: "pcmdata-red.php",
                        type: "GET",
                        data: "value="+value+"&date="+date+"&name="+name+"&client="+client+"&type="+type+"&comment="+comment,
                        success: function (data) {
                            console.log(data);
                        },
                        error: function (jXHR, textStatus, errorThrown) {
                            alert(errorThrown);
                        }
                    });
                }else{                
                    var y=document.getElementById('pcm'+value).type;                
                    if(y=='checkbox'){
                        var x=document.getElementById('pcm'+value).checked;
                        if(x){
                            $.ajax({		 		
                                url: "pcmdata-red.php",
                                type: "GET",
                                data: "value="+value+"&date="+date+"&name="+name+"&client="+client+"&type="+y+"&comment="+comment+"&action="+x,
                                success: function (data) {
                                    console.log(data);
                                },
                                error: function (jXHR, textStatus, errorThrown) {
                                    alert(errorThrown);
                                }
                            });
                        }

                        if(!x){
                            $.ajax({		 		
                                url: "pcmdata-red.php",
                                type: "GET",
                                data: "value="+value+"&date="+date+"&name="+name+"&client="+client+"&type="+y+"&comment="+comment+"&action="+x,
                                success: function (data) {
                                    console.log(data);
                                },
                                error: function (jXHR, textStatus, errorThrown) {
                                    alert(errorThrown);
                                }
                            });
                        }
                    }

                    if(y=='radio'){
                        var x=document.getElementById('pcm'+value).checked;
                        if(x){
                                $.ajax({		 		
                                url: "pcmdata-red.php",
                                type: "GET",
                                data: "value="+value+"&date="+date+"&name="+name+"&client="+client+"&type="+y+"&comment="+comment+"&action="+x,
                                success: function (data) {
                                console.log(data);
                                },
                                error: function (jXHR, textStatus, errorThrown) {
                                alert(errorThrown);
                                }
                                });
                            }

                        if(!x){
                            $.ajax({		 		
                            url: "pcmdata-red.php",
                            type: "GET",
                            data: "value="+value+"&date="+date+"&name="+name+"&client="+client+"&type="+y+"&comment="+comment+"&action="+x,
                            success: function (data) {
                            console.log(data);
                            },
                            error: function (jXHR, textStatus, errorThrown) {
                            alert(errorThrown);
                            }
                            });
                        }
                    }
                }
            }
        </script>
        <style>
            .overlay { position: fixed; top: 0; bottom: 0; left: 0; right: 0; background: rgba(0, 0, 0, 0.7);  transition: opacity 500ms; visibility: hidden; opacity: 0;  }
            .overlay:target { visibility: visible; opacity: 1; }
            .popup { margin: 70px auto; padding: 20px; background: #fff; border-radius: 5px; width: 80%; position: relative; transition: all 5s ease-in-out; }
            .popup h2 { margin-top: 0; color: #333;  font-family: Tahoma, Arial, sans-serif;  }
            .popup .close { position: absolute;  top: 0px;  right: 16px;  transition: all 200ms; font-size: 30px; font-weight: bold; text-decoration: none;  color: #333;  }
            .popup .close:hover { color: #06D85F; }
            .popup .content { max-height: 80%; overflow: auto;  }
            @media screen and (max-width: 700px) {  .box { width: 70%; } .popup {  width: 70%; }  }
            .blink {  animation: blinkingText 1.2s infinite; }
            @keyframes blinkingText {   0% {  background-color: #ff0; }  49% {  background-color: #ff0;  } 60% {  background-color: transparent; } 99% { background-color: transparent; }  100% {  background-color: #ff0;  } }
            #bg { position: fixed;  top: 0; left: 0; min-width: 100%; min-height: 100%; max-width: 100%; max-height: 100%; }
            #lean_overlay {  position: fixed; z-index: 100; top: 0px; left: 0px; height: 100%;  width: 100%; background: #000;  display: none; }
            /* Button used to open the contact form - fixed at the bottom of the page */
            .receipt-button { background-color: #555; color: white; padding: 6px 10px; border: none;  cursor: pointer; opacity: 0.8; position: fixed; width: 18%; }
            .labo-button { background-color: #555; color: white;  padding: 6px 10px; border: none; cursor: pointer;  opacity: 0.8; position: fixed; left: 48%; width: 18%; }
            .info-button {  background-color: #555; color: white; padding: 6px 10px; border: none;  cursor: pointer;  opacity: 0.8; position: fixed; left: 48%; width: 18%; }
            
            /* The popup form - hidden by default */
            .form-popup { display: none;  position: absolute; width: 60%;  bottom: 0; right: 15px; border: 0px solid #f1f1f1; z-index: 9; }
            .form-popup1 { display: none;  position: absolute; width: 60%;  bottom: 0;  right: 15px; border: 0px solid #f1f1f1; z-index: 9; }
            .form-popup2 { display: none; position: absolute; width: 60%; bottom: 0;  right: 15px; border: 0px solid #f1f1f1; z-index: 9; }
            .form-info { display: none; position: absolute; width: 60%; bottom: 0;  right: 15px;  border: 3px solid #f1f1f1; z-index: 9; }
            
            /* Add styles to the form container */
            .form-container { max-width: 300px;  padding: 10px; background-color: white; }
            
            /* Full-width input fields */
            .form-container input[type=text],
            .form-container input[type=password] { width: 100%; padding: 15px; margin: 5px 0 22px 0; border: none; background: #f1f1f1; }
            
            /* When the inputs get focus, do something */
            .form-container input[type=text]:focus,
            .form-container input[type=password]:focus { background-color: #ddd; outline: none; }
            
            /* Set a style for the submit/login button */
            .form-container .btn { background-color: #04AA6D; color: white;  padding: 16px 20px; border: none; cursor: pointer; width: 100%; margin-bottom: 10px; opacity: 0.8; }
            
            /* Add a red background color to the cancel button */
            .form-container .cancel { background-color: red; }
            .button1 { border: hidden; display: inline-block; border-radius: 4px; background-color: #069; color: #FFFFFF; text-align: center; font-size: 16px; padding: 0 7px; width: auto; transition: all 0.5s; cursor: pointer; margin: 2px; }
            .button1 span { cursor: pointer; display: inline-block; position: relative; transition: 0.5s; }
            .button1 span:after { content: 'Ok'; position: absolute; opacity: 0; top: 0; right: -20px; transition: 0.5s; }
            .button1:hover span:after { opacity: 1; right: 0; }
            
            /* Add some hover effects to buttons */
            .form-container .btn:hover,
            .open-button:hover { opacity: 1; }
            table#DisplayData { border-spacing: 0; width: 100%; table-layout: absolute; border: 1px solid #ccc; word-wrap: break-word }
            table#DisplayData th,
            td { text-align: left; border: 1px solid #ddd; word-wrap: break-word; vertical-align: top; margin: auto; }
            .show { top: -2px; position: absolute; width: 100%; height: 50px; background: rgba(0%, 50%, 75%, 0.4); border-bottom: 0px solid #A6E2FF; box-shadow: 0px 0px 5px 0px #000; left: 0px; }
            .blink { animation: blinkingText 1.2s infinite; }
            @keyframes blinkingText { 0% { background-color: #ff0; } 49% { background-color: #ff0; } 60% { background-color: transparent; } 99% { background-color: transparent; } 100% { background-color: #ff0; } }
        </style>
    </head>
    <?php
        function red_input_box($date,$code,$pcmid){
            include('../link.php');
            echo'<input type="text" size="1" id="pcm'.$pcmid.'" name="'.$pcmid.'" 
            onchange="checkthis(this.type,'.date('Ymd', strtotime($date)).',
            this.value,this.name,'.$code.',false)" ';
            $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=$pcmid";
            $retval_select = mysqli_query($link, $select);
            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                    echo 'value="' . $rowselect['value'] . '"';
                }
            }
            echo'/>';
        }

        function red_check_box($date,$code,$checked,$disabled){
            include('../link.php');
            echo'<input type="checkbox" id="pcm'.$checked.'" name="pcmi'.$checked.'" value="'.$checked.'" 
            onclick="checkthis(this.type,'.date('Ymd',strtotime($date)).',this.value,this.name,'.$code.',false)"'; 
            $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=$checked";
            $retval_select = mysqli_query($link,$select);
            if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
            if($disabled!=''){
                $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=$disabled";
                $retval_select = mysqli_query($link,$select);
                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'disabled'; }
            }
            echo'>';
        }
    ?>
    <body>
        <img src="../img/31.jpg" id="bg" alt="">
        <?php  include('../menu/menu.php'); ?>
        <div class="form-group row" style="width: 98%; margin-top:65px;"> 
            <div class="col-md-12" style="top:3%;background-color:#EFEFEF;border:1px solid #000;left:1%" >
                <div class="form-group row" style="margin:5px; box-shadow:#999 0px 0px 0px 0px; width:98%;">
                    <!---------------------------umwirondoro--------------------------------->
                    <div class="card-header" style="box-shadow:#999 0px 2px 2px 0px;width:98%;left:54%;height:54px;">
                        <?php
                            if (isset($_GET['code']) || isset($_POST['code'])) {
                                $code = $_GET['code'] or $code = $_POST['code'];
                                $date = $_GET['date'] or $date = $_POST['date'];
                                if(!empty($date)){
                                $period = date("F-Y", strtotime($date));
                                $_SESSION['period'] = $period;
                                $service = $_POST['service'] or $service = $_GET['service'];
                                $last = "SELECT DISTINCT *  FROM clients WHERE insurance_code='$code' OR client_id='$code'";
                                $retval_last = mysqli_query($link, $last);
                                if (!$retval_last) {
                                    die('Could not get data: ' . mysqli_error($link));
                                }
                                while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
                                    $id = $rowlast['client_id'];
                                    $categorie = $rowlast['categorie'];
                                    $insu = $rowlast['insurance'];
                                    $cname = $rowlast['beneficiary'];
                                    $sex = $rowlast['sex'];
                                    $age = $rowlast['age'];
                                    echo '<b>&nbsp;<font size="4">' . ucfirst($rowlast['beneficiary']) . '</b>&nbsp;&nbsp;-';
                                    echo $rowlast['famille'];
                                    echo '-&nbsp;&nbsp;<b>(' . $rowlast['insurance'] . ')</b> -->' . $date . ' --&nbsp;<b><i>CODE:</i><font color="#FF0000">&nbsp;' . $id . ' </font>&nbsp;&nbsp;CAT: ' . $categorie . '</font></b>';
                                    //////
                                    $agedate=$rowlast['age'];
                                    $today=date('Y-m-d');
                                    $years=round((strtotime($today)-strtotime($agedate))/60/60/24/30/12,0);
                                    $months=round((strtotime($today)-strtotime($agedate))/60/60/24/30,0);
                                    $days=round((strtotime($today)-strtotime($agedate))/60/60/24,0);
                                    if($days <= 7){
                                        header("Location: ../pcmi/pcmi-yellow.php");
                                        // echo'<form action="../pcmi-yellow.php?service='.$service.'" method="post" target="_parent" name="form1">';
                                        }
                
                                        if($days >= 7 && $months <= 2){
                                        header("Location: ../pcmi/pcmi-red.php");
                                        // echo'<form action="../pcmi/pcmi-red.php?service='.$service.'" method="post" target="_parent" name="form1">';
                                        }
                
                                        if($months >= 2 && $years <= 5){
                                        header("Location: ../pcmi/pcmi.php");
                                        // echo'<form action="../pcmi/pcmi.php?service='.$service.'" method="post" target="_parent" name="form1">';
                                        }
                
                                        if($years > 5){
                                            // echo'<form action="../opd/opd-adult.php?service='.$service.'" method="post" target="_parent" name="form1">';
                                            header("Location: ../opd/opd-adult.php");
                                        }
                                    //////
                                    break;
                                }
                                if (empty($id)) {
                                    header("Location: home.php");
                                    exit;
                                }
                            } else {
                                $last = "SELECT * FROM clients WHERE insurance_code='$insurance_code' AND user='$user' ORDER BY client_id DESC LIMIT 1 ";
                                $retval_last = mysqli_query($link, $last);
                                if (!$retval_last) {
                                    die('Could not get data: ' . mysqli_error($link));
                                }
                                while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
                                    $id = $rowlast['client_id'];
                                    $categorie = $rowlast['categorie'];
                                    $insu = $rowlast['insurance'];
                                    $cname = $rowlast['beneficiary'];
                                    $sex = $rowlast['sex'];
                                    $age = $rowlast['age'];
                                    echo '<b><font size="4">' . ucfirst($rowlast['beneficiary']) . '</b>-';
                                    echo $rowlast['famille'];
                                    echo '(' . $rowlast['insurance'] . ')--->' . $date . '---&nbsp;<b><i>CODE:</i><font color="#FF0000">' . $id . '</font>&nbsp;&nbsp;&nbsp;&nbsp;CAT:' . $categorie . ' </font></b>';
                                    break;
                                }
                            }
                            $zid = "SELECT orders.checked FROM orders WHERE orders.client_id='$code' AND orders.date='$date' LIMIT 1";
                            $retvalid = mysqli_query($link, $zid);
                            // if(! $retvalid ){ die('Error: ' . mysqli_error($link)); }                         
                            while ($rowid = mysqli_fetch_array($retvalid, MYSQLI_ASSOC)) {
                                $checked = $rowid['checked'];
                                if ($checked == 0) {
                        ?>
                        <a style="color:green; float:right;" href="../orderdelete-co.php?id=<?php echo $id; ?>&date=<?php echo $date; ?>" onmouseover="getVote(this.value,<?php echo $id; ?>,<?php echo date('Ymd', strtotime($date)); ?>,<?php echo $service; ?>)" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
                        <img src="../img/edit1.png" width="20" height="20" /><strong>Edit</strong></a>
                        <?php }}} ?>
                        <div id="poll-no-need"></div>
                    </div>
                    <!---------------------------umwirondoro--------------------------------->
                </div>
                <!---------------------------CONSULTATION-------------------------------->

                <!---------------------------REGISTRE D'ENFANT DIV Entry-------------------------------->

                <div class="card" style="background-color:#e99d9d; box-shadow:#999 0px 2px 2px 0px; width:25%;float:left;">
                    <!---------------------------REGISTRE D'ENFANT DIV Entry-------------------------------->
                    <FORM STYLE="padding-left:5px"><br>
                    <div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#FFF;"><br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName1" ONCLICK="ShowRadioButtonDiv('GroupName', 8)"/>
                        <label for="GroupName1">Possibilité d'infection Bactérienne,Diarrhée</label>
                    </div>
                    
                    <div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;"><br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName2" ONCLICK="ShowRadioButtonDiv('GroupName', 8)"/>
                        <label for="GroupName2">Problème d'alimentation,VIH/SIDA</label>
                    </div>
                    
                    <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;"><br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName3" ONCLICK="ShowRadioButtonDiv('GroupName', 8)"/>
                        <label for="GroupName3">Etat vaccinal à jour,Autres problèmes &tem;</label>
                    </div>
                    <div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;"><br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName4" ONCLICK="ShowRadioButtonDiv('GroupName', 8)"/>
                        <label for="GroupName4">Conseilller la mère,Quand revenir Immédiatement</label>
                    </div>
                    
                    <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;"><br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName5" ONCLICK="ShowRadioButtonDiv('GroupName', 8)"/>
                        <label for="GroupName5">Réfère à,Visite de suivi (date),Fait le (date):resultats </label>
                    </div>
                    
                    <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName6" ONCLICK="ShowRadioButtonDiv('GroupName', 8)"/>
                        <label for="GroupName6">NOM, PRENOM ET SIGNATURE DU PRESTATAIRE</label>
                    </div>

                    <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName7" ONCLICK="ShowRadioButtonDiv('GroupName', 8)"/>
                        <label for="GroupName7">Autre</label>
                    </div>
                    <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;"><br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName8" ONCLICK="ShowRadioButtonDiv('GroupName', 8)"/>
                        <label for="GroupName8">Historique</label>
                    </div>
                    <br>&nbsp;
                    </FORM>
                    <!---------------------------REGISTRE D'ENFANT DIV Entry-------------------------------->
                </div>
                <div class="card" style="box-shadow:#999 0px 2px 2px 0px; width:72%;left:2%; ">
                    <div class="card-header" style="font-size:16px;background-color:#6be3e9;border:1px solid #a21c1c;">                                                            
                        <form>
                            <label>
                                Age en mois: 
                                <?php 
                                    $year = strtotime(date('Y-m-d')); echo round(($year - strtotime($age)) / 60 / 60 / 24 / 30, 0); 
                                ?>
                                ,Sexe: 
                                <?php echo $sex; ?>
                                , Poids: <?php red_input_box($date,$code,210);?>
                                , NC: <?php red_check_box($date,$code,214,213)?>
                                , AC: <?php red_check_box($date,$code,213,214)?>
                                , Taille: <?php red_input_box($date,$code,211);?>
                                , Temperature: <?php red_input_box($date,$code,212);?> &deg;C 
                                , Tension:<?php red_input_box($date,$code,403);?>
                                </label>&nbsp;<br>
                                <?php
                                    if (!empty($code)) {
                                ?> 
                                <textarea style="position:relative;top:10px;" col="20" rows="1" id="pcm215" name="215" placeholder="Plaintes....." 
                                onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)">
                                <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=215";
                                    $retval_select = mysqli_query($link, $select);
                                    /////
                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                                            echo $rowselect['comment'];
                                        }
                                    }
                                ?>
                                </textarea>
                            <?php } ?>
                            <!-- <input type="hidden" size="30" id="pcm" name="client"> -->
                            <!-- <input type="submit" id="pcm" name="pcmi"> -->
                        </form>
                    </div>
                    <DIV class="col-md-11" ID="GroupName1Div" STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
                        <section class="questions">
                            <details style="width:60%;float:left;">
                                <summary>Possibilité d'infection Bactérienne ou maladie grave</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                        <td  scope="col">
                                        <input type="checkbox" id="pcm223" name="pcmi223" value=223 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red_red WHERE client_id='$code' AND date='$date' AND pcmid=223";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes1"> Incapacité de se nourrir</label><br>
                                        <input type="checkbox" id="pcm224" name="pcmi224" value=224 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=224";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes2"> Convulsion</label><br>
                                        *Fréquence respiratoire: &nbsp;<input type="text" size="3" id="pcm225" name="225" onchange="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=225";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ while($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)){echo 'value="'.$rowselect['value'].'"'; }}
                                    ?>/>/Minute <br>
                                        <input type="checkbox" id="pcm226" name="pcmi226" value=226 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=226";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes3">  Respiration rapide</label><br>	
                                        <input type="checkbox" id="pcm227" name="pcmi227" value=227 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=227";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes4"> Tirage sous-costal grave</label><br>
                                        <input type="checkbox" id="pcm228" name="pcmi228" value=228 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=228";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes5"> Battements des ailles du nez</label><br>	
                                        <input type="checkbox" id="pcm229" name="pcmi229" value=229 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=229";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes5"> Geignements</label><br>	
                                        <input type="checkbox" id="pcm230" name="pcmi230" value=230 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=230";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes5"> Fontanelle bombée</label><br>	
                                        <input type="checkbox" id="pcm231" name="pcmi231" value=231 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=231";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes5"> Ecoulement du pus de l'oreille</label><br>	
                                        <input type="checkbox" id="pcm232" name="pcmi232" value=232 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=232";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes5"> Rougeur omblicale s'étendants a la peau</label><br>	
                                        <input type="checkbox" id="pcm233" name="pcmi233" value=233 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=233";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes5"> Temp ≥ 37,5°C ou < 35,5°C</label><br>	
                                        <input type="checkbox" id="pcm234" name="pcmi234" value=234 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=234";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes5">  Pustule cutanees nombreuse ou severes</label><br>	
                                        <input type="checkbox" id="pcm235" name="pcmi235" value=235 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=235";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes5">  Léthargique ou inconsient</label><br>	
                                        <input type="checkbox" id="pcm236" name="pcmi236" value=236 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=236";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes5"> Movement Inferieurs à la normale</label><br>	
                                        </td >
                                    </tr>
                                    <tr bgcolor="#FEFEFE">
                                        <td  scope="col">
                                        <input type="checkbox" id="pcm237" name="pcmi237" value=237 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=237";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes5"> Possibilité d'infection bactérienne <br> grave ou maladie grave</label><br>	 
                                        <input type="checkbox" id="pcm238" name="pcmi238" value=238 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=238";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes5"> Infection bactérienne locale</label><br>
                                        <input type="checkbox" id="pcm239" name="pcmi239" value=239 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=239";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes5"> Infection bactérienne peu probable</label><br>
                                        <br>
                                        </td >
                                    </tr>
                                </table>
                            </details>
                            <details style="width:35%;float:left;">
                                <summary>Diarrhée</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                    <td  scope="col">
                                    <input type="radio" style="float:left;margin-left:5px;" id="pcm240" name="pcmi240" value=240 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=240";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3" style="float:left;margin-left:5px;"> Oui&nbsp;</label> 
                                    <input type="radio" style="float:left;margin-left:5px;" id="pcm240" name="pcmi240" value=240 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=240";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3"> No</label> <br><br>
                                    <input type="text" size="3" id="pcm241" name="241" onchange="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=241";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ while($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)){echo 'value="'.$rowselect['value'].'"'; }}
                                    ?>/>Jours <br><br>
                                    <!-- Respirations: &nbsp;<input type="text" size="3" />/Minute <br> -->
                                    <input type="checkbox" id="pcm242" name="pcmi242" value=242 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=242";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2"> Diarhée durant 14 jours ou plus</label><br>
                                    <input type="checkbox" id="pcm243" name="pcmi243" value=243 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=243";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3"> Sang dans les selles</label><br>	
                                    <input type="checkbox" id="pcm244" name="pcmi244" value=244 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=244";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4"> Léthargique ou inconsient</label><br>
                                    <input type="checkbox" id="pcm245" name="pcmi245" value=245 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=245";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4">  Agité et irritable</label><br>
                                    <input type="checkbox" id="pcm246" name="pcmi246" value=246 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=246";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4"> Les yeux enfoncés</label><br>
                                    <input type="checkbox" id="pcm247" name="pcmi247" value=247 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=247";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4"> Boit avidement Pli cutane s'efface</label><br>
                                    <input type="checkbox" id="pcm248" name="pcmi248" value=248 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=248";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4"> Très lentement</label><br>
                                    <input type="checkbox" id="pcm249" name="pcmi249" value=249 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=249";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4"> Lentement</label><br>
                                    </td >
                                    </tr>
                                    <tr bgcolor="#FEFEFE">
                                    <td  scope="col">
                                    <input type="checkbox" id="pcm250" name="pcmi250" value=250 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=250";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4"> Déshydratation Sévère</label><br>
                                    <input type="checkbox" id="pcm251" name="pcmi251" value=251 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=251";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4"> Signes Evident de Déshydratation </label><br>
                                    <input type="checkbox" id="pcm252" name="pcmi252" value=252 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=252";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4"> Pas de Déshydratation</label><br>
                                    <input type="checkbox" id="pcm253" name="pcmi253" value=253 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=253";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4"> Diarhée Persistante Grave</label><br>
                                    <input type="checkbox" id="pcm254" name="pcmi254" value=254 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=254";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4"> Diarhée Sanglante</label><br>
                                    </td >
                                    </tr>
                                </table>
                            </details>  
                        </section>
                    </DIV>
                    <DIV class="col-md-11" ID="GroupName2Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                        <section class="questions">
                            <details style="width:65%;float:left;">
                                <summary>Problème d'alimentation et d'insuffisance pondérale</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                        <td  scope="col">
                                        <label for="Signes1"><b>RECHERCHE LES DIFFUCULTES A SE NOURRIR</b></label><br>
                                        <label for="Signes3"> Combien  de tetees en 24h:<input type="text" size="3" id="pcm255" name="255" onchange="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=255";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ while($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)){echo 'value="'.$rowselect['value'].'"'; }}
                                    ?>/></label><br>	<br>
                                        <input type="checkbox" id="pcm256" name="pcmi256" value="256" onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=256";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes1"> Allaitement au sein moins de 8 fois/ jours</label><br>
                                        <input type="checkbox" id="pcm257" name="pcmi257" value="257" onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=257";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes2"> Reçoit d'autres aliments ou liquides</label><br>
                                        <input type="checkbox" id="pcm258" name="pcmi258" value="258" onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=258";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes3"> Poids faible pour l'Âge</label><br> <br>		
                                        <input type="checkbox" id="pcm259" name="pcmi259" value="259" onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=259";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes3"> Lésions buccales (Muguet)</label><br> <br>
                                        </td >
                                        <td>
                                        <input type="checkbox" id="pcm263" name="pcmi263" value="263" onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=263";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes1"> Menton touche le sein </label><br>
                                        <input type="checkbox" id="pcm264" name="pcmi264" value="264" onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=264";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes1"> Bouche gradement ouverte</label><br>
                                        <input type="checkbox" id="pcm265" name="pcmi265" value="265" onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=265";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes3"> Lèvre inferieur éversé</label><br> <br>
                                        <label for="Signes1"> vers l'exterieur</label><br><br>
                                        <input type="checkbox" id="pcm266" name="pcmi266" value="266" onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=266";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes1"> L'aréole  plus visible au dessus</label><br>
                                        <label for="Signes2"> - <b>Prise de sein:</b></label><br>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm267" name="pcmi267" value="267" onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=267";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Bonne &nbsp;</label> 
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm268" name="pcmi268" value="268" onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=268";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Mauvaise </label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm269" name="pcmi269" value="269" onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=269";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Pas du tout</label> <br> <br>
                                        <label for="Signes2">- <b>Succion</b></label><br>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm270" name="pcmi270" value="270" onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=270";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Efficace&nbsp;</label> 
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm271" name="pcmi271" value="271" onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=271";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Non-Efficace</label>
                                        <input type="checkbox" style="float:left;margin-left:5px;" id="pcm272" name="pcmi272" value="272" onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=272";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes3" style="float:left;margin-left:5px;"> Pas du tout</label> <br> <br>
                                        </td>
                                    </tr>
                                    <tr bgcolor="#FEFEFE">
                                        <td  scope="col" colspan="2">
                                        <input type="checkbox" id="pcm260" name="pcmi260" value="260" onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=260";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes1"> Possibilité d'infection bactérienne grave ou maladie grave</label><br>
                                        <input type="checkbox" id="pcm261" name="pcmi261" value="261" onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=261";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes2"> Problème d'alimentation et du poids faible pour l'Âge</label><br>
                                        <input type="checkbox" id="pcm262" name="pcmi262" value="262" onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=262";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes3"> Pas de probléme d'alimentation et pas de pois faible pour l'Âge</label><br>	
                                        </td >
                                    </tr>
                                </table>
                            </details>
                            <details style="width:32%;float:left;">
                                <summary>VIH/SIDA</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                    <td  scope="col">
                                    <input type="checkbox" id="pcm273" name="pcmi273" value=273 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=273";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2">PCR de confirmation positive</label><br>
                                    <input type="checkbox" id="pcm274" name="pcmi274" value=274 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=274";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3">  Sérologie VIH de la mere et/ou du pere positive</label><br>	
                                    <input type="checkbox" id="pcm275" name="pcmi275" value=275 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=275";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4"> PCR ou Serologie du nourrison positive</label><br>
                                    <input type="checkbox" id="pcm276" name="pcmi276" value=276 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=276";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes5"> Sérologie des parents inconue</label><br>	
                                    <input type="checkbox" id="pcm277" name="pcmi277" value=277 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=277";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes5"> Serologie VIH de la mere et du père negative pendant la grossesse ou l'allaitement</label><br>	
                                    </td >
                                    </tr>
                                    <tr bgcolor="#FEFEFE">
                                    <td  scope="col">
                                    <input type="checkbox" id="pcm278" name="pcmi278" value=278 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=278";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes1"> Inféction VIH Confirmée</label><br>
                                    <input type="checkbox" id="pcm279" name="pcmi279" value=279 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=279";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2">  Inféction VIH Possible</label><br>
                                    <input type="checkbox" id="pcm280" name="pcmi280" value=280 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=280";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3">  Inféction VIH Probable</label><br>	
                                    <input type="checkbox" id="pcm281" name="pcmi281" value=281 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=281";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4"> Inféction VIH peu Probable</label><br>
                                    </td >
                                    </tr>
                                </table>
                            </details>  
                        </section>
                    </DIV>
                    <DIV class="col-md-11" ID="GroupName3Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                        <section class="questions">
                            <details style="width:40%;float:left;">
                                <summary>Etat vaccinal à jour</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                    <td  scope="col">
                                    <input type="checkbox" id="pcm282" name="pcmi282" value=282 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=282";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes1"> BCG</label><br>                                        
                                    <label for="Signes1">Polio:</label><br>
                                    <input type="checkbox" style="float:left;margin-left:5px;" id="pcm283" name="pcmi283" value=283 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=283";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2" style="float:left;margin-left:5px;"> 0</label>
                                    <input type="checkbox" style="float:left;margin-left:5px;" id="pcm284" name="pcmi284" value=284 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=284";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2" style="float:left;margin-left:5px;"> 1</label><br><br>
                                    <label for="Signes2"> Pentavalent:</label><br>
                                    <input type="checkbox" style="float:left;margin-left:5px;" id="pcm285" name="pcmi285" value=285 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=285";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3" style="float:left;margin-left:5px;"> 1</label>	<br><br>
                                    <label for="Signes2"> PCV:</label><br>
                                    <input type="checkbox" style="float:left;margin-left:5px;" id="pcm286" name="pcmi286" value=286 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=286";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3" style="float:left;margin-left:5px;"> 1</label><br><br>
                                    <label for="Signes2"> Rotavirus:</label><br>
                                    <input type="checkbox" style="float:left;margin-left:5px;" id="pcm287" name="pcmi287" value=287 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=287";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3" style="float:left;margin-left:5px;"> 1</label>
                                    </td >
                                    </tr>
                                    <tr bgcolor="#FEFEFE">
                                    <td  scope="col">
                                    <input type="checkbox" id="pcm288" name="pcmi288" value=288 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=288";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes1"> Vaccination pas à jour</label><br>
                                    </td >
                                    </tr>
                                </table>
                            </details>
                            <details style="width:40%;float:left;">
                                <summary>Autres problèmes</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                    <input type="text" size="50" id="pcm289" name="289" placeholder="Autre Probleme..." onchange="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,true)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=289";
                                        $retval_select = mysqli_query($link,$select);
                                        // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                        if($qry_ret=mysqli_num_rows($retval_select)>0){ while($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)){echo 'value="'.$rowselect['comment'].'"'; }}
                                            ?>/>
                                    </tr>
                                    <tr bgcolor="#FEFEFE">

                                    </tr>
                                </table>
                            </details>
                        </section>
                    </DIV>                        
                    <DIV class="col-md-11" ID="GroupName4Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                        <section class="questions">
                            <details style="width:30%;float:left;">
                                <summary>Conseilller la mère</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                        <td  scope="col">
                                            <input type="checkbox" id="pcm290" name="pcmi290" value=290 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=290";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                            <label for="Signes2"> Allaitement</label><br>
                                            <input type="checkbox" id="pcm291" name="pcmi291" value=291 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=291";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                            <label for="Signes3"> Chauffer l'enfant</label><br>	
                                            <input type="checkbox" id="pcm396" name="pcmi396" value=396 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=396";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                            <label for="Signes3"> Espacement des naissances</label><br>
                                            <input type="checkbox" id="pcm292" name="pcmi292" value=292 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=292";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                            <label for="Signes4"> Conseil sur l'alimentation, position du sein et du traitement à domicile</label><br>
                                        </td >
                                    </tr>
                                </table>
                            </details>
                            <details style="width:35%;float:left;">
                                <summary>Quand revenir Immédiatement</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                        <td  scope="col">
                                            <input type="checkbox" id="pcm293" name="pcmi293" value=293 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=293";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                            <label for="Signes2"> Ne s'alimente pas bien </label><br>
                                            <input type="checkbox" id="pcm294" name="pcmi294" value=294 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=294";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                            <label for="Signes3"> De vient plus malade</label><br>	
                                            <input type="checkbox" id="pcm295" name="pcmi295" value=295 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=295";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                            <label for="Signes3"> Développe de la fièvre</label><br>	
                                            <input type="checkbox" id="pcm296" name="pcmi296" value=296 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=296";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                            <label for="Signes3"> Respire rapidement</label><br>	
                                            <input type="checkbox" id="pcm297" name="pcmi297" value=297 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=297";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                            <label for="Signes3">  Respire Difficilement</label><br>	
                                            <input type="checkbox" id="pcm298" name="pcmi298" value=298 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=298";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                            <label for="Signes4"> Sang dans les selles</label><br>
                                        </td >
                                    </tr>
                                </table>
                            </details>  
                        </section>
                    </DIV>
                    <DIV class="col-md-11" ID="GroupName5Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                        <section class="questions">
                            <details style="width:27%;float:left;">
                                <summary>Réfère à</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                <input type="text" size="38" id="pcm299" name="299" placeholder="Reference..." onchange="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,true)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=299";
                                        $retval_select = mysqli_query($link,$select);
                                        // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                        if($qry_ret=mysqli_num_rows($retval_select)>0){ while($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)){echo 'value="'.$rowselect['comment'].'"'; }}
                                            ?>/>
                                </table>
                            </details>
                            <details style="width:30%;float:left;">
                                <summary>Visite de suivi (date)</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                    <input type="date" size="6" placeholder="Enter Date" id="pcm300" name="300" onchange="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,true)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=300";
                                    $retval_select = mysqli_query($link,$select);
                                    // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                    if($qry_ret=mysqli_num_rows($retval_select)>0){ while($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)){echo 'value="'.$rowselect['comment'].'"'; }}
                                    ?>/>
                                    </tr>
                                    <tr bgcolor="#FEFEFE">

                                    </tr>
                                </table>
                            </details>  
                            <details style="width:40%;float:left;">
                                <summary>Fait le (date):<input type="date" size="6" placeholder="Enter Date" id="pcm301" name="301" onchange="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,true)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=301";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ while($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)){echo 'value="'.$rowselect['comment'].'"'; }}
                                    ?>/>
                                    resultats</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                        <td  scope="col">
                                            <input type="checkbox" id="pcm302" name="pcmi302" value=302 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=302";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                            <label for="Signes2">Amélioré </label><br>
                                            <input type="checkbox" id="pcm303" name="pcmi303" value=303 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=303";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                            <label for="Signes3"> Détélioré</label><br>	
                                            <input type="checkbox" id="pcm304" name="pcmi304" value=304 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=304";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                            <label for="Signes3"> Stationaire</label><br>	
                                            <input type="checkbox" id="pcm305" name="pcmi305" value=305 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=305";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                            <label for="Signes3">  Non documenté</label><br>	
                                            <input type="checkbox" id="pcm306" name="pcmi306" value=306 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_red WHERE client_id='$code' AND date='$date' AND pcmid=306";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                            <label for="Signes3">  Décédé</label><br>
                                        </td >
                                    </tr>
                                </table>
                            </details>
                        </section>
                    </DIV>
                    <DIV class="col-md-11" ID="GroupName6Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                        <section class="questions">
                            <details style="width:52%;float:left;">
                                <summary>NOM, PRENOM ET SIGNATURE DU PRESTATAIRE</summary>
                                <table width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                        <center>
                                        <?php 
                                            echo '<span style="font-size:20px; margin:15px;">'.$fullname.'</span>';
                                        ?>
                                        </center>
                                    </tr>
                                    <tr bgcolor="#FEFEFE">
                                        <center>
                                        <?php 
                                            $sig = "SELECT * FROM signatures WHERE client_id='$use_id'";
                                            $retval = mysqli_query($link,$sig);
                                            if(! $retval ){ die('Could not get data: ' . mysqli_error($link)); }              
                                            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                                            {	$sign=$row['signature'];
                                                $z=explode('=', $sign);
                                                $y=$z[1];
                                                $w=explode('&', $y);	
                                                $t=$w[0];
                                                echo '<img style="width:150px; height:49px;border:0px solid #f00; background-color:#fff;" src="../'.$t.'"/>';}                                                 
                                        ?>
                                        </center>
                                    </tr>
                                </table>
                            </details> 
                        </section>
                    </DIV>
                    <IFRAME ID="GroupName7Div" STYLE="display:block;background-color:#FFF; top: 9%; width: 98%; height: 642px;"  onmouseover="autoRefresh(<?php echo $service; ?>)" src="../consultation/tabs-new-consult.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&categorie=<?php echo $categorie; ?>&service=<?php echo $service;?>&uid=<?php echo $use_id; ?>"></IFRAME>
                    <?php
                        ////////////////////////////////////////voucher-numbering//////////////////////////////////////////////////   
                        if(!empty($date)){   
                        $az=mysqli_query ($link,"SELECT DISTINCT voucher_no FROM orders WHERE client_id='$id' AND period='$period' AND date='$date' AND insured=1");		   
                                                    if(!$az)
                                                    { die('Could not Insert data: 8'.mysqli_error($link)); }
                                                        while($rowv = mysqli_fetch_array($az, MYSQLI_ASSOC))
                                                            { $numb=$rowv['voucher_no']; }
                        
                        if($insu=='MUSA')
                        {
                        '<iframe style="position:absolute; border: 1px solid #F00; height: 50px; width: 178px; background-color: #FFF; top:292px; left:500px;" src="../numbering.php?id='.$id.'&date='.$date.'&insu='.$insu.'"></iframe>';
                        }
                        }
                        ////////////////////////////////////////end-of-voucher-numbering//////////////////////////////////////////////////
                    ?>
                    <DIV class="col-md-11" ID="GroupName8Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                        <?php
                            if(isset($_GET['code']) || isset($_POST['code']))
                            {
                                $code=$_GET['code'] or $code=$_POST['code'];
                                $date=$_GET['date'] or $date=$_POST['date'];
                                $period=date("F-Y", strtotime($date));
                                $_SESSION['period']=$period;
                                $service=$_POST['service'] or $service=$_GET['service'];
                                $code=$_POST['client'];
                            $defper = "SELECT DISTINCT client_id, insurance, insurance_code, beneficiary FROM clients WHERE insurance_code='$code' OR client_id='$code' ";
                                    $retvalper = mysqli_query($link,$defper);
                                    if(! $retvalper )
                                        {  die('Could not get data: ' . mysqli_error($link));   }                         
                                    while($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
                                            {
                                        $id=$defrowper['client_id'];
                            echo '<b style="text-transform:uppercase;color:#000;"><center>'.$defrowper['beneficiary'].' - '.$defrowper['insurance_code'].' - ['.$defrowper['insurance'].'] - #'.$id.'</center></b>';
                                        echo'<hr>';				   
                                            echo'<center><table width="98%" class="table table-striped table-hover table-sm table-bordered text-dark" cellspacing="0" cellpadding="0">
                                                        <thead bgcolor="#09c" style="color:#fff;">
                                                        <th>MEDICAMENTS</th>
                                                        <th>Qty</th>						
                                                        <th>Unit Price</th>
                                                        <th colspan="0">Total</th>
                                                        <th colspan="">Consummation Date</th>
                                                        <th colspan="2">Time</th>
                                                        </thead>';						   
                                        $defper = "SELECT * FROM orders WHERE client_id=$id AND type IN ('med','consommable') ORDER BY time DESC ";
                                                        $retvalper = mysqli_query($link,$defper);
                                                        if(! $retvalper )
                                                            {  die('Could not get data: ' . mysqli_error($link));   }                         
                                                            while($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
                                                                        {
                                                    $typ=$defrowper['type'];
                                                    $it=$defrowper['item'];
                                                    $oid=$defrowper['order_id'];		
                                                    echo '<form action="clients.php" method="post">';	
                                                    if($typ=='consommable')
                                                        {
                            $defpe = "SELECT name_consommable,orders.quantity,orders.unityp,order_id,orders.date,orders.time FROM orders,consommables WHERE orders.client_id=$id AND orders.item=consommables.id AND orders.item='$it' AND orders.order_id='$oid' ORDER BY orders.time DESC ";
                            $retvalpe = mysqli_query($link,$defpe);
                                                        if(! $retvalpe )
                                                            {   die('Could not get data: ' . mysqli_error($link));     }                         
                                                            while($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC))
                                                                        {									
                                                                echo'<tr>';
                                                    echo '<td>'.$defrowpe['name_consommable'].'</td>';
                                                    echo'<td class="cent">'.$defrowpe['quantity'].'</td>';
                                                    echo'<td class="cent">'.$defrowpe['unityp'].'</td>';
                                                    $t=$defrowpe['quantity']*$defrowpe['unityp'];
                                                    echo'<td class="cent">'.$t.'</td>'; 
                                                    echo '<input type="hidden" name="order" value="'.$defrowpe['order_id'].'">';
                                                        echo '<input type="hidden" name="client2" value="'.$id.'">';
                                                    echo'<td class="cent">'.$defrowpe['date'].'</td>';
                                                    echo'<td class="cent">'.$defrowpe['time'].'</td>';
                                                    echo'</form>';
                                                    echo '</tr>';
                                                    }
                                                        }
                                                        
                                                    if($typ=='med')
                                                        {
                            $defpe = "SELECT description,orders.quantity,orders.unityp,order_id,orders.date,orders.time FROM orders,products WHERE orders.client_id=$id AND orders.item=products.prod_id AND orders.item='$it' AND orders.order_id='$oid' ORDER BY orders.time DESC ";
                            $retvalpe = mysqli_query($link,$defpe);
                                                        if(! $retvalpe )
                                                            {  die('Could not get data: ' . mysqli_error($link));   }                         
                                                            while($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC))
                                                                        {
                                                    echo'<tr>';
                                                    echo '<td>'.$defrowpe['description'].'</td>';
                                                    echo'<td class="cent">'.$defrowpe['quantity'].'</td>';
                                                    echo'<td class="cent">'.$defrowpe['unityp'].'</td>';
                                                    $t=$defrowpe['quantity']*$defrowpe['unityp'];
                                                    echo'<td class="cent">'.$t.'</td>'; 
                                                    echo '<input type="hidden" name="order" value="'.$defrowpe['order_id'].'">';
                                                        echo '<input type="hidden" name="client2" value="'.$id.'">';
                                                    echo'<td class="cent">'.$defrowpe['date'].'</td>';
                                                    echo'<td class="cent">'.$defrowpe['time'].'</td>';
                                                    echo'</form>';
                                                    echo '</tr>';	
                                                    }
                                                        }
                                                        
                                                    if($typ=='soins' || $typ=='ambulance' || $typ=='consultation' || $typ=='laboratoire' || $typ=='hospitalisation')
                                                                    {
                            $defpe = "SELECT act,orders.quantity,orders.unityp,order_id,orders.date,orders.time FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.item='$it' AND orders.order_id='$oid' ORDER BY orders.time DESC ";
                            $retvalpe = mysqli_query($link,$defpe);
                                                        if(! $retvalpe )
                                                            {   die('Could not get data: ' . mysqli_error($link));    }                         
                                                            while($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC))
                                                                        {		
                                                    echo'<tr>';
                                                    echo '<td>'.$defrowpe['act'].'</td>';
                                                    echo'<td class="cent">'.$defrowpe['quantity'].'</td>';
                                                    echo'<td class="cent">'.$defrowpe['unityp'].'</td>';
                                                    $t=$defrowpe['quantity']*$defrowpe['unityp'];
                                                    echo'<td class="cent">'.$t.'</td>'; 
                                                    echo '<input type="hidden" name="order" value="'.$defrowpe['order_id'].'">';
                                                        echo '<input type="hidden" name="client2" value="'.$id.'">';
                                                    echo'<td class="cent">'.$defrowpe['date'].'</td>';
                                                    echo'<td class="cent">'.$defrowpe['time'].'</td>';
                                                    echo'</form>';
                                                    echo '</tr>';	
                                                    }
                                                        }
                                                        
                                                    if($typ=='TM')
                                                                    {
                            $defpe = "SELECT * FROM orders WHERE client_id=$id AND item='$it' AND order_id='$oid' ORDER BY time DESC ";
                            $retvalpe = mysqli_query($link,$defpe);
                                                        if(! $retvalpe )
                                                            {    die('Could not get data: ' . mysqli_error($link));    }                         
                                                            while($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC))
                                                                        {
                                                    echo'<tr>';
                                                    echo '<td>'.$defrowpe['item'].'</td>';
                                                    echo'<td class="cent">'.$defrowpe['quantity'].'</td>';
                                                    echo'<td class="cent">'.$defrowpe['unityp'].'</td>';
                                                    $t=$defrowpe['quantity']*$defrowpe['unityp'];
                                                    echo'<td class="cent">'.$t.'</td>'; 
                                                    echo '<input type="hidden" name="order" value="'.$defrowpe['order_id'].'">';
                                                        echo '<input type="hidden" name="client2" value="'.$id.'">';
                                                    echo'<td class="cent">'.$defrowpe['date'].'</td>';
                                                    echo'<td class="cent">'.$defrowpe['time'].'</td>';
                                                    echo'</form>';
                                                    echo '</tr>';	
                                                    }
                                                    }
                                                                        }
                                                    echo'</table></center>';
                                            }				 				
                                }				 
                            ?>
                    </DIV>
                </div>
            </div>
        </div>                  
        </div>
        <?php
            }
            else
            {
            header("Location: no.php");
            exit;	
            }
        ?>    
        <script>
            function openCity(evt, cityName) {
            var i, tabcontent, tablinks;
            tabcontent = document.getElementsByClassName("tabcontent");
            for (i = 0; i < tabcontent.length; i++) {
            tabcontent[i].style.display = "none";
            }
            tablinks = document.getElementsByClassName("tablinks");
            for (i = 0; i < tablinks.length; i++) {
            tablinks[i].className = tablinks[i].className.replace(" active", "");
            }
            document.getElementById(cityName).style.display = "block";
            evt.currentTarget.className += " active";
            }
        </script>
        <script>
            function switchVisible() 
            {
            if (document.getElementById('Div1')) 
            {
                if (document.getElementById('Div1').style.display == 'none') 
                {
                    document.getElementById('Div1').style.display = 'block';
                    document.getElementById('Div2').style.display = 'none';
                    document.getElementById('Div3').style.display = 'none';
                    document.getElementById('Div4').style.display = 'block';
                    document.getElementById('Div5').style.display = 'none';
                }
                else 
                {
                    document.getElementById('Div5').style.display = 'block';
                    document.getElementById('Div4').style.display = 'none';
                    document.getElementById('Div3').style.display = 'none';
                    document.getElementById('Div2').style.display = 'none';
                    document.getElementById('Div1').style.display = 'none';
                }
            }                
            }
            function switchVisible1() 
            {
            if (document.getElementById('Div3')) 
            {
            if (document.getElementById('Div3').style.display == 'none') 
            {
            document.getElementById('Div3').style.display = 'block';
            document.getElementById('Div2').style.display = 'none';
            document.getElementById('Div1').style.display = 'block';
            }
            else 
            {
            document.getElementById('Div1').style.display = 'none';
            document.getElementById('Div2').style.display = 'block';
            document.getElementById('Div3').style.display = 'none';
            }
            }                
            }
        </script>
        <SCRIPT>
            function ShowRadioButtonDiv (IdBaseName, NumberOfButtons) {
                for (x=1;x<=NumberOfButtons;x++) {
                    CheckThisButton = IdBaseName + x;
                    ThisDiv = IdBaseName + x +'Div';
                if (document.getElementById(CheckThisButton).checked) {
                    document.getElementById(ThisDiv).style.display = "block";
                    }
                else {
                    document.getElementById(ThisDiv).style.display = "none";
                    }
                }
                return false;
            }
        </SCRIPT>
                <script>
            function openForm() {
            document.getElementById("myForm").style.display = "block";
            }

            function openLabo() {
            document.getElementById("labo").style.display = "block";
            }

            function openRec() {
            document.getElementById("rec").style.display = "block";
            }

            function openInfo() {
            document.getElementById("info").style.display = "block";
            }

            function closeForm() {
            document.getElementById("myForm").style.display = "none";
            }
            function closeLabo() {
            document.getElementById("labo").style.display = "none";
            }
            function closeRec() {
            document.getElementById("rec").style.display = "none";
            }
            function closeInfo() {
            document.getElementById("info").style.display = "none";
            }
        </script>
        <script>
            $(document).ready(function() {

                $('textarea').tokenfield({
                    autocomplete: {
                        source: function(request, response) {
                            jQuery.get('fetch.php', {
                                query: request.term
                            }, function(data) {
                                data = JSON.parse(data);
                                response(data);
                            });
                        },
                        delay: 100
                    }
                });

                $('#search').click(function() {
                    $('#country_name').text($('#search_data').val());
                });

            });
        </script>
        <link rel="stylesheet" type="text/css" href="../auto/jquery-ui.min.css">
        <link rel="stylesheet" type="text/css" href="../auto/bootstrap-tokenfield.min.css">
        <script src="../auto/jquery-ui.min.js"></script>
        <script src="../auto/bootstrap-tokenfield.js"></script>
    </body>        
</html>
