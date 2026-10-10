<html>
<head>
  <title>EasyTabs</title>
  <script src="jquery.js" type="text/javascript"></script> 
  <script src="vendor/jquery.hashchange.min.js" type="text/javascript"></script>
  <script src="lib/jquery.easytabs.min.js" type="text/javascript"></script>
  <style>	 
	 <?php 
include'link.php';	 
session_start();
if(!$_SESSION['valid_user']){
    header("Location: login.php");
    exit;
} 
if($_SESSION['phar']!=='pharmacist' && $_SESSION['acc']!=='accountant' && $_SESSION['titu']!=='titulaire' && $_SESSION['adm']!=='admin' && $_SESSION['nurse']!=='nurse')
{
    header("Location: no.php");
    exit;
} 
?>	 
    /* Example Styles  */
    .etabs { margin: 0; padding: 0; }
    .tab { display: inline-block; zoom:1; *display:inline; background:#eee; border: solid 1px #06F; color:#000; border-bottom: none; -moz-border-radius: 4px 4px 0 0; -webkit-border-radius: 4px 4px 0 0; }
    .tab a { font-size: 12px; text-decoration:none; color:#000; line-height: 2em; display: block; padding: 0 5px; outline: none; }
    .tab a:hover { text-decoration: none; }
	.tab:hover { background-color:#CAE4FF; }
    .tab.active { background: #fff; box-shadow: 0px 0px 5px 0px #000; padding-top: 6px; position: relative; top: 1px; border: 3px solid #F00; }
    .tab a.active { font-weight: bold; }
    .tab-container .panel-container{background:#fff;border:solid #666 1px;padding:10px;-moz-border-radius:0 4px 4px 4px;-webkit-border-radius:0 4px 4px 4px; height:475px}
    .panel-container { margin-bottom: 10px; height:520px;}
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
  </style>
  <script type="text/javascript">
    $(document).ready( function() {
      $('#tab-container').easytabs();
    });
  </script>
</head>
<body>
<!-- <iframe style="position:absolute;left:280px;top:1px;border:0px solid #F00;width:32px;height:24px; z-index:1;" src="notif.php"></iframe> -->
<div id="tab-container" class='tab-container'>
  <ul class='etabs'>
    <li class='tab'><a href="#ver2"><strong>RMS LOGIN</strong></a></li>  
   <li class='tab'><a href="#ver3"><strong>PURCHASE ORDER</strong></a></li>
   <li class='tab'><a href="#cons"><strong>PRICES</strong></a></li>
   <li class='tab'><a href="#lab"><strong>LOAD PRICES</strong></a></li>
   <li class='tab'><a href="#ver"><strong>PRODUCT MASTER</strong></a></li>
   <li class='tab'><a href="#sto"><strong>DELIVERY CONFIRMATION</strong></a></li>
 </ul>
 <div class='panel-container'>
   <div id="ver2">
     <iframe style="border: 0px solid #F00; width: 100%; height: 100%;" src="rms/rms_api_login.php"></iframe>
   </div>  

   <div id="ver3">
     <iframe style="border: 0px solid #F00; width: 100%; height: 100%;" src="rms/rms_submit_order.php"></iframe>
   </div>
 
   <div id="cons">
    <iframe style="border: 0px solid #F00; width: 100%; height: 100%;" src="rms/rms_prices_lookup.php"></iframe>     
   </div>
    
   <div id="lab">   
     <iframe style="border: 0px solid #F00; width: 100%; height: 100%;" src="rms/rms_load_prices.php"></iframe>      
   </div>
    
   <div id="ver">    
     <iframe style="border: 0px solid #F00; width: 100%; height: 100%;" src="rms/rms_product_master.php"></iframe>    
   </div>

   <div id="sto">    
     <iframe style="border: 0px solid #F00; width: 100%; height: 100%;" src="rms/rms_delivery_confirmation.php"></iframe>    
   </div> 
     
 </div>
</div>
</body>
</html>
