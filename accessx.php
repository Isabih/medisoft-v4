<?php require_once __DIR__ . '/config/user_privileges.php'; ms_require_page('verification'); /* 9 Dec 2026: Settings -> User privileges */ ?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" style="height:100vh;">
<head>
<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon"/>

<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Authentification</title>

<style>
.button {
	border:hidden;
  display: inline-block;
  border-radius: 4px;
  background-color:#069;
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
  content: 'Login';
  position: absolute;
  opacity: 0;
  top: 0;
  right: -20px;
  transition: 0.5s;
}

.button:hover span {
  /* padding-right: 25px; */
}

.button:hover span:after {
  opacity: 1;
  right: 0;
}
</style>

</head>

<body bgcolor="#0080C0" background="img/31.jpg" style="height:99vh;">
<center>
<div style="background-color:#FFF; opacity:0.8; height:98.2vh; top:0px; width:450px; ">

  
  <div style="position:relative;border-radius:0px 200px 10px 10px;border:1px solid #09F;background-color:#ccc;width:166px;right:140px;top:30%;"><strong>CONNEXION</strong></div>
    <div style="position:relative;overflow:hidden;box-shadow:0px 0px 10px 0px #000;border:1px solid #09F;background-color:#FFF;width:452px;height:244px;top:30.1%;">
<br><br>
<p>
  <h1 style="color:red;">CBHI-Verification</h1>
  </p>
<table width="0" border="0" cellspacing="0" cellpadding="0">
<form action="access2.php" method="post">

   <tr>
    <th scope="col"><br></th>
    <th scope="col"></th>
  </tr>
  <tr>
  
    <th style="box-shadow: 0px 0px 5px 0px #000;" bgcolor="#999999">Password</td>
    <td><input style="border: 1px solid #069; background-image:url(img/key.png); background-repeat:no-repeat; background-size:30px 30px; height:30px; width:300px; padding-left:30px; background-color:#EAF4FF; font-size:16px;" size="30" type="password" name="password" autofocus></th>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td><button class="button" ><span>Login </span></button></td>
  </tr>
  </form>
</table>
</div>

<br /><br /><br /><br /><br /><br /><br /><br /><br /><br />
<br /><br /><br /><br /><br /><br /><br /><br /><br /><br />
<h3>For support, call 0788210800</h3>
</div>
</center>
</body>
</html>