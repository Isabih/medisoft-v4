<?php
require '../encounters/hie_credential.php';

// $upid = "250215-0022-1505";
$upid = $_GET['upid'];

if(isset($_POST['search'])){
    $upid = $_POST['upid'];
}

// Pagination setup
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$startIndex = ($page - 1) * $perPage;

function fetchApiData($url)
{
    global $hie_username, $hie_password;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, "$hie_username:$hie_password");
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ($httpCode === 200) ? json_decode($response, true) : [];
}

// Fetch Patient Details
$clientUrl = "$hie_url/clientregistry/Patient?identifier=" . urlencode($upid);
$patientData = fetchApiData($clientUrl)['entry'][0]['resource'] ?? null;

// Fetch total encounters
$encountersUrl = "$hie_url/shr/Encounter?searchSet=ANY&value=" . urlencode($upid) . "&page=1&size=50";
$encountersData = fetchApiData($encountersUrl);
$totalEncounters = count($encountersData['entry'] ?? []);
$totalPages = ceil($totalEncounters / $perPage);

// Fetch encounters for the selected page
$encounters = array_slice($encountersData['entry'] ?? [], $startIndex, $perPage);

// Group encounters by date and location
$groupedEncounters = [];

foreach ($encounters as $entry) {
    $encounter = $entry['resource'];
    $date = isset($encounter['period']['start']) ? date('Y-m-d', strtotime($encounter['period']['start'])) : "Unknown Date";
    $location = $encounter['location'][0]['location']['display'] ?? "Unknown Location";
    $key = $location . ' | ' . $date;
    
    $groupedEncounters[$key][] = $encounter;
}

// Sort groups by date (newest first)
uksort($groupedEncounters, function ($a, $b) {
    return strtotime(explode(' | ', $b)[1]) - strtotime(explode(' | ', $a)[1]);
});
?>

<!-- Patient Information -->
<?php if ($patientData): ?>
    <div class="p-2 bg-light rounded h2">
        <strong>Client:</strong> <?= htmlspecialchars($patientData['name'][0]['family'] ?? 'N/A') ?>
        <?= htmlspecialchars($patientData['name'][0]['given'][0] ?? 'N/A') ?> |
        <strong>Gender:</strong> <?= htmlspecialchars($patientData['gender'] ?? 'N/A') ?> |
        <strong>DOB:</strong> <?= htmlspecialchars($patientData['birthDate'] ?? 'N/A') ?>
    </div>
<?php endif; ?>

<!-- Encounters Section -->
<h5>Encounters (Page <?= $page ?> of <?= $totalPages ?>)</h5>
<?php if (!empty($groupedEncounters)): ?>
    <div class="accordion" id="encounterAccordion">
        <?php foreach ($groupedEncounters as $key => $encounters): ?>
            <?php list($location, $date) = explode(' | ', $key); ?>
            <div class="card">
                <div class="card-header bg-info">
                    <h5 class="mb-0">
                        <button class="btn btn-link text-white" type="button" data-toggle="collapse"
                            data-target="#collapse<?= md5($key) ?>" aria-expanded="true">
                            📍 <?= htmlspecialchars($location) ?> | 📅 <?= htmlspecialchars($date) ?>
                            <strong>(<?= count($encounters) ?> Encounter<?= count($encounters) > 1 ? 's' : '' ?>)</strong>
                        </button>
                    </h5>
                </div>
                <div id="collapse<?= md5($key) ?>" class="collapse" data-parent="#encounterAccordion">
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
                                <?php foreach ($encounters as $index => $encounter): ?>
                                    <?php
                                    $encounterId = $encounter['id'] ?? "N/A";
                                    $type = $encounter['type'][0]['coding'][0]['display'] ?? "N/A";
                                    ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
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
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Pagination Controls -->
    <div class="pagination mt-3">
        <button class="btn btn-primary" onclick="loadPage(1)" <?= ($page == 1) ? 'disabled' : '' ?>>⏮ First</button>
        <button class="btn btn-primary" onclick="loadPage(<?= $page - 1 ?>)" <?= ($page == 1) ? 'disabled' : '' ?>>⬅ Previous</button>

        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <button class="btn btn-secondary <?= ($page == $i) ? 'active' : '' ?>" onclick="loadPage(<?= $i ?>)">
                <?= $i ?>
            </button>
        <?php endfor; ?>

        <button class="btn btn-primary" onclick="loadPage(<?= $page + 1 ?>)" <?= ($page == $totalPages) ? 'disabled' : '' ?>>Next ➡</button>
        <button class="btn btn-primary" onclick="loadPage(<?= $totalPages ?>)" <?= ($page == $totalPages) ? 'disabled' : '' ?>>⏭ Last</button>
    </div>

<?php else: ?>
    <p>No Encounters found for UPID <?= htmlspecialchars($upid) ?>.</p>
<?php endif; ?>
