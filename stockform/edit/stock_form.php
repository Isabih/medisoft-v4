<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <meta http-equiv="refresh" content="" />
  <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
  <title>.::STOCK FORM::.</title>
  <link href="../../dist/css/style.min.css" rel="stylesheet">
  <script type="text/javascript" src="../../highslide/highslide-with-html.js"></script>
  <link rel="stylesheet" type="text/css" href="../../highslide/highslide.css" />
  <link rel="stylesheet" href="../../css/medisoft.css">
  <script type="text/javascript">
    hs.graphicsDir = '../../highslide/graphics/';
    hs.outlineType = 'rounded-white';
    hs.wrapperClassName = 'draggable-header';
  </script>
  <style>
    .dropbtn {
      background-color: #000;
      color: white;
      padding: 16px;
      font-size: 16px;
      border: none;
      position: absolute;
      position: fixed;
      left: -60px;
      height: 140px;
      border-radius: 10%;
    }

    .dropdown {
      position: absolute;
      display: inline-block;
      z-index: 1;
      top: 350px;
    }

    .dropdown-content {
      position: absolute;
      display: none;
      background-color: #CCC;
      font-size: 16px;
      min-width: 140px;
      z-index: 1;
      border-radius: 0px 10% 10% 0%;
      top: 350px;
      position: fixed;
    }

    .dropdown-content a {
      color: black;
      padding: 12px 16px;
      text-decoration: none;
      display: block;
    }

    .dropdown-content a:hover {
      background-color: #ddd;
      border-radius: 30%;
    }

    .dropdown:hover .dropdown-content {
      display: block;
    }

    .dropdown:hover .dropbtn {
      background-color: #000;
    }
  </style>
</head>

<body>
  <?php
  error_reporting(E_PARSE | E_ERROR);
  include(__DIR__ . '/../../link.php');
  $prod_id = $_GET['product'];
  include __DIR__ . '/stock_manage.php';
  ?>
  <!------------------------------------------------------------------------------------------------------------------------------------------------>
  <div style="position:absolute; padding:1px; font-size:20px;  position:fixed;  top:0px; left:0px; box-shadow: 0px 0px 5px 0px #000; height:50px; width:100%; background-color:#FFF; background-image:url(../img/grid.jpg)">
    <a style="text-decoration:none; position:absolute;top:8px; right:500px; padding:0px 20px 0px 20px; background-color:#6C0; border-radius:10px 10px 10px 10px;color:#000" href="fiche-stock1.php?product=<?php echo $prod_id ?>" onclick="return hs.htmlExpand(this, { objectType:'iframe', width:950, height:400} )">New Stock</a>
    <!--<a href="#" style="text-decoration:none;color:#000;position:absolute;top:3px;right:50px"><strong> CBHI Dashboard <img src="img/play.png" width="16" height="16" /></strong></a> -->
  </div><br /><br />
  <!------------------------------------------------------------------------------------------------------------------------------------------------>

  <!--//pppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppp//-->
  <div class="dropdown">
    <button class="dropbtn">Menu</button>
    <div class="dropdown-content">
      <a href="../fiche-stock-edit.php?product=<?php echo $prod_id ?>" onclick="return hs.htmlExpand(this, { objectType:'iframe', width:950, height:400} )">Edit Quantity</a>
      <a href="../fiche-stock1.php?product=<?php echo $prod_id ?>" onclick="return hs.htmlExpand(this, { objectType:'iframe', width:950, height:400} )">New Stock</a>
      <!-- <a href="../addcoment.php" onClick="return hs.htmlExpand(this, { objectType:'iframe', width:1400})">Add a Comment</a> -->
      <a href="../sto.php?product=<?php echo $prod_id ?>" onclick="return hs.htmlExpand(this, { objectType:'iframe', width:950, height:400} )">Edit Information</a>
    </div>
  </div>
  <!--///pppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppppp//-->
  <div class="container mt-2 mb-2" style="background-color:#FBF;"> <br>
    <!-- =========================== DETAILS OF MEDICAL ============================= -->
    <table class="ml-4 mr-2 mt-2" style="border-collapse:collapse; border:2px solid #000; width:95%" cellpadding="0" cellspacing="0" border="1">
      <tr style="border:2px solid #000;">
        <th style="padding-left:-1px;" colspan="10">
          <table cellspacing="0" style="border-collapse:collapse; width:100%;" border="0" cellpadding="0">
            <tr>
              <th colspan="13">&nbsp;<?php include(__DIR__ . '/header.php') ?></th>
              <th></th>
              <th>

              </th>
              <th></th>
            </tr>
            <tr>
              <th colspan="10"></th>
              <th></th>
              <th></th>
              <th></th>
              <th>
                <table cellspacing="0" style="border-collapse:collapse; width:100%;" border="1" cellpadding="0">
                  <tr>
                    <th style="height:24px;">Stock Card No:.....</th>
                  </tr>
                </table>
                <br>
              </th>
              <th></th>
              <a href="../stock_form.php?product=<?php echo $prod_id ?>" class="btn btn-info">Back to Fiche</a>

              <th style="width:38%"><br><br><br>

                <?php medecine_info($prod_id); //in stock manage file 
                ?>
                <br>
              </th>
            </tr>
            <tr>
              <th colspan="12" style="width:18%">
                <?php //address(); //in header file 
                ?>
                <br>
              </th>
              <th style="width:18%"> </th>
              <th colspan="5">
                <?php product_info_med($prod_code, $prod_id, $unit_issue, $storage_cond); //in stock manage file
                ?>
              </th>
            </tr>
          </table>
          <br />
          <br />
        </th>
      </tr>

      <?php
      titles();
      data_stock($prod_id, 'stock', 'prod_id');
      monthly_report($prod_id, 'stock', 'prod_id');
      ?>
    </table>
    <!-- =============================END DETAILS OF MEDICAL============================ -->
    <br>
  </div>
</body>

</html>