<?php

// Assume $link is the DB connection, and session is started
if (!isset($_SESSION)) session_start();
$date = date('Y-m-d');
?>

<div class="modal-dialog modal-lg" 
style="display: none; position: fixed; z-index: 1050; left: 0; 
top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.5);">

  <div class="modal-content">
    <div class="modal-header">
      <h5 class="modal-title">Follow-Up</h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
    </div>
<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">Rwanda Health Information Exchange - History Details</h5>
				<p class="text-primary mx-3 text-center">
					<strong>Note:</strong> This is a global patient history fetched from the
					Ministry of Health system (RHIE).
				</p>
				<button type="button" class="close" onclick="closePopup()">
					<span class="close text-danger text-align-right border border-danger rounded" style=" float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
				</button>
			</div>
			<div class="m-3">
				<!-- UPID Search Form -->
				<form class="row " id="upidForm" onsubmit="searchPatientHistory(event)" method="post">
					<div class="col-md-6 d-flex align-items-center">
						<label class="mx-2" for="upidInput"><strong>UPID:</strong></label>
						<input type="text" id="upidInput" name="upid" class="form-control" placeholder="Enter UPID..." required value="<?php echo htmlspecialchars($upid, ENT_QUOTES, 'UTF-8'); ?>">
					</div>
				</form>
			</div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
    </div>
  </div>
</div>
