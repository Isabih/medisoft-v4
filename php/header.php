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
        <div
          style="position:absolute;height:78px;border-radius:0px 0px 30px 30px;opacity:0.95;background-repeat:no-repeat;width:200px;background-color:#FFF;box-shadow:0px 0px 5px 0px #000;">
          <img src="img/logo.png" class="img-fluid img-thumbnail" alt="" srcset="">
        </div>
      </div>
      <div class="col-md-1"></div>
      <div class="col-md-4">
        <p class="h4 pt-4">
          &emsp;<?= $heading ?>
        </p>
        &emsp;&emsp;&emsp;<small class="font-weight-bold h6"><?= $sub_heading ?></small>
      </div>
    </div>
    <div class="col-md-3 ml-4 user_options d-flex">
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
  // <i class="fa fa-'.$icon.'"></i>
  ?>
  <section class="row content-header">

    <div class="header-title col-md-9 d-flex">
      <div class="col-2">
        <div
          style="position:absolute;height:78px;border-radius:0px 0px 30px 30px;opacity:0.95;background-repeat:no-repeat;width:200px;background-color:#FFF;box-shadow:0px 0px 5px 0px #000;">
          <img src="img/logo.png" class="img-fluid img-thumbnail" alt="" srcset="">
        </div>
      </div>
      <div class="col-4">
        <p class="h4 pt-4">
          &emsp;<?php
          if (isset($_SESSION['name'])) {
            echo $_SESSION['name'];
          } else {
            echo "login again please.";
          }
          ?>
        </p>
        <!-- &emsp;&emsp;&emsp;<small class="font-weight-bold h6"><?= $sub_heading ?></small> -->
      </div>
      <div class="col-5">
        <form method="POST" action="" onsubmit="senddata(event);alert('You are logged in..!')" class="m-1">
          <h5 class="border-bottom border-shadow p-2">Login into KWIVUZA</h5>
          <div class="row ">
            <div class="col-sm-4">
              <input type="text" class="form-control" placeholder="Tel" name="username" id="username" value="">
            </div>
            <div class="col-sm-4">
              <input type="password" class="form-control" placeholder="Enter password" name="pswd" id="pswd" value="">
            </div>
            <div class="col-sm-4">
              <button type="submit" id="login_btn" class="btn btn-primary">Login</button>
            </div>
          </div>
        </form>
        
      </div>
    </div>
    <div class="col-md-3 ml-4 user_options d-flex">
      <!-- <a href="../kwivuza.php" target="_blank" class="btn btn-warning"> 
        RSSB Kwivuza
      </a>  -->
      <a href="kwivuza.php" class="nav-link text-light mt-3" target="_blank"><span class="py-2 px-3 mt-3 rounded" style="background-color: darkblue;">Kwivazu</span> </a>
      <a href="homex.php" class="nav-link text-light "><i class="fas fa-home bg-dark p-3 rounded shadow"></i> </a>
      <a href="applicationsx.php" class="nav-link text-light "><i class="fas fa-qrcode bg-dark p-3 rounded shadow"></i>
      </a>
      <a href="logout.php" class="nav-link text-light "><i class="fas fa-power-off bg-dark p-3 rounded shadow"></i> </a>
    </div>

  </section>
  <hr style="border-top: 2px solid #09f;">
  <?php
}

function createHeaderNewPatient($icon, $heading, $sub_heading)
{
  // <i class="fa fa-'.$icon.'"></i>
  ?>
  <section class="row content-header">

    <div class="header-title col-md-9 d-flex">
      <div class="col-2">
        <div
          style="position:absolute;height:78px;border-radius:0px 0px 30px 30px;opacity:0.95;background-repeat:no-repeat;width:200px;background-color:#FFF;box-shadow:0px 0px 5px 0px #000;">
          <img src="../img/logo.png" class="img-fluid img-thumbnail" alt="" srcset="">
        </div>
      </div>
      <div class="col-4">
        <p class="h4 pt-4">
          &emsp;<?php
          if (isset($_SESSION['name'])) {
            echo $_SESSION['name'];
          } else {
            echo "login again please.";
          }
          ?>
        </p>
        <!-- &emsp;&emsp;&emsp;<small class="font-weight-bold h6"><?= $sub_heading ?></small> -->
      </div>
      <div class="col-5 m-4">
        <br><br>
      </div>
    </div>
    <div class="col-md-3 ml-4 user_options d-flex">
      <!-- <a href="../kwivuza.php" target="_blank" class="btn btn-warning"> 
        RSSB Kwivuza
      </a>  -->
      <a href="homex.php" class="nav-link text-light "><i class="fas fa-home bg-dark p-3 rounded shadow"></i> </a>
      <a href="applicationsx.php" class="nav-link text-light "><i class="fas fa-qrcode bg-dark p-3 rounded shadow"></i>
      </a>
      <a href="logout.php" class="nav-link text-light "><i class="fas fa-power-off bg-dark p-3 rounded shadow"></i> </a>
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
        <div
          style="position:absolute;height:78px;border-radius:0px 0px 30px 30px;opacity:0.95;background-repeat:no-repeat;width:200px;background-color:#FFF;box-shadow:0px 0px 5px 0px #000;">
          <img src="../img/logo.png" class="img-fluid img-thumbnail" alt="" srcset="">
        </div>
      </div>
      <div class="col-md-1"></div>
      <div class="col-md-4">
        <p class="h4 pt-4">
          &emsp;<?= $heading ?>
        </p>
        &emsp;&emsp;&emsp;<small class="font-weight-bold h6"><?= $sub_heading ?></small>
      </div>
    </div>
    <div class="col-md-3 ml-4 user_options d-flex">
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
          <img src="../img/logo.png" class="img-fluid img-thumbnail" alt="" srcset="">
        </div>
      </div>
      <div class="col-md-4">
        <p class="h4 pt-2">
          &emsp;<?= $heading ?>
        </p>
        &emsp;&emsp;&emsp;<small class="font-weight-bold h6"><?= $sub_heading ?></small>
      </div>
      <div class="col-md-6 float-left text-right mt-3 d-flex">
        <!-- <button type="button" class="btn btn-secondary p-3 shadow" style="opacity: 0.8;" data-toggle="modal" data-target="#pointModal">
          INSURANCE, CODE, NAME...
        </button> -->
        <a href="#" class="btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;" role="button"
          onclick="openModal()">INSURANCE, CODE, NAME...</a>
        <a href="../pharmacy/reporting/housing.php" class="btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;"
          role="button">REPORTS & REQUISITION</a>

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
        <a href="../reporting/report.php" class="btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;"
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
        <a href="../pointage.php" class="btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;" role="button">POINTAGE DE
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
        <p class="h4 pt-2">
          &emsp;<?= $heading ?>
        </p>
        &emsp;&emsp;&emsp;<small class="font-weight-bold h6"><?= $sub_heading ?></small>
      </div>
      <div class="col-md-6 float-left text-right mt-3 d-flex">
        <!-- <button type="button" class="btn btn-secondary p-3 shadow" style="opacity: 0.8;" data-toggle="modal" data-target="#pointModal">
          INSURANCE, CODE, NAME...
        </button> -->
        <a href="#" class="btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;" role="button"
          onclick="openModal()">INSURANCE, CODE, NAME...</a>
        <a href="../laboratory/reporting/report.php" class="btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;"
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