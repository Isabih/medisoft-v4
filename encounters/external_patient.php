<?php
// Include database connection if needed
include __DIR__ . '/../link.php';
include __DIR__ . '/hie_credential.php';

function fetchExternalApiData($url)
{
    include __DIR__ . '/hie_credential.php';
    $username = $hie_username;
    $password = $hie_password;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false); // Ignore SSL Verification
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ($httpCode === 200) ? json_decode($response, true) : [];
}

$patientData = null;
$encountersData = null;

if (isset($_POST['fetch_external_data'])) {
    $upid = htmlspecialchars($_POST['upid']);
    $clientUrl = "$hie_url/clientregistry/Patient?identifier=" . urlencode($upid);
    $encountersUrl = "$hie_url/shr/Encounter?searchSet=ANY&value=" . urlencode($upid);

    $patientData = fetchExternalApiData($clientUrl)['entry'][0]['resource'] ?? null;
    $encountersData = fetchExternalApiData($encountersUrl);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>External Patient Encounters</title>

    <!-- Bootstrap -->
    <link href="../bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://kit.fontawesome.com/a076d05399.js"></script>

    <style>
        body {
            background-color: #f8f9fa;
        }

        .container-box {
            max-width: 900px;
            margin: auto;
            padding: 40px;
            background: white;
            border-radius: 8px;
            box-shadow: 0px 0px 15px rgba(0, 0, 0, 0.1);
        }

        .accordion-button {
            background-color: #007bff !important;
            color: white !important;
        }

        .modal-content {
            background: white;
            border-radius: 10px;
            padding: 20px;
            width: 50%;
            margin: auto;
        }
    </style>
</head>

<body>

    <div class="container mt-5">
        <div class="container-box">
            <h3 class="text-center text-primary">External Patient Encounter Lookup</h3>
            <p class="text-center text-muted">Fetch patient data from Rwanda Health Information Exchange (RHIE).</p>
            <hr>

            <!-- Button to Open Modal -->
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#externalEncounterModal">
                <i class="fas fa-search"></i> Search External Encounters
            </button>

            <?php if ($patientData): ?>
                <h5 class="mt-4">Patient Details</h5>
                <div class="p-3 bg-light rounded">
                    <strong>Name:</strong> <?= htmlspecialchars($patientData['name'][0]['family'] ?? 'N/A') ?>
                    <?= htmlspecialchars($patientData['name'][0]['given'][0] ?? 'N/A') ?> |
                    <strong>Gender:</strong> <?= htmlspecialchars($patientData['gender'] ?? 'N/A') ?> |
                    <strong>DOB:</strong> <?= htmlspecialchars($patientData['birthDate'] ?? 'N/A') ?>
                </div>

                <hr>

                <!-- Encounters Section -->
                <h5>Encounters</h5>
                <?php if (!empty($encountersData['entry'])): ?>
                    <div class="accordion" id="encounterAccordion">
                        <?php
                        $groupedEncounters = [];

                        foreach ($encountersData['entry'] as $entry) {
                            $encounter = $entry['resource'];
                            $startDate = isset($encounter['period']['start']) ? date('Y-m-d', strtotime($encounter['period']['start'])) : "Unknown Date";
                            $location = $encounter['location'][0]['location']['display'] ?? "Unknown Location";

                            $groupedEncounters[$startDate][$location][] = $encounter;
                        }

                        krsort($groupedEncounters);
                        ?>

                        <?php foreach ($groupedEncounters as $date => $locations): ?>
                            <?php foreach ($locations as $location => $encounters): ?>
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button" type="button" data-bs-toggle="collapse"
                                            data-bs-target="#collapse<?= md5($date . $location) ?>">
                                            📍 <?= htmlspecialchars($location) ?> | 📅 <?= htmlspecialchars($date) ?>
                                            | <strong>(<?= count($encounters) ?> Encounter<?= count($encounters) > 1 ? 's' : '' ?>)</strong>
                                        </button>
                                    </h2>

                                    <div id="collapse<?= md5($date . $location) ?>" class="accordion-collapse collapse"
                                        data-bs-parent="#encounterAccordion">
                                        <div class="accordion-body">
                                            <table class="table table-bordered">
                                                <thead>
                                                    <tr>
                                                        <th>#</th>
                                                        <th>Type</th>
                                                        <th>Details</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php $i = 1;
                                                    foreach ($encounters as $index => $encounter): ?>
                                                        <tr>
                                                            <td><?= $i++ ?></td>
                                                            <td><?= htmlspecialchars($encounter['type'][0]['coding'][0]['display'] ?? "N/A") ?></td>
                                                            <td>
                                                                <button class="btn btn-info btn-sm"
                                                                    onclick="toggleDetails('details<?= $date . $location . $index ?>')">
                                                                    <i class="fas fa-eye"></i> View More
                                                                </button>
                                                            </td>
                                                        </tr>
                                                        <tr id="details<?= $date . $location . $index ?>" style="display: none;">
                                                            <td colspan="3">
                                                                <p>No additional details available.</p>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-danger">No encounters found for UPID <?= htmlspecialchars($upid) ?>.</p>
                <?php endif; ?>

                <hr>
                <button class="btn btn-success" onclick="printPage()"><i class="fas fa-print"></i> Print</button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="externalEncounterModal" tabindex="-1" aria-labelledby="externalEncounterModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Search External Patient</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="text" class="form-control" name="upid" placeholder="Enter UPID..." required>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" name="fetch_external_data" class="btn btn-primary">Fetch Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="../bootstrap/js/bootstrap.bundle.min.js"></script>

    <script>
        function printPage() {
            window.print();
        }
    </script>

    <script>
        function toggleDetails(rowId) {
            document.querySelectorAll("[id^=details]").forEach(el => el.style.display = "none");
            const row = document.getElementById(rowId);
            row.style.display = row.style.display === 'none' ? '' : 'none';
        }
    </script>

</body>

</html>