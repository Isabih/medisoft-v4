<?php
// error_reporting(1|0);
$file = fopen("login.txt", "w"); // Open the file in write mode
if ($file) {
    $text = " "; // The text to write to the file
    fwrite($file, $text); // Write the text to the file
    fclose($file); // Close the file
} else {
    echo "Failed to open the file.";
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon"/>
<!-- Custom CSS -->
    <link href="dist/css/style.min.css" rel="stylesheet">
    <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link href="dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
    <link href="dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
    <link href="boot.css" rel="stylesheet" type="text/css" media="screen" />       
    <script src="./jquery.js"></script>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Authentification</title>
<script>
(async () => {
  try {
    await fetch('aadmin/test.php?x=fetch', { method: 'GET' });

    const timestamp = new Date().getTime(); // Generate a unique timestamp
    const response = await fetch(`aadmin/test.txt?${timestamp}`);
    const data = await response.text();

    const lines = data.split('\n');
    const firstLine = lines[0].trim();
    console.log(firstLine.length);

    const containsAhead = firstLine.includes('behind');
    console.log(containsAhead);

    if (containsAhead) {
      if (firstLine.length > 25) {
        document.getElementById('topull').style.display = 'block';
      } else {
        document.getElementById('topull').style.display = 'none';
      }
    } else {
      document.getElementById('topull').style.display = 'none';
      console.log("The phrase does not contain the word 'behind'");
    }
  } catch (error) {
    console.error('Error:', error);
  }
})();

//   $.ajax({
//   url: 'aadmin/test.php?x=fetch',
//   type: 'GET',
//   success: function() {    
//     $.get('aadmin/test.txt', function(data) {      
//       var lines = data.split('\n');
//       var firstLine = lines[0].trim();      
//        console.log(firstLine.length);            
//       const containsAhead = firstLine.includes('behind');
//       console.log(containsAhead);
//       if (containsAhead) {
//         if(firstLine.length > 25){       
//           document.getElementById('topull').style.display='block';
//         }else{
//           document.getElementById('topull').style.display='none';
//         }
//       } else {
//         document.getElementById('topull').style.display='none';
//         console.log("The phrase does not contain the word 'behind'");
//       }
//     });
//   }
// });

function doPull(){
  $.ajax({
    url: 'aadmin/test.php?x=pull',
    type: 'GET',
    success: function() {
      $.get('aadmin/fetch.txt', function(data){
        console.log(data);
      })
    }
  });
}
</script>
</head>
<body>
  <div class="container">
    <div class="row">      
      <div class="col-lg-4">
        
      </div>
      <div class="col-lg-4 login">
        <img src="img/medisoft.JPG" width="100%" height="149" />
        <div class="card">
          <div class="card-body">
                     
          </div>        
        </div>
        <div class="text-dark text-center" style="position:relative;border-radius:0px 200px 10px 10px;width:166px;border:1px solid #09F;height:25px;background-color:#ccc;left:-10px;">
            <strong>CONNEXION <!--<a href="login1.php">FP</a>--></strong>
        </div> 
        <div style="position:relative;box-shadow: 0px 0px 10px 0px #000; border: 1px solid #09F; background-color: #FFF;left:-10px; width:106%; height: 214px;"><br><br>
          <table width="0" border="0" cellspacing="0" cellpadding="0">
              <form action="authentificating.php" method="post" autocomplete="off">
              <tr>
                <th style="box-shadow: 0px 0px 5px 0px #000;color:#000;" bgcolor="#999999" scope="col">Username <i class="fas fa-user"></i></th>
                <th scope="col" width="77%"><input style="border: 1px solid #069;height:30px; width:100%; padding-left:30px; background-color:#EAF4FF; font-size:16px;" size="30" type="text" name="username" autofocus required ></th>
              </tr>
              <tr>
                <th scope="col"><br></th>
                <th scope="col"></th>
              </tr>
              <tr>
              
                <th style="box-shadow: 0px 0px 5px 0px #000;color:#000;" bgcolor="#999999">Password <i class="fas fa-lock"></td>
                <td><input style="border: 1px solid #069;height:30px; width:100%; padding-left:30px; background-color:#EAF4FF; font-size:16px;" size="30" type="password" name="password" required ></th>
              </tr>
              <tr>
                <td>&nbsp;</td>
                <td><br><button class="btn btn-primary" ><span>Login </span></button><span class="pl-5" ><a href="forgot_password.php">Forgot Password</a></span></td>
              </tr>
              </form>
          </table>
              <button id="topull" style="display: none;" onclick="doPull()">Update</button>
          <?php 
            error_reporting(E_ERROR | E_PARSE);
            $msg=$_GET['msg'];
            echo '<center>'.$msg.'</center>';
          ?>
        </div><br>
        <div class="card">
          <div class="card-body">
            <h5 class="text-dark text-center"><b>For support, call 0788210800</b></h5><br><br><br><br><br><br><br><br><br><br><br><br>
          </div>        
        </div>        
      </div>      
      <div class="col-lg-4">
        
      </div>          
    </div>
  </div>
</body>
</html>