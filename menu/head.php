<?php
error_reporting(E_PARSE | E_ERROR);
include(__DIR__ . '/../link.php');
session_start();
if (!$_SESSION['name']) {
  header("Location: ../login.php");
  exit;
}
////////////////////////
$idletime = 900;
if (isset($_SESSION['timeout'])) {
  $session_life = time() - $_SESSION['timeout'];
  if ($session_life > $idletime) {
    header("Location: ../logout.php");
  }
}
$_SESSION['timeout'] = time();
/////////////////////
$name = $_SESSION['name'];
$usr = $_SESSION['name'];
$select_query = "SELECT * FROM users WHERE fullname='$usr'";
$select_query_run = mysqli_query($link, $select_query);
if ($select_query_run) {
  if (mysqli_num_rows($select_query_run) > 0) {
    $row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);
    $use_id = $row['id'];
    $fullname = $row['fullname'];
    $post = $row['post'];
    $username = $row['username'];
    $password = $row['password'];
    $levels = $row['levels'];
  } else {
    die('Error in the SELECT query' . mysqli_error($link));
  }
}
?>
<!DOCTYPE html>
<html dir="ltr" lang="en">

<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <!-- Tell the browser to be responsive to screen width -->
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" type="image/png" sizes="16x16" href="../img/favicon.ico">
  <meta name="description" content="">
  <meta name="author" content="">
  <!-- Favicon icon -->
  <!-- <link rel="shortcut icon" href="../img/icon.jpg" type="image/x-icon"/>     -->
  <!-- Custom CSS -->
  <link href="../dist/css/style.min.css" rel="stylesheet">
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">

  <link href="boot.css" rel="stylesheet" type="text/css" media="screen" />
  <link href="accordion.css" rel="stylesheet">
  <link href="custom.css" rel="stylesheet">
  <script type="text/javascript">
    hs.graphicsDir = 'highslide/graphics/';
    hs.outlineType = 'rounded-white';
    hs.wrapperClassName = 'draggable-header';
  </script>
  <style>
    .blink {
      animation: blinkingText 1.2s infinite;
    }

    @keyframes blinkingText {
      0% {
        background-color: #ff0;
      }

      49% {
        background-color: #ff0;
      }

      60% {
        background-color: transparent;
      }

      99% {
        background-color: transparent;
      }

      100% {
        background-color: #ff0;
      }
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
    .form-container input[type="text"],
    .form-container input[type="password"] {
      width: 100%;
      padding: 15px;
      margin: 5px 0 22px 0;
      border: none;
      background: #f1f1f1;
    }

    /* When the inputs get focus, do something */
    .form-container input[type="text"]:focus,
    .form-container input[type="password"]:focus {
      background-color: #ddd;
      outline: none;
    }

    /* Set a style for the submit/login button */
    .form-container .btn {
      background-color: #04aa6d;
      color: white;
      padding: 16px 20px;
      border: none;
      cursor: pointer;
      width: 100%;
      margin-bottom: 10px;
      opacity: 0.8;
    }

    /* Add a red background color to the cancel button */
    .form-container .cancel {
      background-color: red;
    }

    table#DisplayData {
      border-spacing: 0;
      width: 100%;
      table-layout: absolute;
      border: 1px solid #ccc;
      word-wrap: break-word
    }

    table#DisplayData th,
    td {
      text-align: left;
      border: 1px solid #ddd;
      word-wrap: break-word;
      vertical-align: top;
      margin: auto;
    }

    .show {
      top: -2px;
      position: absolute;
      width: 100%;
      height: 50px;
      background: rgba(0%, 50%, 75%, 0.4);
      border-bottom: 0px solid #A6E2FF;
      box-shadow: 0px 0px 5px 0px #000;
      left: 0px;
    }

    .blink {
      animation: blinkingText 1.2s infinite;
    }
  </style>