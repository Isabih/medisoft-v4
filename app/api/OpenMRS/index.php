<?php
require_once 'config/database.php';
require_once 'includes/OpenMRSApi.php';

// Initialize OpenMRS API
$openMRS = new OpenMRSApi();

// Get locations for dropdown
// $locations = $openMRS->getLocations();
$jsonData = file_get_contents('./locations.json');
$locations = json_decode($jsonData, true);
// print_r($locations['results']);
// $ii=0;
// foreach ($locations['results'] as $location) {
//     $ii++;
//     echo $ii.'-'.$location['display'].'=='.$location['uuid'].'<br>';
// }
// if ($locations === null) {
//     // Handle error
//     echo "Failed to decode JSON.";
// }

// Handle success message from registration
$successMessage = '';
$errorMessage = '';
$patientData = null;

if (isset($_GET['success']) && $_GET['success'] === '1') {
    $successMessage = 'Patient registered successfully!';
    $patientId = $_GET['patient_id'] ?? '';
    
    // Fetch patient details from database for display
    if ($patientId) {
        try {
            $pdo = getDbConnection();
            $stmt = $pdo->prepare("SELECT * FROM clients WHERE primary_care_id = ? OR openmrs_patient_id = ? ORDER BY id DESC LIMIT 1");
            $stmt->execute([$patientId, $patientId]);
            $patientData = $stmt->fetch();
        } catch (Exception $e) {
            error_log("Error fetching patient data: " . $e->getMessage());
        }
    }
}

