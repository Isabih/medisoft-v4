<?php

function createHeader($heading)
{
?>
  <section class="row content-header ">
    <div class="header-title col-md-3 m-1 header" style="display:flex;">
      <p class="h4 pt-0 ">&emsp; <?= substr($heading, 0, 6) ?></p>
    </div>
    <!-- <div class="col-md-4"> -->
    <!-- <a href="../kwivuza.php" target="_blank" class="button" style="position: absolute; width: 160px; border: 1px solid #09F; height: 31px; left: 5px; top: 5;"> 
            RSSB Kwivuza
        </a>  -->
    <!-- </div> -->
  </section>
<?php } ?>

<?php
function createHeaderDash($icon, $heading, $sub_heading)
{
  // <i class="fa fa-'.$icon.'"></i>
?>
  <section class="row content-header">

    <div class="header-title col-md-9 d-flex">
      <div class="col-md-2">
        <div style="position:absolute;height:78px;border-radius:0px 0px 30px 30px;opacity:0.95;background-repeat:no-repeat;width:200px;background-color:#FFF;box-shadow:0px 0px 5px 0px #000;">
          <img src="img/medisoft.jpeg" width="412" height="149" class="img-fluid img-responsive border-0 m-1 p-2 rounded" alt="Medisoft Logo">
        </div>
      </div>
      <div class="col-md-4 col-sm-6 col-xs-12">
        <div class="mt-4">

          <a href="userprofile.php?user=<?php echo $_SESSION['name']; ?>" class="h4 pt-4 mt-4" style="text-decoration:none;color:#000;">
            &emsp;<?php
                  if (isset($_SESSION['name'])) {
                    echo substr($_SESSION['name'], 0, 28);
                  } else {
                    echo "login again please.";
                  }
                  ?>
          </a>
        </div>
      </div>
      <div class="col-md-4">
        <p class="h4 pt-4">
          &emsp;<?= $heading ?>
        </p>
        &emsp;&emsp;&emsp;<small class="font-weight-bold h6"><?= $sub_heading ?></small>
      </div>
    </div>
    <div class="col-md-3 ml-4 user_options d-flex">
      <span data-ms-lang-slot style="display:inline-flex;align-items:center;background:#1B3B6F;border-radius:10px"></span>
      <a href="homex.php" class="nav-link text-light "><i class="fas fa-home bg-dark p-3 rounded shadow"></i> </a>
      <a href="applicationsx.php" class="nav-link text-light "><i class="fas fa-qrcode bg-dark p-3 rounded shadow"></i>
      </a>
      <a href="logout.php" class="nav-link text-light "><i class="fas fa-power-off bg-dark p-3 rounded shadow"></i> </a>
    </div>
  </section>
  <hr style="border-top: 2px solid #09f;">
<?php
}

function createHeaderHome($icon, $heading, $sub_heading)
{
?>
  <section class="row content-header">

    <div class="header-title col-md-12 d-flex bg-white p-2 rounded">
      <div class="col-md-2 col-sm-4 col-xs-12">
        <img src="img/medisoft.jpeg" width="412" height="149" class="img-fluid img-responsive border-0 m-1 p-2 rounded" alt="Medisoft Logo">
      </div>
      <div class="col-md-4 col-sm-6 col-xs-12">
        <div class="mt-4">

          <a href="userprofile.php?user=<?php echo $_SESSION['name']; ?>" class="h4 pt-4 mt-4" style="text-decoration:none;color:#000;">
            &emsp;<?php
                  if (isset($_SESSION['name'])) {
                    echo substr($_SESSION['name'], 0, 28);
                  } else {
                    echo "login again please.";
                  }
                  ?>
          </a>
        </div>
      </div>
      <div class="col-md-1 col-sm-6 col-xs-12">
        <a href="cbhi/cbhi_dash.php" class="btn btn-primary mb-2 mt-5" style="width:200px;">
          <i class="fas fa-chart-line"></i> CBHI CLAIMS
        </a>
      </div>
      <div class="col-md-5 col-lg-5 ms-auto d-flex align-items-center justify-content-end gap-3 p-2 rounded">
        <span data-ms-lang-slot style="display:inline-flex;align-items:center;background:#1B3B6F;border-radius:10px"></span>
        <a href="kwivuza.php" class="nav-link text-light" target="_blank">
          <span class="py-2 px-3 rounded shadow" style="background-color: darkblue;">Kwivuza</span>
        </a>
        <a href="homex.php" class="nav-link text-light">
          <i class="fas fa-home bg-dark p-3 rounded shadow"></i>
        </a>
        <a href="applicationsx.php" class="nav-link text-light">
          <i class="fas fa-qrcode bg-dark p-3 rounded shadow"></i>
        </a>
        <a href="logout.php" class="nav-link text-light">
          <i class="fas fa-power-off bg-dark p-3 rounded shadow"></i>
        </a>
      </div>

    </div>

  </section>
  <hr style="border-top: 2px solid #09f;">
<?php
}

