<?php include(__DIR__ . '/head.php'); ?>
<?php include(__DIR__ . '/navbar.php'); ?>
<title>.::STOCK::.</title>

<div style="width:90% !important;border:0px solid #09F;margin:0 auto;position:relative;top:20px;">
  <div class="row">
    <div class="col-lg-8 mt-5">
      <div style="background-color:#ECF5FF !important;width:100%;opacity:1;position:relative;box-shadow:0px 0px 0px #888;padding:2px;margin:1px 0;box-shadow:inset 5px 5px 5px rgba(0,0,0,.2);-webkit-box-shadow:inset 0 1px 4px rgba(0,0,0,.2);-webkit-border-radius:10px;border-color:#000;box-shadow:0px 0px 5px #000;height:88vh;overflow:auto;">
        <div style="position:absolute;border:0px solid #09F;overflow:hidden;background-color:#FFF;left:-1px;top:7px;width:100%;height:660px;">
          <div style="position:absolute;z-index:1;border-radius:0px 200px 10px 10px;width:360px;border:1px solid #09F;height:25px;background-color:#BDF;left:4px;top:33px;color:#000;padding-left:20px;padding-top:3px;"><b>STOCK MANAGEMENT (MEDICINES)</b></div>
          <div style="width:99.5%;height:95%;box-shadow:0px 0px 5px 0px #000;border:1px solid #09F;position:relative;background-color:#FFF;left:4px;top:60px;overflow:auto;">
            <?php if ($levels == 3) { ?>
              <iframe style="border: 0px solid #09F; overflow: hidden; background-color: #FFF; width: 100%; height: 600px;" src="tabs_stockx.php"></iframe>
            <?php } else {
              header("location:no.php");
            } ?>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-4 mt-5">
      <iframe src="iframe2.php" style="background-color: #FFF; font-size:22px; padding-left:0px; opacity: 0.7; border: 1px solid #09C; border-radius: 6px; height: 100%; width:100%;"></iframe>
    </div>
  </div>
</div>

<?php include(__DIR__ . '/foot.php'); ?>




