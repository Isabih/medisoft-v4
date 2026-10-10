<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Toggle Form</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>

<div class="container mt-4">
    <button id="addPatientBtn" class="btn btn-primary float-right">+ ADD New Patient</button>

    <div class="row mt-3" id="patientList">
        <div class="col-12">
            <h3>Existing Patients</h3>
            <p>List of patients...</p>
        </div>
    </div>

    <div class="row mt-3 d-none" id="addPatientForm">
        <div class="col-12">
            <h3>Add New Patient</h3>
            <form>
                <div class="mb-3">
                    <label for="name" class="form-label">Name:</label>
                    <input type="text" class="form-control" id="name">
                </div>
                <button type="submit" class="btn btn-success">Save</button>
                <button type="button" class="btn btn-secondary" id="cancelBtn">Cancel</button>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function(){
    $("#addPatientBtn").click(function(){
        $("#patientList").addClass("d-none");  // Hide existing patients
        $("#addPatientForm").removeClass("d-none");  // Show the form
    });

    $("#cancelBtn").click(function(){
        $("#addPatientForm").addClass("d-none");  // Hide form
        $("#patientList").removeClass("d-none");  // Show existing patients
    });
});
</script>

</body>
</html>
