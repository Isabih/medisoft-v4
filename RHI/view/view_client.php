<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Client</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <!-- Header Navigation -->
    <header>
        <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
            <div class="container-fluid">
                <a class="navbar-brand" href="#">RHI System</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                    aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav">
                        <li class="nav-item"><a class="nav-link active" href="view_client.php">View Client</a></li>
                        <li class="nav-item"><a class="nav-link" href="view_service_request.php">View Service Request</a></li>
                        <li class="nav-item"><a class="nav-link" href="view_medication_request.php">View Medication Request</a></li>
                        <li class="nav-item"><a class="nav-link" href="view_observation.php">View Observation</a></li>
                        <li class="nav-item"><a class="nav-link" href="view_encounter.php">View Encounter</a></li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <!-- Main Content -->
    <main class="container mt-4">
        <h1 class="mb-4">View Client</h1>

        <!-- Selection of Search Method -->
        <form id="methodSelectionForm" class="mb-4">
            <label for="searchMethod" class="form-label">Select Search Method:</label>
            <select id="searchMethod" class="form-select" required>
                <option value="" selected disabled>Select a method</option>
                <option value="byIdentifier">Search by Identifier</option>
                <option value="byNameDOB">Search by Name and Date of Birth</option>
            </select>
        </form>

        <!-- Search by Identifier -->
        <form id="searchByIdentifierForm" class="row g-3 d-none">
            <div class="col-md-12">
                <label for="identifier" class="form-label">Patient Identifier:</label>
                <input type="text" id="identifier" name="identifier" class="form-control"
                    placeholder="Enter Identifier (e.g., NID, UPI)" required>
            </div>
            <div class="col-12">
                <button type="button" id="fetchByIdentifier" class="btn btn-primary">Search by Identifier</button>
            </div>
        </form>

        <!-- Search by Name and DOB -->
        <form id="searchByNameDOBForm" class="row g-3 d-none">
            <div class="col-md-6">
                <label for="familyName" class="form-label">Family Name:</label>
                <input type="text" id="familyName" name="familyName" class="form-control" placeholder="Enter Family Name"
                    required>
            </div>
            <div class="col-md-6">
                <label for="givenName" class="form-label">Given Name:</label>
                <input type="text" id="givenName" name="givenName" class="form-control" placeholder="Enter Given Name"
                    required>
            </div>
            <div class="col-12">
                <button type="button" id="fetchByNameDOB" class="btn btn-primary">Search by Name and DOB</button>
            </div>
        </form>

        <!-- Results Section -->
        <div id="resultsSection" class="mt-4">
            <h2>Search Results</h2>
            <pre id="resultOutput" class="bg-light p-3"></pre>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-primary text-white text-center py-3 mt-4">
        <p>&copy; 2024 RHI System. All rights reserved.</p>
    </footer>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Element References
        const searchMethod = document.getElementById('searchMethod');
        const searchByIdentifierForm = document.getElementById('searchByIdentifierForm');
        const searchByNameDOBForm = document.getElementById('searchByNameDOBForm');
        const resultOutput = document.getElementById('resultOutput');

        // Handle Search Method Selection
        searchMethod.addEventListener('change', () => {
            const selectedMethod = searchMethod.value;
            searchByIdentifierForm.classList.add('d-none');
            searchByNameDOBForm.classList.add('d-none');
            if (selectedMethod === 'byIdentifier') {
                searchByIdentifierForm.classList.remove('d-none');
            } else if (selectedMethod === 'byNameDOB') {
                searchByNameDOBForm.classList.remove('d-none');
            }
        });

        // Search by Identifier
        document.getElementById('fetchByIdentifier').addEventListener('click', () => {
            const identifier = document.getElementById('identifier').value;
            fetch(`https://197.243.24.138:5000/clientregistry/Patient?identifier=${identifier}`, {
                method: 'GET',
                headers: {
                    'Authorization': 'Basic ' + btoa('medisoft:medisoft@hie2024')
                }
            })
                .then(response => response.json())
                .then(data => {
                    resultOutput.textContent = JSON.stringify(data, null, 2);
                })
                .catch(error => {
                    console.error('Error fetching patient by identifier:', error);
                    resultOutput.textContent = 'Error fetching patient.';
                });
        });

        // Search by Name and DOB
        document.getElementById('fetchByNameDOB').addEventListener('click', () => {
            const familyName = document.getElementById('familyName').value;
            const givenName = document.getElementById('givenName').value;
            fetch(`https://197.243.24.138:5000/clientregistry/Patient?family=${familyName}&given=${givenName}`, {
                method: 'GET',
                headers: {
                    'Authorization': 'Basic ' + btoa('medisoft:medisoft@hie2024')
                }
            })
                .then(response => response.json())
                .then(data => {
                    resultOutput.textContent = JSON.stringify(data, null, 2);
                })
                .catch(error => {
                    console.error('Error fetching patient by name and DOB:', error);
                    resultOutput.textContent = 'Error fetching patient.';
                });
        });
    </script>
</body>

</html>
