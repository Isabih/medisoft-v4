<?php
function location()
{
?>
  <div class="d-flex m-1">
    <div id="districtWrapper" class="form-group m-1 w-50 ">
      <label class="form-label">District</label>
      <select id="district" class="form-control border border-secondary controlled" name="district" required disabled>
        <option value="" disabled selected>Select a district</option>
      </select>
    </div>

    <div id="sectorWrapper" class="form-group m-1 w-50" style="display:none;">
      <label class="form-label">Sector</label>
      <select id="sector" class="form-control border border-secondary controlled" name="sector" required>
        <option value="" disabled selected>Select a sector</option>
      </select>
    </div>
  </div>

  <div class="d-flex m-1">
    <div id="cellWrapper" class="form-group m-1 w-50" style="display:none;">
      <label class="form-label">Cell</label>
      <select id="cell" class="form-control border border-secondary controlled" name="cellule" required>
        <option value="" disabled selected>Select a cell</option>
      </select>
    </div>

    <div id="villageWrapper" class="form-group m-1 w-50" style="display:none;">
      <label class="form-label">Village</label>
      <select id="village" class="form-control border border-secondary controlled" name="village" required>
        <option value="" disabled selected>Select a village</option>
      </select>
    </div>
  </div>

<?php
}
?>