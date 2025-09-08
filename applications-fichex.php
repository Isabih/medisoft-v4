<?php
session_start();
$percentage = $_SESSION['percentage'];
include(__DIR__ . '/head.php'); ?>
<title>.::PHARMACY::.</title>
<?php include(__DIR__ . '/navbar.php'); ?>

<div class="home-inner">
  <div class="container">
    <div class="row">
      <div class="col-lg-8 pt-4">
        <div class="row insu">

          <!--Spacing-->
          <?php function spacing()
          { ?>
            <div class="col-lg-12 col-sm-12 d-none d-lg-block d-md-block">
              <div class="card bg-default text-center pb-lg-4 pt-lg-4 pb-sm-1 pt-sm-1">
                <div class="card-body">
                  <div class="d-none d-sm-none d-lg-block" style="width: 60px; height: 53px;"></div>
                  <h6 class="text-dark">&nbsp;</h6>
                </div>
              </div>
            </div>
          <?php
          }
          spacing();
          // <!--End Spacing-->
          function card($ahref, $img, $cardname)
          {
          ?>
            <div class="col-lg-3 col-sm-3">
              <a href="<?= $ahref ?>">
                <div class="card bg-default text-center pb-lg-4 pt-lg-4 pb-sm-4 pt-sm-4 card-hover">
                  <div class="card-body">
                    <img style="width: 60px; height: 53px;" src="<?= $img ?>" />
                    <h6 class="text-dark">&nbsp;<?= $cardname ?></h6>
                  </div>
                </div>
              </a>
            </div>
          <?php
          }

          card('registre/export.php', 'img/json.png', 'Generate JSON');
          if ($percentage == 1)
            card('fiche-ten/fiche-musax.php', 'img/report.jpg', 'FORMS');
          else {
            card('fiche/fiche-musax.php', 'img/report.jpg', 'FORMS');
          }
          card('fiche-musa-pdf.php', 'img/pdf1.png', 'PDF DOWNLOADS');
          card('reports_musa.php', 'img/report3.png', 'REPORTS');
          card('user_service_display.php', 'img/report3.png', 'PATIENTS SERVICES');

          ?>

          <!--Spacing-->
          <?php spacing(); ?>
          <!--End Spacing-->

          <div
            style="position:absolute;border-radius:0px 200px 10px 10px;width:200px;border:0px solid #09F;height:38px;background-color:#BDF;left:0px;top:1px;padding-left:10px;color:#000;padding-top:8px;">
            <b>REPORT</b>
          </div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="card bg-primary text-left card-form">
          <div class="card-body">
            <?php
            if ($_SESSION['post'] == 'nurse' || $_SESSION['post'] == 'pharmacist') {
              echo '<iframe src="iframe.php" style="background-color: #FFF; font-size:22px; padding-left:10px; opacity: 0.7; border: 1px solid #09C; border-radius: 6px; height: 583px; width: 400px;"></iframe>';
            }
            ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include(__DIR__ . '/foot.php'); ?>