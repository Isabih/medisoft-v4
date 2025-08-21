<?php
function location()
{
?>
  <div class="d-flex m-1">
    <div id="districtWrapper" class="form-group m-1 w-100">
      <select id="district" class="form-control" name="district" required>
        <option value="" disabled selected>Select a district</option>
      </select>
    </div>

    <div id="sectorWrapper" class="form-group m-1 w-100" style="display:none;">
      <select id="sector" class="form-control" name="sector" required>
        <option value="" disabled selected>Select a sector</option>
      </select>
    </div>
  </div>

  <div class="d-flex m-1">
    <div id="cellWrapper" class="form-group m-1 w-100" style="display:none;">
      <select id="cell" class="form-control" name="cellule" required>
        <option value="" disabled selected>Select a cell</option>
      </select>
    </div>

    <div id="villageWrapper" class="form-group m-1 w-100" style="display:none;">
      <select id="village" class="form-control" name="village" required>
        <option value="" disabled selected>Select a village</option>
      </select>
    </div>
  </div>

<?php
}
?>