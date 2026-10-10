<html>
<head>
  <title>EasyTabs</title>
  <script src="vendor/jquery-1.7.1.min.js" type="text/javascript"></script> 
  <script src="vendor/jquery.hashchange.min.js" type="text/javascript"></script>
  <script src="js/jquery.js" type="text/javascript"></script>
  <script src="js/jquery.hashchange.min.js" type="text/javascript"></script>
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
<iframe style="position:absolute;left:280px;top:1px;border:0px solid #F00;width:32px;height:24px; z-index:1;" src="notif.php"></iframe>
<div id="tab-container" class='tab-container'>
  <ul class='etabs'>
   <li class='tab'><a href="#ver3"><strong>NEW STOCK</strong></a></li>
   <li class='tab'><a href="#cons"><strong>DRUG MOVEMENT</strong></a></li>
   <li class='tab'><a href="#lab"><strong>REQUISITION</strong></a></li>
   <li class='tab'><a href="#ver"><strong>CURRENT INVENTORY</strong></a></li>
   <!-- <li class='tab'><a href="#sto"><strong>STOCK INVENTORY</strong></a></li> -->
   <li class='tab'><a href="#ver2"><strong>LOSSES</strong></a></li>  
 </ul>
 <div class='panel-container'>
   <div id="ver3">
     <iframe style="border: 0px solid #F00; width: 100%; height: 100%;" src="new_stock.php"></iframe>
   </div>
 
   <div id="cons">
    <iframe style="border: 0px solid #F00; width: 100%; height: 100%;" src="stock1.php"></iframe>     
   </div>
    
   <div id="lab">   
     <iframe style="border: 0px solid #F00; width: 100%; height: 100%;" src="stock-req.php"></iframe>      
   </div>
    
   <div id="ver">    
     <iframe style="border: 0px solid #F00; width: 100%; height: 100%;" src="stock_inventoryx.php"></iframe>    
   </div>

   <!-- <div id="sto">    
     <iframe style="border: 0px solid #F00; width: 100%; height: 100%;" src="inventory1.php"></iframe>    
   </div> -->
  
   <div id="ver2">
     <iframe style="border: 0px solid #F00; width: 100%; height: 100%;" src="stock-perte.php"></iframe>
   </div>   
     
 </div>
</div>
</body>
</html>