function createHeaderCashier($icon, $heading, $sub_heading)
{
?>
  <section class="row content-header">

    <div class="header-title col-md-12 d-flex bg-white px-2 rounded">
      <div class="col-md-2 col-sm-4 col-xs-12">
        <img src="img/medisoft.jpeg" width="412" height="149" class="img-fluid img-responsive border-0 m-1 p-2 rounded" alt="Medisoft Logo">
      </div>

      <div class="col-md-4 col-sm-6 col-xs-12">
        <div class="mt-4">

          <a href="userprofile.php?user=<?php echo $_SESSION['name']; ?>"  class="h4 pt-4 mt-4" style="text-decoration:none;color:#000;">
            &emsp;<?php
                  if (isset($_SESSION['name'])) {
                    echo substr($_SESSION['name'], 0, 28);
                  } else {
                    echo "login again please.";
                  }
                  ?>
          </a>
        </div>
      </div>
      <div class="col-md-5 col-lg-5 ms-auto d-flex align-items-center justify-content-end gap-3 p-2 rounded">
        <span data-ms-lang-slot style="display:inline-flex;align-items:center;background:#1B3B6F;border-radius:10px"></span>
        <a href="kwivuza.php" class="nav-link text-light" target="_blank">
          <span class="py-2 px-3 rounded shadow" style="background-color: darkblue;">Kwivuza</span>
        </a>
        <a href="homex.php" class="nav-link text-light">
          <i class="fas fa-home bg-dark p-3 rounded shadow"></i>
        </a>
        <a href="applicationsx.php" class="nav-link text-light">
          <i class="fas fa-qrcode bg-dark p-3 rounded shadow"></i>
        </a>
        <a href="logout.php" class="nav-link text-light">
          <i class="fas fa-power-off bg-dark p-3 rounded shadow"></i>
        </a>
      </div>

    </div>

  </section>
  <hr style="border-top: 2px solid #09f;">
<?php
}


function createHeaderTriage($icon, $heading, $sub_heading)
{
?>
  <section class="row content-header">

    <div class="header-title col-md-12 d-flex bg-white px-2 rounded">
      <div class="col-md-2 col-sm-4 col-xs-12">
        <img src="../img/medisoft.jpeg" width="412" height="149" class="img-fluid img-responsive border-0 m-1 p-2 rounded" alt="Medisoft Logo">
      </div>

      <div class="col-md-4 col-sm-6 col-xs-12">
        <div class="mt-4">

          <a href="userprofile.php?user=<?php echo $_SESSION['name']; ?>"  class="h4 pt-4 mt-4" style="text-decoration:none;color:#000;">
            &emsp;<?php
                  if (isset($_SESSION['name'])) {
                    echo substr($_SESSION['name'], 0, 28);
                  } else {
                    echo "login again please.";
                  }
                  ?>
          </a>
        </div>
      </div>
      <div class="col-md-5 col-lg-5 ms-auto d-flex align-items-center justify-content-end gap-3 p-2 rounded">
        <span data-ms-lang-slot style="display:inline-flex;align-items:center;background:#1B3B6F;border-radius:10px"></span>
        <!-- <a href="kwivuza.php" class="nav-link text-light" target="_blank">
          <span class="py-2 px-3 rounded shadow" style="background-color: darkblue;">Kwivuza</span>
        </a> -->
        <a href="../homex.php" class="nav-link text-light">
          <i class="fas fa-home bg-dark p-3 rounded shadow"></i>
        </a>
        <a href="../applicationsx.php" class="nav-link text-light">
          <i class="fas fa-qrcode bg-dark p-3 rounded shadow"></i>
        </a>
        <a href="../logout.php" class="nav-link text-light">
          <i class="fas fa-power-off bg-dark p-3 rounded shadow"></i>
        </a>
      </div>

    </div>

  </section>
  <hr style="border-top: 2px solid #09f;">
<?php
}

