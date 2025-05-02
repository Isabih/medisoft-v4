<?php include('head.php'); ?>
<script type="text/javascript" language="javascript">
function getVote1(int) {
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
  xmlhttp.open("GET","datedetails.php?date="+int,true);
  xmlhttp.send();
}

function getVote3(int) {
  if (window.XMLHttpRequest) {
    // code for IE7+, Firefox, Chrome, Opera, Safari
    xmlhttp=new XMLHttpRequest();
  } else {  // code for IE6, IE5
    xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
  }
  xmlhttp.onreadystatechange=function() {
    if (xmlhttp.readyState==4 && xmlhttp.status==200) {
      document.getElementById("poll3").innerHTML=xmlhttp.responseText;
    }
  }
  xmlhttp.open("GET","districs.php?codec="+int,true);
  xmlhttp.send();
}

function stringleng(inputtxt)
{ 
		var field = inputtxt.value; 
		if(isNaN(field))
			{ 
			alert("Please Enter a valid date !");
			return false;
			document.form1.date.focus() ;
			}
}
</script>
<title>.::PRIVE::.</title>
<?php include('navbar.php'); ?>

<div class="container">
  <div class="row">
    <div class="col-lg-8 pt-4">
    <div class="row mob">
                    <div class="d-flex d-none d-md-none d-sm-none d-lg-block" style="width:231px;height:24px;position:absolute;background-color:#F00;border-radius:10px 10px 0px 0px;left:529px;top:57px;text-align:center;color:#FFF;"> &nbsp;&nbsp;<b>PRIVE</b></div> <div class="clearfix"></div>
                    <div class="d-flex d-none d-md-none d-sm-block d-lg-none" style="width:180px;height:24px;position:absolute;background-color:#F00;border-radius:10px 10px 0px 0px;left:360px;top:57px;z-index:1;text-align:center;color:#FFF;"> &nbsp;&nbsp;<b>PRIVE</b></div> <div class="clearfix"></div>
                    <div id="overv" class="d-flex">
                    <div class="d-flex d-none d-md-block d-sm-none d-lg-none" style="width: 231px; height: 24px; position: absolute; background-color: #F00; border-radius: 10px 10px 0px 0px; left: 490px; top: 57px;text-align:center;color:#FFF;"> &nbsp;&nbsp;<b>PRIVE</b></div> <div class="clearfix"></div>
                      <img src="img/warn.png" width="40" height="34" />
                      <h3><font color="#000">&nbsp;New client</font></h3>                  
                    </div>
                          <div class="ml-1 musadiv">
                                  <center><br />
                                  <form method="POST" class="form-horizontal" role="form" action="../details.php" name="form1" onsubmit="return stringlength(document.form1.abc)">                                

                                  <table class="text-dark">
                                  <tr>
                                    <td width="255" align="right" style="padding-right:10px;"><strong>Date</strong></td><td style="padding-right:100px;"><input type="text" style="font-size:13px;"  style="font-size:13px;" class="form-control form-control-sm" value="<?php echo date('Y-m-d') ?>"name="date"  autofocus="autofocus"/></td><div id="poll1"></div>
                                    </tr>                                   
                                    <tr>
                                    <td align="right" style="padding-right:10px;">District(Patient)</td>
                                    <td style="padding-right:100px;">
                                    <?php 
                                      $products = "SELECT distrcode, distrname FROM district";
                                      echo '<select  style="font-size:13px;" class="form-control form-control-sm" name="districtp" onchange="getVote3(this.value)" required>';
                                      echo'<option  value="">------------</option>';
                                    //echo'<option  value="">Ngoma</option>';
                                          $retval = mysqli_query($link,$products);
                                          if(! $retval )
                                             {  die('Could not get data: ' . mysqli_error($link));  }                        
                                           while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                                                   {  echo'<option  value="'.$row['distrname'].'">'.$row['distrname'].'</option>'; }     
                                     echo '</select>';   
                                    ?>
                                    </td>
                                    </tr>
                                    <tr>
                                    <td align="right" style="padding-right:10px;"><strong>Sector(Patient)</strong></td><td style="padding-right:100px;"><div id="poll3"></div></td>
                                    </tr>
                                    <tr>
                                    <td align="right" style="padding-right:10px;">Cell</td><td style="padding-right:100px;"><input  style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" placeholder="" name="cell" required /></td>
                                    </tr>                                       
                                    <tr>
                                    <td align="right" style="padding-right:10px;">Village</td><td style="padding-right:100px;"><input  style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" placeholder="" name="village" required /></td>
                                    </tr>                                                                 
                                    <tr>
                                    <input type="hidden" name="insurance_code" value="PRIVE" />
                                    <td align="right" style="padding-right:10px;">Patient Name</td><td style="padding-right:100px;"><input  style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" placeholder="" name="beneficiary" required /></td>
                                    </tr>                                                                        
                                    <tr>
                                    <td align="right" style="padding-right:10px;"><strong>Age</strong></td><td style="padding-right:100px;"> 
                                    <?php include "medi_dob.php"; ?></td>
                                    </tr>      
                                    <tr>
                                    <td align="right" style="padding-right:10px;">Sex</td><td style="padding-right:100px;">
                                    <select  style="font-size:13px;" class="form-control form-control-sm" name="sex"><option value=""></option><option value="F">Female</option><option value="M">Male</option></select></td>
                                    </tr>                                                                        
                                    <tr><td>&nbsp;</td><td></td></tr> 
                                    <tr>
                                    <td></td>
                                    <td>  
                                    <input type="hidden" name="insurance" value="PRIVE" />
                                    <button class="btn btn-primary"><span>Ajouter</span></button>
                                    <font color="#FF0000" size="+1"><?php //echo $msg; ?></font>
                                    </td>
                                    </tr>                                    
                                  </table>
                                  </form>
                                  </center>
                        </div>
                  </div>
                </div>
                <div class="col-lg-4">
                <!-- <div id="poll2" style="border:0px solid #069;height:93vh;width:690px;margin-top:60px;font-size:5px;color:#000;overflow:auto;"></div> -->
                </div>
            </div>
