<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<style>
    body {
        background-color: #f4f4f4;
        font-family: Arial, sans-serif;
        font-size: 1rem;
        color: #333;
        padding: 20px;
        height: 500px;
    }
    .card {
       
        background-color: #ffffff;
        display: flex;
        flex-direction: column;
        height: 500px;
    }
    .card-header {
        background-color: #e0e0e0;
        font-weight: 600;
        color: #333;
        text-align: center;
    }
    .scroll-section {
        overflow-y: auto;
        flex-grow: 1;
        padding-right: 5px;
    }
    .form-group {
        margin-bottom: 10px;
    }
    label {
        font-weight: 500;
        color: #333;
    }
    select, input {
        font-size: 1.8rem;
    }
</style>
<body>
    <div class="container-fluid py-4">
	<!-- Hidden current entry id (set after first insert) -->
	<input type="hidden" id="entry_id" value="">

	<div>
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>ULTRASOUND REPORT</span>
		</div>
		<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
              <label class="form-label">Rendezvous</label>
              <input type="date" class="form-control" >
            </div>

            	 <div class="col-md-6">
              <label class="form-label">Healthcare practitioner’s ID or title:s</label>
              <select select class="form-control mb-2" required>
        <option value="1">Dynamically Populated </option>
        <option value="2">based on Logged in User</option>
    </select>
            </div>
             <div class="col-md-6">
              <label class="form-label">Healthcare practitioner’s ID or title:s</label>
              <select select class="form-control mb-2" required>
        <option value="1">Dynamically Populated </option>
        <option value="2">based on Logged in User</option>
    </select>
            </div>

             <div class="col-md-6">
              <label class="form-label">Is the pregnancy considered risky?</label>
              <select select class="form-control mb-2" required>
        <option value="y">yes </option>
        <option value="n">no</option>
        <option value="un">Unkwon</option>
    </select>
            </div>
             <div class="col-md-6">
              <label class="form-label">Consultation Type</label>
              <select select class="form-control mb-2" required>
        <option value="y">Consultation by nurse A1 </option>
        <option value="n">Consultation by nurse A2</option>
        <option value="un">Consultation by midwife</option>
        <option value="un">Consultation by clinician </option>
        <option value="un">Consultation by doctor</option>
    </select>
            </div>

</div>
          </div>
          
          <div class="card-body">
			<div class="row g-3">
				

            	

            
</div>
		</div>
	</div>

    
</div>
</body>
</html>