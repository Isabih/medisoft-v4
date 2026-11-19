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
    <form action="laboratory/laboratory.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&service=<?php echo $service; ?>">
      <div class="row border border-info p-2">
        <div class="col-md-12 shadow-sm mb-2">
          <?php
          if (!empty($id)) {
            examin();
          }
          ?>
          <br>
        </div>
        <!-- Add more form elements with warning border as needed -->
        <div class="col-3 shadow-sm">
          <input type="hidden" name="plus1">
          <!-- <button type="submit" class="btn btn-primary">Corfim 1+</button> -->
          <a href="laboratory/laboratory.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&service=<?php echo $service; ?>&confirmplus=ok" class="btn btn-primary">Corfim 1+</a>
        </div>
      </div>
    </form>

  </div>

  <script src="../bootstrap/js/bootstrap.bundle.min.js"></script>

</body>

</html>