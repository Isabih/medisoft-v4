<?php
include __DIR__ . '/../../encounters/hie_credential.php';
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['searchSet'], $_GET['value'], $_GET['page'], $_GET['size'])) {
    $searchSet = $_GET['searchSet'];
    $value = $_GET['value'];
    $page = $_GET['page'];
    $size = $_GET['size'];
    $fromDate = $_GET['fromDate'] ?? '';
    $toDate = $_GET['toDate'] ?? '';

    $url = "$hie_url/shr/MedicationRequest?searchSet=" . urlencode($searchSet) .
        "&value=" . urlencode($value) .
        "&page=" . urlencode($page) .
        "&size=" . urlencode($size);

    if (!empty($fromDate)) $url .= "&fromDate=" . urlencode($fromDate);
    if (!empty($toDate)) $url .= "&toDate=" . urlencode($toDate);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, "$hie_username:$hie_password");
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($httpCode === 200 && $response) {
        $data = json_decode($response, true);
    } else {
        $data = [];
        $error = $curlError ?: 'Failed to fetch data.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deleteId'])) {
    $deleteId = $_POST['deleteId'];
    $deleteUrl = "$hie_url/shr/MedicationRequest/" . $deleteId;

    $ch = curl_init($deleteUrl);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE");
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, "$hie_username:$hie_password");
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 204) {
        $deleteMessage = "Medication Request deleted successfully.";
    } else {
        $deleteMessage = "Failed to delete medication request.";
    }
}
?>
<!DOCTYPE html>

<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medication Request Management</title>
    <link href="../../bootstrap/css/bootstrap.min.css" rel="stylesheet">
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
                        <li class="nav-item"><a class="nav-link" href="view_client.php">View Client</a></li>
                        <li class="nav-item"><a class="nav-link" href="view_service_request.php">View Service Request</a></li>
                        <li class="nav-item"><a class="nav-link active" href="view_medical_request.php">View Medication Request</a></li>
                        <li class="nav-item"><a class="nav-link" href="view_observation.php">View Observation</a></li>
                        <li class="nav-item"><a class="nav-link" href="view_encounter.php">View Encounter</a></li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <main class="container mt-4 bg-white p-2 rounded">
        <h1 class="mb-4">Medication Request Management</h1>
        <form method="get" class="row g-3">
            <div class="col-md-4">
                <label for="searchSet" class="form-label">Search Set:</label>
                <input type="text" id="searchSet" name="searchSet" class="form-control" placeholder="Enter Search Set" required>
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
                <button type="submit" class="btn btn-primary">Fetch Medication Requests</button>
            </div>
        </form>
        <?php if (isset($deleteMessage)): ?>
            <div class="alert alert-info mt-3"><?= htmlspecialchars($deleteMessage) ?></div>
        <?php endif; ?>

        <div class="table-responsive mt-4">
            <table class="table table-bordered table-hover">
                <thead class="table-dark text-center">
                    <tr>
                        <!-- <th>ID</th> -->
                        <th>No</th>
                        <!-- <th>Status</th> -->
                        <!-- <th>Intent</th> -->
                        <th>Date</th>
                        <th>Medication</th>
                        <!-- <th>Subject</th> -->
                        <!-- <th>Encounter</th> -->
                        <th>Requester</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($data['entry'])): ?>
                        <?php $i = 1;
                        foreach ($data['entry'] as $entry): ?>
                            <?php

                            $medicationRequest = $entry['resource'];
                            // $medicationRequest1 = $entry['resource']['medicationCodeableConcept'];
                            $id = htmlspecialchars($medicationRequest['id'] ?? 'N/A');
                            $status = htmlspecialchars($medicationRequest['status'] ?? 'N/A');
                            $intent = htmlspecialchars($medicationRequest['intent'] ?? 'N/A');
                            $priority = htmlspecialchars($medicationRequest['authoredOn'] ?? 'N/A');
                            $medication = htmlspecialchars($medicationRequest['medicationCodeableConcept']['coding'][0]['display'] ?? 'N/A');
                            $subject = htmlspecialchars($medicationRequest['subject']['display'] ?? 'N/A');
                            $encounter = htmlspecialchars($medicationRequest['encounter']['reference'] ?? 'N/A');
                            $requester = htmlspecialchars($medicationRequest['requester']['display'] ?? 'N/A');
                            ?>
                            <tr class="text-left">
                                <!-- <td><?= $id ?></td> -->
                                <!-- <td><?= $status ?></td> -->
                                <!-- <td><?= $intent ?></td> -->
                                <td><?= $i ?></td>
                                <td><?= $priority ?></td>
                                <td><?= $medication ?></td>
                                <td><?= $subject ?></td>
                                <!-- <td><?= $encounter ?></td> -->
                                <!-- <td><?= $requester ?></td> -->
                                <td>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="deleteId" value="<?= $id ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php $i++;
                        endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9">No data found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
    <script src="../../bootstrap/js/bootstrap.bundle.min.js"></script>
</body>

</html>