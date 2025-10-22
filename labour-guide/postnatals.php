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
			<span>Mother's Exams</span>
		</div>
		<div class="card-body">
			<table id="Table6">
				<thead>
					<tr>
						 <th>No.</th>
            <th>Complaint</th>
            <th>CPoN 1</th>
            <th>CPoN 2</th>
            <th>CPoN 3</th>
            <th>CPoN 4</th>
            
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
			<button class="add-row-btn" onclick="addRow('Table6')">Add Row</button>
	</div>
</div>


<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Vital sign</span>
		</div>
		<div class="card-body">
			<table id="Table7">
				<thead>
					<tr>
						 <th>No.</th>
            <th>Complaint</th>
            <th>CPoN 1</th>
            <th>CPoN 2</th>
            <th>CPoN 3</th>
            <th>CPoN 4</th>
            <th>comments</th>
            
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
                        <td><input type="text" class="form-control"></td>
					</tr>
				</tbody>
			</table>
			<button class="add-row-btn" onclick="addRow('Table7')">Add Row</button>
	</div></div>


<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>General state</span>
		</div>
		<div class="card-body">
			<table id="Table8">
				<thead>
					<tr>
						 <th>No.</th>
            <th>Complaint</th>
            <th>CPoN 1</th>
            <th>CPoN 2</th>
            <th>CPoN 3</th>
            <th>CPoN 4</th>
            <th>comments</th>
            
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
                        <td><input type="text" class="form-control"></td>
					</tr>
				</tbody>
			</table>
			<button class="add-row-btn" onclick="addRow('Table8')">Add Row</button>
	</div></div>



    <div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Abdominal exam</span>
		</div>
		<div class="card-body">
			<table id="Table9">
				<thead>
					<tr>
						 <th>No.</th>
            <th>Complaint</th>
            <th>CPoN 1</th>
            <th>CPoN 2</th>
            <th>CPoN 3</th>
            <th>CPoN 4</th>
            <th>comments</th>
            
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
                        <td><input type="text" class="form-control"></td>
					</tr>
				</tbody>
			</table>
			<button class="add-row-btn" onclick="addRow('Table9')">Add Row</button>
	</div>
</div>

    <div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Genital Exam and Danger signs</span>
		</div>
		<div class="card-body">
			<table id="Table10">
				<thead>
					<tr>
						 <th>No.</th>
            <th>Complaint</th>
            <th>CPoN 1</th>
            <th>CPoN 2</th>
            <th>CPoN 3</th>
            <th>CPoN 4</th>
            <th>comments</th>
            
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
                        <td><input type="text" class="form-control"></td>
					</tr>
				</tbody>
			</table>
			<button class="add-row-btn" onclick="addRow('Table10')">Add Row</button>
	</div>
</div>

    <div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Screening</span>
		</div>
		<div class="card-body">
			<table id="Table11">
				<thead>
					<tr>
						 <th>No.</th>
            <th>Complaint</th>
            <th>CPoN 1</th>
            <th>CPoN 2</th>
            <th>CPoN 3</th>
            <th>CPoN 4</th>
            <th>comments</th>
            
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
                        <td><input type="text" class="form-control"></td>
					</tr>
				</tbody>
			</table>
			<button class="add-row-btn" onclick="addRow('Table11')">Add Row</button>
	</div>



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