</div>            

<?php include('foot.php'); ?>
<!-- 
<script type="text/javascript" src="highslide/highslide-with-html.js"></script>
<link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
<script type="text/javascript">
hs.graphicsDir = 'highslide/graphics/';
hs.outlineType = 'rounded-white';
hs.wrapperClassName = 'draggable-header';
</script>

<form  method="POST" action="details.php" name="form1"  onsubmit="return stringleng(document.form1.abc)">
<table>
<tr>
	<td align="right">Date</td><td><input type="text" size="10" value="<?php echo date('Y-m-d')?>" name="date" autofocus="autofocus"/></td><div id="poll1"></div>
</tr>
   <tr>
   <td align="right">District(Patient)</td>
   <td>
   <?php 
    $products = "SELECT distrcode, distrname FROM district";
    echo '<select  name="districtp" onchange="getVote3(this.value)" required>';
    echo'<option  value="">------------</option>';
	//echo'<option  value="">Ngoma</option>';
        $retval = mysqli_query($link,$products);
        if(! $retval )
           {  die('Could not get data: ' . mysqli_error($link));  }                        
         while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                 {  echo'<option  value="'.$row['distrname'].'">'.$row['distrname'].'</option>'; }     
   echo '</select>';   
   ?>
   </td>
   </tr>
   <tr>
   <td align="right">Sector(Patient)</td><td><div id="poll3"></div></td>
   </tr>
   <tr>
   <td align="right">Cell</td><td><input type="text" size="30" placeholder="" name="cell" required /></td>
   </tr>
<tr>
    <input type="hidden" name="insurance_code" value="PRIVE" />
    <td align="right">Nom et prenom du client</td><td><input type="text" size="30" placeholder="" name="beneficiary" /></td>
</tr>
<tr>
    <td align="right">Age</td><td> <select name="age">
    <option value=""></option>
   <?php $age=0; 
   for ($age=date('Y');$age>=1935;$age--) 
         { echo '<option value="'.$age.'">'.$age.' </option>'; }		 
		 ?>                  
         </select></td>
</tr>
<tr>
  <td align="right">Sexe</td><td><select name="sex"><option value=""></option><option value="F">Female</option><option value="M">Male</option></select></td>
</tr>
<tr>
  <td></td>
  <td>
  <input type="hidden" name="insurance" value="PRIVE" /><button class="button" ><span>Ajouter</span></button>
  </td>
</tr>
</table>
</form>
</center>
</div></div><br /><br /><br /><h3></h3></div>
<div id="overv">
<img id="icon" src="img/warn.png" width="40" height="34" />
<h3 id="ov"><font color="#000">Nouveau client</font></h3>
<p>&nbsp;</p>
</div>
<div id="footer"></div>
</div>
</body>
</html> -->