<?php
require_once 'config/database.php';
require_once 'includes/OpenMRSApi.php';
require_once 'includes/SMSService.php';

// Start session to manage error handling
session_start();

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

// Initialize variables
$errors = [];
$patientData = [];

// Validate required fields
$requiredFields = ['first_name', 'last_name', 'gender', 'date_of_birth', 'registration_location'];
foreach ($requiredFields as $field) {
    if (empty($field)) {
        $errors[] = ucwords(str_replace('_', ' ', $field)) . ' is required';
    }
}

if (!empty($errors)) {
    $errorMessage = implode(', ', $errors);
    header('Location: index.php?error=' . urlencode($errorMessage));
    exit();
}

// Sanitize and prepare patient data
$patientData = [
    'first_name' => trim($first_name),
    'middle_name' => trim($middle_name ?? ''),
    'last_name' => trim($last_name),
    'gender' => $gender,
    'date_of_birth' => $date_of_birth,
    'nationality' => trim($nationality ?? ''),
    'citizenship' => trim($citizenship ?? ''),
    'occupation' => trim($occupation ?? ''),
    'education' => $education ?? '',
    'marital_status' => $marital_status ?? '',
    'religion' => trim($religion ?? ''),
    'phone' => trim($phone ?? ''),
    'email' => trim($email ?? ''),
    'address_1' => trim($address_1 ?? ''),
    'address_2' => trim($address_2 ?? ''),
    'city' => trim($city ?? ''),
    'state_province' => trim($state_province ?? ''),
    'postal_code' => trim($postal_code ?? ''),
    'country' => trim($country ?'Rwanda': ''),
    'emergency_contact_name' => trim($emergency_contact_name ?? ''),
    'emergency_contact_phone' => trim($emergency_contact_phone ?? ''),
    'emergency_contact_relationship' => $emergency_contact_relationship ?? '',
    'registration_location' => $registration_location ? '69579a67-e862-4700-ac31-84d47f0751e3' : '',
    'registration_date' => date('Y-m-d H:i:s')
];

// Validate email format if provided
if (!empty($patientData['email']) && !filter_var($patientData['email'], FILTER_VALIDATE_EMAIL)) {
    header('Location: index.php?error=' . urlencode('Invalid email format'));
    exit();
}

// Validate date of birth
$dob = DateTime::createFromFormat('Y-m-d', $patientData['date_of_birth']);
if (!$dob || $dob->format('Y-m-d') !== $patientData['date_of_birth']) {
    header('Location: index.php?error=' . urlencode('Invalid date of birth'));
    exit();
}

