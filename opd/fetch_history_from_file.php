<?php
require '../encounters/hie_credential.php';

if (!isset($_GET['upid']) || empty($_GET['upid'])) {
    echo "<p class='text-danger'>Invalid UPID</p>";
    exit;
}

$upid = $_GET['upid'];
$filePath = "cached_data/{$upid}.json"; // File where data is stored

// If file exists, load data from file instead of API
if (file_exists($filePath)) {
    $data = json_decode(file_get_contents($filePath), true);
} else {
    echo "<p class='text-warning'>No cached data found. Please fetch data first.</p>";
    exit;
}

// Extract patient and encounter data
$patientData = $data['patient'] ?? null;
$encounters = $data['encounters'] ?? [];
?>

<!-- Patient Information -->
<?php if ($patientData): ?>
    <div class="p-2 bg-light rounded">
        <strong>Client:</strong> <?= htmlspecialchars($patientData['name'][0]['family'] ?? 'N/A') ?>
        <?= htmlspecialchars($patientData['name'][0]['given'][0] ?? 'N/A') ?> |
        <strong>Gender:</strong> <?= htmlspecialchars($patientData['gender'] ?? 'N/A') ?> |
        <strong>DOB:</strong> <?= htmlspecialchars($patientData['birthDate'] ?? 'N/A') ?>
    </div>
<?php endif; ?>

<!-- Encounters Section -->
<h5>Encounters</h5>
<?php if (!empty($encounters)): ?>
    <div class="accordion" id="encounterAccordion">
        <?php foreach ($encounters as $entry): ?>
            <?php
            $encounter = $entry['resource'];
            $date = isset($encounter['period']['start']) ? date('Y-m-d', strtotime($encounter['period']['start'])) : "Unknown Date";
            $location = $encounter['location'][0]['location']['display'] ?? "Unknown Location";
            $encounterId = $encounter['id'] ?? "N/A";
            $type = $encounter['type'][0]['coding'][0]['display'] ?? "N/A";
            ?>
            <div class="card">
                <div class="card-header bg-info">
                    <h5 class="mb-0">
                        <button class="btn btn-link text-white" type="button" data-toggle="collapse"
                                data-target="#collapse<?= $encounterId ?>" aria-expanded="true">
                            📍 <?= htmlspecialchars($location) ?> | 📅 <?= htmlspecialchars($date) ?>
                        </button>
                    </h5>
                </div>
                <div id="collapse<?= $encounterId ?>" class="collapse" data-parent="#encounterAccordion">
                    <div class="card-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Type</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>1</td>
                                    <td><?= htmlspecialchars($type) ?></td>
                                    <td>
                                        <button class="btn btn-info btn-sm" onclick="fetchObservations('<?= $encounterId ?>')">
                                            <i class="fas fa-eye"></i> View More
                                        </button>
                                    </td>
                                </tr>
                                <tr id="details-<?= $encounterId ?>" style="display: none;">
                                    <td colspan="3">
                                        <div id="obs-<?= $encounterId ?>">Loading observations...</div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <p>No Encounters found for UPID <?= htmlspecialchars($upid) ?>.</p>
<?php endif; ?>