function createHeaderApp($icon, $heading, $sub_heading)
{
?>
  <section class="row content-header">

    <div class="header-title col-md-12 d-flex bg-white px-2 rounded">
      <div class="col-md-2 col-sm-4 col-xs-12">
        <img src="img/medisoft.jpeg" width="412" height="149" class="img-fluid img-responsive border-0 m-1 p-2 rounded" alt="Medisoft Logo">
      </div>

      <div class="col-md-4 col-sm-6 col-xs-12">
        <div class="mt-4">

          <a href="userprofile.php?user=<?php echo $_SESSION['name']; ?>"  class="h4 pt-4 mt-4" style="text-decoration:none;color:#000;">
            &emsp;<?php
                  if (isset($_SESSION['name'])) {
                    echo substr($_SESSION['name'], 0, 28);
                  } else {
                    echo "login again please.";
                  }
                  ?>
          </a>
        </div>
      </div>
      <div class="col-md-5 col-lg-5 ms-auto d-flex align-items-center justify-content-end gap-3 p-2 rounded">
        <span data-ms-lang-slot style="display:inline-flex;align-items:center;background:#1B3B6F;border-radius:10px"></span>
        <a href="kwivuza.php" class="nav-link text-light" target="_blank">
          <span class="py-2 px-3 rounded shadow" style="background-color: darkblue;">Kwivuza</span>
        </a>
        <a href="homex.php" class="nav-link text-light">
          <i class="fas fa-home bg-dark p-3 rounded shadow"></i>
        </a>
        <a href="applicationsx.php" class="nav-link text-light">
          <i class="fas fa-qrcode bg-dark p-3 rounded shadow"></i>
        </a>
        <a href="logout.php" class="nav-link text-light">
          <i class="fas fa-power-off bg-dark p-3 rounded shadow"></i>
        </a>
      </div>

    </div>

  </section>
  <hr style="border-top: 2px solid #09f;">
<?php
}


function createHeaderRMS($icon, $heading, $sub_heading)
{
?>
  <section class="row content-header">

    <div class="header-title col-md-12 d-flex bg-white px-2 rounded">
      <div class="col-md-2 col-sm-4 col-xs-12">
        <img src="../img/medisoft.jpeg" width="412" height="149" class="img-fluid img-responsive border-0 m-1 p-2 rounded" alt="Medisoft Logo">
      </div>

      <div class="col-md-4 col-sm-6 col-xs-12">
        <div class="mt-4">

          <a href="userprofile.php?user=<?php echo $_SESSION['name']; ?>"  class="h4 pt-4 mt-4" style="text-decoration:none;color:#000;">
            &emsp;<?php
                  if (isset($_SESSION['name'])) {
                    echo substr($_SESSION['name'], 0, 28);
                  } else {
                    echo "login again please.";
                  }
                  ?>
          </a>
        </div>
      </div>
      <div class="col-md-5 col-lg-5 ms-auto d-flex align-items-center justify-content-end gap-3 p-2 rounded">
        <span data-ms-lang-slot style="display:inline-flex;align-items:center;background:#1B3B6F;border-radius:10px"></span>
        <a href="../rms/stock.php" class="nav-link text-light " target="_parent">
          <span class="p-3 rounded shadow" style="background-color: salmon;">Login Into RMS</span>
        </a>
        <a href="../homex.php" class="nav-link text-light">
          <i class="fas fa-home bg-dark p-3 rounded shadow"></i>
        </a>
        <a href="../applicationsx.php" class="nav-link text-light">
          <i class="fas fa-qrcode bg-dark p-3 rounded shadow"></i>
        </a>
        <a href="../logout.php" class="nav-link text-light">
          <i class="fas fa-power-off bg-dark p-3 rounded shadow"></i>
        </a>
      </div>

    </div>

  </section>
  <hr style="border-top: 2px solid #09f;">
<?php
}

