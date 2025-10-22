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
	<input type="hidden" id="entry_id" value="">

	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Patients status</span>
		</div>
		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
              <label class="form-label">patient status</label>
              <input type="text" class="form-control" name="patient">
            </div>
            	 <div class="col-md-6">
              <label class="form-label">Hospitalization days</label>
              <input type="numbers" class="form-control" name="hospital_days">
            </div>
          </div>	

          	 
		</div>

        <div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
              <label class="form-label">Discharge date</label>
              <input type="text" class="form-control" name="date_discharge">
              <p>Africa/Kigali</p>
            </div>

            	
				 <div class="col-md-6">
              <label class="form-label">Clinical summary</label>
              <textarea class="form-control" rows="5"></textarea>
            </div>

             <div class="col-md-6">
              <label class="form-label">Discharging services</label>
             <input type="text" class="form-control" name="discharge_services">
            </div>
	</div></div></div>

    <div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Add a comment</span>
		</div>
		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
              <label class="form-label">comment</label>
              <textarea class="form-control" rows="5"></textarea>
            </div>
          </div>		 
		</div>
	</div>

</body>
</html>