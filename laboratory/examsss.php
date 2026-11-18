<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="../bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <title>.:: Laboratory ::.</title>

</head>

<body>

  <div class="container">
    <?php
    include __DIR__ . '/php/manage_labo.php';
    include __DIR__ . '/sections/manage_lab.php';
    ?>
    <div class="row border border-second p-2 rounded">

      <div class="col-md-12 rounded shadow-sm mb-2">
        <form>
          <?php
          examin();
          ?>
      </div>
      <!-- Add more form elements with warning border as needed -->
      <div class="col-3">
        <button type="button" class="btn btn-primary">Confirm 1+</button>
      </div>
      </form>
    </div>
  </div>
  </div>

  <script src="../bootstrap/js/bootstrap.bundle.min.js"></script>
</body>

</html>