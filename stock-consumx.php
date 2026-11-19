<?php include(__DIR__ . '/head.php'); ?>
<?php include(__DIR__ . '/navbar.php'); ?>
<title>.::STOCK::.</title>

<div class="container">
  <div class="row">
    <div class="col-lg-8 mt-5">
      <div style="background-color:#ECF5FF !important;width:100%;opacity:1;position:relative;box-shadow:0px 0px 0px #888;padding:2px;margin:1px 0;box-shadow:inset 5px 5px 5px rgba(0,0,0,.2);-webkit-box-shadow:inset 0 1px 4px rgba(0,0,0,.2);-webkit-border-radius:10px;border-color:#000;box-shadow:0px 0px 5px #000;height:88vh;overflow:auto;">
        <div style="position:absolute;border:0px solid #09F;overflow:hidden;background-color:#FFF;left:-1px;top:7px;width:100%;height:660px;">
          <div style="position:absolute;z-index:1;border-radius:0px 200px 10px 10px;width:360px;border:1px solid #09F;height:25px;background-color:#BDF;left:4px;top:33px;color:#000;padding-left:20px;padding-top:3px;"><b>STOCK MANAGEMENT (CONSUMABLES)</b></div>
          <div style="width:99.5%;height:95%;box-shadow:0px 0px 5px 0px #000;border:1px solid #09F;position:relative;background-color:#FFF;left:4px;top:60px;overflow:auto;">
            <?php if ($levels == 3) { ?>
              <iframe style="border: 0px solid #09F; overflow: hidden; background-color: #FFF; width: 100%; height: 600px;" src="tabs_stock_consumx.php"></iframe>
            <?php } else {
              header("location:no.php");
            } ?>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-4 mt-5">
      <iframe src="iframe-consum2.php" style="background-color: #FFF; font-size:22px; padding-left:0px; opacity: 0.7; border: 1px solid #09C; border-radius: 6px; height: 100%; width:100%;"></iframe>
    </div>
  </div>
</div>

<?php include(__DIR__ . '/foot.php'); ?>