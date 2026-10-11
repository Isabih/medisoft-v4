<section class="row">
	<div class="header-title col-md-12 d-flex bg-light">
		<div class="col-md-2 col-sm-4 col-xs-12 position-relative">
			<img src="../img/logo.png" class="img-fluid img-responsive border-0 shadow-sm rounded" alt="" srcset="">
		</div>
		<div class="col-md-2 col-sm-6 col-xs-12">
			<p class="h6 pt-4">
				&emsp;<?php
							if (isset($_SESSION['name'])) {
								echo substr($_SESSION['name'], 0, 28);
							} else {
								echo "login again please.";
							}
							?>
			</p>
		</div>
		<div class="col-md-4 col-sm-6 col-xs-12 d-flex align-items-center justify-content-center gap-3 p-2 rounded">
			<button class="btn btn-secondary position-relative m-2" style="opacity: 0.8;" role="button" onclick="showSearchPatient()">Search Patient & Add New Service</button>
			<button id="viewStatusBtn" class="btn btn-info position-relative m-2 px-4 py-2 shadow-sm" style="opacity: 0.8;" role="button" onclick="showPatientNotcomplete()">
				Not Completed
				<!-- <span class="position-absolute top-0 start-100 translate-middle mx-3 p-2 badge rounded-pill bg-warning text-dark h4">
					700
				</span> -->
			</button>
		</div>
		<div class="col-md-3 col-lg-4 ms-auto d-flex align-items-center justify-content-end gap-3 p-2 rounded">
			<a href="../kwivuza.php" class="nav-link text-light" target="_blank">
				<span class="py-2 px-3 rounded shadow" style="background-color: darkblue;">Kwivuza</span>
			</a>
			<a href="../homex.php" class="nav-link text-light">
				<i class="fas fa-home bg-dark p-3 rounded shadow"></i>
			</a>
			<a href="../applicationsx.php" class="nav-link text-light">
				<i class="fas fa-qrcode bg-dark p-3 rounded shadow"></i>
			</a>
			<a href="../logout.php" class="nav-link text-light">
				<i class="fas fa-power-off bg-dark p-3 rounded shadow"></i>
			</a>
		</div>
	</div>
</section>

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