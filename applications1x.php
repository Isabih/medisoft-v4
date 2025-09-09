<?php include(__DIR__ . '/head.php'); ?>
<title>.::SERVICES::.</title>
<?php include(__DIR__ . '/navbar.php'); ?>
<?php include(__DIR__ . '/lib/library.php'); ?>

<!-- <div class="home-inner"> -->
<div class="container">
    <div class="row">
        <div class="col-lg-8 pt-4">
            <div class="row insu">
                <?php
          app_card('OPD ADULTS','img/opdd.png','opd/opd-adult.php?service=1');
          app_card('OPHTHALMOLOGY','img/eyes.jpg','opd/opd-adult.php?service=3');
          if($_SESSION['valid_user'] == 'admin'){
            app_card('CPN','img/cpn.jpg','cpn/cpn.php?service=2');
          } else {
            app_card('CPN','img/cpn.jpg','consultation/consultation.php?service=2');
          }
          app_card('EMERGENCY','img/maternity.jpg','consultation/consultation.php?service=5');
          if($_SESSION['valid_user'] == 'admin'){
            app_card('MATERNITY','img/maternity.jpg','maternity/maternity.php?service=5');
          } else {
            app_card('MATERNITY','img/maternity.jpg','consultation/consultation.php?service=5');
          }
          app_card('PCIME KIDS','img/opdd.png','pcmi/pcmi.php?service=7');
          app_card('ARV','img/arv.JPG','consultation/consultation.php?service=6');
          app_card('PF','img/pf.png','consultation/consultation.php?service=4');
          app_card('SURGERY','img/surgery.jpg','consultation/consultation.php?service=8');
          app_card('DENTISTRY','img/dent.png','opd/opd-adult.php?service=9');
          app_card('NCDs','img/ncds.png','ncds/ncds.php?service=10');
          app_card('MENTAL HEALTH','img/mh.jpg','opd/opd-adult.php?service=11');
          // app_card('EMERGENCY','img/emergency.jpg','consultation/consultation.php?service=13');
          app_card('EMERGENCY','img/emergency.jpg','opd/opd-adult.php?service=13');
          app_card('ULTRA-SOUND','img/ultra.jpg','consultation/consultation.php?service=14');
          app_card('PHYSIOTHERAPY','img/physiot.png','opd/opd-adult.php?service=15');
          app_card('','img/noapp.png','opd/opd-adult.php?service=12');
          app_card('','img/noapp.png','opd/opd-adult.php?service=12');
  
          ?>
                <div
                    style="position:absolute;border-radius:0px 200px 10px 10px;width:200px;border:0px solid #09F;height:38px;background-color:#BDF;left:0px;top:1px;padding-left:10px;color:#000;padding-top:8px;">
                    <b>SERVICES</b>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card bg-primary text-left card-form">
            <div class="card-body">
            </div>
        </div>
    </div>
</div>
</div>
</div>

<?php include(__DIR__ . '/foot.php'); ?>