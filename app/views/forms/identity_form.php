<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Citizen Identity</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
        }
        .card {
            border-radius: 14px;
        }
        .form-label {
            font-weight: 600;
        }
    </style>
</head>
<body>

<div class="container my-5">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Citizen Identification Details</h5>
        </div>

        <div class="card-body">
            <form id="identityForm">
                <div class="row g-3">

                    <div class="col-md-4">
                        <label class="form-label">Document Type</label>
                        <input type="text" class="form-control" id="documentType" readonly>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Document Number</label>
                        <input type="text" class="form-control" id="documentNumber" readonly>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">UPI</label>
                        <input type="text" class="form-control" id="upi" readonly>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Surname</label>
                        <input type="text" class="form-control" id="surName" readonly>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Post Names</label>
                        <input type="text" class="form-control" id="postNames" readonly>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Father Name</label>
                        <input type="text" class="form-control" id="fatherName" readonly>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Mother Name</label>
                        <input type="text" class="form-control" id="motherName" readonly>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Sex</label>
                        <input type="text" class="form-control" id="sex" readonly>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Date of Birth</label>
                        <input type="text" class="form-control" id="dateOfBirth" readonly>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Place of Birth</label>
                        <input type="text" class="form-control" id="placeOfBirth" readonly>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Marital Status</label>
                        <input type="text" class="form-control" id="maritalStatus" readonly>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label">Spouse</label>
                        <input type="text" class="form-control" id="spouse" readonly>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">District</label>
                        <input type="text" class="form-control" id="domicileDistrict" readonly>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Sector</label>
                        <input type="text" class="form-control" id="domicileSector" readonly>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Village</label>
                        <input type="text" class="form-control" id="domicileVillage" readonly>
                    </div>

                </div>
            </form>
        </div>
    </div>
</div>

<script>
fetch('get_identity.php')
    .then(res => res.json())
    .then(json => {
        if (json.status !== 'ok') {
            alert('Failed to load data');
            return;
        }

        const d = json.data;

        Object.keys(d).forEach(key => {
            const el = document.getElementById(key);
            if (el) el.value = d[key];
        });
    })
    .catch(err => {
        console.error(err);
        alert('Error loading identity data');
    });
</script>

</body>
</html>
