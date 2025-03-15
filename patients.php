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
          <form method="POST" action="/register">
            <fieldset class="row g-3 mx-5">
              <legend>
                <font color=salmon>REGISTER PATIENT</font>
              </legend>
              <div class="col-md-6">
                <label class="form-label">Beneficiary Name</label>
                <input type="text" name="beneficiary" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">NIDA</label>
                <input type="text" name="nida" class="form-control" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">Age</label>
                <input type="number" name="age" class="form-control" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">Sex</label>
                <select name="sex" class="form-control">
                  <option value="1">Male</option>
                  <option value="2">Female</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Phone</label>
                <input type="text" name="tel" class="form-control">
              </div>
              <div class="col-md-4">
                <label class="form-label">Insurance</label>
                <select name="insurance_id" class="form-control">
                  <?php foreach ($insurances as $insurance): ?>
                    <option value="<?= $insurance['id']; ?>"><?= $insurance['insurance']; ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Num affil</label>
                <input type="text" name="insu_client_id" class="form-control">
              </div>
              <div class="col-md-4">
                <label class="form-label">Service</label>
                <select name="service_id" class="form-control">
                  <?php foreach ($services as $service): ?>
                    <option value="<?= $service['id']; ?>"><?= $service['service']; ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">District</label>
                <input type="number" name="district" class="form-control">
              </div>
              <div class="col-md-6">
                <label class="form-label">Sector</label>
                <input type="number" name="sector" class="form-control">
              </div>
              <div class="col-md-6">
                <label class="form-label">Cellule</label>
                <input type="number" name="cellule" class="form-control">
              </div>
              <div class="col-md-6">
                <label class="form-label">Village</label>
                <input type="number" name="village" class="form-control">
              </div>
              <div class="col-md-6">
                <label class="form-label">Prisoner</label>
                <select name="prisoner" class="form-control">
                  <option value="0">No</option>
                  <option value="1">Yes</option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Disability</label>
                <select name="disability" class="form-control">
                  <option value="0">No</option>
                  <option value="1">Yes</option>
                </select>
              </div>
              <div class="col-12 mt-4">
                <button type="submit" class="btn btn-primary">Submit</button>
              </div>
            </fieldset>
          </form>
        </div>
      </div>
    </div>
  </div>

  <?php include 'app/views/layouts/footer.php'; ?>