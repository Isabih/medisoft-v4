<html>
<head>
  <title>EasyTabs</title>
  <script src="vendor/jquery-1.7.1.min.js" type="text/javascript"></script> 
  <script src="vendor/jquery.hashchange.min.js" type="text/javascript"></script>
  <script src="lib/jquery.easytabs.min.js" type="text/javascript"></script>
  <style>	 
	 <?php 
session_start();
if(!$_SESSION['valid_user']){
    header("Location: login.php");
    exit;
} 
////////////////////////
$idletime=900;
if(isset($_SESSION['timeout'])){
	$session_life = time() - $_SESSION['timeout'];
	if($session_life > $idletime){
		 header("Location: logout.php");
	}
}
$_SESSION['timeout'] = time();	
/////////////////////
/*if($_SESSION['cash']!='caissiere'& $_SESSION['acc']!='accountant' & $_SESSION['titu']!='titulaire'& $_SESSION['adm']!='admin')
{
    header("Location: no.php");
    exit;
} */
?>	 
    /* Example Styles  */
    .etabs { margin: 0; padding: 0; }
    .tab { display: inline-block; zoom:1; text-decoration; *display:inline; background:#eee; border: solid 1px #06F; color:#000; border-bottom: none; -moz-border-radius: 4px 4px 0 0; -webkit-border-radius: 4px 4px 0 0; }
    .tab a { font-size: 14px; text-decoration:none; color:#000; line-height: 2em; display: block; padding: 0 8px; outline: none; }
    .tab a:hover { text-decoration: none; }
	.tab:hover { background-color:#CAE4FF; }
    .tab.active { background: #fff; box-shadow: 0px 0px 5px 0px #000; padding-top: 6px; position: relative; top: 1px; border: 3px solid #F00; }
    .tab a.active { font-weight: bold; }
    .tab-container .panel-container { background: #fff; border: solid #666 1px; padding: 10px; -moz-border-radius: 0 4px 4px 4px; -webkit-border-radius: 0 4px 4px 4px; }
    .panel-container { margin-bottom: 10px; height:520px;  }
  </style>
  <script type="text/javascript">
    $(document).ready( function() {
      $('#tab-container').easytabs();
    });
  </script>
</head>
<body>
<div id="tab-container" class='tab-container'>
  <ul class='etabs'>
   <li class='tab'><a href="#cons"><strong>CONSUMMATION</strong></a></li>
   <li class='tab'><a href="#lab"><strong>REQUISITION</strong></a></li>
   <li class='tab'><a href="#ver"><strong>INVENTORY</strong></a></li>
   <li class='tab'><a href="#ver2"><strong>LOSSES</strong></a></li>  
   <li class='tab'><a href="#daily"><strong>DAILY</strong></a></li>  

 </ul>
 <div class='panel-container'>
    <div id="cons">
     <iframe style="border: 0px solid #F00; width: 100%; height: 100%;" src="consommation-consumx.php"></iframe>     
    </div>
    
   <div id="lab">   
     <iframe style="border: 0px solid #F00; width: 100%; height: 100%;" src="cons-req1x.php"></iframe>
   </div>
    
   <div id="ver">    
     <iframe style="border: 0px solid #F00; width: 100%; height: 100%;" src="inventaire-consx.php"></iframe>    
   </div>
  
   <div id="ver2">
     <iframe style="border: 0px solid #F00; width: 100%; height: 100%;" src="perte-consx.php"></iframe>
   </div>
   <div id="daily">
     <iframe style="border: 0px solid #F00; width: 100%; height: 100%;" src="conso_journal/journal-stock.php"></iframe>
   </div>
  
   <div id="ver4">

   </div>   
 </div>
</div>
</body>
</html>

