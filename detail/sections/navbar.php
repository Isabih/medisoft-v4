<section class="row">

	<div class="header-title col-md-12 d-flex bg-light">
		<div class="col-md-2 col-sm-4 col-xs-12">
			<img src="../img/logo.png" class="img-fluid img-responsive border border-secondary m-1 p-2 rounded" alt="" srcset="">
		</div>

		<div class="col-md-6 col-sm-6 col-xs-12 d-flex align-items-center justify-content-center gap-3 p-2 rounded">
			<button class="col-md-4 mx-1 btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;" role="button"
				onclick="showSearchPatient()">Search Patient</button>
			<button id="popupTrigger" class="col-md-4 mx-1 text-white btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;" role="button" onclick="showPatientNotcomplete()">Not Completed</button>
			<button id="popupLaboTrigger" class="col-md-4  mx-1 btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;" role="button" onclick="showPatientLabresult()">Lab Results</button>
		</div>
		<div class="col-md-4 col-lg-4 ms-auto d-flex align-items-center justify-content-end gap-3 p-2 rounded">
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

<div id="searchPatient" class="modal"
	style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">
	<div class="modal-content"
		style="background-color: #fff; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 60%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">Search Patients </h5>
				<button type="button" class="close" onclick="closeSearchPatient()">
					<span aria-hidden="true"
						style="color: red; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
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
	<div class="modal-content" style="background-color: #fff; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 60%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">Patients Not Completed</h5>
				<button type="button" class="close" onclick="closePatientNotcomplete()">
					<span aria-hidden="true"
						style="color: red; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<input type="text" id="searchNotcomplete" class="form-control"
					placeholder="Search by Name, Code, or NIDA">
				<table class="table mt-3">
					<thead>
						<tr>
							<th>ID</th>
							<th>Name</th>
							<th>UPID</th>
							<th>NIDA</th>
							<th>Sex</th>
							<!-- <th>Visit Date</th> -->
							<th>Action</th>
						</tr>
					</thead>
					<tbody id="results-complete">
						<tr>
							<td colspan="7" class="text-center">Loading...</td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>

<div id="patientLabresult" class="modal" style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">
	<div class="modal-content"
		style="background-color: #fff; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 60%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">Patients From Laboratory</h5>
				<button type="button" class="close" onclick="closePatientLabresult()">
					<span aria-hidden="true"
						style="color: red; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<input type="text" id="searchLabresult" class="form-control"
					placeholder="Search by Beneficiary Name or Client ID...">
				<table class="table table-bordered mt-3">
					<thead>
						<tr>
							<th>Code</th>
							<th>Name</th>
							<th>UPID</th>
							<th>NIDA</th>
							<th>Sex</th>
							<th>Date</th>
							<th>Action</th>
						</tr>
					</thead>
					<tbody id="results-lab">
						<tr>
							<td colspan="5" class="text-center">Start typing to search...</td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>