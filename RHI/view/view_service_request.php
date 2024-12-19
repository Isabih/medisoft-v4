<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Request Management</title>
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
                        <li class="nav-item"><a class="nav-link active" href="view_service_request.php">View Service Request</a></li>
                        <li class="nav-item"><a class="nav-link" href="view_medical_request.php">View Medical Request</a></li>
                        <li class="nav-item"><a class="nav-link" href="view_observation.php">View Observation</a></li>
                        <li class="nav-item"><a class="nav-link" href="view_encounter.php">View Encounter</a></li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <!-- Main Content for Service Request Search and Delete -->
    <main class="container mt-4">
        <h1 class="mb-4">Service Request Management</h1>

        <!-- Form to Search Service Requests -->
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
                <button type="button" id="fetchServiceRequests" class="btn btn-primary">Fetch Service Requests</button>
            </div>
        </form>

        <!-- Table to Display Service Request Results -->
        <div class="table-responsive mt-4">
            <table id="serviceRequestTable" class="table table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Code</th>
                        <th>Status</th>
                        <th>Intent</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Dynamic Service Request Rows Will Be Appended Here -->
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
        const fetchServiceRequestsButton = document.getElementById('fetchServiceRequests');
        const serviceRequestTableBody = document.querySelector('#serviceRequestTable tbody');

        fetchServiceRequestsButton.addEventListener('click', () => {
            const searchSet = document.getElementById('searchSet').value;
            const value = document.getElementById('value').value;
            const page = document.getElementById('page').value;
            const size = document.getElementById('size').value;

            fetch(`https://197.243.24.138:5000/shr/ServiceRequest?searchSet=${searchSet}&value=${value}&page=${page}&size=${size}`, {
                method: 'GET',
                headers: {
                    'Authorization': 'Basic ' + btoa('medisoft:medisoft@hie2024')
                }
            })
                .then(response => response.json())
                .then(data => {
                    serviceRequestTableBody.innerHTML = '';
                    if (data.entry) {
                        data.entry.forEach(entry => {
                            const serviceRequest = entry.resource;
                            const row = document.createElement('tr');

                            row.innerHTML = `
                                <td>${serviceRequest.id}</td>
                                <td>${serviceRequest.code ? serviceRequest.code.coding[0].display : 'N/A'}</td>
                                <td>${serviceRequest.status}</td>
                                <td>${serviceRequest.intent}</td>
                                <td><button data-id="${serviceRequest.id}" class="btn btn-danger deleteButton">Delete</button></td>
                            `;
                            serviceRequestTableBody.appendChild(row);
                        });

                        // Add Delete Button Event Listeners
                        document.querySelectorAll('.deleteButton').forEach(button => {
                            button.addEventListener('click', () => {
                                const serviceRequestId = button.getAttribute('data-id');
                                if (confirm('Are you sure you want to delete this service request?')) {
                                    fetch(`https://197.243.24.138:5000/shr/ServiceRequest/${serviceRequestId}`, {
                                        method: 'DELETE',
                                        headers: {
                                            'Authorization': 'Basic ' + btoa('medisoft:medisoft@hie2024')
                                        }
                                    })
                                        .then(response => {
                                            if (response.status === 204) {
                                                alert('Service Request deleted successfully!');
                                                button.closest('tr').remove();
                                            } else {
                                                alert('Failed to delete the service request.');
                                            }
                                        });
                                }
                            });
                        });
                    } else {
                        alert('No service requests found.');
                    }
                })
                .catch(error => {
                    console.error('Error fetching service requests:', error);
                    alert('An error occurred while fetching service requests.');
                });
        });
    </script>
</body>

</html>