// Check if date of birth is not in the future
if ($dob > new DateTime()) {
    header('Location: index.php?error=' . urlencode('Date of birth cannot be in the future'));
    exit();
}
// print_r($patientData);
try {
    // Initialize OpenMRS API
    $openMRS = new OpenMRSApi();
    
    // Test OpenMRS connection
    $connectionTest = $openMRS->testConnection();
    if (!$connectionTest['success']) {
        throw new Exception('Unable to connect to OpenMRS: ' . $connectionTest['error']);
    }
    
    // Create patient in OpenMRS
    $openMRSResult = $openMRS->createPatient($patientData);
    
    if (!$openMRSResult['success']) {
        echo 'Error we found '.$openMRSResult['error'];
        throw new Exception('Failed to create patient in OpenMRS: ' . $openMRSResult['error']);
    }else{
        echo 'We are here! '.$openMRSResult['success'];
    }
    
    // Extract OpenMRS patient details
    $openMRSPatient = $openMRSResult['patient'];
    $patientUuid = $openMRSPatient['uuid'];
    
    // Extract Primary Care ID from identifiers
    $primaryCareId = '';
    error_log("OpenMRS Patient Response: " . json_encode($openMRSPatient));
<<<<<<< HEAD
    // echo "OpenMRS Patient Response: " . json_encode($openMRSPatient);
=======
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    
    if (isset($openMRSPatient['identifiers']) && is_array($openMRSPatient['identifiers'])) {
        // Get the first identifier from the response
        if (!empty($openMRSPatient['identifiers'])) {
            $firstIdentifier = $openMRSPatient['identifiers'][0];
            
            // Extract from 'display' field which has format: "Old Identification Number = 20251021190433KH9C"
            if (isset($firstIdentifier['display'])) {
                $displayParts = explode('=', $firstIdentifier['display']);
                if (count($displayParts) > 1) {
                    $primaryCareId = trim($displayParts[1]);
                    error_log("Extracted identifier from display: " . $primaryCareId);
                }
            }
            
            // Fallback: try 'identifier' field directly
            if (empty($primaryCareId) && isset($firstIdentifier['identifier'])) {
                $primaryCareId = $firstIdentifier['identifier'];
                error_log("Extracted identifier from identifier field: " . $primaryCareId);
            }
        }
    }
    
    // Fallback: use UUID if no identifier found
    if (empty($primaryCareId)) {
        $primaryCareId = $patientUuid;
        error_log("No identifier found, using UUID: " . $primaryCareId);
    }
    
    // // Store patient in local database
    // $pdo = getDbConnection();
    
    // $sql = "INSERT INTO clients (
    //     openmrs_patient_id, primary_care_id, first_name, middle_name, last_name, 
    //     gender, date_of_birth, nationality, citizenship, occupation, education, 
    //     marital_status, religion, phone, email, address_1, address_2, city, 
    //     state_province, postal_code, country, emergency_contact_name, 
    //     emergency_contact_phone, emergency_contact_relationship, registration_location, 
    //     registration_date, created_at
    // ) VALUES (
    //     :openmrs_patient_id, :primary_care_id, :first_name, :middle_name, :last_name, 
    //     :gender, :date_of_birth, :nationality, :citizenship, :occupation, :education, 
    //     :marital_status, :religion, :phone, :email, :address_1, :address_2, :city, 
    //     :state_province, :postal_code, :country, :emergency_contact_name, 
    //     :emergency_contact_phone, :emergency_contact_relationship, :registration_location, 
    //     :registration_date, NOW()
    // )";
    
    // $stmt = $pdo->prepare($sql);
    
    // $params = array_merge($patientData, [
    //     'openmrs_patient_id' => $patientUuid,
    //     'primary_care_id' => $primaryCareId
    // ]);
    
    // $stmt->execute($params);
    
    // // Get the local database ID
    // $localPatientId = $pdo->lastInsertId();
    
    // // Cache location information if not already cached
    // cacheLocationInfo($pdo, $openMRS, $patientData['registration_location']);
    
    // Update patient with address using Address Hierarchy format if address data provided
    $hasAddressData = !empty($_POST['province']) || !empty($_POST['district']) || 
                      !empty($_POST['sector']) || !empty($_POST['cell']) || !empty($_POST['village']);
    
    if ($hasAddressData) {
        $addressData = [
            'province' => trim($_POST['province'] ?? ''),
            'district' => trim($_POST['district'] ?? ''),
            'sector' => trim($_POST['sector'] ?? ''),
            'cell' => trim($_POST['cell'] ?? ''),
            'village' => trim($_POST['village'] ?? ''),
            'address_details' => trim($_POST['address_details'] ?? '')
        ];
        
        // Try to update address in OpenMRS
        $addressResult = $openMRS->updatePatientAddress($patientUuid, $addressData);
        if (!$addressResult['success']) {
            error_log("Warning: Failed to update address in OpenMRS: " . $addressResult['error']);
            // Don't fail the registration, just log the warning
        }
    }
    
    // Set Health Facility person attribute to Kibungo L2TH
    $healthFacilityResult = $openMRS->setHealthFacilityAttribute($patientUuid, $patientData['registration_location']);
    if (!$healthFacilityResult['success']) {
        echo 'Another error we found '.$healthFacilityResult['error'];
        error_log("Warning: Failed to set Health Facility attribute: " . $healthFacilityResult['error']);
        // Don't fail the registration, just log the warning
    }
    
    // Send SMS with patient identifier if phone number is provided
    // if (!empty($patientData['phone'])) {
    //     $smsService = new SMSService();
    //     $patientFullName = trim($patientData['first_name'] . ' ' . $patientData['last_name']);
    //     $smsResult = $smsService->sendPatientIdentifier(
    //         $patientData['phone'],
    //         $patientFullName,
    //         $primaryCareId ?: $patientUuid
    //     );
        
    //     if ($smsResult['success']) {
    //         error_log("SMS sent successfully to " . $patientData['phone']);
    //     } else {
    //         error_log("Warning: Failed to send SMS: " . $smsResult['error']);
    //         // Don't fail the registration if SMS fails
    //     }
    // }
    
    // echo 'Great Job!! Registration successful! Primary ID: ' . $primaryCareId .' Pat_id '. $patientUuid;
    // header('Location: process_visit.php?patient_uuid=' . urlencode('Registration successful! Primary ID: ' . $primaryCareId .' Pat_id '. $patientUuid));

<<<<<<< HEAD
    // header('Location: ./process_visit.php?patient_uuid=' . urlencode($patientUuid) . '&patient_id=' . urlencode($primaryCareId));

    // Redirect to success page with patient ID and UUID
    header('Location: ./OpenMRS/index.php?success=1&patient_id=' . urlencode($primaryCareId ?: $patientUuid) . '&patient_uuid=' . urlencode($patientUuid));
=======
    header('Location: ./process_visit.php?patient_uuid=' . urlencode($patientUuid) . '&patient_id=' . urlencode($primaryCareId));

    // Redirect to success page with patient ID and UUID
    // header('Location: ./OpenMRS/index.php?success=1&patient_id=' . urlencode($primaryCareId ?: $patientUuid) . '&patient_uuid=' . urlencode($patientUuid));
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
    // exit();
    
} catch (Exception $e) {
    // Log the error
    error_log("Registration Error: " . $e->getMessage());
    
    // Redirect with error message
    // header('Location: index.php?error=' . urlencode('Registration failed: ' . $e->getMessage()));
    exit();
}

/**
 * Cache location information in local database
 */
// function cacheLocationInfo($pdo, $openMRS, $locationUuid) {
//     try {
//         // Check if location is already cached
//         $checkStmt = $pdo->prepare("SELECT id FROM openmrs_locations WHERE location_uuid = ?");
//         $checkStmt->execute([$locationUuid]);
        
//         if ($checkStmt->rowCount() > 0) {
//             return; // Location already cached
//         }
        
//         // Get location details from OpenMRS
//         // $locations = $openMRS->getLocations();
//         // $jsonData = file_get_contents('./locations.json');
//         // $locations = json_decode($jsonData, true);
//         // foreach ($locations['results'] as $location) {
//         //     if ($location['uuid'] === $locationUuid) {
//         //         $insertStmt = $pdo->prepare("
//         //             INSERT INTO openmrs_locations (location_uuid, location_name, description, created_at) 
//         //             VALUES (?, ?, ?, NOW())
//         //         ");
//         //         $insertStmt->execute([
//         //             $location['uuid'],
//         //             $location['display'],
//         //             $location['description'] ?? ''
//         //         ]);
//         //         break;
//         //     }
//         // }
//     } catch (Exception $e) {
//         // Don't fail the registration if location caching fails
//         error_log("Location caching error: " . $e->getMessage());
//     }
// }
?>