<!-- <!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="refresh" content="">
<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon"/>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<link href="css.css" rel="stylesheet" type="text/css" media="screen" />
<script type="text/javascript" src="highslide/highslide-with-html.js"></script>
<link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
<script type="text/javascript">
hs.graphicsDir = 'highslide/graphics/';
hs.outlineType = 'rounded-white';
hs.wrapperClassName = 'draggable-header';
</script>
<title>.::PHARMACIE STOCK::.</title>
<style>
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
<?php
// session_start();
// error_reporting(E_ERROR | E_PARSE);
// if(!$_SESSION['valid_user']){
//     header("Location: login.php");
//     exit;
// } 
?>
<?php
// include(__DIR__ . '/link.php');
// session_start();
//   if(!$_SESSION['name']){
//       header("Location: login.php");
//       exit;
//   } 
//   $name=$_SESSION['name'];
//   $usr=$_SESSION['name'];
//   $select_query = "SELECT * FROM users WHERE fullname='$usr'";
//       $select_query_run = mysqli_query($link,$select_query);    
//       if($select_query_run)
//       {
//         if(mysqli_num_rows($select_query_run) > 0)
//         {
//           $row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC);          
//           $use_id=$row['id'];
//           $fullname=$row['fullname'];
//           $post=$row['post'];
//           $username=$row['username'];
//           $password=$row['password'];
//           $levels=$row['levels'];
//         }
//         else
//         {   die('Error in the SELECT query' . mysqli_error($link));    }
//       }
?>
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
.button span { cursor: pointer; display: inline-block; position: relative; transition: 0.5s;}
.button span:after { content: '»'; position: absolute; opacity: 0; top: 0; right: -20px; transition: 0.5s;}
.button:hover span { padding-right: 25px; }
.button:hover span:after { opacity: 1; right: 0;}
.content1
{width: 1070px;opacity:1;background-image: url(images/content2.png);background-repeat:no-repeat;background-color:#FFF;position:absolute;left:18px;top:114px;
box-shadow:0px 0px 0px #888888;padding:2px;margin:1px 0;border:0px solid #000;box-shadow:inset 5px 5px 5px rgba(0,0,0,.2);border-radius:0px 0px 0px 0px;
-webkit-box-shadow:inset 0 1px 4px rgba(0,0,0,.2);-webkit-border-radius:10px;border-color:#000;box-shadow:0px 0px 5px #000;height:506px;overflow:auto;
}
.img12
{
position:absolute;background-color:#FFF;background-repeat:no-repeat;top:48px;z-index:0;left:198px;width:1070px;height: 92px;border-radius: 0px 0px 0px 0px;
	border: 0px solid #000;	border-color: #000;}
input, select{border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;}
</style>
</head>
<body>
<div class="all_container">
<div class="show"></div>
<div class="liguini">
<div class="img12">
<div style="position: absolute; border-radius: 0px 200px 10px 10px; top:20px; width: 500px; font-family:Tahoma, Geneva, sans-serif; border: 0px solid #09F; height: 25px; left: 28px;"><b>GESTION DE LA PHARMACIE STOCK </b></div>
</div>
<?php
/*if ($_SESSION['phar']=='pharmacist' || $_SESSION['post']=='nurse' || $_SESSION['post']=='accountant' || $_SESSION['post']=='titulaire' || $_SESSION['post']=='admin')
{
echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
<form action="pharmacy.php" method="post">
<button class="button" style="position: absolute; color: white; left: 754px; top: 60px;" ><span>POINTAGE DE DISTRIBUTION</span></button>
</form>';
}*/
?>
<div class="show">
    <div style="position:absolute;">              
       <?php
        // if ($_SESSION['post']!='nurse' && $_SESSION['post']!='pharmacist')
        // 	{
        //   echo'<div class="menu1"><a href="home.php"><img  style="position:absolute; left: 210px; top: -13px;" src="img/home.png"  alt="Saisie"  /></a></div>';
        //   	}
        ?>      
	  <div class="menu1"><a href="applications.php"><img  style="position:absolute; left: 250px; top: -13px; " src="img/app.png"  /></a></div>
      <div class="menu1"><a href="logout.php"><img  style="position:absolute; left: 280px; top: -13px; " src="img/logout.png" /></a></div>
	  <div class="menu1"><a href="inbox.php" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )"><img  style="position:absolute; left: 310px; top: -13px; " src="img/coment2.png" />
        <?php
        // $products="SELECT count(msg) AS msgs FROM messages,users WHERE users.id=messages.from_id AND messages.to_id='$use_id' AND ifread=0 ORDER BY msg_date DESC";
        //           $retval = mysqli_query($link,$products);
        //           if(! $retval )
        //             {  die('Could not get data: ' . mysqli_error($link));  }    
        //           while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
        //             {								 			 
        //               $msgs=$row['msgs'];
        //               if($msgs>0)
        //               {
        //                 echo'<span class="blink" style="position:absolute; left: 330px; top: -22px; background-color:#FF0; border-radius:60%; ">';
        //                 echo $msgs;
        //                 echo'</span>';
        //               }
        //             }
        ?>
        </a>
      </div>
<?php
// 	$noon=date('12:00:00');
// $evening=date('17:30:00');
// $now=date('H:i:s');
// if($now>$noon && $now<$evening)
// { echo'<br>Bon Apres-midi <a style="color:white;" href="userprofile.php?user='.$_SESSION['name'].'">'.ucwords($_SESSION['name']).'</a> !'; }
// elseif($now>$evening)
// { echo'<br>Bonsoir <a style="color:white;" href="userprofile.php?user='.$_SESSION['name'].'">'.ucwords($_SESSION['name']).'</a> !'; }
// else
// { echo'<br>Bonjour <a style="color:white;" href="userprofile.php?user='.$_SESSION['name'].'">'.ucwords($_SESSION['name']).'</a> !'; } 
?>      
    </div>   
</div>
</div>
<div class="content1" style="top:80px; height:700px;"><br /><br /><br />
<?php if ($levels == 3) { ?>
<iframe style="position: absolute; overflow: hidden; border: 0px solid #FFF; background-color: #FFF; left: -1px; top: 7px; width: 1060px; height: 690px;" src="tabs_stock.php"></iframe>
<?php } else {
  header("location:no.php");
} ?>
</div>
<iframe src="iframe2.php" style="position: absolute; background-color: #FFF; font-size:22px; padding-left:10px; opacity: 0.7; border: 1px solid #09C; border-radius: 6px; height: 583px; width: 387px; left: 1100px; top: 34px;"></iframe>
</body>
</html> -->