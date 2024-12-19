<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Observation Management</title>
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
                        <li class="nav-item"><a class="nav-link" href="view_client.php">View Client</a></li>
                        <li class="nav-item"><a class="nav-link" href="view_service_request.php">View Service
                                Request</a></li>
                        <li class="nav-item"><a class="nav-link" href="view_medical_request.php">View Medical
                                Request</a></li>
                        <li class="nav-item"><a class="nav-link active" href="view_observation.php">View Observation</a>
                        </li>
                        <li class="nav-item"><a class="nav-link" href="view_encounter.php">View Encounter</a></li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <!-- Main Content for Observation Search and Delete -->
    <main class="container mt-4">
        <h1 class="mb-4">Observation Management</h1>

        <!-- Form to Search Observations -->
        <form id="searchForm" class="row g-3">
            <div class="col-md-4">
                <label for="searchSet" class="form-label">Search Set:</label>
                <input type="text" id="searchSet" name="searchSet" class="form-control" placeholder="Enter Search Set"
                    required>
            </div>

            <div class="col-md-4">
                <label for="value" class="form-label">Value:</label>
                <input type="text" id="value" name="value" class="form-control" placeholder="Enter Identifier" required>
            </div>

            <div class="col-md-2">
                <label for="page" class="form-label">Page:</label>
                <input type="number" id="page" name="page" class="form-control" value="1" min="1" required>
            </div>

            <div class="col-md-2">
                <label for="size" class="form-label">Size:</label>
                <input type="number" id="size" name="size" class="form-control" value="10" min="1" required>
            </div>

            <div class="col-12">
                <button type="button" id="fetchObservations" class="btn btn-primary">Fetch Observations</button>
            </div>
        </form>

        <!-- Table to Display Observation Results -->
        <div class="table-responsive mt-4">
            <table id="observationTable" class="table table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Category</th>
                        <th>Code</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Dynamic Observation Rows Will Be Appended Here -->
                </tbody>
            </table>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-primary text-white text-center py-3 mt-4">
        <p>&copy; 2024 RHI System. All rights reserved.</p>
    </footer>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const fetchObservationsButton = document.getElementById('fetchObservations');
        const observationTableBody = document.querySelector('#observationTable tbody');

        fetchObservationsButton.addEventListener('click', () => {
            const searchSet = document.getElementById('searchSet').value;
            const value = document.getElementById('value').value;
            const page = document.getElementById('page').value;
            const size = document.getElementById('size').value;

            fetch(`https://197.243.24.138:5000/shr/Observation?searchSet=${searchSet}&value=${value}&page=${page}&size=${size}`, {
                method: 'GET',
                headers: {
                    'Authorization': 'Basic ' + btoa('medisoft:medisoft@hie2024')
                }
            })
                .then(response => response.json())
                .then(data => {
                    observationTableBody.innerHTML = '';
                    if (data.entry) {
                        data.entry.forEach(entry => {
                            const observation = entry.resource;
                            const row = document.createElement('tr');

                            row.innerHTML = `
                                <td>${observation.id}</td>
                                <td>${observation.category ? observation.category[0].coding[0].display : 'N/A'}</td>
                                <td>${observation.code ? observation.code.coding[0].display : 'N/A'}</td>
                                <td>${observation.status}</td>
                                <td><button data-id="${observation.id}" class="btn btn-danger deleteButton">Delete</button></td>
                            `;
                            observationTableBody.appendChild(row);
                        });

                        // Add Delete Button Event Listeners
                        document.querySelectorAll('.deleteButton').forEach(button => {
                            button.addEventListener('click', () => {
                                const observationId = button.getAttribute('data-id');
                                if (confirm('Are you sure you want to delete this observation?')) {
                                    fetch(`https://197.243.24.138:5000/shr/Observation/${observationId}`, {
                                        method: 'DELETE',
                                        headers: {
                                            'Authorization': 'Basic ' + btoa('medisoft:medisoft@hie2024')
                                        }
                                    })
                                        .then(response => {
                                            if (response.status === 204) {
                                                alert('Observation deleted successfully!');
                                                button.closest('tr').remove();
                                            } else {
                                                alert('Failed to delete the observation.');
                                            }
                                        });
                                }
                            });
                        });
                    } else {
                        alert('No observations found.');
                    }
                })
                .catch(error => {
                    console.error('Error fetching observations:', error);
                    alert('An error occurred while fetching observations.');
                });
        });
    </script>
</body>

</html>
