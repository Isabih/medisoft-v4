<?php


function data_from_rhie_musa($link, $ben, $nida, $dob, $sex)
{
  // include __DIR__ . '/../link.php';
  $day = date('d', strtotime($dob));
  $month = date('m', strtotime($dob));
  $year = date('Y', strtotime($dob));
  $result = $link->query("SELECT fosaid FROM address WHERE address_id = 1");
  $fid = $result->fetch_assoc()['fosaid'];
  $fosaid = formatNumber($fid);
?>
  <input id="famille" type="text" class="form-control bg-light m-1" name="famille" placeholder="BENEFICIARY ID">
  <input id="nida" type="text" value="<?php echo $nida; ?>" class="form-control bg-light m-1" name="nida" placeholder="BENEFICIARY ID" required readonly>
  <input type="hidden" name="section" value="<?= $fosaid ?>">
  <div class="d-flex m-1" required>
    <?php if ($nida != 0): ?>
      <input type="text" name="d" id="" value="<?= $day ?>" class="form-control bg-light" placeholder="day of birth"
        required>
      <input type="text" name="m" id="" value="<?= $month ?>" class="form-control bg-light mx-1"
        placeholder="month of birth" required>
      <input id="benes_age" type="text" name="age" id="" value="<?= $year ?>" class="form-control bg-light" placeholder="year of birth"
        required>
    <?php else: ?>
      <select name="d" id="d" class="bg-light px-3 border border-secondory rounded" required>
        <option value="" selected> Day</option>
        <?php
        for ($day = 1; $day <= 31; $day++) {
          echo "<option value='$day'>$day</option>";
        }
        ?>
      </select>
      <select name="m" class="bg-light px-3 border border-secondory mx-2 rounded" required>
        <option value="" selected> Month</option>
        <?php
        for ($mon = 1; $mon <= 12; $mon++) {
          echo "<option value='$mon'>$mon</option>";
        }
        ?>
      </select>
      <select name="age" class="bg-light px-4 border border-secondory py-2 rounded" required>
        <option value="" selected> Year</option>
        <?php
        $y = date('Y');
        for ($yrs = $y; $yrs >= 1900; $yrs--) {
          echo "<option value='$yrs'>$yrs</option>";
        }
        ?>
      </select>
    <?php endif; ?>
  </div>
  <?php if (substr($nida, 0, 2) === "TP"): ?>
    <select name="sex" id="" class="form-control m-1" required>
      <option value="">Select a Gender</option>
      <option value="M">MALE</option>
      <option value="F">FEMALE</option>
    </select>
  <?php else: ?>
    <input type="text" name="sex" id="" value="<?= $sex ?>" class="form-control bg-light m-1" placeholder="Gender" required>
  <?php endif; ?>
<?php
}

function data_from_rhie($link, $ben, $nida, $dob, $sex)
{
  // include __DIR__ . '/../link.php';
  $day = date('d', strtotime($dob));
  $month = date('m', strtotime($dob));
  $year = date('Y', strtotime($dob));
  $result = $link->query("SELECT fosaid FROM address WHERE address_id = 1");
  $fid = $result->fetch_assoc()['fosaid'];

  $fosaid = formatNumber($fid);
?>
  <input id="" type="text" value="<?php if (substr($nida, 0, 2) === "TP") echo $ben; ?>" class="form-control bg-light m-1" name="beneficiary"
    placeholder="BENEFICIARY NAME" required>
  <?php //if ($nida != 0): 
  ?>
  <input id="famille" type="text" value="<?= $nida ?>" class="form-control bg-light m-1" name="nida"
    placeholder="BENEFICIARY ID" required <?php if (substr($nida, 0, 2) === "TP") echo "readonly" ?>>
  <?php // else: 
  ?>
  <!--   <input id="famille" type="hidden" value="<?= $nida ?>" class="form-control bg-light m-1" name="nida"
     placeholder="BENEFICIARY ID" required  <?php if (substr($nida, 0, 2) === "TP") echo "readonly" ?>> -->
  <?php //endif; 
  ?>

  <input type="hidden" name="section" value="<?= $fosaid ?>">
  <div class="d-flex m-1" required>
    <?php if ($nida != 0): ?>
      <input type="text" name="d" id="" value="<?= $day ?>" class="form-control bg-light" placeholder="day of birth"
        required>
      <input type="text" name="m" id="" value="<?= $month ?>" class="form-control bg-light mx-1"
        placeholder="month of birth" required>
      <input type="text" name="age" id="" value="<?= $year ?>" class="form-control bg-light" placeholder="year of birth"
        required>
    <?php else: ?>
      <select name="d" id="d" class="bg-light px-3 border border-secondory rounded" required>
        <option value="" selected> Day</option>
        <?php
        for ($day = 1; $day <= 31; $day++) {
          echo "<option value='$day'>$day</option>";
        }
        ?>
      </select>
      <select name="m" class="bg-light px-3 border border-secondory mx-2 rounded" required>
        <option value="" selected> Month</option>
        <?php
        for ($mon = 1; $mon <= 12; $mon++) {
          echo "<option value='$mon'>$mon</option>";
        }
        ?>
      </select>
      <select name="age" class="bg-light px-4 border border-secondory py-2 rounded" required>
        <option value="" selected> Year</option>
        <?php
        $y = date('Y');
        for ($yrs = $y; $yrs >= 1900; $yrs--) {
          echo "<option value='$yrs'>$yrs</option>";
        }
        ?>
      </select>
    <?php endif; ?>
  </div>
  <?php if (substr($nida, 0, 2) === "TP"): ?>
    <select name="sex" id="" class="form-control m-1" required>
      <option value="">Select a Gender</option>
      <option value="M">MALE</option>
      <option value="F">FEMALE</option>
    </select>
  <?php else: ?>
    <input type="text" name="sex" id="" value="<?= $sex ?>" class="form-control bg-light m-1" placeholder="Gender" required>
  <?php endif; ?>
<?php
}

function date_location()
{
?>
  <input type="date" class="form-control m-1" value="<?php echo date('Y-m-d') ?>" name="date" />
  <div class="d-flex m-1">
    <select id="district" class="form-control m-1" name="district" required>
      <option value="" disabled selected>Select a district</option>
    </select>
    <select id="sector" class="form-control m-1" name="sector" required>
      <option value="" disabled selected>Select a sector</option>
    </select>
  </div>
  <div class="d-flex m-1">
    <select id="cell" class="form-control m-1" name="cell" required>
      <option value="" disabled selected>Select a cell</option>
    </select>
    <select id="village" class="form-control m-1" name="village" required>
      <option value="" disabled selected>Select a village</option>
    </select>
  </div>

<?php
}


function formatNumber($num)
{
  $num = (int) $num;
  $numStr = (string) $num;
  if (strlen($numStr) == 1) {
    return "000" . $numStr;
  } elseif (strlen($numStr) == 2) {
    return "00" . $numStr;
  } elseif (strlen($numStr) == 3) {
    return "0" . $numStr;
  } else {
    return $numStr;
  }
}

?>