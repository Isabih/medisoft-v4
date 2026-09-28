<?php
/**
 * detail/sections/navbar.php
 *
 * The decorative header bar this file used to render (logo, user name,
 * Kwivuza/Home/Applications/Logout links) was removed here and replaced by
 * medisoft/billing/sections/topbar.php's design-system topbar - this file
 * is exclusive to detail/details.php (confirmed, nothing else includes it),
 * so trimming its presentation is safe. The "Search Patient & Add New
 * Service" / "Not Completed" trigger buttons moved into
 * medisoft/billing/details.php's own page header (same onclick handlers,
 * same global functions from detail/js/navbar.js, unchanged).
 *
 * Everything below (the two modals and their exact ids) is UNCHANGED -
 * detail/js/navbar.js's showSearchPatient()/showPatientNotcomplete()/
 * closeSearchPatient()/closePatientNotcomplete() and all its DOM queries
 * (#search, #results-search, #selected-date-label, #search-container,
 * #payment-summary, #payment-status-body, #viewStatusBtn) still target
 * this exact markup.
 */
?>
<div id="searchPatient" class="modal" style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">
	<div class="modal-content" style="background-color: #fff; margin: 2% auto; padding: 20px; border: 1px solid #888; width: 70%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
		<div class="modal-content" style="background-color:rgb(239, 249, 250);">
			<div class="modal-header">
				<h5 class="modal-title">Search Patients </h5>
				<button type="button" class="close" onclick="closeSearchPatient()">
					<span aria-hidden="true" style="color: red; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<input type="text" id="search" class="form-control"
					placeholder="Search by Beneficiary Name or Client ID...">
				<table class="table mt-3">
					<thead>
						<tr>
							<th>Code</th>
							<th>Name</th>
							<th>UPID</th>
							<th>NIDA</th>
							<th>Sex</th>
							<th>Date</th>
							<th>Select New Service</th>
							<th>Action</th>
						</tr>
					</thead>
					<tbody id="results-search">
						<tr>
							<td colspan="7" class="text-center">Start typing to search...</td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>
<div id="patientNotcomplete" class="modal" style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">
	<div class="modal-content" style="background-color: #fff; margin: 2% auto; padding: 20px; border: 1px solid #888; width: 65%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
		<div class="modal-content" style="background-color:rgb(239, 249, 250);">
			<div class="modal-header">
				<h5 class="modal-title">Payment Status for <span id="selected-date-label"></span></h5>
				<button type="button" class="btn-close" onclick="closePatientNotcomplete()" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<div class="modal-body">
				<div id="search-container"></div>

				<div id="payment-summary" class="mb-3"></div>

				<table class="table table-bordered table-striped">
					<thead>
						<tr>
							<th>#</th>
							<th>CODE</th>
							<th>Beneficiary</th>
							<th>UPID</th>
							<th>insurance</th>
							<th>Orientation</th>
							<th>Served At</th>
							<th>Status</th>
							<th>Action</th>
						</tr>
					</thead>
					<tbody id="payment-status-body">
						<!-- dynamic rows here -->
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>