function createHeaderDetails($icon, $heading, $sub_heading)
{
?>
  <section class="row content-header">

    <div class="header-title col-md-12 d-flex bg-light">
      <div class="col-md-2 col-sm-4 col-xs-12">
        <img src="../img/medisoft.jpeg" width="412" height="149" class="img-fluid img-responsive border-0 m-1 p-2 rounded" alt="Medisoft Logo">
      </div>
      <div class="col-md-4 col-sm-6 col-xs-12">
        <div class="mt-4">

          <a href="userprofile.php?user=<?php echo $_SESSION['name']; ?>"  class="h4 pt-4 mt-4" style="text-decoration:none;color:#000;">
            &emsp;<?php
                  if (isset($_SESSION['name'])) {
                    echo substr($_SESSION['name'], 0, 28);
                  } else {
                    echo "login again please.";
                  }
                  ?>
          </a>
        </div>
      </div>
      <div class="col-md-1 col-sm-6 col-xs-12">
      </div>
      <div class="col-md-5 col-lg-5 ms-auto d-flex align-items-center justify-content-end gap-3 p-2 rounded">
        <span data-ms-lang-slot style="display:inline-flex;align-items:center;background:#1B3B6F;border-radius:10px"></span>
        <a href="../kwivuza.php" class="nav-link text-light" target="_blank">
          <span class="p-3 rounded shadow" style="background-color: darkblue;">Kwivuza</span>
        </a>
        <a href="../homex.php" class="nav-link text-light">
          <i class="fas fa-home bg-dark p-3 rounded shadow"></i>
        </a>
        <a href="../applicationsx.php" class="nav-link text-light">
          <i class="fas fa-qrcode bg-dark p-3 rounded shadow"></i>
        </a>
        <a href="../logout.php" class="nav-link text-light">
          <i class="fas fa-power-off bg-dark p-3 rounded shadow"></i>
        </a>
      </div>

    </div>

  </section>
  <hr style="border-top: 2px solid #09f;">
<?php
}

function createHeaderInsurances($icon, $heading, $sub_heading)
{
  // <i class="fa fa-'.$icon.'"></i>
?>
  <section class="row content-header">

    <div class="header-title col-md-9 d-flex">
      <div class="col-md-2">
        <div style="position:absolute;height:78px;border-radius:0px 0px 30px 30px;opacity:0.95;background-repeat:no-repeat;width:200px;background-color:#FFF;box-shadow:0px 0px 5px 0px #000;">
          <img src="../img/medisoft.jpeg" width="412" height="149" class="img-fluid img-responsive border-0 m-1 p-2 rounded" alt="Medisoft Logo">
        </div>
      </div>
      <div class="col-md-4 col-sm-6 col-xs-12">
        <div class="mt-4">

          <a href="userprofile.php?user=<?php echo $_SESSION['name']; ?>"  class="h4 pt-4 mt-4" style="text-decoration:none;color:#000;">
            &emsp;<?php
                  if (isset($_SESSION['name'])) {
                    echo substr($_SESSION['name'], 0, 28);
                  } else {
                    echo "login again please.";
                  }
                  ?>
          </a>
        </div>
      </div>
      <div class="col-md-4">
        <p class="h4 pt-4">
          &emsp;<?= $heading ?>
        </p>
        &emsp;&emsp;&emsp;<small class="font-weight-bold h6"><?= $sub_heading ?></small>
      </div>
    </div>
    <div class="col-md-3 ml-4 user_options d-flex">
      <span data-ms-lang-slot style="display:inline-flex;align-items:center;background:#1B3B6F;border-radius:10px"></span>
      <a href="../homex.php" class="nav-link text-light "><i class="fas fa-home bg-dark p-3 rounded shadow"></i> </a>
      <a href="../applicationsx.php" class="nav-link text-light "><i class="fas fa-qrcode bg-dark p-3 rounded shadow"></i>
      </a>
      <a href="../logout.php" class="nav-link text-light "><i class="fas fa-power-off bg-dark p-3 rounded shadow"></i>
      </a>
    </div>

  </section>
  <hr style="border-top: 2px solid #09f;">
<?php
}

