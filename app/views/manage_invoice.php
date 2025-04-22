<table class="table table-bordered table-sm text-center align-middle" style="font-size: 13px;">
	<thead>
		<tr bgcolor="#D2E9FF">
			<th scope="col">Consultation</th>
			<th scope="col">Exams</th>
			<th scope="col">Medicines</th>
			<th scope="col">Consummables</th>
			<th scope="col">Acts</th>
			<th scope="col">Hospitalization</th>
		</tr>
	</thead>
	<tbody>
		<tr style="font-size: 15px;">
			<td id="ordersConsultTable">
				<div id="consultation-data"></div>
			</td>
			<td id="ordersExamTable">
				<div id="exam-data"></div>
				<strong>TOTAL:.. cons.</strong>
			</td>
			<td class="bg-light" id="ordersDrugTable">
				<div id="medicines-data"></div>
				<strong>TOTAL: total</strong>
				<hr>

			</td>
			<td id="ordersConsumTable">
				<div id="consumable-data"></div>
				<strong>TOTAL:.. .</strong>
			</td>
			<td class="bg-light" id="ordersActMedicalTable">
				<div id="act-medical-data"></div>
				<strong>TOTAL:.. .</strong>
			</td>
			<td class="bg-light" id="ordersHospTable">
				<div id="hosp-data"></div>
				<strong>TOTAL:.. .</strong>
			</td>

		</tr>
	</tbody>
</table>
<div class="container mt-4">
	<div class="row">
		<div class="col-md-4">
			<table class="table table-bordered table-sm text-center align-middle">
				<thead>
					<tr bgcolor="#D2E9FF">
						<th colspan="2" class="fs-5">Diagnostic Principale</th>
					</tr>
				</thead>
				<tbody>
					<tr class="bg-light fs-6">
						<td class="border-bottom">
							<div class="card p-3 shadow-sm mb-4">
								<p><strong>Client ID:</strong> <span id="client_id">-</span></p>
								<p><strong>Date:</strong> <span id="date">-</span></p>
								<p><strong>Insurance:</strong> <span id="insu">-</span></p>
								<hr>
								<p><strong>Total Insured:</strong> <span id="insured">0</span> RWF</p>
								<p><strong>Total Not Insured:</strong> <span id="not_insured">0</span> RWF</p>
								<p><strong>Total Ambulance:</strong> <span id="ambulance">0</span> RWF</p>
								<p><strong>TM:</strong> <span id="tm">0</span> RWF</p>
								<hr>
								<h5>Total Amount: <span id="total" class="text-success">0</span> RWF</h5>
							</div>

							<div id="responseMsg"></div>
						</td>
					</tr>
				</tbody>
			</table>
		</div>

		<div class="col-md-4">
			<table class="table table-bordered table-sm text-center align-middle">
				<thead>
					<tr bgcolor="#D2E9FF">
						<th colspan="2" class="fs-5">Second Diagnostic</th>
					</tr>
				</thead>
				<tbody>
					<tr class="bg-light fs-6">
						<td class="border-bottom" id="ordersSecDiagTable">
							<div id="secdiag-data"></div>

						</td>
					</tr>
				</tbody>
			</table>
		</div>

		<div class="col-md-4">
			<table class="table table-bordered table-sm text-center align-middle">
				<thead>
					<tr bgcolor="#D2E9FF">
						<th colspan="2" class="fs-5">References</th>
					</tr>
				</thead>
				<tbody>
					<tr class="bg-light fs-6">
						<td class="border-bottom" id="ordersreferTable">
							<div id="refer-data"></div>
						</td>

					</tr>
				</tbody>
			</table>
		</div>
	</div>
</div>