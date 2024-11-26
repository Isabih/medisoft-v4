<?php 
    include('../link.php');
?>
<?php
    error_reporting(E_ERROR | E_PARSE);
    session_start();
    if(!$_SESSION['valid_user']){
        header("Location: ../login.php");
        exit;
    } 
    ////////////////////////
    $idletime=900;
    if(isset($_SESSION['timeout'])){
        $session_life = time() - $_SESSION['timeout'];
        if($session_life > $idletime){
            header("Location: ../logout.php");
        }
    }
    $_SESSION['timeout'] = time();	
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
                $service1='IPD';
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
        <script src="../auto/jquery.min.js"></script>        
        <script src="../auto/bootstrap.min.js"></script>
        <link href="../css.css" rel="stylesheet" type="text/css" media="screen" />
        <link rel="icon" type="image/png" sizes="16x16" href="../img/favicon-16x16.png">
        <script type="text/javascript" src="../path_to/jquery.leanModal.min.js"></script>
        <meta http-equiv="refresh" content="">
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <script type="text/javascript" src="../highslide/highslide-with-html.js"></script>
        <link rel="stylesheet" type="text/css" href="../highslide/highslide.css" />    
        <!-- Custom CSS -->
        <link href="../dist/css/select2.min.css" rel="stylesheet" />
        <script src="../dist/js/select2.min.js"></script>
        <link href="../dist/css/style.min.css" rel="stylesheet">
        <link href="../accordion.css" rel="stylesheet" type="text/css" media="screen" />
        <title> .::CONSULTATION::. </title>    
        <script type="text/javascript">
            hs.graphicsDir = 'highslide/graphics/';
            hs.outlineType = 'rounded-white';
            hs.wrapperClassName = 'draggable-header';
            $(document).ready(function() {
                $('.js-example-basic-single').select2();
            });
        </script>    
        <style>
            .blink{
                animation:blinkingText 1.2s infinite;
            }
            @keyframes blinkingText{
                0%{background-color:#ff0;}
                49%{background-color:#ff0;}
                60%{background-color:transparent;}
                99%{background-color:transparent;}
                100%{background-color:#ff0;}
            }
            #bg {
                position: fixed; 
                top: 0; 
                left: 0; 
                
                /* Preserve aspet ratio */
                min-width: 100%;
                min-height: 100%;
                max-width: 100%;
                max-height: 100%;
            }
            
            #lean_overlay {
                position: fixed;
                z-index:100;
                top: 0px;
                left: 0px;
                height:100%;
                width:100%;
                background: #000;
                display: none;
            }
            /* Button used to open the contact form - fixed at the bottom of the page */
            .receipt-button {
                background-color: #555;
                color: white;
                padding: 6px 10px;
                border: none;
                cursor: pointer;
                opacity: 0.8;
                position: fixed;
                /* bottom: 23px; */
                /* right: 28px; */
                width: 18%;
            }
            
            .labo-button {
                background-color: #555;
                color: white;
                padding: 6px 10px;
                border: none;
                cursor: pointer;
                opacity: 0.8;
                position: fixed;
                left:48%;
                /* bottom: 23px; */
                /* right: 28px; */
                width: 18%;
            }
            .info-button {
                background-color: #555;
                color: white;
                padding: 6px 10px;
                border: none;
                cursor: pointer;
                opacity: 0.8;
                position: fixed;
                left:48%;
                /* bottom: 23px; */
                /* right: 28px; */
                width: 18%;
            }
            /* The popup form - hidden by default */
            .form-popup {
                display: none;
                position: absolute;
                width: 60%;
                bottom: 0;
                right: 15px;
                border: 0px solid #f1f1f1;
                z-index: 9;
            }
            .form-popup1 {
                display: none;
                position: absolute;
                width: 60%;
                bottom: 0;
                right: 15px;
                border: 0px solid #f1f1f1;
                z-index: 9;
            }
            .form-popup2 {
                display: none;
                position: absolute;
                width: 60%;
                bottom: 0;
                right: 15px;
                border: 0px solid #f1f1f1;
                z-index: 9;
            }
            .form-info {
                display: none;
                position: absolute;
                width: 60%;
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
            }
            
            /* Full-width input fields */
            .form-container input[type=text], .form-container input[type=password] {
                width: 100%;
                padding: 15px;
                margin: 5px 0 22px 0;
                border: none;
                background: #f1f1f1;
            }
            
            /* When the inputs get focus, do something */
            .form-container input[type=text]:focus, .form-container input[type=password]:focus {
                background-color: #ddd;
                outline: none;
            }
            
            /* Set a style for the submit/login button */
            .form-container .btn {
                background-color: #04AA6D;
                color: white;
                padding: 16px 20px;
                border: none;
                cursor: pointer;
                width: 100%;
                margin-bottom:10px;
                opacity: 0.8; 
            }
            
            /* Add a red background color to the cancel button */
            .form-container .cancel {
                background-color: red;
            }
            
            .button1 {
                border:hidden;
                display: inline-block;
                border-radius: 4px;
                background-color:#069;
                color: #FFFFFF;
                text-align: center;
                font-size: 16px;
                padding: 0 7px;
                width: auto;
                transition: all 0.5s;
                cursor: pointer;
                margin: 2px;
            }
            .button1 span {
                cursor: pointer;
                display: inline-block;
                position: relative;
                transition: 0.5s;
            }
            .button1 span:after {
                content: 'Ok';
                position: absolute;
                opacity: 0;
                top: 0;
                right: -20px;
                transition: 0.5s;
            }
            .button1:hover span {
                /* padding-right: 25px; */
            }
            .button1:hover span:after {
                opacity: 1;
                right: 0;
            }
            /* Add some hover effects to buttons */
            .form-container .btn:hover, .open-button:hover {
                opacity: 1;
            }
            
            .button {
                border:hidden;
                display: inline-block;
                border-radius: 4px;
                background-color:#FFF;
                color: #000;  
                text-align:left;
                font-size: 16px;
                padding: 0px;
                width: 500px;
                transition: all 0.5s;
                cursor: pointer;
                margin: 2px;
            }
        </style>
        <script src="../js/jquery.js"></script>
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
            
            function getVote1(int,id,date,insu) {
                if (window.XMLHttpRequest) {
                    // code for IE7+, Firefox, Chrome, Opera, Safari
                    xmlhttp=new XMLHttpRequest();
                } else {  // code for IE6, IE5
                    xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
                }
                xmlhttp.onreadystatechange=function() {
                    if (xmlhttp.readyState==4 && xmlhttp.status==200) {
                        document.getElementById("poll1").innerHTML=xmlhttp.responseText;
                    }
                }
                xmlhttp.open("GET","find_diag.php?product="+int+"&id="+id+"&date="+date+"&insu="+insu,true);
                xmlhttp.send();
            }
        </script>
        <script>
            function autoRefresh(service) {	
                var x = 1;
                $.ajax({		 		
                    url: "co-waiting-list.php",
                    type: "GET",
                    data: "service="+service,
                    success: function (data) {
                        $("#form_output").html(data);
                        console.log(data);
                    },
                    error: function (jXHR, textStatus, errorThrown) {
                        alert(errorThrown);
                    }
                }); // AJAX Get Jquery statment   
            }
            function run(service,id,date) {	
                window.location="consultation.php?service="+service+"&code="+id+"&date="+date;
            }	
            
            function checkthis(type,date,value,name,client,comment){
                if(type=='text' || type=='textarea' || type=='date' || type=='select-one'){
                    $.ajax({		 		
                        url: "pcmdata_old.php",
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
                                url: "pcmdata_old.php",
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
                                url: "pcmdata_old.php",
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
                                url: "pcmdata_old.php",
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
                                url: "pcmdata_old.php",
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
        <?php
            function check_box($checked,$disabled,$code,$date){
                $clt = json_decode(file_get_contents('../../database/opd.json'));
                $chck='opd'.$checked;
                $disbl='opd'.$disabled;

                include('../link.php');
                echo'<input type="checkbox" id="pcm'.$checked.'" name="pcmi'.$checked.'" value="'.$checked.'" 
                onclick="checkthis(this.type,'.date('Ymd',strtotime($date)).',this.value,this.name,'.$code.',false)"';
                foreach($clt as $opd):
                    foreach($opd->items->opd->$chck as $chked){

                        if( $opd->client_id== $code && $chked->indicator_id== $checked  
                            && $chked->date== $date &&
                            ($chked->status== '' || $chked->status== 'undeleted' )
                        ){
                            echo 'checked';
                        }
                    }
                    foreach($opd->items->opd->$disbl as $dsabl){

                        if( $opd->client_id== $code && $dsabl->indicator_id== $disabled  
                            && $dsabl->date== $date &&
                            ($dsabl->status== '' || $dsabl->status== 'undeleted' )
                        ){
                            echo 'disabled'; 
                        }
                    }
                endforeach;
                echo'>';
            }

            function input_box($ind_id,$code,$date){
                $clt = json_decode(file_get_contents('../../database/opd.json'));
                $indic='opd'.$ind_id;
                echo' <input type="text" size="1" id="pcm'.$ind_id.'" name="'.$ind_id.'" 
                onchange="checkthis(this.type,'.date('Ymd',strtotime($date)).' ,this.value,this.name,'.$code.',false)"'; 
                foreach($clt as $opd):
                    foreach($opd->items->opd->$indic as $inpt){
                        if( $opd->client_id== $code && $inpt->indicator_id== $ind_id 
                            && $inpt->date== $date &&
                            ($inpt->status== '' || $inpt->status== 'undeleted' )
                        ){
                            echo 'value="'.$inpt->value.'"';
                        }
                    }
                endforeach;
                echo'/>';
            }

            function plaintes($date,$code,$ind_id){
                include('../link.php');

                echo' <textarea style="position:relative;top:10px;width;100px;" col="20" rows="1" id="pcm'.$ind_id.'" name="'.$ind_id.'" value="'.$ind_id.'" placeholder="Plaintes....." onchange="checkthis(this.type,'.date('Ymd',strtotime($date)).',this.value,this.name,'.$code.',true)">'; 
                $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=$ind_id";
                $retval_select = mysqli_query($link,$select);
                if($qry_ret=mysqli_num_rows($retval_select)>0){ while($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC))
                {echo $rowselect['comment']; }}
                echo'</textarea>';
            }
        ?> 
    </head>
    <body>
        <?php
            
        ?>
        <img src="../img/31.jpg" id="bg" alt="">
        <?php  include('../menu/menu.php'); ?>
            <div class="form-group row"  style="width: 98%; margin-top:65px;"> 
                <div class="col-md-12" style="top:3%;background-color:#EFEFEF;border:1px solid #000;left:1%" >
                    <div class="form-group row" style="margin:5px; box-shadow:#999 0px 0px 0px 0px; width:100%;">
                        <!---------------------------umwirondoro--------------------------------->
                        <div class="card-header"  style="width:97%;background-color:#6be3e9;box-shadow:#999 0px 2px 2px 0px;">
                            <?php
                            
                                if(isset($_GET['code']) || isset($_POST['code']))
                                {
                                    // ========Mustapha code================
                                        // require('../pcmi/pcmi.class.php');
                                        $cashFile ='../../database'.DIRECTORY_SEPARATOR.'opd.json';
                                        // $data = array(); 
                                    //======================================
                                    $code=$_GET['code'] or $code=$_POST['code'];
                                    $date=$_GET['date'] or $date=$_POST['date'];
                                    $period=date("F-Y", strtotime($date));
                                    $_SESSION['period']=$period;
                                    $service=$_POST['service'] or $service=$_GET['service'];
                                    $last = "SELECT DISTINCT client_id,sex,age,CURDATE(),TIMESTAMPDIFF(YEAR,age,CURDATE()) AS agee,
                                    insurance_code,categorie,beneficiary,insurance,department_aff,chef,famille,village,cellule,sector
                                    FROM clients WHERE insurance_code='$code' OR client_id='$code'";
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
                                        $sex=$rowlast['sex'];
                                        $agedatezz=$rowlast['age'];
                                        $bene=$rowlast['beneficiary'];
                                        $cat=$rowlast['categorie'];
                                        $age=$rowlast['age'];
                                        $agedate=$rowlast['age'];
                                        $insurance_code=$rowlast['insurance_code'];
                                        $chef=$rowlast['chef'];
                                        $sector2=$rowlast['sector'];
                                            $defper7 = "SELECT section FROM sector WHERE sector_code=$sector2";
                                            $retvalper7 = mysqli_query($link, $defper7);
                                            if (!$retvalper7) {	die('Could not get data: ' . mysqli_error($link));	}
                                            while ($rowlast7 = mysqli_fetch_array($retvalper7, MYSQLI_ASSOC)) {
                                                $sector=$rowlast7['section'];
                                            }
                                        $cellule=$rowlast['cellule'];
                                        $village=$rowlast['village'];
                                        $famile=$rowlast['famille'];
                                        $insurance=$rowlast['insurance'];
                                        $dep=$rowlast['department_aff'];
                                        echo '<b>&nbsp;<font size="4">'.ucfirst($rowlast['beneficiary']).'&nbsp;&nbsp;---</b>';

                                        break;		             
                                    }
                                    if (empty($id))
                                    {
                                        header("Location: ../home.php");
                                        exit;
                                    }
                                    $time = date('Y-m-d H:i:s');
                                        
                                    if(file_exists($cashFile)){
                                        
                                        $info=[["time"=>$time,"day"=>$today,"period"=>$period,"checked"=>0,"verified"=>0,"done"=>0,"served"=>0,"voucher_no"=>0,"service"=>$service]];
                                        $ve=['medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>[]];
                                        $de=['informations'=>$info,'musa_tm'=>[],'opd'=>[],'pcmi_white'=>[],'pcmi_red'=>[],'pcmi_yellow'=>[],'diagnostic'=>[],'medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>[],'verification'=>$ve];
                                        $data=["client_id"=> $id,"day"=>$today,"insurance"=>$insurance,"chef"=>$chef,"bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,"sex"=>$sex,"sector"=>$sector,"cellule"=>$cellule,"village"=>$village,
                                        "age"=>$age,"cat"=>$cat,"dep"=>$dep,'last_served'=>$today,'items'=>$de];
                                        
                                        $pcmi = new Pcmi('../../database/opd.json');
                                        
                                        $pcmi->insertNewClient($data);
                                        
                                    }else{
                                        $info=[["time"=>$time,"day"=>$today,"period"=>$period,"checked"=>0,"verified"=>0,"done"=>0,"served"=>0,"service"=>$service]];
                                        $ve=['medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>[]];
                                        $de=['informations'=>$info,'musa_tm'=>[],'opd'=>[],'pcmi_white'=>[],'pcmi_red'=>[],'pcmi_yellow'=>[],'diagnostic'=>[],'medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>[],'verification'=>$ve];
                                        $data[]=["id"=>1,"client_id"=> $id,"day"=>$today,"insurance"=>$insurance,"chef"=>$chef,"bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,"sex"=>$sex,"sector"=>$sector,"cellule"=>$cellule,"village"=>$village,
                                        "age"=>$age,"cat"=>$cat,"dep"=>$dep,'last_served'=>$today,'items'=>$de];
                                        $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
                                        $fh = fopen($cashFile, 'w');
                                        fwrite($fh,$json);
                                        fclose($fh);
                                        echo $json;
                                    }
                                }
                            ?>
                            <label>
                                <b><i>CODE:&nbsp;</i>
                                <font color="#FF0000"><?= $id?></font></b>&nbsp;---&nbsp;<i>
                                <?= $date?></i>,&nbsp;&nbsp;&nbsp;
                                Age: <?php if(!empty($id)){$year=strtotime(date('Y-m-d')); echo round(($year-strtotime($agedatezz))/60/60/24/30/12,0);}?>&nbsp;ans,&nbsp;&nbsp;&nbsp;  
                                Sexe: <?= $sex;?>,&nbsp;&nbsp;&nbsp; 
                                Poids: <?= input_box(7,$code,$date); ?>, &nbsp;&nbsp;&nbsp; 
                                NC: <?= check_box(2,3,$code,$date)?>,  
                                AC: <?= check_box(3,2,$code,$date)?>,&nbsp;&nbsp;&nbsp;  
                                Taille:<?= input_box(8,$code,$date); ?>, 
                                Temperature: <?= input_box(37,$code,$date); ?> &deg;C, 
                                Tension:<?= input_box(403,$code,$date); ?>&nbsp;,
                                Transferée par CHW: 
                                Oui <?= check_box(1,'',$code,$date);?>
                                <!-- No <?= check_box(01,'',$code,$date);?> -->
                                
                                </form>
                            </label>
                            <a style="color:green; float:right;" href="../orderdelete-co.php?id=<?= $id; ?>&date=<?= $date; ?>" onmouseover="getVote(this.value,<?= $id; ?>,<?= date('Ymd',strtotime($date)); ?>,<?= $service; ?>)" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
                                <img src="../img/edit1.png" width="20" height="20" /><strong>Edit</strong>
                            </a>
                            <div id="poll-no-need"></div>
                            <?php if(!empty($code)){ ?>
                                <div style="width;100px !important;">
                                <?= plaintes($date,$code,9);?>
                                <!-- <textarea style="position:relative;top:10px;width;100px;" col="20" rows="1" id="pcm9" name="9" value="9" placeholder="Plaintes....." onchange="checkthis(this.type,<?= date('Ymd',strtotime($date)); ?>,this.value,this.name,<?= $code;?>,true)"><?php $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=9";
                                    $retval_select = mysqli_query($link,$select);
                                    if($qry_ret=mysqli_num_rows($retval_select)>0){ while($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)){echo $rowselect['comment']; }}?>
                                    </textarea>-->
                                </div> 
                            <?php } ?>
                        </div>
                        <!---------------------------umwirondoro--------------------------------->
                    </div> 
                    <!---------------------------CONSULTATION-------------------------------->
                    
                    <div class="card" style="box-shadow:#999 0px 2px 2px 0px; width:25%;float:left;"><br>
                        <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
                            <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName1" ONCLICK="ShowRadioButtonDiv('GroupName', 10)"/>
                            <label for="GroupName1">Dépistage TB, TB Screening </label>
                        </div>                        
                        <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
                            <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName2" ONCLICK="ShowRadioButtonDiv('GroupName', 10)"/>
                            <label for="GroupName2">Dépistage VIH /HIV Screening </label>
                        </div>
                        <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
                            <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName3" ONCLICK="ShowRadioButtonDiv('GroupName', 10)"/>
                            <label for="GroupName3">Dépistage IST,IST SCREENING</label>
                        </div>
                        <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
                            <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName4" ONCLICK="ShowRadioButtonDiv('GroupName', 10)"/>
                            <label for="GroupName4">Depistage NCDs/Screening NCDs</label>
                        </div> 
                        <div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;"><br>
                            <INPUT TYPE="radio" style="visibility:hidden;" NAME="RadioGroupName" ID="GroupName" ONCLICK="ShowRadioButtonDiv('GroupName', 10)"/>
                            <label for="GroupName"> History of fever within 48hours <br>
                            O= Oui <?= check_box(35,'',$code,$date);?> <br>
                            N= Non <?= check_box(36,'',$code,$date);?>
                                </label>
                        </div>
                        <div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;"><br>
                            <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName5" ONCLICK="ShowRadioButtonDiv('GroupName', 10)"/>
                            <label for="GroupName5">Statut d'enregistrement,Etat Gravidique <br>
                                Resultat Ex Parasitologique (TDR ou GE)
                            </label>
                        </div>
                        <div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#FFF;"><br>
                            <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName6" ONCLICK="ShowRadioButtonDiv('GroupName', 10)"/>
                            <label for="GroupName6">Diagnostics</label>
                        </div>
                        <div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;"><br>
                            <INPUT TYPE="radio" style="visibility:hidden;" NAME="RadioGroupName" ID="GroupName" ONCLICK="ShowRadioButtonDiv('GroupName', 10)"/>
                            <label for="GroupName">Résultats outcome[A 
                                <?= check_box(21,'',$code,$date);?>, H 
                                <?= check_box(22,'',$code,$date);?>, R 
                                <?= check_box(23,'',$code,$date);?>, C 
                                <?= check_box(24,'',$code,$date);?>, D 
                                <?= check_box(25,'',$code,$date);?>]
                            </label>
                        </div>
                        <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;"><br>
                            <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName7" ONCLICK="ShowRadioButtonDiv('GroupName', 10)"/>
                            <label for="GroupName7">Autre</label>
                        </div>
                        <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
                            <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName8" ONCLICK="ShowRadioButtonDiv('GroupName', 10)"/>
                            <label for="GroupName8">Historique</label>
                        </div>
                        <br>
                    </div>
                    <div class="card" style="box-shadow:#999 0px 2px 2px 0px; width:70%;left:2%; ">
                        <DIV class="col-md-11" ID="GroupName1Div" STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
                            <section class="questions">
                                <details style="width:40%;float:left;">
                                    <summary> 
                                        Dépistage TB, TB Screening <br> Y =Presumptive TB
                                        <?= check_box(26,'',$code,$date);?> <br>
                                        N = not presumptive
                                        <?= check_box(27,'',$code,$date);?>
                                    </summary>
                                </details>
                            </section>
                            <br><br><br><br><br><br>
                            <iframe style=" overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 12%; width: 98%; height: 275px;" src="../invoice-co.php?id=<?= $id; ?>&insu=<?= $insu; ?>&categorie=<?= $categorie; ?>&date=<?= $date; ?>&period=<?= $period; ?>"></iframe>
                        </DIV>
                        <DIV class="col-md-11" ID="GroupName2Div" STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
                            <section class="questions">
                                <details style="width:40%;float:left;">
                                    <summary>
                                        Dépistage VIH /HIV Screening:<br> Positif 
                                        <?= check_box(28,'',$code,$date);?>
                                        <br>Négatif <?= check_box(29,'',$code,$date);?>
                                        <br>Pas fait <?= check_box(30,'',$code,$date);?>
                                    </summary>
                                </details>
                            </section>
                            <br><br><br><br><br><br>
                            <iframe style=" overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 12%; width: 98%; height: 275px;" src="../invoice-co.php?id=<?= $id; ?>&insu=<?= $insu; ?>&categorie=<?= $categorie; ?>&date=<?= $date; ?>&period=<?= $period; ?>"></iframe>
                        </DIV>
                        <DIV class="col-md-11" ID="GroupName3Div" STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
                            <section class="questions">
                                <details style="width:40%;float:left;">
                                    <summary>
                                        Dépistage IST :<br>Positif(PRESISE IST) 
                                        <?= check_box(13,'',$code,$date);?>
                                        <br>Négatif <?= check_box(14,'',$code,$date);?>
                                        <br>Pas fait <?= check_box(15,'',$code,$date);?>
                                        <br>Pas Applicable <?= check_box(16,'',$code,$date);?>
                                    </summary>
                                </details>
                                <details style="width:40%;float:left;">
                                    <summary>
                                        Dépistage Nutrition :<br> Positif 
                                        <?= check_box(17,'',$code,$date);?>
                                        <br>Négatif <?= check_box(18,'',$code,$date);?>
                                        <br>Pas fait <?= check_box(19,'',$code,$date);?>
                                        <br>Pas Applicable <?= check_box(20,'',$code,$date);?>
                                    </summary>
                                </details>
                            </section>
                            <br><br><br><br><br><br>
                            <iframe style=" overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 12%; width: 98%; height: 275px;" src="../invoice-co.php?id=<?= $id; ?>&insu=<?= $insu; ?>&categorie=<?= $categorie; ?>&date=<?= $date; ?>&period=<?= $period; ?>"></iframe>
                        </DIV>
                        <DIV class="col-md-11" ID="GroupName4Div" STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
                            <section class="questions">
                                <details style="width:40%;float:left;">
                                    <summary>
                                        Depistage NCDs/Screening NCDs:<br>
                                        Positif(préciser NCD) 
                                        <?= check_box(31,'',$code,$date);?>
                                        <br>Négatif <?= check_box(32,'',$code,$date);?>
                                        <br>Pas fait <?= check_box(33,'',$code,$date);?>
                                        <br>Pas Applicable <?= check_box(34,'',$code,$date);?>
                                    </summary>
                                </details>
                            </section>
                            <br><br><br><br><br><br>
                            <iframe style=" overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 12%; width: 98%; height: 275px;" src="../invoice-co.php?id=<?= $id; ?>&insu=<?= $insu; ?>&categorie=<?= $categorie; ?>&date=<?= $date; ?>&period=<?= $period; ?>"></iframe>
                        </DIV>
                        <DIV class="col-md-11" ID="GroupName5Div" STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
                            <section class="questions">
                                <details style="width:26%;float:left;">
                                    <summary>
                                        Statut d'enregistrement: <br>Referée 
                                        <?= check_box(4,'',$code,$date);?>
                                        <br>Patient habituel <?= check_box(5,'',$code,$date);?>
                                        <br>Contre référe <?= check_box(6,'',$code,$date);?>
                                    </summary>
                                </details>
                                <details style="width:24%;float:left;">
                                    <summary>
                                        Etat Gravidique:<br>Enceinte 
                                        <?= check_box(10,'',$code,$date);?>
                                        <br>Non Enceinte <?= check_box(11,'',$code,$date);?>
                                        <br>Non applicable <?= check_box(12,'',$code,$date);?>
                                    </summary>
                                </details>
                                <details style="width:43%;float:left;">
                                    <summary>
                                    Resultat Ex Parasitologique (TDR ou GE) :<br>Enceinte
                                    <?= check_box(38,'',$code,$date);?>
                                    <br>Non Enceinte <?= check_box(39,'',$code,$date);?>
                                    <br>Non applicable <?= check_box(40,'',$code,$date);?>
                                    </summary>
                                </details>
                            </section>
                            <br><br><br><br><br><br>
                            <iframe style=" overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 12%; width: 98%; height: 275px;" src="../invoice-co.php?id=<?= $id; ?>&insu=<?= $insu; ?>&categorie=<?= $categorie; ?>&date=<?= $date; ?>&period=<?= $period; ?>"></iframe>

                        </DIV>
                        <DIV class="col-md-11" ID="GroupName6Div" STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
                            <iframe src="../diagno.php?code=<?= $code; ?>&insu=<?= $insu; ?>&date=<?= $date; ?>" style=" overflow:hidden; background-color:#FFF; left: 10px; top: 12%; width: 110%; height: 420px;" frameborder="0"></iframe>
                            <br>
                            <iframe style=" overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 12%; width: 110%; height: 275px;" src="../invoice-co.php?id=<?= $id; ?>&insu=<?= $insu; ?>&categorie=<?= $categorie; ?>&date=<?= $date; ?>&period=<?= $period; ?>"></iframe>
                        </DIV>
                        <IFRAME ID="GroupName7Div" STYLE="display:block;background-color:#FFF; top: 9%; width: 98%; height: 642px;" src="../consultation/tabs-new-consult.php?id=<?= $id; ?>&insu=<?= $insu; ?>&date=<?= $date; ?>&categorie=<?= $categorie; ?>&service=<?= $service; ?>&uid=<?= $use_id; ?>"></IFRAME>
                        <!-- <IFRAME ID="GroupName7Div" STYLE="display:block;background-color:#FFF; top: 9%; width:99%; height: 642px;" src="../consultation/tabs-new-consult.php?id=<?= $id; ?>&insu=<?= $insu; ?>&date=<?= $date; ?>&categorie=<?= $categorie; ?>&service=<?= $service;?>&uid=<?= $use_id; ?>"></IFRAME> -->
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
                                    echo'<iframe style="position:absolute; border: 0px solid #F00; height: 0px; width: 0px; background-color: #FFF; top:292px; left:500px;" src="../numbering.php?id='.$id.'&date='.$date.'&insu='.$insu.'"></iframe>';
                                }
                            }
                            ////////////////////////////////////////end-of-voucher-numbering//////////////////////////////////////////////////
                        ?>
                        <DIV class="col-md-11" ID="GroupName8Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                            <br>
                            <?php
                                if(isset($_GET['code']) || isset($_POST['code']))
                                {
                                    $code=$_GET['code'] or $code=$_POST['code'];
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
    </body>
</html>

<script>
  $(document).ready(function(){
      
    $('textarea').tokenfield({
        autocomplete :{
            source: function(request, response)
            {
                jQuery.get('fetch.php', {
                    query : request.term
                }, function(data){
                    data = JSON.parse(data);
                    response(data);
                });
            },
            delay: 100
        }
    });

    $('#search').click(function(){
        $('#country_name').text($('#search_data').val());
    });

  });
</script>
<link rel="stylesheet" type="text/css" href="../auto/jquery-ui.min.css">
<link rel="stylesheet" type="text/css" href="../auto/bootstrap-tokenfield.min.css">
<script src="../auto/jquery-ui.min.js"></script>
<script src="../auto/bootstrap-tokenfield.js"></script>