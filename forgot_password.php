<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <!--<link href="css.css" rel="stylesheet" type="text/css" media="screen" />-->
  <title>.::Password Recovery::.</title>


  <?php
  include(__DIR__ . '/link.php');
  session_start();
  error_reporting(E_ERROR | E_PARSE);
  ?>

  <?php

  if (isset($_POST['username']) && ($_POST['name'])) {
    //$user=$_POST['user'];
    //$msg=$_GET['msg'];
    $name = $_POST['name'];
    $user = $_POST['username'];
    $select_query = "SELECT * FROM users WHERE username='$user'";
    $select_query_run = mysqli_query($link, $select_query);

    if (!$select_query_run) {
      die('Error in the SELECT query' . mysqli_error($link));
    }


    while ($row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC)) {
      $user_id = $row['id'];
      $fullname = $row['fullname'];
      $post = $row['post'];
      $username = $row['username'];
      $password = $row['password'];
      $levels = $row['levels'];
    }

    if ($user != $username && $name != $fullname) {
      $msg = '<font color="red"><b>User does not exist !</b></font>';
    }
    if ($user == $username) {
      header('location:step2.php?user=' . $user . '');
    }
  }

  ?>


  <style>
    body {
      background-image: url(img/31.jpg);
    }

    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #069;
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
      content: '»';
      position: absolute;
      opacity: 0;
      top: 0;
      right: -20px;
      transition: 0.5s;
    }

    .button:hover span {
      padding-right: 25px;
    }

    .button:hover span:after {
      opacity: 1;
      right: 0;
    }

    .menu1 {
      color: #000;
      background-color: #999;
      font-family: Verdana, Geneva, sans-serif;
      border: 1px solid #000;
      position: absolute;
      left: 851px;
      top: 31px;
    }

    .menu1:hover {
      box-shadow: 0px 0px 10px 0px #000;
    }

    .show {
      top: -7px;
      position: fixed;
      width: 100%;
      color: white;
      height: 50px;
      background: rgba(0%, 50%, 75%, 0.4);
      border-bottom: 0px solid #A6E2FF;

      box-shadow: 0px 0px 5px 0px #000;
      left: 0px;
    }

    a {
      color: #009;
      text-decoration: none;
      text-shadow: #666;
    }
  </style>
</head>


<body>

  <div class="show">
    <div style="position:absolute;">




      <!-- <div class="menu1"><a href="home.php"><img  style="position:absolute; left: 210px; top: -13px;" src="img/home.png"  alt="Saisie"  /></a></div>
<div class="menu1"><a href="applications.php"><img  style="position:absolute; left: 250px; top: -13px; " src="img/app.png"  /></a></div>
      <div class="menu1"><a href="logout.php"><img  style="position:absolute; left: 280px; top: -13px; " src="img/logout.png" /></a></div>-->

      <?php
      $noon = date('12:00:00');
      $evening = date('17:30:00');
      $now = date('H:i:s');
      if ($now > $noon && $now < $evening) {
        echo '<br>&nbsp;&nbsp;&nbsp;Good Afternoon <a style="color:white;" href="userprofile.php?user=' . $_SESSION['name'] . '">' . ucwords($_SESSION['name']) . '</a> ';
      } elseif ($now > $evening) {
        echo '<br>&nbsp;&nbsp;&nbsp;Good Evening <a style="color:white;" href="userprofile.php?user=' . $_SESSION['name'] . '">' . ucwords($_SESSION['name']) . '</a> ';
      } else {
        echo '<br>&nbsp;&nbsp;&nbsp;Good Morning <a style="color:white;" href="userprofile.php?user=' . $_SESSION['name'] . '">' . ucwords($_SESSION['name']) . '</a> ';
      }

      ?>

    </div>
  </div>


  <div style="width: 432px; height: 290px; box-shadow: 2px 2px 0px 0px #000; border: 1px solid #09F; border-radius: 9px 9px 9px 9px; overflow: auto; background-color: #FFF; margin:auto; margin-top: 101px; opacity:0.8;	">

    <table width="0" border="0" cellspacing="10" cellpadding="0">
      <form action="forgot_password.php" method="post" autocomplete="off">
        <th colspan="2">
          <font size=+2>
            <center>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<u>&nbsp;Password Recovery&nbsp;</u></center>
          </font>
        </th>
        <tr><br /></tr>
        <tr>
          <td>&nbsp;&nbsp;Name</td>
          <td>
            <input type="text" placeholder="Enter your name..." style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="name" size="30" required />
          </td>
        </tr>
        <tr>
          <td>&nbsp;&nbsp;Username</td>
          <td><input type="text" placeholder="Enter your username..." style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="username" size="30" required autocomplete="off" /></td>
        </tr>
        <tr>
          <td></td>
          <td><button class="button"><span>Next </span></button></td>
        </tr>
      </form>
    </table>
    <?php echo '<center>' . $msg . '</center>'; ?>


    <br />
  </div>
  <?php include(__DIR__ . '/foot.php'); ?>