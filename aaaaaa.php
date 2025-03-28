<<<<<<< HEAD
<div id="historyPopup" class="modal"
    style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">

    <?php
				$upid = "250215-0022-1505";
=======
<?php
$_SESSION['period'] = $period;
$service = $_POST['service'] or $service = $_GET['service'];
$last = "SELECT client_id,sex,prisoner,disability,age,insurance_code,categorie,beneficiary,insurance,department_aff,chef,famille,village,cellule,sector FROM clients WHERE insurance_code='$code' OR client_id='$code'";
$retval_last = mysqli_query($link, $last);
if (!$retval_last) {
	die('Could not get data: ' . mysqli_error($link));
}
while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
	// Convert age from database (assuming it's stored as DATE)
	$birthdate = new DateTime($rowlast['age']); // Ensure 'age' is stored as DATE
	$today = new DateTime(); // Current date
	$clientage = $birthdate->diff($today)->y; // Calculate age in years
	$id = $rowlast['client_id'];
	$categorie = $rowlast['categorie'];
	$insu = $rowlast['insurance'];
	$cname = $rowlast['beneficiary'];
	$nida = $rowlast['nida'];
	$sex = $rowlast['sex'];
	$prisoner = $rowlast['prisoner'];
	$disability = $rowlast['disability'];
	$agedatezz = $rowlast['age'];
	$bene = $rowlast['beneficiary'];
	$cat = $rowlast['categorie'];
	$age = $rowlast['age'];
	$agedate = $rowlast['age'];
	$insurance_code = $rowlast['insurance_code'];
	$chef = $rowlast['chef'];
	$sector2 = $rowlast['sector'];
	$defper7 = "SELECT section FROM sector WHERE sector_code=$sector2";
	$retvalper7 = mysqli_query($link, $defper7);
	if (!$retvalper7) {
		die('Could not get data: ' . mysqli_error($link));
	}
	while ($rowlast7 = mysqli_fetch_array($retvalper7, MYSQLI_ASSOC)) {
		$sector = $rowlast7['section'];
	}
	$cellule = $rowlast['cellule'];
	$village = $rowlast['village'];
	$famile = $rowlast['famille'];
	$insurance = $rowlast['insurance'];
	$dep = $rowlast['department_aff'];

	// client_identity($code, $date_opd);
	// echo '<b>&nbsp;<font size="4">' . ucfirst($rowlast['beneficiary']) . '&nbsp;&nbsp;---></b>[' . strtoupper($rowlast['insurance']) . ']';
>>>>>>> 7ba9b1ff395a95a6f8cf8b9a8e4c8f17f82bcc87


<<<<<<< HEAD
					return ($httpCode === 200) ? json_decode($response, true) : [];
				}

				// Fetch Patient Details
				$clientUrl = "$hie_url/clientregistry/Patient?identifier=" . urlencode($upid);
				$patientData = fetchApiData($clientUrl)['entry'][0]['resource'] ?? null;

				// Fetch Encounters
				$encountersUrl = "$hie_url/shr/Encounter?searchSet=ANY&value=" . urlencode($upid) . "&page=1&size=10000";
				$encountersData = fetchApiData($encountersUrl);
				?>

    <div class="modal-content"
        style="background-color: #fff; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 80%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
        <span class="close" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;"
            onclick="closePopup()">&times;</span>

        <div>
            <h4 class="text-primary">Rwanda Health Information Exchange - History Details</h4>
            <p class="text-warning"><strong>Note:</strong> This is a global patient history fetched from the
                Ministry of Health system (RHIE).</p>
            <hr>
        </div>

        <!-- Client Data -->
        <?php if ($patientData): ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="p-2 bg-light rounded">
                <strong>Client: </strong>
                <?= htmlspecialchars($patientData['name'][0]['family'] ?? 'N/A') ?>
                <?= htmlspecialchars($patientData['name'][0]['given'][0] ?? 'N/A') ?> |
                <strong>Gender:</strong> <?= htmlspecialchars($patientData['gender'] ?? 'N/A') ?> |
                <strong>DOB:</strong> <?= htmlspecialchars($patientData['birthDate'] ?? 'N/A') ?>
            </div>
            <div>
                <input type="text" id="searchInput" class="form-control d-inline-block w-auto" placeholder="Search..."
                    onkeyup="searchTable()">
                <input type="date" id="fromDate" class="form-control d-inline-block w-auto">
                <input type="date" id="toDate" class="form-control d-inline-block w-auto">
                <button class="btn btn-primary btn-sm" onclick="applyFilter()">Filter</button>
                <button class="btn btn-secondary btn-sm" onclick="resetFilter()">Reset</button>
                <button class="btn btn-success btn-sm" onclick="printPopupContent()"><i class="fa fa-print"></i>
                    Print</button>
            </div>
        </div>
        <?php endif; ?>

        <!-- Encounters Grouped by Date and Location -->
        <h5>Encounters</h5>
        <?php if (!empty($encountersData['entry'])): ?>
        <?php
						$groupedEncounters = [];

						// Group encounters by date and location
						foreach ($encountersData['entry'] as $entry) {
							$encounter = $entry['resource'];
							$startDate = isset($encounter['period']['start']) ? date('Y-m-d', strtotime($encounter['period']['start'])) : "Unknown Date";
							$location = $encounter['location'][0]['location']['display'] ?? "Unknown Location";

							$groupedEncounters[$startDate][$location][] = $encounter;
						}

						// Sort encounters by date (Descending Order)
						krsort($groupedEncounters);
						?>

        <div class="accordion" id="encounterAccordion">
            <?php foreach ($groupedEncounters as $date => $locations): ?>
            <?php foreach ($locations as $location => $encounters): ?>
            <div class="card">
                <div class="card-header bg-info h3">
                    <h5 class="mb-0">
                        <button class="btn btn-link text-white" type="button" data-toggle="collapse"
                            data-target="#collapse<?= md5($date . $location) ?>" style="text-decoration: none;"
                            aria-expanded="true">
                            📍 <font size=+1><?= htmlspecialchars($location) ?></font> | 📅
                            <font size=+1><?= htmlspecialchars($date) ?></font> | <strong>(<?= count($encounters) ?>
                                Encounter<?= count($encounters) > 1 ? 's' : '' ?>)</strong>
                        </button>
                    </h5>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p>No Encounters found for UPID <?= htmlspecialchars($upid) ?>.</p>
        <?php endif; ?>
    </div>
</div>
=======
	break;
}
>>>>>>> 7ba9b1ff395a95a6f8cf8b9a8e4c8f17f82bcc87
