<?php
function location()
{
?>
  <div class="d-flex m-1">
    <select id="district" class="form-control m-1" name="district" required>
      <option value="" disabled selected>Select a district</option>
    </select>
    <select id="sector" class="form-control m-1" name="sector" required>
      <option value="" disabled selected>Select a sector</option>
    </select>
  </div>
  <div class="d-flex m-1">
    <select id="cell" class="form-control m-1" name="cellule" required>
      <option value="" disabled selected>Select a cell</option>
    </select>
    <select id="village" class="form-control m-1" name="village" required>
      <option value="" disabled selected>Select a village</option>
    </select>
  </div>

<?php
}
?>