<?php
function app_card($name, $img, $href)
{
?>
  <div class="col-lg-3 col-sm-3 ">
    <a href="<?= $href ?>">
      <div class="card bg-default text-center pb-lg-4 pt-lg-4 pb-sm-4 pt-sm-4 card-hover">
        <div class="card-body">
          <img style="width: 60px; height: 53px;" src="<?= $img ?>" />
          <h6 class="text-dark"><?= $name ?></h6>
        </div>
      </div>
    </a>
  </div>
<?php
}

function home_card($name, $bg, $href)
{
?>
  <div class="col-lg-3 col-sm-3">
    <a href="<?= $href ?>">
      <div class="card bg-<?= $bg ?> text-center pb-lg-5 pt-lg-5 pb-sm-5 pt-sm-5 card-hover">
        <div class="card-body">
          <h6 class="text-dark"><?= $name ?></h6>
        </div>
      </div>
    </a>
  </div>
<?php
}

function home_old_case_use_code()
{
?>
  <form action="details.php" method="post" onsubmit="ale(event)" id="formabc" class="form-inline d-none d-lg-block d-md-block d-sm-none">
    <div class="form-group">
      <p class="text-dark m-5">
        <strong>OLD CASE: </strong>
        <input type="text" class="form-control" placeholder="Insurance Code (IC)" name="code" autofocus />------<input type="date" class="form-control" value="<?php echo date('Y-m-d') ?>" name="date">
        <button class="btn btn-primary btn-sm">
          <span>Ok </span>
        </button>
      </p>
    </div>
  </form>

<?php
}

function home_find_client()
{
?>
  <div id="overv2" class="d-none d-sm-block d-md-block d-flex row" style="background-color:#FFF;background-image:none;">
    <h3>
      <font color="#FF0000">Find a client/Trouve un client</font>
    </h3>
    <!-- <iframe src="find.php" style="width:1070px; height:440px; border:0px solid #aaa; top:0px;"></iframe> -->
    <div style="width:1070px; height:440px; border:0px solid #aaa; top:0px;">
      <?php include(__DIR__ . '/find.php'); ?>
    </div>
  </div>
<?php
}

function home_stockout()
{
?>
  <div class="col-lg-4">
    <div class="card bg-primary text-left card-form">
      <div class="card-body">
        <iframe src="iframe.php" style="background-color: #FFF; font-size:22px; padding-left:10px; opacity: 0.7; border: 1px solid #09C; border-radius: 6px; height: 583px; width: 400px;"></iframe>
      </div>
    </div>
  </div>
<?php
}
