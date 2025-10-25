<?php
error_reporting(1 | 0);
ini_set('display_errors', '1');

$db = (new Database())->connect();
$rows = $db->query("SELECT * FROM maternity ORDER BY id DESC LIMIT 55")->fetchAll();

$maternity = $db->prepare("SELECT * FROM maternity WHERE patient_id = :pid ORDER BY id DESC LIMIT 1");
$maternity->execute([':pid' => $patient_id]);
$maternity = $maternity->fetch(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>
</head>

<body>
  <div class="container-fluid py-4">
    <!-- Hidden current entry id (set after first insert) -->
     <!-- <input type="text" name="" id=""> -->
    <input type="hidden" id="entry_id" value="<?= htmlspecialchars($maternity['id'] ?? '') ?>">

    <div class="card mb-4">
      <div class="card-header d-flex align-items-center justify-content-between">
        <span>Patients status</span>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Patient status</label>
            <input
              type="text"
              class="form-control autosave"
              name="patient"
              data-field="patient_status"
              value="<?= htmlspecialchars($maternity['patient_status'] ?? '') ?>"
            />
          </div>
          <div class="col-md-6">
            <label class="form-label">Hospitalization days</label>
            <input
              type="number"
              class="form-control autosave"
              name="hospital_days"
              data-field="hospitalization_days"
              value="<?= htmlspecialchars($maternity['hospitalization_days'] ?? '') ?>"
            />
          </div>
        </div>
      </div>

      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Discharge date</label>
            <input
              type="date"
              class="form-control autosave"
              name="date_discharge"
              data-field="discharge_date"
              value="<?= htmlspecialchars($maternity['discharge_date'] ?? '') ?>"
            />
            <p>Africa/Kigali</p>
          </div>
          <div class="col-md-6">
            <label class="form-label">Clinical summary</label>
            <textarea
              class="form-control autosave"
              rows="5"
              name="clinical_summary"
              data-field="clinical_summary"
            ><?= htmlspecialchars($maternity['clinical_summary'] ?? '') ?></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label">Discharging services</label>
            <input
              type="text"
              class="form-control autosave"
              name="discharge_services"
              data-field="discharging_services"
              value="<?= htmlspecialchars($maternity['discharging_services'] ?? '') ?>"
            />
          </div>
        </div>
      </div>
    </div>

    <div class="card mb-4">
      <div class="card-header d-flex align-items-center justify-content-between">
        <span>Add a comment</span>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Comment</label>
            <textarea
              class="form-control autosave"
              rows="5"
              name="comment"
              data-field="comment"
            ><?= htmlspecialchars($maternity['comment'] ?? '') ?></textarea>
          </div>
        </div>
      </div>
    </div>
    <div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Progress Note</span>
		</div>
		<div class="card-body">
			<table id="Table11">
				<thead>
					<tr>
						<th>No.</th>
						<th>Datetime</th>
						<th>Practitioner Name</th>
						<th>Subjective</th>
						<th>Objective</th>
						<!-- <th>CPoN 4</th>
						<th>comments</th> -->
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><input type="number" class="form-control"></td>
            <td><input type="datetime-local" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td>
						<!-- <td><input type="text" class="form-control"></td>
						<td><input type="text" class="form-control"></td> -->
					</tr>
				</tbody>
			</table>
			<button class="add-row-btn" onclick="addRow('Table11')">Add Row</button>
		</div>
	</div>
  </div>
</body>


</html>