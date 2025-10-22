<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Question 14: Religion</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: Arial, sans-serif;
            font-size: 1.85rem;
            padding: 20px;
        }

     
       

        select {
            width: 100%;
            padding: 6px 8px;
            font-size: 1.85rem;
            border: 1px solid #ccc;
            border-radius: 4px;
            background-color: #fff;
            color: #333;
        }
    </style>
</head>
<body>


<div >
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Patient's Records</span>
		</div>
		<div class="card-body">
			<div class="row g-3">
                <div class="col-md-6">
				
    <h6 for="religion">patient's religion</h6>
    <select id="religion" name="religion">
        <option value="Catholic">Catholic</option>
        <option value="Protestant">Protestant</option>
        <option value="Adventist">Adventist</option>
        <option value="Muslim">Muslim</option>
        <option value="Traditional">Traditional</option>
        <option value="Jehovahs Witness">Jehovah’s Witness</option>
        <option value="Other">Other</option>
        <option value="No Religion">No religion</option>
    </select>
</div>

<div class="col-md-6">
              <label class="form-label">patient's Marital status</label>
              <select id="marital_status" name="marital_status">
        <option value="Catholic">single</option>
        <option value="Married">Married</option>
        <option value="cohabiting">cohabiting</option>
        <option value="Divorced">Divorced</option>
        <option value="widow">separated 9 Widowed</option>
       
    </select>
            </div>
          </div>		 
		</div>
	</div>

<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
                           <label class="form-label">  patient's Blood group</label>
              <select id="blood_group" name="blood_group">
        <option value="A+">A+</option>
        <option value="A-">A-</option>
        <option value="B+">B+</option>
        <option value="O+">O+</option>
        <option value="O-">O-</option>
        <option value="AB+">AB+</option>
         <option value="AB-">AB-</option>
         <option value="Unknown">Unknown</option>
       
    </select>
            </div>
			
            <div class="col-md-6">
              <label class="form-label">Is the patient accompanied by her partner?</label>
              <select id="accompanied_by_partner" name="accompanied_by_partner">
        <option value="yes">yes</option>
        <option value="no">No</option>       
    </select>
            </div>
    </div>	
		</div>
<div class="card-body">
			<div class="row g-3">
				 <div class="col-md-6">
             <label class="form-label">Enter the partner’s name:</label>
            <input type="text" class="form-control">
            </div>
    </div></div>


</body>
</html>
