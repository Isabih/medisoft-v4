<?php
/* 12 Nov 2026: reception cannot delete what the consultation ordered (consultation, exams, medicines, acts,
   hospitalisation, ambulance): the X buttons are hidden for that role. Consumables (e.g. the FICHE) keep their X.
   The same rule is enforced on the server by app/api/reception_guard.php, so a hidden button cannot be bypassed. */
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
require_once __DIR__ . '/../../config/user_privileges.php';   // 9 Dec 2026: privilege "Delete items ordered by the consultation"
if (!ms_can('consult_delete_items')): ?>
<style>
	.delete-consult, .delete-exam, .delete-drug, .delete-act, .delete-hosp, .delete-amb { display: none !important; }
</style>
<?php endif; ?>
<table class="table table-bordered table-sm text-center align-middle" style="font-size: 13px;">
	<thead>
		<tr bgcolor="#D2E9FF">
			<th scope="col">Consultation</th>
			<th scope="col">Exams</th>
			<th scope="col">Medicines</th>
			<th scope="col">Consummables</th>
			<th scope="col">Acts</th>
			<th scope="col">Hospitalization</th>
			<th scope="col">Ambulance</th>
		</tr>
	</thead>
	<tbody>
		<tr style="font-size: 15px;">
			<td class="bg-light" id="ordersConsultTable">
				<div id="consultation-data"></div>
				<strong>TOTAL:.. .</strong>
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
			<td id="ordersHospTable">
				<div id="hosp-data"></div>
				<strong>TOTAL:.. .</strong>
			</td>
			<td class="bg-light" id="ordersAmbTable">
				<div id="amb-data"></div>
				<strong>TOTAL:.. .</strong>
			</td>
		</tr>
	</tbody>
</table>
<!-- Summary cards: Assurance (total), Assurance (insurer), Ticket
     moderateur, Total to be paid. The hz-bl-sum* hooks (header colours in
     billing/css/billing.css) are presentation only - every id below is the
     one app/views/js/manage_orders_details.js fills. -->
<div class="container-fluid mt-4">
	<div class="row justify-content-center text-center">
		<div class="col-md-3 hz-bl-sum hz-bl-sum-total">
			<table class="table table-bordered table-sm text-center align-middle">
				<thead>
					<tr bgcolor="#f9b2b1">
						<th colspan="2" class="fs-5">Assurance (TOTAL)</th>
					</tr>
				</thead>
				<tbody>
					<tr class="bg-light fs-6">
						<td class="border-bottom" id="ordersDiagTable">
							<div class="card p-3 shadow-sm">
								<h5>Total Amount: <span id="total_insured" class="text-success">0</span> RWF</h5>
							</div>

							<!-- <div id="responseMsg"></div> -->
						</td>
					</tr>
				</tbody>
			</table>
		</div>

		<div class="col-md-3 hz-bl-sum hz-bl-sum-insu">
			<table class="table table-bordered table-sm text-center align-middle">
				<thead>
					<tr bgcolor="#D2E9FF">
						<th colspan="2" class="fs-5">Assurance (<?= $insu ?>)</th>
					</tr>
				</thead>
				<tbody>
					<tr class="bg-light fs-6">
						<td class="border-bottom" id="ordersSecDiagTable">
							<div class="card p-3 shadow-sm">
								<h5>Amount: <span id="assurance" class="text-success">0</span> RWF</h5>
							</div>
						</td>
					</tr>
				</tbody>
			</table>
		</div>

		<div class="col-md-3 hz-bl-sum hz-bl-sum-tm">
			<table class="table table-bordered table-sm text-center align-middle">
				<thead>
					<tr bgcolor="#a3f099">
						<th colspan="2" class="fs-5">TICKET MODERATEUR </th>
					</tr>
				</thead>
				<tbody>
					<tr class="bg-light fs-6">
						<td class="border-bottom">
							<div class="card p-3 shadow-sm">
								<h5>TM: <span id="tm" class="text-success">0</span> RWF</h5>
							</div>
						</td>
					</tr>
				</tbody>
			</table>
		</div>

		<div class="col-md-3 hz-bl-sum hz-bl-sum-due">
			<table class="table table-bordered table-sm text-center align-middle">
				<thead>
					<tr bgcolor="#14f300">
						<th colspan="2" class="fs-5">TOTAL TO BE PAID </th>
					</tr>
				</thead>
				<tbody>
					<tr class="bg-light fs-6">
						<td class="border-bottom">
							<div class="card p-3 shadow-sm">
								<h5>TOTAL: <span id="to_be_paid" class="text-success">0</span> RWF</h5>
							</div>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>
</div>