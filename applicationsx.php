<?php include(__DIR__ . '/head.php'); ?>
<title>.::APPLICATIONS::.</title>
<?php include(__DIR__ . '/navbar.php'); ?>
<?php include(__DIR__ . '/lib/library.php'); ?>

<div class="home-inner">
  <div class="container">
    <div class="row">
      <div class="col-lg-8 pt-4">
        <div class="row insu">
          <?php
          if ($_SESSION['post'] == 'nurse' || $_SESSION['post'] == 'pharmacist' || $_SESSION['post'] == 'midwife' || $_SESSION['post'] == 'doctor' || $_SESSION['post'] == 'dentist') {
            app_card('...', 'img/dette2.png', '#');
            app_card('...', 'img/dette2.png', '#');
            app_card('REPORTS', 'img/report.png', 'applications-fichex.php');
            app_card('...', 'img/dette2.png', '#');

            app_card('PRICING', 'img/tarif.JPG', 'pricingx.php');
            app_card('PHARMACY', 'img/med.png', 'applications0x.php');
            app_card('POINTAGE', 'img/open.png', 'pharmacy/pointage.php');
            app_card('CONSULTATION', 'img/opdd.png', 'applications1x.php');

            echo '<div class="col-lg-12 col-sm-12 d-none d-lg-block d-md-block">';
            echo '<div class="card bg-default text-center pb-lg-4 pt-lg-4 pb-sm-1 pt-sm-1">';
            echo '<div class="card-body">';
            echo ' <div class="d-none d-sm-none d-lg-block" style="width: 60px; height: 53px;"></div> ';
            echo ' <h6 class="text-dark">&nbsp;</h6> ';
            echo ' </div> ';
            echo ' </div> ';
            echo '</div>';
          } elseif ($_SESSION['post'] == 'reception' || $_SESSION['post'] == 'caissiere' || $_SESSION['post'] == 'other') {
            app_card('CASHIER', 'img/Journal.png', 'cashier/pages/dashboard.php');
            app_card('INVOICES', 'img/fac.JPG', 'reports/factures.php');
            // app_card('INVOICES', 'img/fac.JPG', 'invoices/invoices.php');
            app_card('DATA MANAGER', 'img/income.jpg', 'manager/dashboard.php');
            app_card('PHARMACY', 'img/med.png', 'applications0x.php');
            app_card('LABORATORY', 'img/lab1.png', 'labo/laboratoryx.php');
            app_card('PRICING', 'img/tarif.JPG', 'pricingx.php');
            app_card('HISTORIQUE', 'img/client.JPG', 'clientsx.php');
            app_card('REPORTS', 'img/report.png', 'applications-fichex.php');
            app_card('VERIFICATION', 'https://cdn-icons-png.flaticon.com/512/847/847969.png', 'accessx.php');
            app_card('USERS', 'img/users.png', 'usercontrolx.php');
            app_card('CONSUMABLES', 'img/cons-image.png', 'consum-recx.php');
          } else if($_SESSION['post'] == 'admin'){
            app_card('CASHIER', 'img/Journal.png', 'journalx.php');
            app_card('INVOICES', 'img/fac.JPG', 'reports/factures.php');
            // app_card('INVOICES', 'img/fac.JPG', 'invoices/invoices.php');
            app_card('DATA MANAGER', 'img/income.jpg', 'manager/dashboard.php');
            app_card('PHARMACY', 'img/med.png', 'applications0x.php');
            app_card('LABORATORY', 'img/lab1.png', 'labo/laboratoryx.php');
            app_card('PRICING', 'img/tarif.JPG', 'pricingx.php');
            app_card('HISTORIQUE', 'img/client.JPG', 'clientsx.php');
            app_card('REPORTS', 'img/report.png', 'applications-fichex.php');
            app_card('Medisoft Admin', 'https://cdn-icons-png.flaticon.com/512/847/847969.png', 'settings/dashboard.php');
            app_card('USERS', 'img/users.png', 'usercontrolx.php');
            app_card('CONSUMABLES', 'img/cons-image.png', 'consum-recx.php');
            app_card('CONSULTATION', 'img/consult.png', 'applications1x.php');
          }else {
            app_card('CASHIER', 'img/Journal.png', 'journalx.php');
            app_card('INVOICES', 'img/fac.JPG', 'reports/factures.php');
            // app_card('INVOICES', 'img/fac.JPG', 'invoices/invoices.php');
            app_card('DATA MANAGER', 'img/income.jpg', 'manager/dashboard.php');
            app_card('PHARMACY', 'img/med.png', 'applications0x.php');
            app_card('LABORATORY', 'img/lab1.png', 'labo/laboratoryx.php');
            app_card('PRICING', 'img/tarif.JPG', 'pricingx.php');
            app_card('HISTORIQUE', 'img/client.JPG', 'clientsx.php');
            app_card('REPORTS', 'img/report.png', 'applications-fichex.php');
            app_card('Medisoft Admin', 'https://cdn-icons-png.flaticon.com/512/847/847969.png', '#');
            app_card('USERS', 'img/users.png', 'usercontrolx.php');
            app_card('CONSUMABLES', 'img/cons-image.png', 'consum-recx.php');
            app_card('CONSULTATION', 'img/consult.png', 'applications1x.php');
          }
          ?>
          <div style="position:absolute;border-radius:0px 200px 10px 10px;width:200px;border:0px solid #09F;height:38px;background-color:#BDF;left:0px;top:1px;padding-left:10px;color:#000;padding-top:8px;"><b>APPLICATIONS</b></div>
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