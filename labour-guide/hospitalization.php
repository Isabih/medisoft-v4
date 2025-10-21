<?php
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
</head>

<body>
<div class="container-fluid py-4">
	<!-- Hidden current entry id (set after first insert) -->
	<input type="hidden" id="entry_id" value="">

	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Hospitalization</span>
		</div>
		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
              <label class="form-label">Consultation Type *</label>
              <input type="text" class="form-control" name="consultation" placeholder="Consultation by nurse A2">
            </div>
          </div>		 
		</div>
	</div>

	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>History</span>
		</div>
		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
             <label class="form-label">Chief complaints</label>
            <textarea class="form-control" rows="3"></textarea>
            </div>
			 <div class="col-md-6">
              <label class="form-label">History of present illness</label>
            <textarea class="form-control" rows="3"></textarea>
            </div>
          </div>		
		</div>
		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
             <label class="form-label">Gynecological history</label>
            <textarea class="form-control" rows="3"></textarea>
            </div>
			 <div class="col-md-6">
               <label class="form-label">Family History</label>
            <textarea class="form-control" rows="3"></textarea>
            </div>
          </div>		
		</div>

		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
             <label class="form-label">Social history</label>
            <textarea class="form-control" rows="3"></textarea>
            </div>
			 <div class="col-md-6">
               <label class="form-label">Surgical History</label>
            <textarea class="form-control" rows="3"></textarea>
            </div>
          </div>		
		</div>

		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
             <label class="form-label">Alcohol and Tobacco consumption?</label>
            <input type="text" class="form-control">
            </div>
            <div class="col-md-6">
               <label class="form-label">Medical history</label>
            <textarea class="form-control" rows="3"></textarea>
            </div>
            <div class="col-md-6">
               <label class="form-label">STI Screening</label>
            <input type="text" class="form-control">
            </div>
           <div class="col-md-6">
             <label class="form-label">Hepatitis Status</label>
            <input type="text" class="form-control">
            </div>
          </div>
		</div>

		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
             <label class="form-label">HBV Result *</label>
            <input type="text" class="form-control">
            </div>
			 <div class="col-md-6">
              <label class="form-label">Any allergy?</label>
            <input type="text" class="form-control">
            </div>
          </div>		
		</div>

		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
              <label class="form-label">Any family planning methods?</label>
            <input type="text" class="form-control">
            </div>
          </div>		
		</div>
	</div>

	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Physical Exam</span>
		</div>
		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
            <label class="form-label">Temperature</label>
            <input type="text" class="form-control">
            </div>
			 <div class="col-md-6">
             <label class="form-label">Inspection (Hair To Toes)</label>
            <textarea class="form-control" rows="3"></textarea>
            </div>            
          </div>		
		</div>
		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
           <label class="form-label">SPO2</label>
            <input type="text" class="form-control">
            </div>
			 <div class="col-md-6">
             <label class="form-label">Other Observations</label>
            <textarea class="form-control" rows="3"></textarea>
            </div>
            
             <div class="col-md-6">
           <label class="form-label">Respiratory Rate</label>
            <input type="text" class="form-control">
            </div>
            
             <div class="col-md-6">
           <label class="form-label">General state</label>
            <input type="text" class="form-control">
            </div>
          </div>		
		</div>
	</div>

	<!-- ==================== NEW SECTION ==================== -->
	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Gynecological Exams</span>
		</div>
		<div class="card-body">
			<table id="gyneTable">
				<thead>
					<tr>
						<th>No.</th>
						<th>SFH</th>
						<th>FHR</th>
						<th>Duration of each (Seconds)</th>
						<th>Number in 10 Minutes</th>
						<th>Date and time of measurement</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><input type="number" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="datetime-local" class="form-control"></td>
					</tr>
				</tbody>
			</table>
			<button class="add-row-btn" onclick="addRow('gyneTable')">Add Row</button>
			
			<h6 style="margin-top:30px;">Maternity Surveillance</h6>
			<table id="maternityTable">
				<thead>
					<tr>
						<th>No.</th>
						<th>Done On</th>
						<th>Blood Pressure (Systolic)</th>
						<th>Blood Pressure (Diastolic)</th>
						<th>Temperature</th>
						<th>Heart Rate / Pulse</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><input type="number" class="form-control"></td>
						<td><input type="datetime-local" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
					</tr>
				</tbody>
			</table>
			<button class="add-row-btn" onclick="addRow('maternityTable')">Add Row</button>
		</div>
	</div>
</div>

<script>
function addRow(tableId) {
  const table = document.getElementById(tableId).getElementsByTagName('tbody')[0];
  const newRow = table.rows[0].cloneNode(true);
  newRow.querySelectorAll('input').forEach(input => input.value = '');
  table.appendChild(newRow);
}
</script>

		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Comments</span>
		</div>
		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
              <label class="form-label">Add a comment</label>
              <textarea class="form-control" rows="3"></textarea>
          </div>		 
		</div>
	</div>
</body>
</html>
