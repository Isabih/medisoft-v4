<?php
$patient = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['identifier'])) {
    $identifier = $_GET['identifier'];

    $url = "https://devhie.moh.gov.rw:5000/clientregistry/Patient?identifier=" . urlencode($identifier);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, "MRS_MEDISOFT:Medisoft@hie2025");
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($httpCode === 200 && $response) {
        $data = json_decode($response, true);
        $patient = $data['entry'][0]['resource'] ?? null;
    } else {
        $error = $curlError ?: 'Failed to fetch data.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Client</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            margin: 0;
            padding: 0;
            background-image: url('../../img/31.jpg');
            background-size: cover;
            background-attachment: fixed;
            font-family: 'Arial', sans-serif;
        }
    </style>
</head>

<body>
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
                        <li class="nav-item"><a class="nav-link " href="view_medical_request.php">View Medication Request</a></li>
                        <li class="nav-item"><a class="nav-link" href="view_observation.php">View Observation</a></li>
                        <li class="nav-item"><a class="nav-link" href="view_encounter.php">View Encounter</a></li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <main class="container mt-4 bg-white p-2 rounded">
        <h1 class="mb-4">Search Client</h1>

        <!-- Search Form -->
        <form method="get" class="mb-4">
            <div class="row g-3">
                <div class="col-md-8">
                    <label for="identifier" class="form-label">Patient Identifier:</label>
                    <input type="text" id="identifier" name="identifier" class="form-control"
                        placeholder="Enter Identifier (e.g., UPI, NID)" required>
                </div>
                <div class="col-md-4 align-self-end">
                    <button type="submit" class="btn btn-primary">Search</button>
                </div>
            </div>
        </form>

        <!-- Results Section -->
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php elseif (isset($patient)): ?>
            <h2 class="mb-4">Client Details</h2>
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h4>Basic Information</h4>
                </div>
                <div class="card-body h4">
                    <div class="row">
                        <div class="col-md-6">
                            <label for="name"><strong>Full Name:</strong></label>
                            <p><?= htmlspecialchars($patient['name'][0]['family'] ?? 'N/A') ?>, <?= htmlspecialchars($patient['name'][0]['given'][0] ?? 'N/A') ?></p>
                        </div>
                        <div class="col-md-6">
                            <label for="gender"><strong>Gender:</strong></label>
                            <p><?= htmlspecialchars($patient['gender'] ?? 'N/A') ?></p>
                        </div>
                        <div class="col-md-6">
                            <label for="birthDate"><strong>Birth Date:</strong></label>
                            <p><?= htmlspecialchars($patient['birthDate'] ?? 'N/A') ?></p>
                        </div>
                        <div class="col-md-6">
                            <label for="phone"><strong>Phone:</strong></label>
                            <p> <?= htmlspecialchars($patient['telecom'][0]['value'] ?? 'N/A') ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-secondary text-white">
                    <h4>Identifiers</h4>
                </div>
                <div class="card-body h4">
                    <div class="row">
                    <?php foreach ($patient['identifier'] as $identifier): ?>
                        <div class="col-md-6">
                            <label for="identifier"><strong><?= htmlspecialchars($identifier['system'] ?? 'Unknown') ?>:</strong></label>
                            <p> <?= htmlspecialchars($identifier['value'] ?? 'N/A') ?></p>
                        </div>
                    <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h4>Address</h4>
                </div>
                <div class="card-body h4">
                    <div class="row">
                    <?php foreach ($patient['address'] as $address): ?>
                        <div class="col-md-6">
                            <label><strong>Type:</strong></label>
                            <p><?= htmlspecialchars($address['type'] ?? 'N/A') ?></p>
                        </div>
                        <div class="col-md-6">
                            <label><strong>Details:</strong></label>
                            <p><?= htmlspecialchars(implode(', ', $address['line'] ?? [])) ?></p>
                        </div>
                        <div class="col-md-6">
                            <label><strong>City:</strong></label>
                            <p> <?= htmlspecialchars($address['city'] ?? 'N/A') ?></p>
                        </div>
                        <div class="col-md-6">
                            <label><strong>District:</strong></label>
                            <p><?= htmlspecialchars($address['district'] ?? 'N/A') ?></p>
                        </div>
                        <div class="col-md-6">
                            <label><strong>State:</strong></label>
                            <p><?= htmlspecialchars($address['state'] ?? 'N/A') ?></p>
                        </div>
                        <div class="col-md-6">
                            <label><strong>Country:</strong></label>
                            <p><?= htmlspecialchars($address['country'] ?? 'N/A') ?></p>
                        </div>
                        <hr>
                    <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-warning text-white">
                    <h4>Contact Information</h4>
                </div>
                <div class="card-body h4">
                    <?php foreach ($patient['contact'] as $contact): ?>
                        <p><strong>Relation:</strong> <?= htmlspecialchars($contact['name']['family'] ?? 'N/A') ?></p>
                        <p><strong>Name:</strong> <?= htmlspecialchars(implode(' ', $contact['name']['given'] ?? [])) ?></p>
                        <p><strong>Gender:</strong> <?= htmlspecialchars($contact['gender'] ?? 'N/A') ?></p>
                        <hr>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-info">No patient data found. Please search using a valid identifier.</div>
        <?php endif; ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>