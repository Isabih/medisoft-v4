<?php
$title = "Register Patient";
include 'app/views/layouts/header.php';
?>

<body>
  <div class="container-fluid bg-info" style="overflow-y:auto;">
    <div class="container">
      <!-- header section -->
      <?php
      require "php/header.php";
      createHeaderHome('home', 'Home', 'Insurance & UPID generate');
      ?>
      <!-- header section end -->
      <div class="card border border-white" style=" overflow:hidden;">
        <div class="card-body">
          <div class="row">
            <div class="col-4">
              <form method="POST" action="" class="input-group mb-3 shadow-sm">
                <input type="text" name="client" id="" class="form-control border border-secondary" placeholder="find existing Patient (eg:1198800000000000)">
                <div class="input-group-append">
                  <button name="search_upid" class="btn btn-outline-info" type="submit">
                    <i class="fas fa-search"></i>
                  </button>
                </div>
              </form>
            </div>
            <div class="col-2">
              <?php if (isset($_POST['search_upid'])): ?>
                <form action="" method="post">
                  <input type="hidden" name="client2" value="">
                  <button class="btn btn-info"><span>New Patient </span></button>
                </form>
              <?php endif; ?>
            </div>
            <div class="col-5">
              <form action="details.php" method="post" onsubmit="ale(event)" id="formabc"
                class="input-group mb-3 shadow-sm rounded">
                <input type="text" size="50" name="code" id="" class="form-control border border-secondary rounded mr-1" placeholder="Old case (code:567)">
                <input type="date" name="date" id="" value="<?php echo date('Y-m-d') ?>"
                  class="form-control border border-secondary ml-1">
                <div class="input-group-append">
                  <input type="hidden" name="nida" id="" value="1111">
                  <button class="btn btn-outline-info" type="submit">OK</button>
                </div>
              </form>
            </div>
          </div>
          <?php include 'app/views/register_patient.php'; ?>
        </div>
      </div>
    </div>
  </div>

  <?php include 'app/views/layouts/footer.php'; ?>


