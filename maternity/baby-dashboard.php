<?php
// nurse-dashboard.php
session_start();
include '../link.php'; // mysqli connection 
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
</head>

<body class="bg-light">
  <div class="container my-5">
    <form method="post">
      <div class="row g-3">
        <div class="col-md-6">
          <label>maternal outcome</label>
          <div class="col-md-4">
            <select class="form-select" id="maternal" name="maternal" required>
              <option value="" disabled selected>-- Select maternal outcome --</option>
              <option id=1 value="1">stable</option>
              <option id=2 value="2">referred</option>
              <option id=3 value="3a">died during labor, delivery, or within 24 hours after delivery</option>
              <option id=4 value="3b">died after 24 hours/option>
            </select>
          </div>
        </div><br>
        <div class="col-md-6">
          <label class="form-label">cause of maternal death </label>
          <input type="text" name="text" required>
        </div><br>
        <div class="col-md-6">
          <label class="form-label">date sortie</label>
          <input type="date" class="form-control" id="date" name="date" required>
        </div><br>
        <div class="col-md-6">
          <label class="form-label">newborn names</label>
          <input type="text" name="text" required><br>
        </div><br>
        <div class="col-md-6">
          <label class="form-label">Sex</label>&nbsp;&nbsp;
          M <input type="radio" name="sex" id="male" value="M" required>&nbsp;&nbsp;
          F <input type="radio" name="sex" id="female" value="F" required>
        </div><br>
        <div class="col-md-6">
          <label>newborn status</label>
          V <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
          MF <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
          MM <input type="radio" name="status" id="macerated_stillbirth" value="MM" required>

        </div>
        <div class="col-md-4">
          <label for="APGAR">APGAR 1M</label>
          <select id="APGAR" name="APGAR-1" required class="form-select">
            <option value="" disabled selected>-- Select --</option>
            <?php
            for ($b = 0; $b <= 10; $b++) {
              echo "<option value=\"$b\">$b</option>";
            }
            ?>
          </select>
        </div>
        <div class="col-md-4">
          <label for="APGAR">APGAR 5M</label>
          <select id="APGAR" name="APGAR-5" required class="form-select">
            <option value="" disabled selected>-- Select --</option>
            <?php
            for ($b = 0; $b <= 10; $b++) {
              echo "<option value=\"$b\">$b</option>";
            }
            ?>
          </select>
        </div>
        <div class="col-md-4">
          <label for="APGAR">APGAR 10</label>
          <select id="APGAR" name="APGAR-10" required class="form-select">
            <option value="" disabled selected>-- Select --</option>
            <?php
            for ($b = 0; $b <= 10; $b++) {
              echo "<option value=\"$b\">$b</option>";
            }
            ?>
          </select>
        </div>
        <div class="col-md-6">
          <label>outcome of alive newborn</label>
          1 <input type="radio" name="alive_newborn" id="alive_newborn" value="1" required>&nbsp;&nbsp;
          2 <input type="radio" name="alive_newborn" id="alive_newborn" value="2" required>&nbsp;&nbsp;
          3 <input type="radio" name="alive_newborn" id="alive_newborn" value="3" required>
        </div>
        <div class="col-md-6">
          <label>newborn placed skin to skin after birth</label>
          1a <input type="radio" name="skin" id="skin" value="1a" required>&nbsp;&nbsp;
          1b <input type="radio" name="skin" id="skin" value="1b" required>&nbsp;&nbsp;
          1c <input type="radio" name="skin" id="skin" value="1c" required>&nbsp;&nbsp;
          2 <input type="radio" name="skin" id="skin" value="2" required>
        </div>
      </div>

      <div class="text-end mt-4">
        <button type="submit" class="btn btn-primary">Save Outcome</button>
      </div>
    </form>
  </div>
</body>

</html>