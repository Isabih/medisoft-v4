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
    $defper = "SELECT * FROM patients WHERE insurance_code='$code' OR patient_id='$code' OR beneficiary LIKE'%$code%'  LIMIT 1";
            $retvalper = mysqli_query($link,$defper);
            if(! $retvalper )
            {  die('Could not get data: ' . mysqli_error($link));   }                            
            while($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
                    {  $id=$defrowper['patient_id'];   }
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
                        url: "pcmdata-yellow.php",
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
                                url: "pcmdata-yellow.php",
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
                                url: "pcmdata-yellow.php",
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
                                url: "pcmdata-yellow.php",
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
                            url: "pcmdata-yellow.php",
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
            $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=$pcmid";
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
            $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=$checked";
            $retval_select = mysqli_query($link,$select);
            if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
            if($disabled!=''){
                $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=$disabled";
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
                                $last = "SELECT DISTINCT *  FROM patients WHERE insurance_code='$code' OR client_id='$code'";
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
                                $last = "SELECT * FROM patients WHERE insurance_code='$insurance_code' AND user='$user' ORDER BY patient_id DESC LIMIT 1 ";
                                $retval_last = mysqli_query($link, $last);
                                if (!$retval_last) {
                                    die('Could not get data: ' . mysqli_error($link));
                                }
                                while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
                                    $id = $rowlast['patient_id'];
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

                <div class="card" style="background-color:#eee962; box-shadow:#999 0px 2px 2px 0px; width:25%;float:left;">
                    <!---------------------------REGISTRE D'ENFANT DIV Entry-------------------------------->
                    <FORM STYLE="padding-left:5px"><br>
                        <div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#FFF;"><br>
                            <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName1" ONCLICK="ShowRadioButtonDiv('GroupName', 9)"/>
                            <label for="GroupName1">Rechercher une maladie grave,d'une petit poids </label>
                        </div>
                        
                        <div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;"><br>
                            <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName2" ONCLICK="ShowRadioButtonDiv('GroupName', 9)"/>
                            <label for="GroupName2">rechercher d'une Infection oculaire,l'ictère néonatal</label>
                        </div>
                        
                        <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;"><br>
                            <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName3" ONCLICK="ShowRadioButtonDiv('GroupName', 9)"/>
                            <label for="GroupName3">VIH/SIDA,Diffucltès d'alimentation</label>
                        </div>
                        
                        <div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;"><br>
                            <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName4" ONCLICK="ShowRadioButtonDiv('GroupName', 9)"/>
                            <label for="GroupName4">Evaluer l'allaitement</label>
                        </div>
                        
                        <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;"><br>
                            <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName5" ONCLICK="ShowRadioButtonDiv('GroupName', 9)"/>
                            <label for="GroupName5">Etat vaccinal à jour,Autres problèmes</label>
                        </div>
                        
                        <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
                            <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName6" ONCLICK="ShowRadioButtonDiv('GroupName', 9)"/>
                            <label for="GroupName6"> Conseilller la mère,Quand revenir Immédiatement </label>
                        </div>

                        <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;"><br>
                            <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName7" ONCLICK="ShowRadioButtonDiv('GroupName', 9)"/>
                            <label for="GroupName7">Réfère à,Rendez-vous de suivi,resultats</label>
                        </div>

                        <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
                            <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName8" ONCLICK="ShowRadioButtonDiv('GroupName', 9)"/>
                            <label for="GroupName8">Autre</label>
                        </div>

                        <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;"><br>
                            <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName9" ONCLICK="ShowRadioButtonDiv('GroupName', 9)"/>
                            <label for="GroupName9">Historique</label>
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
                                , Poids: <?php red_input_box($date,$code,307);?>
                                , Temperature: <?php red_input_box($date,$code,308);?> &deg;C 
                                , Tension:<?php red_input_box($date,$code,403);?>
                                </label>&nbsp;<br>
                            <?php
                                if (!empty($code)) {
                            ?>
                                <textarea style="position:relative;top:10px;" col="20" rows="1" id="pcm215" name="215" placeholder="Plaintes....." 
                                onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)">
                                <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=215";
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
                            <details style="width:50%;float:left;">
                                <summary>Rechercher une maladie grave</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                    <td  scope="col">
                                    <input type="checkbox" id="pcm310" name="pcmi310" value=310 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=310";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes1"> Convulsion</label><br>
                                    <input type="checkbox" id="pcm311" name="pcmi311" value=311 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=311";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2">  Incapable de s'alimenter</label><br>
                                    <input type="checkbox" id="pcm312" name="pcmi312" value=312 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=312";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3"> Respiration rapide (≥ 60 resp/min)</label><br>	
                                    <input type="checkbox" id="pcm313" name="pcmi313" value=313 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=313";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4"> Tirage sous-costal grave</label><br>
                                    <input type="checkbox" id="pcm314" name="pcmi314" value=314 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=314";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes5"> Geignement expiratoire</label><br>	
                                    <input type="checkbox" id="pcm315" name="pcmi315" value=315 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=315";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes5">  Movement si stimulation </label><br>	
                                    <input type="checkbox" id="pcm316" name="pcmi316" value=316 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=316";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes5"> Pas de mouvement même à la stimulation </label><br>	
                                    <input type="checkbox" id="pcm317" name="pcmi317" value=317 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=317";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes5"> Température ≥ 37,5 °C</label><br>	
                                    <input type="checkbox" id="pcm318" name="pcmi318" value=318 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=318";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes5"> Température < 35,5 °C</label><br>	
                                    <input type="checkbox" id="pcm319" name="pcmi319" value=319 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=319";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes5">  Rougeur omblical s'étendants à la peau</label><br>	
                                    <input type="checkbox" id="pcm320" name="pcmi320" value=320 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=320";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes5">  pustules cutanées</label><br>	
                                    </td >
                                    </tr>
                                    <tr bgcolor="#FEFEFE">
                                        <td scope="col">
                                        <input type="checkbox" id="pcm321" name="pcmi321" value=321  onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=321";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes5"> Infection bactérienne grave ou maladie grave</label><br>	
                                        <input type="checkbox" id="pcm322" name="pcmi322" value=322  onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=322";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes5"> Infection bactérienne locale</label><br>	
                                        <input type="checkbox" id="pcm323" name="pcmi323" value=323  onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=323";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes5"> Hypothermie modérée</label><br>	
                                        <input type="checkbox" id="pcm324" name="pcmi324" value=324  onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=324";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                        <label for="Signes5"> Infection bactérienne peu probable et pas d'hypothérmie</label><br>	
                                        <br>
                                        </td >
                                    </tr>
                                </table>
                            </details>
                            <details style="width:35%;float:left;">
                                <summary>Recherche d'une petit poids</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                    <td  scope="col">
                                    <label for="Signes2"> Poids actuel</label><br>
                                    <input type="checkbox" id="pcm325" name="pcmi325" value=325 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=325";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2"> < 1500g</label><br>
                                    <input type="checkbox" id="pcm326" name="pcmi326" value=326 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=326";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3"> entre 1500g et 2500g</label><br>	
                                    <input type="checkbox" id="pcm327" name="pcmi327" value=327 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=327";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4"> ≥ 2500g</label><br>
                                    </td >
                                    </tr>
                                    <tr bgcolor="#FEFEFE">
                                    <td  scope="col">
                                    <input type="checkbox" id="pcm328" name="pcmi328" value=328 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=328";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes1"> Trés Petit Poids</label><br>
                                    <input type="checkbox" id="pcm329" name="pcmi329" value=329 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=329";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2">  Petit Poids</label><br>
                                    <input type="checkbox" id="pcm330" name="pcmi330" value=330 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=330";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3"> Pas de Petit Poids</label><br>	
                                    </td >
                                    </tr>
                                </table>
                            </details>  
                        </section>
                    </DIV>
                    <DIV class="col-md-11" ID="GroupName2Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                        <section class="questions">
                            <details style="width:52%;float:left;">
                                <summary>Recherche d'une Infection oculaire</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                    <td  scope="col">
                                    <input type="checkbox" id="pcm331" name="pcmi331" value=331 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=331";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2"> Yeux anflés</label><br>
                                    <input type="checkbox" id="pcm332" name="pcmi332" value=332 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=332";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2"> Yeux pulerents</label><br>
                                    <input type="checkbox" id="pcm333" name="pcmi333" value=333 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=333";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3">Pas d'Yeux enflés ni pulurents</label><br>	
                                    </td >
                                    </tr>
                                    <tr bgcolor="#FEFEFE">
                                    <td  scope="col">
                                    <input type="checkbox" id="pcm334" name="pcmi334" value=334 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=334";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes1"> Gonococcie Oculaire Probable </label><br>
                                    <input type="checkbox" id="pcm335" name="pcmi335" value=335 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=335";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2">  Conjoctivite</label><br>
                                    <input type="checkbox" id="pcm336" name="pcmi336" value=336 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=336";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3"> Pas d'infection occulaire</label><br>	
                                    </td >
                                    </tr>
                                </table>
                            </details>
                            <details style="width:32%;float:left;">
                                <summary>Rechercher l'ictère néonatal</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                    <td  scope="col">
                                    <label for="Signes2"> Quand la jaunisse a-t-elle apparu?</label><br>
                                    <input type="checkbox" id="pcm337" name="pcmi337" value=337 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=337";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2"> < 24h de vie</label><br>
                                    <input type="checkbox" id="pcm338" name="pcmi338" value=338 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=338";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3"> > 24 h de vie</label><br>	
                                    <input type="checkbox" id="pcm339" name="pcmi339" value=339 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=339";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3">mains & pieds</label><br>
                                    </td >
                                    </tr>
                                    <tr bgcolor="#FEFEFE">
                                    <td  scope="col">
                                    <input type="checkbox" id="pcm340" name="pcmi340" value=340 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=340";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes1"> Ictère grave </label><br>
                                    <input type="checkbox" id="pcm341" name="pcmi341" value=341 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=341";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2"> Ictère</label><br>
                                    <input type="checkbox" id="pcm342" name="pcmi342" value=342 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=342";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3"> Pas d'Ictère</label><br>	
                                    </td >
                                    </tr>
                                </table>
                            </details>  
                        </section>
                    </DIV>
                    <DIV class="col-md-11" ID="GroupName3Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                        <section class="questions">
                            <details style="width:40%;float:left;">
                                <summary>VIH/SIDA</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                    <td  scope="col">
                                    <input type="checkbox" id="pcm343" name="pcmi343" value=343 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=343";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2"> Mère et/ou Père séropositif</label><br>
                                    <input type="checkbox" id="pcm344" name="pcmi344" value=344 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=344";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2"> Sérologie des 2 parents inconue</label><br>
                                    <input type="checkbox" id="pcm345" name="pcmi345" value=345 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=345";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3">Un parent séronégatif, l'autre Inconnu</label><br>
                                    <input type="checkbox" id="pcm346" name="pcmi346" value=346 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=346";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3">Sérologie des 2 parents négative</label><br>	
                                    </td >
                                    </tr>
                                    <tr bgcolor="#FEFEFE">
                                    <td  scope="col">
                                    <input type="checkbox" id="pcm347" name="pcmi347" value=347 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=347";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes1"> Transmission VIH Possible </label><br>
                                    <input type="checkbox" id="pcm348" name="pcmi348" value=348 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=348";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2"> Transmisssion VIH Probable</label><br>
                                    <input type="checkbox" id="pcm349" name="pcmi349" value=349 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=349";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3"> Transmission VIH Peu Probable</label><br>	
                                    </td >
                                    </tr>
                                </table>
                            </details>
                            <details style="width:45%;float:left;">
                                <summary>Diffucltès d'alimentation </summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                    <td  scope="col">
                                    <input type="checkbox" id="pcm350" name="pcmi350" value=350 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=350";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2">  Incapable de se nourrir </label><br>
                                    <input type="checkbox" id="pcm351" name="pcmi351" value=351 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=351";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2">  Incapable de têter</label><br>
                                    <input type="checkbox" id="pcm352" name="pcmi352" value=352 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=352";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3">Mauvaise prise de sein</label><br>
                                    <input type="checkbox" id="pcm353" name="pcmi353" value=353 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=353";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3">Pas de succion </label><br>
                                    <input type="checkbox" id="pcm354" name="pcmi354" value=354 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=354";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3">Succion non efficace</label><br>
                                    <input type="checkbox" id="pcm355" name="pcmi355" value=355 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=355";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3"> Reçoit d'autres aliments ou liquides Observer dans la bouche</label><br>
                                    <input type="checkbox" id="pcm356" name="pcmi356" value=356 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=356";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3"> Muguet</label><br>
                                    <input type="checkbox" id="pcm357" name="pcmi357" value=357 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=357";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3">Malformation au niveau dela bouche (bec de lièvre,...)</label><br>	
                                    </td >
                                    </tr>
                                    <tr bgcolor="#FEFEFE">
                                    <td  scope="col">
                                    <input type="checkbox" id="pcm358" name="pcmi358" value=358 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=358";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes1">  Maladie ou infection bactérienne grave </label><br>
                                    <input type="checkbox" id="pcm359" name="pcmi359" value=359 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=359";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2"> Problème d'alimentation </label><br>
                                    <input type="checkbox" id="pcm360" name="pcmi360" value=360 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=360";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3"> Pas de problème d'alimentation </label><br>	
                                    </td >
                                    </tr>
                                </table>
                            </details>
                        </section>
                    </DIV>                        
                    <DIV class="col-md-11" ID="GroupName4Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                        <section class="questions">
                            <details style="width:42%;float:left;">
                                <summary>Evaluer l'allaitement</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                    <td  scope="col" colspan="2">
                                    <input type="checkbox" id="pcm361" name="pcmi361" value=361 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=361";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes1"> Le menton touche le sein</label><br>
                                    <input type="checkbox" id="pcm362" name="pcmi362" value=362 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=362";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2"> La bouche grandement ouverte </label><br>
                                    <input type="checkbox" id="pcm363" name="pcmi363" value=363 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=363";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3">  lèvre inférieur éversée vers l'exterieur</label><br>	
                                    <input type="checkbox" id="pcm364" name="pcmi364" value=364 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=364";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4"> L'aréole plus visible au dessus qu'au dessous</label><br>	
                                    </td >
                                    </tr>
                                    <tr bgcolor="#FEFEFE">
                                    <td>
                                    <label for="Signes2"> Prise de sein </label><br>
                                    <input type="checkbox" style="float:left;margin-let:5px;" id="pcm365" name="pcmi365" value=365  onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=365";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3" style="float:left;margin-left:5px;">  Bonne </label> 
                                    <input type="checkbox" style="float:left;margin-let:5px;" id="pcm366" name="pcmi366" value=366  onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=366";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3" style="float:left;margin-left:5px;"> Mauvaise </label>
                                    <input type="checkbox" style="float:left;margin-let:5px;" id="pcm367" name="pcmi367" value=367  onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=367";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3" style="float:left;margin-left:5px;">  Pas du tout</label> <br> <br>
                                    <label for="Signes2">Succion </label><br>
                                    <input type="checkbox" style="float:left;margin-let:5px;" id="pcm368" name="pcmi368" value=368  onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=368";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3" style="float:left;margin-left:5px;">  Efficace   </label> 
                                    <input type="checkbox" style="float:left;margin-let:5px;" id="pcm369" name="pcmi369" value=369  onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=369";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3" style="float:left;margin-left:5px;"> Non-Efficace   </label>
                                    <input type="checkbox" style="float:left;margin-let:5px;" id="pcm370" name="pcmi370" value=370  onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=370";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3" style="float:left;margin-left:5px;">  Pas du tout</label> <br> <br>
                                    </td>
                                    </tr>
                                </table>
                            </details>
                        </section>
                    </DIV>
                    <DIV class="col-md-11" ID="GroupName5Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                        <section class="questions">
                            <details style="width:32%;float:left;">
                                <summary>Etat vaccinal à jour </summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                <tr bgcolor="#FFF">
                                    <td  scope="col" colspan="2">
                                    <input type="checkbox" id="pcm371" name="pcmi371" value=371 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=371";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes1"> BCG</label><br>
                                    <input type="checkbox" id="pcm372" name="pcmi372" value=372 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=372";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2">  Polio  0 </label><br>
                                    </td >
                                    </tr>
                                    <tr bgcolor="#FEFEFE">
                                    <td  scope="col">
                                    <input type="checkbox" id="pcm373" name="pcmi373" value=373 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=373";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes1"> Vaccination pas à jour</label><br>
                                    </td >
                                    </tr>
                                </table>
                            </details>
                            <details style="width:32%;float:left;">
                                <summary>Autres problèmes</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                    <input type="text" size="50" id="pcm374" name="374" placeholder="Autre Probleme..." onchange="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,true)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=374";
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
                    <DIV class="col-md-11" ID="GroupName6Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                        <section class="questions">
                            <details style="width:32%;float:left;">
                                <summary>Conseils à la mère ou tuteur</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                    <td  scope="col" rowspan="2">
                                    <input type="checkbox" id="pcm375" name="pcmi375" value=375 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=375";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes1"> Allaitement</label><br>
                                    <input type="checkbox" id="pcm376" name="pcmi376" value=376 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=376";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2"> Garde le nouveau-é à</label><br>
                                    <input type="checkbox" id="pcm377" name="pcmi377" value=377 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=377";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3">  Espacement des naissances </label><br>	
                                    <input type="checkbox" id="pcm378" name="pcmi378" value=378 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=378";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4"> Soins du nouveau-né à domicile</label><br>
                                    <input type="checkbox" id="pcm379" name="pcmi379" value=379 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=379";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes5">  Quand revenir</label><br>	
                                    </td >
                                    </tr>
                                    <tr bgcolor="#FEFEFE">

                                    </tr>
                                </table>
                            </details>
                            <details style="width:32%;float:left;">
                                <summary>Quand revenir immédiatement</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                    <td  scope="col" rowspan="2">
                                    <input type="checkbox" id="pcm380" name="pcmi380" value=380 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=380";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes1">S'alimente difficilement </label><br>
                                    <input type="checkbox" id="pcm381" name="pcmi381" value=381 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=381";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2"> Devient plus malade</label><br>
                                    <input type="checkbox" id="pcm382" name="pcmi382" value=382 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=382";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3"> Dèveloppe de la fièvre</label><br>	
                                    <input type="checkbox" id="pcm383" name="pcmi383" value=383 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=383";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4"> Respire rapidement</label><br>
                                    <input type="checkbox" id="pcm384" name="pcmi384" value=384 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=384";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4"> Respire Léthargique</label><br>
                                    <input type="checkbox" id="pcm385" name="pcmi385" value=385 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=385";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes5"> Respiration difficile</label><br>		
                                    <input type="checkbox" id="pcm386" name="pcmi386" value=386 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=386";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes5">  L'abdomen semble froid</label><br>		
                                    </td >
                                    </tr>
                                    <tr bgcolor="#FEFEFE">

                                    </tr>
                                </table>
                            </details>  

                        </section>
                    </DIV>
                    <DIV class="col-md-11" ID="GroupName7Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                        <section class="questions">
                            <details style="width:27%;float:left;">
                                <summary>Référé à</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                <input type="text" size="38" id="pcm387" name="387" placeholder="Reference..." onchange="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,true)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=387";
                                        $retval_select = mysqli_query($link,$select);
                                        // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                        if($qry_ret=mysqli_num_rows($retval_select)>0){ while($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)){echo 'value="'.$rowselect['comment'].'"'; }}
                                            ?>/>
                                </table>
                            </details>
                            <details style="width:30%;float:left;">
                                <summary>Rendez-vous de suivi (date)</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                    <input type="date" size="6" placeholder="Enter Date" id="pcm388" name="388" onchange="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,true)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=388";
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
                            <summary>Fait le (date):<input type="date" size="6" placeholder="Enter Date" id="pcm389" name="389" onchange="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,true)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=389";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ while($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)){echo 'value="'.$rowselect['comment'].'"'; }}
                                    ?>/>
                                    resultats</summary>
                                <table style="font-size:13px; margin:15px;" width="94%" border="1" cellspacing="0" cellpadding="0">	
                                    <tr bgcolor="#FFF">
                                    <td  scope="col" rowspan="2">
                                    <input type="checkbox" id="pcm390" name="pcmi390" value=390 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=390";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes1">  Amélioré</label><br>
                                    <input type="checkbox" id="pcm391" name="pcmi391" value=391 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=391";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes2"> Détélioré</label><br>
                                    <input type="checkbox" id="pcm392" name="pcmi392" value=392 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=392";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes3">  Stationaire </label><br>	
                                    <input type="checkbox" id="pcm393" name="pcmi393" value=393 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=393";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes4"> Non documenté</label><br>
                                    <input type="checkbox" id="pcm394" name="pcmi394" value=394 onclick="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,false)" <?php $select = "SELECT * FROM evaluations_yellow WHERE client_id='$code' AND date='$date' AND pcmid=394";
                                $retval_select = mysqli_query($link,$select);
                                // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                                if($qry_ret=mysqli_num_rows($retval_select)>0){ echo 'checked'; }
                                    ?>>
                                    <label for="Signes5">  Décédé</label><br>	
                                    </td >
                                    </tr>
                                    <tr bgcolor="#FEFEFE">

                                    </tr>
                                </table>
                            </details>  
                        </section>
                    </DIV>
                    <IFRAME ID="GroupName8Div" STYLE="display:block;background-color:#FFF; top: 9%; width: 98%; height: 642px;"  onmouseover="autoRefresh(<?php echo $service; ?>)" src="../consultation/tabs-new-consult.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&categorie=<?php echo $categorie; ?>&service=<?php echo $service;?>&uid=<?php echo $use_id; ?>"></IFRAME>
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
                    <DIV class="col-md-11" ID="GroupName9Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                        <?php
                            if(isset($_GET['code']) || isset($_POST['code']))
                            {
                                $code=$_GET['code'] or $code=$_POST['code'];
                                $date=$_GET['date'] or $date=$_POST['date'];
                                $period=date("F-Y", strtotime($date));
                                $_SESSION['period']=$period;
                                $service=$_POST['service'] or $service=$_GET['service'];
                                $code=$_POST['client'];
                            $defper = "SELECT DISTINCT patient_id, insurance, insurance_code, beneficiary FROM patients WHERE insurance_code='$code' OR patient_id='$code' ";
                                    $retvalper = mysqli_query($link,$defper);
                                    if(! $retvalper )
                                        {  die('Could not get data: ' . mysqli_error($link));   }                         
                                    while($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
                                            {
                                        $id=$defrowper['patient_id'];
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
    </body>        
</html>