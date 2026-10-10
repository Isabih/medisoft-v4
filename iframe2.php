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
      $per = "SELECT DISTINCT stock.prod_id FROM stock,products WHERE stock.prod_id=products.prod_id AND balance <=100 ORDER BY stock.prod_id";
      $retvalper = mysqli_query($link, $per);
      if (! $retvalper) {
         die('Could not get data: ' . mysqli_error($link));
      }
      while ($rowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
         $pi = $rowper['prod_id'];

         $pe = "SELECT description,balance FROM stock,products WHERE stock.prod_id=products.prod_id AND stock.prod_id=$pi ORDER BY stock_id DESC LIMIT 1";
         $retvalpe = mysqli_query($link, $pe);
         if (! $retvalpe) {
            die('Could not get data: ' . mysqli_error($link));
         }
         while ($rowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
            echo $rowpe['description'] . '<font color="#FF0000">----<strong>' . $rowpe['balance'] . '</strong></font><br>';
         }
      }
      ?>
   </div>
</body>

</html>