function createHeaderPointage($icon, $heading, $sub_heading)
{
  // <i class="fa fa-'.$icon.'"></i>
?>
  <section class="row content-header">

    <div class="header-title col-md-10 d-flex ">
      <div class="col-2">
        <div
          style="position:absolute;height:78px;border-radius:0px 0px 30px 30px;opacity:0.95;background-repeat:no-repeat;width:200px;background-color:#FFF;box-shadow:0px 0px 5px 0px #000;">
          <img src="../img/medisoft.jpeg" width="412" height="149" class="img-fluid img-responsive border-0 m-1 p-2 rounded" alt="Medisoft Logo">
        </div>
      </div>
      <div class="col-md-4 col-sm-6 col-xs-12">
        <div class="mt-4">

          <a href="userprofile.php?user=<?php echo $_SESSION['name']; ?>" class="h4 pt-4 mt-4" style="text-decoration:none;color:#000;">
            &emsp;<?php
                  if (isset($_SESSION['name'])) {
                    echo substr($_SESSION['name'], 0, 28);
                  } else {
                    echo "login again please.";
                  }
                  ?>
          </a>
        </div>
      </div>
      <div class="col-md-4">
        <!-- <p class="h4 pt-2">
          &emsp;<?= $heading ?>
        </p>
        &emsp;&emsp;&emsp;<small class="font-weight-bold h6"><?= $sub_heading ?></small>
      </div>
      <div class="col-md-6 float-left text-right mt-3 d-flex"> -->
        <!-- <button type="button" class="btn btn-secondary p-3 shadow" style="opacity: 0.8;" data-toggle="modal" data-target="#pointModal">
          INSURANCE, CODE, NAME...
        </button> -->
        <div style="display:flex; width:600px;border:0px solid #f00">
          <a href="#" class="btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;" role="button"
          onclick="openModal()">INSURANCE, CODE, NAME...</a>
          <a href="../pharmacy/reporting/housing.php" class="btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;"
          role="button">REPORTS & REQUISITION</a>
        </div>
      </div>
      <div id="myModal" class="modal " style="top: 95px; width:45%; left:40%;">
        <div class="modal-content">
          <span class="close p-1 shadow-sm w-2 bg-danger rounded" style="width:20px;" onclick="closeModal()">x</span>
          <div class="container">
            <div class="column">
              <div id="overv2" style="width:100%; left:27px; background-color:#FEFEFE; overflow:auto;">
                <iframe src="../php/find.php" style="width:100%;height:440px; overflow:auto;"></iframe>
                <div id="form_output"></div>
              </div>

            </div>

          </div>
        </div>
      </div>
    </div>
    <div class="col-md-2 user_options d-flex">
      <a href="../homex.php" class="nav-link text-light "><i class="fas fa-home bg-dark p-3 rounded shadow"></i> </a>
      <a href="../applicationsx.php" class="nav-link text-light "><i class="fas fa-qrcode bg-dark p-3 rounded shadow"></i>
      </a>
      <a href="../logout.php" class="nav-link text-light "><i class="fas fa-power-off bg-dark p-3 rounded shadow"></i>
      </a>
    </div>
  </section>
  <hr style="border-top: 2px solid #09f;">
<?php
}

function createHeaderReporting($icon, $heading, $sub_heading)
{
  // <i class="fa fa-'.$icon.'"></i>
?>
  <section class="row content-header">

    <div class="header-title col-md-10 d-flex ">
      <div class="col-md-4">
        <p class="h4 pt-2">
          &emsp;<?= $heading ?>
        </p>
        &emsp;&emsp;&emsp;<small class="font-weight-bold h6"><?= $sub_heading ?></small>
      </div>
      <div class="col-md-6 float-left text-right mt-3 d-flex">
        <a href="#" class="btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;" role="button"
          onclick="openModal()">INSURANCE, CODE, NAME...</a>
        <a href="../reporting/dashboard.php" class="btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;"
          role="button">REPORTS</a>

      </div>
      <div id="myModal" class="modal " style="top: 95px; width:45%; left:40%;">
        <div class="modal-content">
          <span class="close p-1 shadow-sm w-2 bg-danger rounded" style="width:20px;" onclick="closeModal()">x</span>
          <div class="container">
            <div class="column">
              <div id="overv2" style="width:100%; left:27px; background-color:#FEFEFE; overflow:auto;">
                <iframe src="../../php/find.php?service=22" style="width:100%;height:440px; overflow:auto;"></iframe>

                <div id="form_output"></div>
              </div>

            </div>

          </div>
        </div>
      </div>
    </div>
    <div class="col-md-2 user_options d-flex">
      <a href="../../homex.php" class="nav-link text-light "><i class="fas fa-home bg-dark p-3 rounded shadow"></i> </a>
      <a href="../../applicationsx.php" class="nav-link text-light "><i
          class="fas fa-qrcode bg-dark p-3 rounded shadow"></i> </a>
      <a href="../../logout.php" class="nav-link text-light "><i class="fas fa-power-off bg-dark p-3 rounded shadow"></i>
      </a>
    </div>
  </section>
  <hr style="border-top: 2px solid #09f;">
<?php
}

