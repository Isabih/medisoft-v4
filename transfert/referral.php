<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Referral Form</title>

<style>

body{
    font-family: Arial, sans-serif;
    background:#f4f6f9;
    margin:0;
    padding:20px;
}

.container{
    max-width:900px;
    margin:auto;
    background:#fff;
    padding:25px;
    border-radius:10px;
    box-shadow:0 2px 10px rgba(0,0,0,0.1);
}

h2{
    text-align:center;
    margin-bottom:25px;
    color:#333;
}

.form-group{
    margin-bottom:18px;
}

label{
    display:block;
    margin-bottom:6px;
    font-weight:bold;
    color:#444;
}

input,
select,
textarea{
    width:100%;
    padding:10px;
    border:1px solid #ccc;
    border-radius:5px;
    font-size:14px;
    box-sizing:border-box;
}

textarea{
    resize:vertical;
    height:90px;
}

.row{
    display:flex;
    gap:20px;
}

.col{
    flex:1;
}

button{
    width:100%;
    padding:12px;
    border:none;
    background:#007bff;
    color:white;
    font-size:16px;
    border-radius:5px;
    cursor:pointer;
    transition:0.3s;
}

button:hover{
    background:#0056b3;
}

@media(max-width:768px){
    .row{
        flex-direction:column;
    }
}

</style>
</head>
<body>

<div class="container">

    <h2>EXTERNAL TRANSFER FORM</h2>

    <form action="" method="POST">

        <div class="row">

            <div class="col form-group">
                <label>Referral Type</label>
                <select name="referral_type" required>
                    <option value="">Select</option>
                    <option value="1">Emergency</option>
                    <option value="2">Non-Emergency</option>
                    <option value="3">Follow-Up</option>
                </select>
            </div>

            <div class="col form-group">
                <label>Referral Date</label>
                <input type="datetime-local" name="referral_date" required>
            </div>

        </div>

        <div class="form-group">
            <label>Referral Reason</label>
            <textarea name="referral_reason" required></textarea>
        </div>

        <div class="row">

            <div class="col form-group">
                <label>Referral Status</label>
                <select name="referral_status" required>
                    <option value="1">Pending</option>
                    <option value="2">Completed</option>
                    <option value="3">Cancelled</option>
                </select>
            </div>

            <div class="col form-group">
                <label>Insurance Type</label>
                <select name="insurance_type" required>
                    <option value="">Select</option>
                    <option value="1">Private</option>
                    <option value="2">Public</option>
                    <option value="3">Uninsured</option>
                </select>
            </div>

        </div>

        <div class="row">

            <div class="col form-group">
                <label>Ambulance Call Time</label>
                <input type="datetime-local" name="ambulance_call_time">
            </div>

            <div class="col form-group">
                <label>Departure Time</label>
                <input type="datetime-local" name="departure_time">
            </div>

        </div>

        <div class="row">

            <div class="col form-group">
                <label>Receiving Clinician Name</label>
                <input type="text" name="receiving_clinician_name">
            </div>

            <div class="col form-group">
                <label>Receiving Clinician Contact</label>
                <input type="text" name="receiving_clinician_contact">
            </div>

        </div>

        <div class="row">

            <div class="col form-group">
                <label>Receiving Clinician Title</label>
                <select name="receiving_clinician_title">
                    <option value="">Select</option>
                    <option value="1">Doctor</option>
                    <option value="2">Nurse</option>
                    <option value="3">Paramedic</option>
                    <option value="4">Other</option>
                </select>
            </div>

            <div class="col form-group">
                <label>Service Type</label>
                <select name="service_type" required>
                    <option value="">Select</option>
                    <option value="1">Inpatient</option>
                    <option value="2">Outpatient</option>
                    <option value="3">Emergency</option>
                </select>
            </div>

        </div>

        <div class="row">

            <div class="col form-group">
                <label>Caregiver ID</label>
                <input type="number" name="caregiver_id">
            </div>

            <div class="col form-group">
                <label>Caregiver Contact</label>
                <input type="text" name="caregiver_contact">
            </div>

        </div>

        <button type="submit">
            Save Referral
        </button>

    </form>

</div>

</body>
</html>