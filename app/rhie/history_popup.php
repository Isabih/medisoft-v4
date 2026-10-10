<!-- <div id="historyPopup" class="modal" style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 80%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);"> -->
<div id="historyPopup" class="modal" style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">

	<div class="modal-content" style="background-color: #fff; margin: 1% auto; padding: 5px; border: 1px solid #888; width: 80%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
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
					<div class="col-md-2">
						<button type="submit" class="btn btn-primary" id="search" name="search">🔍 Search</button>
					</div>
					<div class="col-md-2">
						<button class="btn btn-warning" onclick="refreshPatientHistory()">🔄 Refresh Data</button>
					</div>
				</form>
			</div>

			<div class="p-4" id="historyContent">
				<p>Loading patient history...</p>
			</div>
		</div>
	</div>
</div>
<script src="../app/rhie/js/popup.js"></script>