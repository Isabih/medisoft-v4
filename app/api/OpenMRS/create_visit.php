<?php
// require_once 'config/database.php';
// require_once 'includes/OpenMRSApi.php';

// // Initialize OpenMRS API
// $openMRS = new OpenMRSApi();

// // Get patient UUID and ID from query parameters
// $patientUuid = $_GET['patient_uuid'] ?? '';
// $patientId = $_GET['patient_id'] ?? '';

// if (empty($patientUuid)) {
//     header('Location: index.php?error=' . urlencode('Patient UUID is required'));
//     exit();
// }

// // Fetch patient details
// $patientResult = $openMRS->getPatient($patientUuid);
// if (!$patientResult['success']) {
//     header('Location: index.php?error=' . urlencode('Failed to retrieve patient details'));
//     exit();
// }

// $patient = $patientResult['patient'];
// $patientName = '';
// if (isset($patient['person']['preferredName'])) {
//     $name = $patient['person']['preferredName'];
//     $patientName = trim(($name['givenName'] ?? '') . ' ' . ($name['middleName'] ?? '') . ' ' . ($name['familyName'] ?? ''));
// }

// // Get locations (for Kibungo L2TH)
// // $locations = $openMRS->getLocations();
// $jsonData = file_get_contents('./locations.json');
// $locations = json_decode($jsonData, true);
// $kibungoLocation = null;
// foreach ($locations as $location) {
//     if (stripos($location['display'], 'Kibungo') !== false && stripos($location['display'], 'L2TH') !== false) {
//         $kibungoLocation = $location;
//         break;
//     }
// }

// // Get visit types
// // $visitTypes = $openMRS->getVisitTypes();
$visitTypesData = file_get_contents('./visit_types.json');
$visitTypes = json_decode($visitTypesData, true);

// // Get encounter types (services)
// // $encounterTypes = $openMRS->getEncounterTypes();
$encounterTypesData = file_get_contents('./encounter_types.json');
$encounterTypes = json_decode($encounterTypesData, true);

// // Handle success/error messages
// $successMessage = '';
// $errorMessage = '';

// if (isset($_GET['success']) && $_GET['success'] === '1') {
//     $successMessage = 'Visit created successfully!';
// }

// if (isset($_GET['error'])) {
//     $errorMessage = urldecode($_GET['error']);
// }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Visit</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>Create Visit - <?php echo htmlspecialchars($patientName); ?></h1>
            <p><strong>Patient ID:</strong> <?php echo htmlspecialchars($patientId); ?></p>
        </header>

        <?php if ($successMessage): ?>
            <div class="success-message">
                <p><?php echo htmlspecialchars($successMessage); ?></p>
                <a href="index.php" class="btn btn-primary">Register New Patient</a>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage): ?>
            <div class="error-message">
                <p>Error: <?php echo htmlspecialchars($errorMessage); ?></p>
            </div>
        <?php endif; ?>

        <?php if (!$successMessage): ?>
        <form action="process_visit.php" method="POST" id="visitForm">
            <input type="hidden" name="patient_uuid" value="<?php echo htmlspecialchars($patientUuid); ?>">
            <input type="hidden" name="patient_id" value="<?php echo htmlspecialchars($patientId); ?>">
            
            <fieldset>
                <legend>Visit Information</legend>
                
                <div class="form-group">
                    <label for="visit_location">Visit Location *</label>
                    <select id="visit_location" name="visit_location" required>
                        <?php if ($kibungoLocation): ?>
                            <option value="<?php echo htmlspecialchars($kibungoLocation['uuid']); ?>" selected>
                                <?php echo htmlspecialchars($kibungoLocation['display']); ?>
                            </option>
                        <?php endif; ?>
                        <?php foreach ($locations as $location): 
                            if ($kibungoLocation && $location['uuid'] === $kibungoLocation['uuid']) continue;
                        ?>
                            <option value="<?php echo htmlspecialchars($location['uuid']); ?>">
                                <?php echo htmlspecialchars($location['display']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="visit_type">Visit Type *</label>
                    <select id="visit_type" name="visit_type" required>
                        <option value="">Select Visit Type</option>
                        <?php foreach ($visitTypes['results'] as $visitType): ?>
                            <option value="<?php echo htmlspecialchars($visitType['uuid']); ?>">
                                <?php echo htmlspecialchars($visitType['display']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="visit_date">Visit Date & Time *</label>
                    <input type="datetime-local" id="visit_date" name="visit_date" 
                           value="<?php echo date('Y-m-d\TH:i'); ?>" required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Service / Department</legend>
                
                <div class="form-group">
                    <label for="service">Select Service *</label>
                    <select id="service" name="service" required>
                        <option value="">Select Service/Department</option>
                        <?php foreach ($encounterTypes['results'] as $encounterType): ?>
                            <option value="<?php echo htmlspecialchars($encounterType['uuid']); ?>">
                                <?php echo htmlspecialchars($encounterType['display']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </fieldset>

            <div class="form-actions">
                <a href="index.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Create Visit & Service</button>
            </div>
        </form>
        <?php endif; ?>
    </div>
</body>
</html>
