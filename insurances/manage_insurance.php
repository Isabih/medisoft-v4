<?php
function data_from_rhie_musa($ben, $nida, $dob, $sex)
{
  $day = date('d', strtotime($dob));
  $month = date('m', strtotime($dob));
  $year = date('Y', strtotime($dob));
?>
  <input id="famille" type="text" value="<?= $nida ?>" class="form-control bg-light m-1" name="nida" placeholder="BENEFICIARY ID" required>
  <input type="hidden" name="section" value="00212" >
  <div class="d-flex m-1" required>
    <input type="text" name="d" id="" value="<?= $day ?>" class="form-control bg-light" placeholder="day of birth" required>
    <input type="text" name="m" id="" value="<?= $month ?>" class="form-control bg-light mx-1" placeholder="month of birth" required>
    <input type="text" name="age" id="" value="<?= $year ?>" class="form-control bg-light" placeholder="year of birth" required>
  </div>
  <input type="text" name="sex" id="" value="<?= $sex ?>" class="form-control bg-light m-1" placeholder="Gender" required>
<?php
}

function data_from_rhie($ben, $nida, $dob, $sex)
{
  $day = date('d', strtotime($dob));
  $month = date('m', strtotime($dob));
  $year = date('Y', strtotime($dob));
?>
  <input id="" type="text" value="<?= $ben ?>" class="form-control bg-light m-1" name="beneficiary" placeholder="BENEFICIARY NAME" required>
  <input id="famille" type="text" value="<?= $nida ?>" class="form-control bg-light m-1" name="nida" placeholder="BENEFICIARY ID" required>
  <input type="hidden" name="section" value="00212" >
  <div class="d-flex m-1">
    <input type="text" name="d" id="" value="<?= $day ?>" class="form-control bg-light" placeholder="day of birth" required>
    <input type="text" name="m" id="" value="<?= $month ?>" class="form-control bg-light mx-1" placeholder="month of birth" required>
    <input type="text" name="age" id="" value="<?= $year ?>" class="form-control bg-light" placeholder="year of birth" required>
  </div>
  <input type="text" name="sex" id="" value="<?= $sex ?>" class="form-control bg-light m-1" placeholder="Gender">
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

?>