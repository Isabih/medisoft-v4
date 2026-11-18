<?php
require_once 'config/database.php';
require_once 'includes/OpenMRSApi.php';

// Initialize OpenMRS API
$openMRS = new OpenMRSApi();

// Get patient UUID from query parameter
$patientUuid = $_GET['patient_uuid'] ?? '';
$patientId = $_GET['patient_id'] ?? '';

if (empty($patientUuid)) {
    header('Location: index.php?error=' . urlencode('Patient UUID is required'));
    exit();
}

// Fetch patient details
$patientResult = $openMRS->getPatient($patientUuid);
if (!$patientResult['success']) {
    header('Location: index.php?error=' . urlencode('Failed to retrieve patient details'));
    exit();
}

$patient = $patientResult['patient'];
$patientName = '';
if (isset($patient['person']['preferredName'])) {
    $name = $patient['person']['preferredName'];
    $patientName = trim(($name['givenName'] ?? '') . ' ' . ($name['middleName'] ?? '') . ' ' . ($name['familyName'] ?? ''));
}

// Handle success/error messages
$successMessage = '';
$errorMessage = '';

if (isset($_GET['success']) && $_GET['success'] === '1') {
    $successMessage = 'Insurance policy created successfully!';
}

if (isset($_GET['error'])) {
    $errorMessage = urldecode($_GET['error']);
}

// Fetch available insurance providers (concepts)
$insuranceProviders = $openMRS->getConcepts('insurance');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Insurance Policy - Create</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .section-header {
            background-color: #17a2b8;
            color: white;
            padding: 10px 15px;
            margin-top: 20px;
            margin-bottom: 15px;
            font-weight: bold;
            font-size: 16px;
        }
        .section-header:first-of-type {
            margin-top: 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Insurance Policy : Create</h1>
        </header>

        <?php if ($successMessage): ?>
            <div class="success-message">
                <p><?php echo htmlspecialchars($successMessage); ?></p>
                <a href="index.php" class="btn btn-primary">Register New Client</a>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage): ?>
            <div class="error-message">
                <p>Error: <?php echo htmlspecialchars($errorMessage); ?></p>
            </div>
        <?php endif; ?>

        <?php if (!$successMessage): ?>
        <form action="process_insurance.php" method="POST" id="insuranceForm">
            <input type="hidden" name="patient_uuid" value="<?php echo htmlspecialchars($patientUuid); ?>">
            
            <!-- Section I >> Owner -->
            <div class="section-header">Section I >> Owner</div>
            <fieldset style="border: none; padding: 0; margin: 0;">
                <div class="form-group">
                    <label for="patient_name">Patient Name</label>
                    <input type="text" id="patient_name" name="patient_name" 
                           value="<?php echo htmlspecialchars($patientName); ?>" 
                           readonly style="background-color: #f0f0f0;">
                </div>
            </fieldset>

            <!-- Section II >> Insurance -->
            <div class="section-header">Section II >> Insurance</div>
            <fieldset style="border: none; padding: 0; margin: 0;">
                <div class="form-group">
                    <label for="insurance_name">Insurance Name *</label>
                    <select id="insurance_name" name="insurance_name" required>
                        <option value="">Please select Insurance</option>
                        <option value="Mutuelle de Sante">MUTUELLE/CBHI</option>
                        <option value="RAMA">RAMA/RSSB</option>
                        <option value="MMI">MMI</option>
                        <option value="CORAR/SAHAM">CORAR/SAHAM</option>
                        <option value="SORAS/MEDIPLAN">SORAS/MEDIPLAN</option>
                        <option value="RADIANT">RADIANT</option>
                        <option value="COGEBANQUE">COGEBANQUE</option>
                        <option value="BANK OF KIGALI">BANK OF KIGALI</option>
                        <option value="UOB">UOB</option>
                        <option value="EQUITY">EQUITY</option>
                        <option value="UAP">UAP</option>
                        <option value="BPR">BPR</option>
                        <option value="ISAE">ISAE</option>
                        <option value="KHI">KHI</option>
                        <option value="MIS-UR">MIS-UR</option>
                        <option value="BRITAM">BRITAM</option>
                        <option value="ALLIANZ">ALLIANZ</option>
                        <option value="CIGNA">CIGNA</option>
                        <option value="UNHCR">UNHCR</option>
                        <option value="FARG">FARG</option>
                        <option value="Other">OTHERS</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="card_number">Insurance Card Number *</label>
                    <input type="text" id="card_number" name="card_number" required>
                </div>

                <div class="form-group">
                    <label for="coverage_start_date">Coverage Startdate</label>
                    <input type="date" id="coverage_start_date" name="coverage_start_date">
                </div>

                <div class="form-group">
                    <label for="coverage_end_date">Coverage EndDate</label>
                    <input type="date" id="coverage_end_date" name="coverage_end_date">
                </div>

                <div class="form-group">
                    <label for="has_third_part">
                        <input type="checkbox" id="has_third_part" name="has_third_part" value="1">
                        Has Third part?
                    </label>
                </div>
            </fieldset>

            <!-- Section III >> Ownership Info -->
            <div class="section-header">Section III >> Ownership Info</div>
            <fieldset style="border: none; padding: 0; margin: 0;">
                <div class="form-group">
                    <label for="company_name">Company Name</label>
                    <input type="text" id="company_name" name="company_name">
                </div>

                <div class="form-group">
                    <label for="head_household_name">Head Household Name/Insurance Owner</label>
                    <input type="text" id="head_household_name" name="head_household_name">
                </div>

                <div class="form-group">
                    <label for="family_code">Family/Affiliation code</label>
                    <input type="text" id="family_code" name="family_code">
                </div>

                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category">
                        <option value=""></option>
                        <option value="1">Category 1</option>
                        <option value="2">Category 2</option>
                        <option value="3">Category 3</option>
                        <option value="4">Category 4</option>
                    </select>
                </div>
            </fieldset>

            <div class="form-actions">
                <a href="index.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Create Insurance Policy</button>
            </div>
        </form>
        <?php endif; ?>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>
