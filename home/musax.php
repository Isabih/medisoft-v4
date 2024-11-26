<?php include('head.php'); ?>
<title>.::MUSA::.</title>
<?php include('navbar.php'); ?>
<script type="text/javascript" src="script.js"></script>

<script>
function getVote(int) {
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
  xmlhttp.open("GET","sec.php?district="+int,true);
  xmlhttp.send();
}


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

function getVote2(int) {
  if (window.XMLHttpRequest) {
    // code for IE7+, Firefox, Chrome, Opera, Safari
    xmlhttp=new XMLHttpRequest();
  } else {  // code for IE6, IE5
    xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
  }
  xmlhttp.onreadystatechange=function() {
    if (xmlhttp.readyState==4 && xmlhttp.status==200) {
      document.getElementById("poll2").innerHTML=xmlhttp.responseText;
    }
  }
  xmlhttp.open("GET","clid.php?codec="+int,true);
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

function getVote4(int) {
  if (window.XMLHttpRequest) {
    // code for IE7+, Firefox, Chrome, Opera, Safari
    xmlhttp=new XMLHttpRequest();
  } else {  // code for IE6, IE5
    xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
  }
  xmlhttp.onreadystatechange=function() {
    if (xmlhttp.readyState==4 && xmlhttp.status==200) {
      document.getElementById("poll4").innerHTML=xmlhttp.responseText;
    }
  }
  xmlhttp.open("GET","ages.php?age="+int,true);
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
</head>
    
   <div class="container">                    
            <div class="row">
                <div class="col-lg-7 pt-4">
                  <div class="row mob">
                    <div class="d-flex d-none d-md-none d-sm-none d-lg-block" style="width:231px;height:24px;position:absolute;background-color:#F00;border-radius:10px 10px 0px 0px;left:435px;top:57px;color:#FFF;"> &nbsp;&nbsp;<b>MUTUELLE DE SANTE</b></div> <div class="clearfix"></div>
                    <div class="d-flex d-none d-md-none d-sm-block d-lg-none" style="width:180px;height:24px;position:absolute;background-color:#F00;border-radius:10px 10px 0px 0px;left:360px;top:57px;z-index:1;color:#FFF;"> &nbsp;&nbsp;<b>MUTUELLE DE SANTE</b></div> <div class="clearfix"></div>
                    <div id="overv" class="d-flex">
                    <div class="d-flex d-none d-md-block d-sm-none d-lg-none" style="width: 231px; height: 24px; position: absolute; background-color: #F00; border-radius: 10px 10px 0px 0px; left: 490px; top: 57px;color:#FFF;"> &nbsp;&nbsp;<b>MUTUELLE DE SANTE</b></div> <div class="clearfix"></div>
                      <img src="img/warn.png" width="40" height="34" />
                      <h3><font color="#000">&nbsp;New client</font></h3>                  
                    </div>
                          <div class="ml-1 musadiv">
                                  <center><br />
                                  <form method="POST" class="form-horizontal" role="form" action="../details.php" name="form1" onsubmit="return stringlength(document.form1.insurance_code,16,16)">                                

                                  <table class="text-dark">
                                  <tr>
                                    <td width="255" align="right">Date</td><td style="padding-right:100px;"><input type="text" style="font-size:13px;" class="form-control form-control-sm" value="<?php echo date('Y-m-d') ?>" name="date"  autofocus="autofocus"/></td><div id="poll1"></div>
                                    </tr>
                                    <tr>
                                    <td align="right">District(MUSA)</td><td style="padding-right:100px;">   
                                      <?php 
                                      $products = "SELECT distrcode, distrname FROM district";
                                      echo '<select  style="font-size:13px;" class="form-control form-control-sm" name="district" onchange="getVote(this.value)">';
                                      echo'<option  value="">------------</option>';
                                      echo'<option  value=""></option>';
                                          $retval = mysqli_query($link,$products);
                                          if(! $retval )
                                             { die('Could not get data: ' . mysqli_error($link));  }                         
                                           while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                                                   {  echo'<option  value="'.$row['distrname'].'">'.$row['distrname'].'</option>'; }    
                                      echo '</select>';   
                                    ?>
                                    </td>
                                    </tr>
                                    <tr>
                                    <td align="right">Section(MUSA)</td><td style="padding-right:100px;"><div id="poll"></div></td>
                                    </tr>
                                    <tr bgcolor="">
                                    <td align="right">Location</td><td style="padding-right:100px;">   
                                    <select  style="font-size:13px;" class="form-control form-control-sm" name="department_aff">   
                                    <option value="Z">Zone</option>
                                    <option value="HZ">Hors Zone</option>
                                    <option value="HD">Hors District</option>  
                                    </select>   
                                    </td>
                                    </tr>
                                    <tr>
                                    <td align="right">District(Patient)</td>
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
                                    <td align="right">Sector(Patient)</td><td style="padding-right:100px;"><div id="poll3"></div></td>
                                    </tr>
                                    <tr>
                                    <td align="right">Cell</td><td style="padding-right:100px;"><input  style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" placeholder="" name="cell" required /></td>
                                    </tr>
                                    <tr>
                                    <td align="right">Village</td><td style="padding-right:100px;"><input  style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" placeholder="" name="village" required /></td>
                                    </tr>
                                    <tr>
                                    <td align="right"><strong>NOM DU CHEF DE MENAGE</strong></td><td style="padding-right:100px;"><input  style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" placeholder="" name="chef" required /></td>
                                    </tr>
                                    <tr>
                                    <td align="right">ID number/ Application Number(if no ID)</td><td style="padding-right:100px;"><input style="font-size:13px;" class="form-control form-control-sm" autocomplete="off" type="text" size="50" name="insurance_code" onKeyup="getVote2(this.value)" required /></td>
                                    </tr> 
                                  <tr>
                                    <td align="right"><strong>BENEFICIARY NAME</strong></td><td style="padding-right:100px;"><input style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" placeholder="" name="beneficiary" required /></td>
                                    </tr>   
                                  <tr>
                                    <td align="right">ID number if exists</td><td style="padding-right:100px;" id="poll4"><input  style="font-size:13px;" class="form-control form-control-sm" autocomplete="off" type="text" size="50" placeholder="" name="famille" /></td>
                                    </tr>    
                                    <tr>
                                    <td align="right">Telephone</td><td style="padding-right:100px;"><input  style="font-size:13px;" class="form-control form-control-sm" autocomplete="off" type="text" size="50" placeholder="" name="police" /></td>
                                    </tr>    
                                      <tr>
                                    <td align="right">Category</td><td style="padding-right:100px;">
                                    <select class="form-control form-control-sm" style="font-size:16px;" name="categorie" required>
                                    <option></option>
                                    <option value="3">3</option>
                                    <option value="1">1</option>
                                    <option value="2">2</option>
                                    <option value="4">4</option>
                                    <option value="5">5</option>
                                    <option value="6">6</option>
                                    <option value="Sp caise">Sp caise</option>
                                    </select>      
                                    </td>
                                    </tr>
                                    <tr>
                                    <td align="right">Age</td><td style="padding-right:100px;"> 
                                    <?php include "medi_dob.php"; ?>   </td>
                                    </tr>      
                                    <tr>
                                    <td align="right">Sex</td><td style="padding-right:100px;">
                                    <select  style="font-size:13px;" class="form-control form-control-sm" name="sex"><option value=""></option><option value="F">Female</option><option value="M">Male</option></select></td>
                                    </tr>       
                                    <tr><td>&nbsp;</td><td></td></tr> 
                                    <tr>
                                    <td></td>
                                    <td>  
                                    <input type="hidden" name="insurance" value="MUSA" />
                                    <button class="btn btn-primary" onclick="return stringleng(document.form1.abc)"><span>Ajouter</span></button>
                                    <font color="#FF0000" size="+1"><?php echo $msg; ?></font>
                                    </td>
                                    </tr>                                    
                                  </table>
                                  </form>
                                  </center>
                        </div>
                  </div>
                </div>

                <div class="col-lg-5">
                <div id="poll2" style="border:0px solid #069;height:92vh;width:715px;margin-top:60px;font-size:4px;color:#000;overflow:auto;"></div>
                </div>
            </div>
   </div>
   <?php include('foot.php'); ?>