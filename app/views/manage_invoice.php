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

<table class="table table-bordered table-sm text-center align-middle" style="font-size: 13px; margin-top:110px;" >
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
				<strong>TOTAL:.. .</strong>
			</td>
			<td id="ordersExamTable">
				<div id="exam-data"></div>
				<strong>TOTAL:...</strong>
			</td>
			<td class="bg-light" id="ordersDrugTable">
				<div id="medicines-data"></div>
				<strong>TOTAL: ...</strong>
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
	<!-- NFS Result Modal -->
<div class="modal fade" id="nfsModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content p-3">
      <div class="modal-header">
        <h5 class="modal-title">FULL BLOOD COUNT Exam Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <div id="nfs-results"></div>
      </div>

    </div>
  </div>
</div>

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
                        <td class="border-bottom" id="ordersDiagTable">
                            <div id="diag-data"></div>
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