function createHeaderPharmacy($icon, $heading, $sub_heading)
{
?>
  <section class="row content-header">

    <div class="header-title col-md-9 d-flex ">
      <div class="col-md-4">
        <p class="h4 pt-2">
          &emsp;<?= $heading ?>
        </p>
        &emsp;&emsp;&emsp;<small class="font-weight-bold h6"><?= $sub_heading ?></small>
      </div>
      <div class="col-md-6 float-left text-right mt-3 d-flex">
        <a href="../dispense/index.php" class="btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;" role="button">POINTAGE DE
          DISTRUBITION</a>
      </div>
    </div>
    <div class="col-md-2 user_options d-flex">
      <a href="../../homex.php" class="nav-link text-light "><i class="fas fa-home bg-dark p-3 rounded shadow"></i> </a>
      <a href="../../applicationsx.php" class="nav-link text-light "><i
          class="fas fa-qrcode bg-dark p-3 rounded shadow"></i> </a>
      <a href="../../logout.php" class="nav-link text-light "><i class="fas fa-power-off bg-dark p-3 rounded shadow"></i>
      </a>
    </div>
  </section>
  <hr style="border-top: 2px solid #09f;">
<?php
}

function createHeaderlaboratory($icon, $heading, $sub_heading)
{
  // <i class="fa fa-'.$icon.'"></i>
?>
  <section class="row content-header">

    <div class="header-title col-md-10 d-flex ">
      <div class="col-md-2">
        <div
          style="position:absolute;height:78px;border-radius:0px 0px 30px 30px;opacity:0.95;background-image:url(../img/logo.png);background-repeat:no-repeat;width:200px;background-color:#FFF;box-shadow:0px 0px 5px 0px #000;">
        </div>
      </div>
      <div class="col-md-4">
        <div class="mt-4">
          <a href="../userprofile.php?user=<?php echo $_SESSION['name']; ?>" class="h4 pt-2" style="text-decoration:none;color:#000;">
            &emsp;<?= $heading ?>
          </a>
          <!-- &emsp;&emsp;&emsp;<small class="font-weight-bold h6"><?= $sub_heading ?></small> -->
        </div>
      </div>
      <div class="col-md-6 float-left text-right mt-3 d-flex">
        <!-- <button type="button" class="btn btn-secondary p-3 shadow" style="opacity: 0.8;" data-toggle="modal" data-target="#pointModal">
          INSURANCE, CODE, NAME...
        </button> -->
        <a href="#" class="btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;" role="button"
          onclick="openModal()">INSURANCE, CODE, NAME...</a>
        <a href="../laboratory/reporting/dashboard.php" class="btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;"
          role="button">REPORTS</a>

      </div>
      <div id="myModal" class="modal " style="top: 95px; width:45%; left:40%;">
        <div class="modal-content">
          <span class="close p-1 shadow-sm w-2 bg-danger rounded" style="width:20px;" onclick="closeModal()">x</span>
          <div class="container">
            <div class="column">
              <div id="overv2" style="width:100%; left:27px; background-color:#FEFEFE; overflow:auto;">
                <iframe src="../php/find.php?service=22" style="width:100%;height:440px; overflow:auto;"></iframe>

                <div id="form_output"></div>
              </div>

            </div>

          </div>
        </div>
      </div>
    </div>
    <div class="col-md-2 user_options d-flex">
      <a href="../homex.php" class="nav-link text-light "><i class="fas fa-home bg-dark p-3 rounded shadow"></i> </a>
      <a href="../applicationsx.php" class="nav-link text-light "><i class="fas fa-qrcode bg-dark p-3 rounded shadow"></i>
      </a>
      <a href="../logout.php" class="nav-link text-light "><i class="fas fa-power-off bg-dark p-3 rounded shadow"></i>
      </a>
    </div>
  </section>
  <hr style="border-top: 2px solid #09f;">
<?php
}

function titleLabel()
{
?>
  <div id="overv" class="d-flex">
    <div class="clearfix"></div>
    <img src="img/warn.png" width="40" height="34" />
    <h3>
      <font color="#000">&nbsp;New client</font>
    </h3>
  </div>
<?php
}
?>