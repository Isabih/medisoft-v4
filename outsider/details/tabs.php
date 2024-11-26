  <?php
    include('../link.php');
    $id = $_GET['id'];
    $insu = $_GET['insu'];
    $date = $_GET['date'];
  ?>
  <html>
  <head>
    <title>EasyTabs Demo</title>
    <script src="../vendor/jquery-1.7.1.min.js" type="text/javascript"></script>
    <script src="../vendor/jquery.hashchange.min.js" type="text/javascript"></script>
    <script src="../lib/jquery.easytabs.min.js" type="text/javascript"></script>
    <?php

      session_start();
      if (!$_SESSION['valid_user']) {
        header("Location: login.php");
        exit;
      }
      ////////////////////////
      $idletime = 900;
      if (isset($_SESSION['timeout'])) {
        $session_life = time() - $_SESSION['timeout'];
        if ($session_life > $idletime) {
          header("Location: logout.php");
        }
      }
      $_SESSION['timeout'] = time();
      /////////////////////
    ?>
    <style>

      /* Example Styles  */
      .etabs {
        margin: 0;
        padding: 0;
      }

      .tab {
        display: inline-block;
        zoom: 1;
        text-decoration:none;
        *display: inline;
        background: #eee;
        border: solid 1px #06F;
        color: #000;
        border-bottom: none;
        -moz-border-radius: 4px 4px 0 0;
        -webkit-border-radius: 4px 4px 0 0;
      }

      .tab a {
        font-size: 14px;
        text-decoration: none;
        color: #000;
        line-height: 2em;
        display: block;
        padding: 0 10px;
        outline: none;
      }

      .tab a:hover {
        text-decoration: none;
      }

      .tab:hover {
        background-color: #CAE4FF;
      }

      .tab.active {
        background: #fff;
        box-shadow: 0px 0px 5px 0px #000;
        padding-top: 6px;
        position: relative;
        top: 1px;
        border: 3px solid #F00;
      }

      .tab a.active {
        font-weight: bold;
      }

      .tab-container .panel-container {
        background: #fff;
        border: solid #666 1px;
        padding: 10px;
        -moz-border-radius: 0 4px 4px 4px;
        -webkit-border-radius: 0 4px 4px 4px;
      }

      .panel-container {
        margin-bottom: 10px;
        height: 220px;
      }
    </style>

    <script type="text/javascript">
      $(document).ready(function() {
        $('#tab-container').easytabs();
      });
    </script>
  </head>

  <body>
    <div id="tab-container" class='tab-container'>
      <ul class='etabs'>
        <?php
          $med = "SELECT * FROM orders,clients WHERE clients.client_id=orders.client_id AND orders.client_id='$id' AND clients.insurance='$insu' AND orders.date='$date'";
          $rtvalmed = mysqli_query($link, $med);
          if (!$rtvalmed) {
            die('Could not get data: ' . mysqli_error($link));
          }
          if (mysqli_num_rows($rtvalmed) > 0) {
            $res = mysqli_fetch_array($rtvalmed, MYSQLI_ASSOC);
            $service = $res['service'];
        ?>
        <li class="tab"><a href="#conso"><strong>CONSOMABLES</strong></a></li>   
        <li class="tab"><a href="#amb"><strong>AMBULANCE</strong></a></li>
        <li class="tab"><a href="#fac"><strong>FACTURE</strong></a></li>
        <?php 
          } else {
            echo '<li class="tab" style="width:150px"><a href="#serv"><center><strong>SERVICES</strong></center></a></li>';
          }
        ?>
      </ul>
      <div class='panel-container'>
        <?php
          $res = mysqli_fetch_array($rtvalmed, MYSQLI_ASSOC);
          @$service = $res['service'];
          if ($service == '') {
            echo '<div id="serv">';
            include("service.php");
            echo '<img src="../img/serv.jpg"  style=" left:1050px; position:absolute; height:150px; width:150px;">   
            </div>';
          } else {
        ?>
        <div id="conso">
        <?php echo'<iframe style="position:absolute; border: 0px solid #F00; width: 549px; height: 216px;" src="../consultation/conso.php?id=' . $id . '&insu=' . $insu . '&date=' . $date . '&service=' . $service . '"></iframe>'; ?>
        <img src="../img/cons.jpg"  style=" left:950px; position:absolute; height:150px; width:300px;"> 
        </div>  
        <div id="amb">
        <?php echo'<iframe style="position: absolute; border: 0px solid #F00; width: 549px; height: 70px; " src="ambu.php?id=' . $id . '&insu=' . $insu . '&date=' . $date . '&service=' . $service . '"></iframe>';?>
        <img src="../img/amb.jpg"  style=" left:1050px; position:absolute; height:150px; width:200px;"> 
        </div>  
        <div id="fac">
        <?php echo'<iframe style="position: absolute; border: 0px solid #F00; width: 549px; height: 320px; " src="bill.php?id=' . $id . '&insu=' . $insu . '&date=' . $date . '&service=' . $service . '"></iframe>';?>
        </div>
        <?php }?>
      </div>
    </div>
  </body>

  </html>