<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
   <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
   <script type="text/javascript" src="highslide/highslide-with-html.js"></script>
   <link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
   <link rel="stylesheet" href="styles.css">
   <script src="http://code.jquery.com/jquery-latest.min.js" type="text/javascript"></script>
   <script src="script.js"></script>
   <title>Untitled Document</title>
</head>

<body>
   <img src="img/alert.png" width="24" height="24" />
   <font color="#FF0000" size="+3">Stock Alerts</font>
   <div style="font-size:16px;overflow:auto;background-color:#FFF0F0;padding-left:0px;border:2px solid red;border-radius:2px;height:100%; width: 100%;">
      <?php
      include(__DIR__ . '/link.php');
      $i = 0;
      $per = "SELECT DISTINCT stock_consum.consum_id FROM stock_consum,consommables WHERE stock_consum.consum_id=consommables.id AND balance <=100 ORDER BY name_consommable";
      $retvalper = mysqli_query($link, $per);
      if (! $retvalper) {
         die('Could not get data: ' . mysqli_error($link));
      }
      while ($rowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
         $pi = $rowper['consum_id'];

         $pe = "SELECT name_consommable,balance FROM stock_consum,consommables WHERE stock_consum.consum_id=consommables.id AND stock_consum.consum_id=$pi ORDER BY stock_id DESC LIMIT 1";
         $retvalpe = mysqli_query($link, $pe);
         if (! $retvalpe) {
            die('Could not get data: ' . mysqli_error($link));
         }
         while ($rowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
            echo $rowpe['name_consommable'] . '<font color="#FF0000">----<strong>' . $rowpe['balance'] . '</strong></font><br>';
         }
      }
      ?>
   </div>
</body>

</html>