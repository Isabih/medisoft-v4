<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <!--<link href="css.css" rel="stylesheet" type="text/css" media="screen" />-->
  <title>.::Inbox::.</title>
  <style>
    body {
      background-image: url(../img/31.jpg);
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

    .sele {
      width: 190px;
      height: 30px;
      border: 1px solid #069;
    }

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
  </style>
  <script src="ckeditor/ckeditor.js"></script>
</head>
<?php
include(__DIR__ . '/../link.php');
session_start();
error_reporting(E_ERROR | E_PARSE);
if (!$_SESSION['valid_user']) {
  header("Location: ../login.php");
  exit;
}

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

$msg_id = $_GET['msg_id'];

$qry = "UPDATE messages SET ifread=1 WHERE msg_id='$msg_id'";
$qry_run = mysqli_query($link, $qry);
if (!$qry_run) {
  die('Could not Update data: ' . mysqli_error($link));
}


$products = "SELECT * FROM messages,users WHERE users.id=messages.from_id AND messages.msg_id = '$msg_id'";
$retval = mysqli_query($link, $products);
if (! $retval) {
  die('Could not get data: ' . mysqli_error($link));
}


while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
  $user_id = $row['id'];
  $read = $row['ifread'];
  $msg_id = $row['msg_id'];
  $sender = $row['fullname'];
  $subject = $row['subject'];
  $msg = $row['msg'];
}
?>

<body>

  <div class="show">
    <div style="position:absolute;">




      <!--<div class="menu1"><a href="home.php"><img  style="position:absolute; left: 210px; top: -13px;" src="img/home.png"  alt="Saisie"  /></a></div>
<div class="menu1"><a href="applications.php"><img  style="position:absolute; left: 250px; top: -13px; " src="img/app.png"  /></a></div>
      <div class="menu1"><a href="logout.php"><img  style="position:absolute; left: 280px; top: -13px; " src="img/logout.png" /></a></div>-->
      <div class="menu1"><a href="../inbox.php"><img style="position:absolute; left: 160px; top: -13px; " src="../img/coment2.png" />
          <?php
          $products = "SELECT count(msg) AS msgs FROM messages,users WHERE users.id=messages.from_id AND messages.to_id = '$use_id' AND ifread=0 ORDER BY msg_date DESC  ";
          $retval = mysqli_query($link, $products);
          if (! $retval) {
            die('Could not get data: ' . mysqli_error($link));
          }


          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $msgs = $row['msgs'];
            if ($msgs > 0) {
              echo '<span class="blink" style="position:absolute; left: 180px; top: -22px; background-color:#FF0; border-radius:60%; ">';
              echo $msgs;
              echo '</span>';
            }
          }
          ?>
        </a></div>

      <?php
      $noon = date('12:00:00');
      $evening = date('17:30:00');
      $now = date('H:i:s');
      if ($now > $noon && $now < $evening) {
        echo '<br>Good Afternoon ' . ucwords($_SESSION['name']) . ' !';
      } elseif ($now > $evening) {
        echo '<br>Good Evening ' . ucwords($_SESSION['name']) . ' !';
      } else {
        echo '<br>Good Morning ' . ucwords($_SESSION['name']) . ' !';
      }
      ?>

    </div>
  </div>


  <div style="width: 90%; height: 600px; box-shadow: 2px 2px 0px  #000; opacity:0.8; border: 1px solid #09F; border-radius: 9px 9px 9px 9px; overflow: auto; position: relative; background-color: #FFF; margin:auto; top: 42px;	">


    <table style="margin:auto;" width="90%" border="0" cellspacing="10" cellpadding="0">
      <form action="show_msg.php" method="post" autocomplete="off">
        <th colspan="2">
          <font size=+2>
            <center><u>Inbox Message</u></center>
          </font>
        </th>
        <tr></tr>
        <tr></tr>
        <tr>
          <td>From:</td>
          <td>
            <input type="text" style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="from" size="30" value="<?php echo $sender; ?> " />
          </td>

        </tr>
        <tr>
          <td>Subject:</td>
          <td>

            <input type="text" style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="subject" size="30" value="<?php echo $subject; ?> " />

          </td>
        </tr>
        <tr>
          <td>Message:</td>
          <td><textarea id="long_desc" style="border: 1px solid #069;  padding-left:30px;  font-size:16px;" name="message" cols="80" rows="10" value="" required autocomplete="off" autofocus disabled="disabled"><?php echo $msg; ?></textarea></td>
        </tr>
      </form>

      <tr>
        <td></td>

        <td>
          <form action="compose.php" method="post" autocomplete="off">
            <input type="hidden" name="sender1" value="<?php echo $sender; ?>" />
            <input type="hidden" name="subject1" value="<?php echo $subject; ?>" />
            <input type="hidden" name="mess" value="<?php echo $msg; ?>" />
            <input type="hidden" name="user_id1" value="<?php echo $user_id; ?>" />
            <input class="button" type="submit" name="reply" value="Reply" />
            <!--<button class="button" ><span>Reply </span></button>-->
          </form>
        </td>
      </tr>

      <tr>
        <td></td>
        <!-- <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<button class="button" ><span>Prev </span></button>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<button class="button" ><span>Next </span></button></td>-->
      </tr>

    </table>
    <?php echo '<center>' . $msg1 . '</center>'; ?>



    <br />
  </div>
  <!--</div>-->

  <script type="text/javascript">
    // Initialize CKEditor
    //CKEDITOR.inline( 'short_desc');

    CKEDITOR.replace('long_desc', {

      width: "800px",
      height: "200px"

    });
  </script>
</body>

</html>