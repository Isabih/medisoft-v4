<?php
include __DIR__ . '/../../encounters/hie_credential.php';
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['searchSet'], $_GET['value'], $_GET['page'], $_GET['size'])) {
    $searchSet = $_GET['searchSet'];
    $value = $_GET['value'];
    $page = $_GET['page'];
    $size = $_GET['size'];
    $fromDate = $_GET['fromDate'] ?? '';
    $toDate = $_GET['toDate'] ?? '';

    $url = "$hie_url/shr/Encounter?searchSet=" . urlencode($searchSet) .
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
    $deleteUrl = "$hie_url/shr/Encounter/" . $deleteId;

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
        $deleteMessage = "Encounter deleted successfully.";
    } else {
        $deleteMessage = "Failed to delete encounter.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Encounter Management</title>
    <link href="../../bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../css/all.min.css">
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
                        <li class="nav-item"><a class="nav-link " href="view_service_request.php">View Service Request</a></li>
                        <li class="nav-item"><a class="nav-link" href="view_medical_request.php">View Medication Request</a></li>
                        <li class="nav-item"><a class="nav-link" href="view_observation.php">View Observation</a></li>
                        <li class="nav-item"><a class="nav-link active" href="view_encounter.php">View Encounter</a></li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>
    <main class="container mt-4 bg-white p-2 rounded">
        <h1 class="mb-4 text-center">Encounter Management</h1>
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
                <button type="submit" class="btn btn-primary">Fetch Encounters</button>
            </div>
        </form>
        <?php if (isset($deleteMessage)): ?>
            <div class="alert alert-info mt-3"><?= htmlspecialchars($deleteMessage) ?></div>
        <?php endif; ?>

        <!-- Table View -->
        <div class="table-responsive mt-4">
            <h2>Table View</h2>
            <table class="table table-bordered table-hover">
                <thead class="table-dark text-center">
                    <tr>
                        <th>Period Start</th>
                        <th>UPID</th>
                        <th>ID</th>
                        <!-- <th>Resource Type</th> -->
                        <!-- <th>Status</th> -->
                        <!-- <th>Class</th> -->
                        <th>Type</th>
                        <th>Subject Name</th>
                        <!-- <th>Subject ID</th> -->
                        <!-- <th>Participant Name</th> -->
                        <!-- <th>Participant ID</th> -->
                        <th>Location Name</th>
                        <!-- <th>Location ID</th> -->
                        <th>Part Of</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($data['entry'])): ?>
                        <?php foreach ($data['entry'] as $entry): ?>
                            <?php
                            $encounter = $entry['resource'];
                            $id = htmlspecialchars($encounter['id'] ?? 'N/A');
                            $resourceType = htmlspecialchars($encounter['resourceType'] ?? 'N/A');
                            $status = htmlspecialchars($encounter['status'] ?? 'N/A');
                            $class = htmlspecialchars($encounter['class']['code'] ?? 'N/A');
                            $type = htmlspecialchars($encounter['type'][0]['coding'][0]['display'] ?? 'N/A');
                            $subjectName = htmlspecialchars($encounter['subject']['display'] ?? 'N/A');
                            $subjectUPID = htmlspecialchars($encounter['subject']['identifier']['value'] ?? 'N/A');
                            $subjectId = htmlspecialchars($encounter['subject']['reference'] ?? 'N/A');
                            $participantName = htmlspecialchars($encounter['participant'][0]['individual']['display'] ?? 'N/A');
                            $participantId = htmlspecialchars($encounter['participant'][0]['individual']['reference'] ?? 'N/A');
                            $periodStart = htmlspecialchars($encounter['period']['start'] ?? 'N/A');
                            $locationName = htmlspecialchars($encounter['location'][0]['location']['display'] ?? 'N/A');
                            $locationId = htmlspecialchars($encounter['location'][0]['location']['reference'] ?? 'N/A');
                            $partOf = htmlspecialchars($encounter['partOf']['reference'] ?? 'N/A');
                            ?>
                            <tr class="text-center">
                                <td><?= $periodStart ?></td>
                                <td><?= $subjectUPID ?></td>
                                <td><?= $id ?></td>
                                <!-- <td><?= $resourceType ?></td> -->
                                <!-- <td><?= $status ?></td> -->
                                <!-- <td><?= $class ?></td> -->
                                <td><?= $type ?></td>
                                <td><?= $subjectName ?></td>
                                <!-- <td><?= $subjectId ?></td> -->
                                <!-- <td><?= $participantName ?></td> -->
                                <!-- <td><?= $participantId ?></td> -->
                                <td><?= $locationName ?></td>
                                <!-- <td><?= $locationId ?></td> -->
                                <td><?= $partOf ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="13">No data found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Card View -->
        <div class="mt-4">
            <h2>Card View</h2>
            <div class="row g-3">
                <?php if (!empty($data['entry'])): ?>
                    <?php foreach ($data['entry'] as $entry): ?>
                        <?php
                        $encounter = $entry['resource'];
                        ?>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-primary text-white">
                                    Encounter ID: <?= htmlspecialchars($encounter['id'] ?? 'N/A') ?>
                                </div>
                                <div class="card-body">
                                    <p><strong>Resource Type:</strong> <?= htmlspecialchars($encounter['resourceType'] ?? 'N/A') ?></p>
                                    <p><strong>Status:</strong> <?= htmlspecialchars($encounter['status'] ?? 'N/A') ?></p>
                                    <p><strong>Class:</strong> <?= htmlspecialchars($encounter['class']['code'] ?? 'N/A') ?></p>
                                    <p><strong>Type:</strong> <?= htmlspecialchars($encounter['type'][0]['coding'][0]['display'] ?? 'N/A') ?></p>
                                    <p><strong>Subject:</strong> <?= htmlspecialchars($encounter['subject']['display'] ?? 'N/A') ?></p>
                                    <p><strong>Subject UPID:</strong> <?= htmlspecialchars($encounter['subject']['identifier']['value'] ?? 'N/A') ?></p> <!-- UPID added -->
                                    <p><strong>Participant:</strong> <?= htmlspecialchars($encounter['participant'][0]['individual']['display'] ?? 'N/A') ?></p>
                                    <p><strong>Period Start:</strong> <?= htmlspecialchars($encounter['period']['start'] ?? 'N/A') ?></p>
                                    <p><strong>Location:</strong> <?= htmlspecialchars($encounter['location'][0]['location']['display'] ?? 'N/A') ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No data found.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>
    <script src="../../bootstrap/js/bootstrap.bundle.min.js"></script>
</body>

</html>