if (isset($_GET['error'])) {
    $errorMessage = urldecode($_GET['error']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OpenMRS Patient Registration</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>OpenMRS Patient Registration Form</h1>
        </header>

        <?php if ($successMessage && $patientData): ?>
            <div class="success-message patient-summary" id="patientSummary">
                <h2>✓ Registration Successful</h2>
                
                <div class="summary-card">
                    <div class="summary-header">
                        <h3>Patient Information</h3>
                        <p class="registration-date">Registered: <?php echo date('F j, Y g:i A', strtotime($patientData['registration_date'])); ?></p>
                    </div>
                    
                    <div class="summary-grid">
                        <div class="summary-item">
                            <label>Primary Care ID:</label>
                            <strong class="patient-id"><?php echo htmlspecialchars($patientData['primary_care_id']); ?></strong>
                        </div>
                        
                        <div class="summary-item">
                            <label>Full Name:</label>
                            <strong><?php 
                                $fullName = trim($patientData['first_name'] . ' ' . $patientData['middle_name'] . ' ' . $patientData['last_name']);
                                echo htmlspecialchars($fullName);
                            ?></strong>
                        </div>
                        
                        <div class="summary-item">
                            <label>Gender:</label>
                            <span><?php echo htmlspecialchars($patientData['gender']); ?></span>
                        </div>
                        
                        <div class="summary-item">
                            <label>Date of Birth:</label>
                            <span><?php echo date('F j, Y', strtotime($patientData['date_of_birth'])); ?></span>
                        </div>
                        
                        <div class="summary-item">
                            <label>Age:</label>
                            <span><?php 
                                $dob = new DateTime($patientData['date_of_birth']);
                                $today = new DateTime();
                                $age = $today->diff($dob)->y;
                                echo $age . ' years';
                            ?></span>
                        </div>
                        
                        <?php if ($patientData['phone']): ?>
                        <div class="summary-item">
                            <label>Phone:</label>
                            <span><?php echo htmlspecialchars($patientData['phone']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($patientData['email']): ?>
                        <div class="summary-item">
                            <label>Email:</label>
                            <span><?php echo htmlspecialchars($patientData['email']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($patientData['city'] || $patientData['country']): ?>
                        <div class="summary-item full-width">
                            <label>Address:</label>
                            <span><?php 
                                $address = [];
                                if ($patientData['address_1']) $address[] = $patientData['address_1'];
                                if ($patientData['city']) $address[] = $patientData['city'];
                                if ($patientData['country']) $address[] = $patientData['country'];
                                echo htmlspecialchars(implode(', ', $address));
                            ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="action-buttons">
                    <button onclick="window.print()" class="btn btn-print">🖨️ Print Patient Card</button>
                    <a href="create_visit.php?patient_uuid=<?php echo urlencode($patientData['openmrs_patient_id']); ?>&patient_id=<?php echo urlencode($patientData['primary_care_id']); ?>" 
                       class="btn btn-primary">Create Visit at Kibungo L2TH</a>
                    <!-- <a href="http://197.243.95.96:8080/openmrs/module/mohbilling/insurancePolicySearch.form?patientId=<?php //echo urlencode($patientData['openmrs_patient_id']); ?>"  -->
                    <!-- <a href="http://197.243.95.96:8080/openmrs/module/mohbilling/insurancePolicy.form?patientId=371734&phrase=<?php //echo $patientData['primary_care_id'];?>" -->
                    <a href="insurance_policy.php?patient_uuid=<?php echo $patientData['openmrs_patient_id'];?>"
                       class="btn btn-primary" target="_blank">Add Insurance Policy (OpenMRS)</a>
                    <a href="index.php" class="btn btn-secondary">Register New Patient</a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage): ?>
            <div class="error-message">
                <p>Error: <?php echo htmlspecialchars($errorMessage); ?></p>
                <a href="index.php" class="btn btn-secondary">Back</a>
            </div>
        <?php endif; ?>

        <?php if (!$successMessage): ?>
        <form action="process_registration.php" method="POST" id="registrationForm">
            <!-- Personal Information Section -->
            <fieldset>
                <legend>Personal Information</legend>
                
                <div class="form-group">
                    <label for="first_name">First Name *</label>
                    <input type="text" id="first_name" name="first_name" required>
                </div>

                <div class="form-group">
                    <label for="middle_name">Middle Name</label>
                    <input type="text" id="middle_name" name="middle_name">
                </div>

                <div class="form-group">
                    <label for="last_name">Last Name *</label>
                    <input type="text" id="last_name" name="last_name" required>
                </div>

                <div class="form-group">
                    <label for="gender">Gender *</label>
                    <select id="gender" name="gender" required>
                        <option value="">Select Gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="date_of_birth">Date of Birth *</label>
                    <input type="date" id="date_of_birth" name="date_of_birth" required>
                </div>
            </fieldset>

            <!-- Demographics Section -->
            <fieldset>
                <legend>Demographics</legend>

                <div class="form-group">
                    <label for="nationality">Nationality</label>
                    <input type="text" id="nationality" name="nationality">
                </div>

                <div class="form-group">
                    <label for="citizenship">Citizenship</label>
                    <input type="text" id="citizenship" name="citizenship">
                </div>

                <div class="form-group">
                    <label for="occupation">Occupation</label>
                    <input type="text" id="occupation" name="occupation">
                </div>

                <div class="form-group">
                    <label for="education">Education Level</label>
                    <select id="education" name="education">
                        <option value="">Select Education Level</option>
                        <option value="None">None</option>
                        <option value="Primary">Primary</option>
                        <option value="Secondary">Secondary</option>
                        <option value="Higher Secondary">Higher Secondary</option>
                        <option value="Diploma">Diploma</option>
                        <option value="Bachelor's Degree">Bachelor's Degree</option>
                        <option value="Master's Degree">Master's Degree</option>
                        <option value="Doctorate">Doctorate</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="marital_status">Marital Status</label>
                    <select id="marital_status" name="marital_status">
                        <option value="">Select Marital Status</option>
                        <option value="Single">Single</option>
                        <option value="Married">Married</option>
                        <option value="Divorced">Divorced</option>
                        <option value="Widowed">Widowed</option>
                        <option value="Separated">Separated</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="religion">Religion</label>
                    <input type="text" id="religion" name="religion">
                </div>
            </fieldset>

            <!-- Contact Information Section -->
            <fieldset>
                <legend>Contact Information</legend>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone">
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email">
                </div>
            </fieldset>

            <!-- Address Information Section - Rwanda Address Hierarchy -->
            <fieldset>
                <legend>Address Information (Rwanda)</legend>

                <div class="form-group">
                    <label for="country">Country</label>
                    <select id="country" name="country">
                        <option value="">Select Country</option>
                        <option value="Rwanda" selected>Rwanda</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="province">Province</label>
                    <select id="province" name="province">
                        <option value="">Select Province</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="district">District</label>
                    <select id="district" name="district" disabled>
                        <option value="">Select District</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="sector">Sector</label>
                    <select id="sector" name="sector" disabled>
                        <option value="">Select Sector</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="cell">Cell</label>
                    <select id="cell" name="cell" disabled>
                        <option value="">Select Cell</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="village">Village</label>
                    <select id="village" name="village" disabled>
                        <option value="">Select Village</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="address_detail">Additional Address Details</label>
                    <input type="text" id="address_detail" name="address_detail" placeholder="House number, street name, etc.">
                </div>
            </fieldset>

            <!-- Emergency Contact Section -->
            <fieldset>
                <legend>Emergency Contact</legend>

                <div class="form-group">
                    <label for="emergency_contact_name">Emergency Contact Name</label>
                    <input type="text" id="emergency_contact_name" name="emergency_contact_name">
                </div>

                <div class="form-group">
                    <label for="emergency_contact_phone">Emergency Contact Phone</label>
                    <input type="tel" id="emergency_contact_phone" name="emergency_contact_phone">
                </div>

                <div class="form-group">
                    <label for="emergency_contact_relationship">Relationship</label>
                    <select id="emergency_contact_relationship" name="emergency_contact_relationship">
                        <option value="">Select Relationship</option>
                        <option value="Parent">Parent</option>
                        <option value="Spouse">Spouse</option>
                        <option value="Child">Child</option>
                        <option value="Sibling">Sibling</option>
                        <option value="Friend">Friend</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            </fieldset>

            <!-- Registration Information Section -->
            <fieldset>
                <legend>Registration Information</legend>

                <div class="form-group">
                    <label for="registration_location">Registration Health Facility *</label>
                    <select id="registration_location" name="registration_location" required>
                        <option value="">Select Health Facility</option>
                        <?php foreach ($locations['results'] as $location): 
                            $isDefault = (stripos($location['display'], 'Kibungo') !== false && 
                                         stripos($location['display'], 'L2TH') !== false);
                        ?>
                            <option value="<?php echo htmlspecialchars($location['uuid']); ?>" 
                                    <?php echo $isDefault ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($location['display']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <p><strong>Patient ID Type:</strong> Primary Care ID Type (Auto-generated)</p>
                    <p class="help-text">The Primary Care ID will be automatically generated by the OpenMRS server upon successful registration.</p>
                </div>
            </fieldset>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="resetForm()">Reset Form</button>
                <button type="submit" class="btn btn-primary">Register Patient</button>
            </div>
        </form>
        <?php endif; ?>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>