<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <!-- <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css"> -->
  <script src="../bootstrap/js/jquery.min.js"></script>
  <script src="../bootstrap/js/bootstrap.min.js"></script>
  <link rel="stylesheet" href="../dist/css/icons/font-awesome/css/fontawesome-all.css" integrity="sha384-mzrmE5qonljUremFsqc01SB46JvROS7bZs3IO2EmfFsd15uHvIt+Y8vEf7N7fWAU" crossorigin="anonymous">
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon">
  <link rel="stylesheet" href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css">
  <link rel="stylesheet" href="kwivuza.css">
  <script src="js/manage_mutuel.js"></script>

</head>

<body>
  <div class="row">
    <div class="col col-md-12">
      <hr class="col-md-12" style="padding: 0px; border-top: 2px solid  #02b6ff;">
    </div>

    <div class="col-md-12 form-group form-inline">
      <input type="number" class="form-control" id="by_patient_number" placeholder="Search By CODE / ID" onkeyup="searchPatientCode(this.value, 'PATIENT_ID');">&emsp;<button class="refresh" onclick="location.reload();"><i class="fa fa-refresh"></i></button>

      &emsp;<label class="font-weight-bold" for="">Date :&emsp;</label>
      <input type="date" class="form-control" value="<?= date('Y-m-d') ?>" id="by_date" onchange="searchPatient(this.value, 'PATIENT_DATE');">
      &emsp;
    </div>
    <div class="col col-md-12">
      <hr class="col-md-12" style="padding: 0px; border-top: 2px solid  #02b6ff;">
    </div>

    <div class="col col-md-12 table-responsive">
      <div class="table-responsive">
        <?php
        require __DIR__ . '/php/manage_mutuel.php';
        ?>
        <table class="table table-bordered table-striped table-hover" border="1">
          <thead>

          </thead>
          <tbody id="patients_div">

          </tbody>
          <tfoot>

          </tfoot>
        </table>
      </div>
    </div>
  </div>
</body>

</html>