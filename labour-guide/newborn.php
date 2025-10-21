<?php

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>

</head>
<style>
      table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 15px;
    }
    th, td {
      border: 1px solid #ccc;
      padding: 8px;
      text-align: left;
    }
    th {
      background-color: #f7f7f7;
    }
    .add-row-btn {
      margin-top: 10px;
      background-color: #007bff;
      color: white;
      border: none;
      padding: 6px 12px;
      cursor: pointer;
      border-radius: 4px;
    }
    .add-row-btn:hover {
      background-color: #0056b3;
    }
</style>
<body>
    <div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Newborn Details</span>
		</div>
		<div class="card-body">
			<table id="Table"><!-- ibi ndumva ari ama sign vital? -->
				<thead>
					<tr>
						<th>No.</th>
						<th>Names</th>
						<th>Sex</th>
						<th>State of the newborn</th>
						<th>Hieght(cm)</th>
						<th>weight(kg)</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><input type="number" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
					</tr>
				</tbody>
			</table>
			<button class="add-row-btn" onclick="addRow('Table')">Add Row</button>
</div>
</div>
<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Delivery Provider Team Details</span>
		</div>
		<div class="card-body">
			<table id="Table2"><!-- ibi ndumva ari ama sign vital? -->
				<thead>
					<tr>
						<th>No.</th>
						<th>Provider Name</th>
						<th>Provider Title</th>
						
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><input type="number" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						
					</tr>
				</tbody>
			</table>
			<button class="add-row-btn" onclick="addRow('Table2')">Add Row</button>
	</div>
</div>

    	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Syphilis and HIV Information</span>
		</div>
		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
              <label class="form-label">RPR Result</label>
              <input type="text" class="form-control" name="RPR" >
            </div>

            	
				 <div class="col-md-6">
              <label class="form-label">HIV Testing During Labor</label>
              <input type="text" class="form-control" name="HIV" >
            </div>

 <div class="col-md-6">
              <label class="form-label">Mother's TRACNET</label>
              <input type="text" class="form-control" name="tracent" >
            </div>
            
 <div class="col-md-6">
              <label class="form-label">Information Related to Previous Pregnancy</label>
              <input type="text" class="form-control" name="previous_pregnancy" >
            </div>

             <div class="col-md-6">
              <label class="form-label">Previous Pregnancy-related Pathologies</label>
              <input type="text" class="form-control" name="previous_related" >
            </div>

             <div class="col-md-6">
              <label class="form-label">History of Newborn Death</label>
              <input type="text" class="form-control" name="newborn_death" >
            </div>

            <div class="col-md-6">
              <label class="form-label">VDRL and Syphilis Tests During Pregnancy</label>
              <input type="text" class="form-control" name="syphilis" >
            </div>
<div class="col-md-6">
              <label class="form-label">Antenatal Consultations (last pregnancy)</label>
              <input type="text" class="form-control" name="consultations" >
            </div>

            <div class="col-md-6">
              <label class="form-label">Late Postpartum Complications (Mother)</label>
              <input type="text" class="form-control" name="postpartum" >
            </div>

               <div class="col-md-6">
              <label class="form-label">Tetanus Vaccination Up-to-date</label>
              <input type="text" class="form-control" name="vaccination" >
            </div>

                <div class="col-md-6">
              <label class="form-label">Late Postpartum Complications (Newborn)</label>
              <input type="text" class="form-control" name="postpartum_complications" >
            </div>

             <div class="col-md-6">
              <label class="form-label">Family Planning Method Received</label>
              <input type="text" class="form-control" name="family_planning" >
            </div>

            <div class="col-md-6">
              <label class="form-label">Type of Health Insurance</label>
              <input type="text" class="form-control" name="health_insurance" >
            </div>

            <div class="col-md-6">
              <label class="form-label">Specify</label>
              <input type="text" class="form-control" name="Specify" >
            </div>

            <div class="col-md-6">
              <label class="form-label">Infant Feeding Choice</label>
              <input type="text" class="form-control" name="feeding" >
            </div>

          </div>		 
</div></div>


		<div class="card-body">	
            <div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Mother Postpatrum care</span>
		</div>
		<div class="card-body">
			<table id="Table3"><!-- ibi ndumva ari ama sign vital? -->
				<thead>
					<tr>
						<th>No.</th>
						<th>Done on</th>
                        <th>Heart rate/pulse</th>
                        <th>Temperature</th>
                        <th>Breast</th>
                        <th>Respiratory Rate</th>
						
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><input type="number" class="form-control"></td>
						<td><input type="date" class="form-control"></td>
                        <td><input type="text" class="form-control"></td>
                        <td><input type="number" class="form-control"></td>
                        <td><input type="text" class="form-control"></td>
                        <td><input type="text" class="form-control"></td>
						
					</tr>
				</tbody>
			</table>
			<button class="add-row-btn" onclick="addRow('Table3')">Add Row</button>
	</div>
</div>



<div class="card-body">	
            <div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Postnatal care</span>
		</div>
		<div class="card-body">
			<table id="Table4"><!-- ibi ndumva ari ama sign vital? -->
				<thead>
					<tr>
						<th>No.</th>
						<th>Done on</th>
                        <th>FC</th>
                        <th>Temperature</th>
                        <th>Respiration Rate</th>
                        <th>Conjuctive/Muqueuse</th>
						
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><input type="number" class="form-control"></td>
						<td><input type="date" class="form-control"></td>
                        <td><input type="text" class="form-control"></td>
                        <td><input type="number" class="form-control"></td>
                        <td><input type="text" class="form-control"></td>
                        <td><input type="text" class="form-control"></td>
						
					</tr>
				</tbody>
			</table>
			<button class="add-row-btn" onclick="addRow('Table4')">Add Row</button>
	</div>
</div>
 
		</div>
	</div></div>
           <script>
function addRow(tableId) {
  const table = document.getElementById(tableId).getElementsByTagName('tbody')[0];
  const newRow = table.rows[0].cloneNode(true);
  newRow.querySelectorAll('input').forEach(input => input.value = '');
  table.appendChild(newRow);
}
</script>
</body>
</html>