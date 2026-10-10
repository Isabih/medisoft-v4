<?php

class OpenMRSApi {
    private $baseUrl;
    private $username;
    private $password;
    private $headers;
    
    public function __construct() {
        $this->baseUrl = 'http://197.243.95.96:8080/openmrs/ws/rest/v1';
        $this->username = 'medisoft1';
        $this->password = 'Medisoft123@';
        $this->headers = [
            'Content-Type: application/json',
            'Accept: application/json'
        ];
    }
    
    /**
     * Make authenticated HTTP request to OpenMRS API
     */
    public function makeRequest($endpoint, $method = 'GET', $data = null) {
        $url = $this->baseUrl . $endpoint;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $this->headers);
        curl_setopt($ch, CURLOPT_USERPWD, $this->username . ':' . $this->password);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($data) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
        } elseif ($method === 'PUT') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            if ($data) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("cURL Error: " . $error);
        }
        
        $decodedResponse = json_decode($response, true);
        
        if ($httpCode >= 400) {
            // Log full error response for debugging
            error_log("OpenMRS API Error Response: " . json_encode($decodedResponse, JSON_PRETTY_PRINT));
            
            $errorMessage = isset($decodedResponse['error']['message']) 
                ? $decodedResponse['error']['message'] 
                : "HTTP Error: " . $httpCode;
            throw new Exception($errorMessage);
        }
        
        return $decodedResponse;
    }
    
    /**
     * Get all locations from OpenMRS with pagination
     */
    public function getLocations() {
        try {
            $allLocations = [];
            $limit = 100; // Maximum allowed by OpenMRS
            $startIndex = 0;
            $hasMore = true;
            
            // Fetch locations in batches
            while ($hasMore) {
                $response = $this->makeRequest("/location?v=default&limit={$limit}&startIndex={$startIndex}");
                $locations = $response['results'] ?? [];
                
                if (empty($locations)) {
                    $hasMore = false;
                } else {
                    $allLocations = array_merge($allLocations, $locations);
                    $startIndex += $limit;
                    
                    // If we got fewer than limit, we've reached the end
                    if (count($locations) < $limit) {
                        $hasMore = false;
                    }
                }
            }
            
            // Sort locations alphabetically
            usort($allLocations, function($a, $b) {
                return strcmp($a['display'], $b['display']);
            });
            
            error_log("Fetched " . count($allLocations) . " locations from OpenMRS");
            return $allLocations;
        } catch (Exception $e) {
            error_log("Error fetching locations: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get patient identifier types
     */
    public function getPatientIdentifierTypes() {
        try {
            $response = $this->makeRequest('/patientidentifiertype?v=default');
            return $response['results'] ?? [];
        } catch (Exception $e) {
            error_log("Error fetching identifier types: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Create a new patient in OpenMRS
     */
    public function createPatient($patientData) {
        try {
            // Format patient data for OpenMRS API
            $openmrsPatient = $this->formatPatientForOpenMRS($patientData);
            
            // Debug: Log the request payload
            error_log("OpenMRS Patient Request: " . json_encode($openmrsPatient, JSON_PRETTY_PRINT));
            
            $response = $this->makeRequest('/patient', 'POST', $openmrsPatient);
            
            return [
                'success' => true,
                'patient' => $response,
                'patientId' => $response['uuid'] ?? null
            ];
        } catch (Exception $e) {
            error_log("Error creating patient: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Format patient data for OpenMRS API
     */
    private function formatPatientForOpenMRS($data) {
        // Get identifier types from OpenMRS
        $identifierTypes = $this->getPatientIdentifierTypes();
        $selectedIdTypeUuid = null;
        
        // Try to find an identifier type without strict validation
        // Priority: Old Identification Number > OpenMRS ID > any other type
        foreach ($identifierTypes as $type) {
            $display = strtolower($type['display']);
            if (strpos($display, 'old') !== false || strpos($display, 'openmrs') !== false) {
                $selectedIdTypeUuid = $type['uuid'];
                error_log("Using identifier type: " . $type['display']);
                break;
            }
        }
        
        // Fallback to Primary Care ID if no other type found
        if (!$selectedIdTypeUuid) {
            foreach ($identifierTypes as $type) {
                if (strpos(strtolower($type['display']), 'primary') !== false) {
                    $selectedIdTypeUuid = $type['uuid'];
                    error_log("Using identifier type: " . $type['display']);
                    break;
                }
            }
        }
        
        // Format names
        $names = [
            [
                'givenName' => $data['first_name'],
                'middleName' => $data['middle_name'] ?? '',
                'familyName' => $data['last_name'],
                'preferred' => true
            ]
        ];
        
        // Prepare person object (required by OpenMRS API)
        // Note: Addresses are excluded to avoid validation errors with OpenMRS Person class
        // Address data is stored only in local database
        // Person attributes are also excluded as they require specific UUIDs from OpenMRS
        $person = [
            'names' => $names,
            'gender' => strtoupper(substr($data['gender'], 0, 1)), // M or F
            'birthdate' => $data['date_of_birth']
        ];
        
        // Prepare patient object with person property
        $patient = [
            'person' => $person
        ];
        
        // Add identifiers - OpenMRS requires at least one identifier
        if ($selectedIdTypeUuid && !empty($data['registration_location'])) {
            // Generate identifier using Rwanda valid character set
            // Base: numeric timestamp + random chars from valid set
            $validChars = '0123456789ACEFHJKMNPUWXY';
            $baseIdentifier = date('YmdHis'); // e.g., 20251021183045
            
            // Add 3 random characters from valid set
            for ($i = 0; $i < 3; $i++) {
                $baseIdentifier .= $validChars[rand(0, strlen($validChars) - 1)];
            }
            
            // Calculate and append check digit
            $checkDigit = $this->calculateRwandaCheckDigit($baseIdentifier);
            $generatedIdentifier = $baseIdentifier . $checkDigit;
            
            error_log("Generated Rwanda ID: " . $generatedIdentifier);
            
            $patient['identifiers'] = [
                [
                    'identifier' => $generatedIdentifier,
                    'identifierType' => $selectedIdTypeUuid,
                    'location' => $data['registration_location'],
                    'preferred' => true
                ]
            ];
        }
        
        return $patient;
    }
    
    /**
     * Calculate check digit for Rwanda Primary Care identifier
     * Uses Rwanda-specific Luhn Mod-N algorithm with custom character set
     */
    private function calculateRwandaCheckDigit($identifier) {
        // Rwanda Primary Care character set (24 characters)
        $validChars = '0123456789ACEFHJKMNPUWXY';
        $n = strlen($validChars); // 24
        $factor = 2;
        $sum = 0;
        
        // Process from right to left
        for ($i = strlen($identifier) - 1; $i >= 0; $i--) {
            $char = strtoupper($identifier[$i]);
            $codePoint = strpos($validChars, $char);
            
            if ($codePoint === false) {
                // Character not in valid set, skip or throw error
                continue;
            }
            
            $addend = $factor * $codePoint;
            
            // Add quotient and remainder
            $addend = intval($addend / $n) + ($addend % $n);
            $sum += $addend;
            
            // Toggle factor between 2 and 1
            $factor = ($factor == 2) ? 1 : 2;
        }
        
        // Calculate check digit
        $remainder = $sum % $n;
        $checkCodePoint = ($n - $remainder) % $n;
        
        return $validChars[$checkCodePoint];
    }
    
    /**
     * Update patient with address using Address Hierarchy module
     */
    public function updatePatientAddress($patientUuid, $addressData) {
        try {
            // Get patient to retrieve person UUID
            $patientResponse = $this->getPatient($patientUuid);
            if (!$patientResponse['success']) {
                throw new Exception('Failed to retrieve patient');
            }
            
            $personUuid = $patientResponse['patient']['person']['uuid'] ?? null;
            if (!$personUuid) {
                throw new Exception('Person UUID not found');
            }
            
            // Prepare address using Rwanda hierarchy format
            // The address hierarchy module expects specific field names
            $address = [
                'country' => 'Rwanda',
                'stateProvince' => $addressData['province'] ?? '',
                'countyDistrict' => $addressData['district'] ?? '',
                'cityVillage' => $addressData['sector'] ?? '',
                'address3' => $addressData['cell'] ?? '',
                'address1' => $addressData['village'] ?? '',
                'address2' => $addressData['address_details'] ?? '',
                'preferred' => true
            ];
            
            // Remove empty fields
            $address = array_filter($address, function($value) {
                return !empty($value) || $value === true;
            });
            
            // Update person with address
            $updateData = ['addresses' => [$address]];
            $response = $this->makeRequest('/person/' . $personUuid, 'POST', $updateData);
            
            return [
                'success' => true,
                'message' => 'Address updated successfully',
                'person' => $response
            ];
            
        } catch (Exception $e) {
            error_log("Error updating address: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Test connection to OpenMRS
     */
    public function testConnection() {
        try {
            $response = $this->makeRequest('/session');
            return [
                'success' => true,
                'authenticated' => $response['authenticated'] ?? false,
                'user' => $response['user']['display'] ?? 'Unknown'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get patient by UUID
     */
    public function getPatient($uuid) {
        try {
            $response = $this->makeRequest('/patient/' . $uuid . '?v=full');
            return [
                'success' => true,
                'patient' => $response
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get address hierarchy entries
     * @param int $parent Parent address hierarchy entry ID (null for root level)
     * @return array
     */
    public function getAddressHierarchyEntries($parent = null) {
        try {
            $endpoint = '/addresshierarchy/entry';
            if ($parent !== null) {
                $endpoint .= '?parent=' . $parent;
            }
            $response = $this->makeRequest($endpoint);
            return $response['results'] ?? [];
        } catch (Exception $e) {
            error_log("Error fetching address hierarchy: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get Rwanda address hierarchy by level
     * Levels: Country(1) → Province(2) → District(3) → Sector(4) → Cell(5) → Village(6)
     */
    public function getAddressByLevel($levelName, $parentId = null) {
        try {
            $endpoint = '/addresshierarchy';
            $params = [];
            
            if ($parentId) {
                $params[] = 'parent=' . $parentId;
            }
            
            if (!empty($params)) {
                $endpoint .= '?' . implode('&', $params);
            }
            
            $response = $this->makeRequest($endpoint);
            return $response['results'] ?? [];
        } catch (Exception $e) {
            error_log("Error fetching address by level: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get visit types
     */
    public function getVisitTypes() {
        try {
            $response = $this->makeRequest('/visittype?v=default');
            return $response['results'] ?? [];
        } catch (Exception $e) {
            error_log("Error fetching visit types: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get encounter types (services/departments)
     */
    public function getEncounterTypes() {
        try {
            $response = $this->makeRequest('/encountertype?v=default');
            return $response['results'] ?? [];
        } catch (Exception $e) {
            error_log("Error fetching encounter types: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Create a visit for a patient
     */
    public function createVisit($patientUuid, $visitData) {
        try {
            $visit = [
                'patient' => $patientUuid,
                'visitType' => $visitData['visitType'],
                'location' => $visitData['location'],
                'startDatetime' => $visitData['startDatetime'] ?? date('Y-m-d\TH:i:s.000O')
            ];
            
            $response = $this->makeRequest('/visit', 'POST', $visit);
            
            return [
                'success' => true,
                'visit' => $response,
                'visitUuid' => $response['uuid'] ?? null
            ];
        } catch (Exception $e) {
            error_log("Error creating visit: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Create encounter (service) for a visit
     */
    public function createEncounter($encounterData) {
        try {
            $encounter = [
                'patient' => $encounterData['patient'],
                'encounterType' => $encounterData['encounterType'],
                'location' => $encounterData['location'],
                'encounterDatetime' => $encounterData['encounterDatetime'] ?? date('Y-m-d\TH:i:s.000O')
            ];
            
            // Add visit if provided
            if (!empty($encounterData['visit'])) {
                $encounter['visit'] = $encounterData['visit'];
            }
            
            $response = $this->makeRequest('/encounter', 'POST', $encounter);
            
            return [
                'success' => true,
                'encounter' => $response
            ];
        } catch (Exception $e) {
            error_log("Error creating encounter: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get all concepts (used for insurance providers, etc.)
     */
    public function getConcepts($searchTerm = null) {
        try {
            $endpoint = '/concept';
            if ($searchTerm) {
                $endpoint .= '?q=' . urlencode($searchTerm) . '&v=default';
            } else {
                $endpoint .= '?v=default';
            }
            $response = $this->makeRequest($endpoint);
            return $response['results'] ?? [];
        } catch (Exception $e) {
            error_log("Error fetching concepts: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get person attribute types
     */
    public function getPersonAttributeTypes() {
        try {
            $response = $this->makeRequest('/personattributetype?v=default');
            return $response['results'] ?? [];
        } catch (Exception $e) {
            error_log("Error fetching person attribute types: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Create insurance policy through MOH Billing module
     * This uses the mohbilling module's insurance policy API
     */
    public function createInsurancePolicy($patientUuid, $insuranceData) {
        // First try using the MOH Billing module endpoint
        $billingResult = $this->createBillingInsurancePolicy($patientUuid, $insuranceData);
        if ($billingResult['success']) {
            return $billingResult;
        }
        
        // Fallback to observation-based insurance (original method)
        error_log("MOH Billing insurance creation failed, using fallback method: " . $billingResult['error']);
        return $this->createInsurancePolicyObservation($patientUuid, $insuranceData);
    }
    
    /**
     * Create insurance policy using MOH Billing module API
     */
    private function createBillingInsurancePolicy($patientUuid, $insuranceData) {
        try {
            // Get patient details
            $patientResponse = $this->getPatient($patientUuid);
            if (!$patientResponse['success']) {
                throw new Exception('Failed to retrieve patient');
            }
            
            // Prepare insurance policy data for MOH Billing module
            $policyData = [
                'patient' => $patientUuid,
                'insurance' => $insuranceData['insurance_name'] ?? '',
                'cardNumber' => $insuranceData['card_number'] ?? '',
                'coverageStartDate' => $insuranceData['coverage_start_date'] ?? '',
                'coverageEndDate' => $insuranceData['coverage_end_date'] ?? '',
                'owner' => $insuranceData['head_household_name'] ?? '',
                'companyName' => $insuranceData['company_name'] ?? ''
            ];
            
            // Try to create via mohbilling REST endpoint
            try {
                $response = $this->makeRequest('/mohbilling/insurancepolicy', 'POST', $policyData);
                error_log("Insurance policy created via MOH Billing module");
                return [
                    'success' => true,
                    'message' => 'Insurance policy created successfully via MOH Billing',
                    'policy' => $response
                ];
            } catch (Exception $e) {
                error_log("MOH Billing REST endpoint not available: " . $e->getMessage());
                throw new Exception('MOH Billing REST endpoint not available');
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Create insurance policy as observation (fallback method)
     * Stores insurance as an observation using RWANDA INSURANCE TYPE concept
     */
    private function createInsurancePolicyObservation($patientUuid, $insuranceData) {
        try {
            // Get patient first to retrieve person UUID
            $patientResponse = $this->getPatient($patientUuid);
            if (!$patientResponse['success']) {
                throw new Exception('Failed to retrieve patient');
            }
            
            $personUuid = $patientResponse['patient']['person']['uuid'] ?? null;
            if (!$personUuid) {
                throw new Exception('Person UUID not found');
            }
            
            // Rwanda Insurance Type Concept UUID
            $insuranceTypeConceptUuid = '8da67e73-776c-43f6-9758-79d1f6786db3';
            
            // Get the selected insurance name
            $insuranceName = $insuranceData['insurance_name'] ?? '';
            
            // Try to get the concept UUID by searching for the insurance name
            try {
                $searchResponse = $this->makeRequest('/concept?q=' . urlencode($insuranceName) . '&v=default');
                $concepts = $searchResponse['results'] ?? [];
                
                $insuranceConceptUuid = null;
                foreach ($concepts as $concept) {
                    // Match the concept name
                    if (stripos($concept['display'], $insuranceName) !== false ||
                        stripos($concept['display'], str_replace('/', '', $insuranceName)) !== false) {
                        $insuranceConceptUuid = $concept['uuid'];
                        error_log("Found insurance concept: " . $concept['display'] . " with UUID: " . $insuranceConceptUuid);
                        break;
                    }
                }
                
                // If not found, search for "OTHERS" or "OTHER" as fallback
                if (!$insuranceConceptUuid) {
                    error_log("Insurance type not found, searching for OTHERS");
                    $othersResponse = $this->makeRequest('/concept?q=OTHERS&v=default');
                    $othersConcepts = $othersResponse['results'] ?? [];
                    foreach ($othersConcepts as $concept) {
                        if (stripos($concept['display'], 'OTHER') !== false) {
                            $insuranceConceptUuid = $concept['uuid'];
                            error_log("Using fallback OTHERS concept: " . $insuranceConceptUuid);
                            break;
                        }
                    }
                }
                
                if (!$insuranceConceptUuid) {
                    throw new Exception('Could not find concept UUID for insurance: ' . $insuranceName);
                }
            } catch (Exception $e) {
                error_log("Error searching for concept: " . $e->getMessage());
                throw new Exception('Failed to find insurance concept: ' . $e->getMessage());
            }
            
            // Try to find an existing registration encounter for this patient
            $existingEncounterUuid = $this->findPatientRegistrationEncounter($patientUuid);
            
            if ($existingEncounterUuid) {
                // Use existing registration encounter
                error_log("Using existing registration encounter: " . $existingEncounterUuid);
            } else {
                // Get encounter type for insurance registration
                $encounterTypes = $this->getEncounterTypes();
                $registrationEncounterUuid = null;
                
                foreach ($encounterTypes as $type) {
                    if (stripos($type['display'], 'registration') !== false || 
                        stripos($type['display'], 'initial') !== false ||
                        stripos($type['display'], 'admission') !== false ||
                        stripos($type['display'], 'check') !== false) {
                        $registrationEncounterUuid = $type['uuid'];
                        error_log("Found registration encounter type: " . $type['display']);
                        break;
                    }
                }
                
                // If no registration encounter type found, use the first one
                if (!$registrationEncounterUuid && !empty($encounterTypes)) {
                    $registrationEncounterUuid = $encounterTypes[0]['uuid'];
                    error_log("Using first available encounter type: " . $encounterTypes[0]['display']);
                }
                
                if (!$registrationEncounterUuid) {
                    throw new Exception('No encounter type available for insurance registration');
                }
            }
            
            // Get patient's location
            $locationUuid = $patientResponse['patient']['identifiers'][0]['location']['uuid'] ?? null;
            if (!$locationUuid) {
                // Get default location (Kibungo L2TH)
                $locations = $this->getLocations();
                foreach ($locations as $location) {
                    if (stripos($location['display'], 'Kibungo') !== false && stripos($location['display'], 'L2TH') !== false) {
                    // if ($location['display']) {
                        $locationUuid = $location['uuid'];
                        break;
                    }
                }
                
                // If still no location, use the first available
                if (!$locationUuid && !empty($locations)) {
                    $locationUuid = $locations[0]['uuid'];
                }
            }
            
            // Use existing encounter or create a new one
            if ($existingEncounterUuid) {
                $encounterUuid = $existingEncounterUuid;
            } else {
                // Create an encounter for the insurance observation
                // Use current time in UTC to avoid timezone issues
                $encounterData = [
                    'patient' => $patientUuid,
                    'encounterType' => $registrationEncounterUuid,
                    'location' => $locationUuid,
                    'encounterDatetime' => gmdate('Y-m-d\TH:i:s.000\Z') // Use UTC time
                ];
                
                $encounterResult = $this->createEncounter($encounterData);
                
                if (!$encounterResult['success']) {
                    throw new Exception('Failed to create encounter for insurance: ' . $encounterResult['error']);
                }
                
                $encounterUuid = $encounterResult['encounter']['uuid'];
            }
            
            // Create observation for insurance type
            $observation = [
                'concept' => $insuranceTypeConceptUuid,
                'person' => $personUuid,
                'obsDatetime' => gmdate('Y-m-d\TH:i:s.000\Z'), // Use UTC time
                'value' => $insuranceConceptUuid, // Use UUID instead of ID
                'encounter' => $encounterUuid
            ];
            
            error_log("Creating insurance observation: " . json_encode($observation));
            
            $obsResponse = $this->makeRequest('/obs', 'POST', $observation);
            
            // Also try to add insurance as person attribute for billing module compatibility
            $this->addInsuranceAsPersonAttribute($personUuid, $insuranceData, $insuranceName);
            
            return [
                'success' => true,
                'message' => 'Insurance policy created successfully',
                'observation' => $obsResponse
            ];
            
        } catch (Exception $e) {
            error_log("Error creating insurance policy: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Find patient's most recent registration encounter
     */
    private function findPatientRegistrationEncounter($patientUuid) {
        try {
            // Search for patient's encounters
            $response = $this->makeRequest('/encounter?patient=' . $patientUuid . '&v=default');
            $encounters = $response['results'] ?? [];
            
            // Look for a registration-type encounter
            foreach ($encounters as $encounter) {
                $encounterType = strtolower($encounter['encounterType']['display'] ?? '');
                if (stripos($encounterType, 'registration') !== false ||
                    stripos($encounterType, 'admission') !== false ||
                    stripos($encounterType, 'initial') !== false ||
                    stripos($encounterType, 'check-in') !== false) {
                    error_log("Found registration encounter: " . $encounter['uuid'] . " (" . $encounter['encounterType']['display'] . ")");
                    return $encounter['uuid'];
                }
            }
            
            // If no registration encounter found, return the first encounter if any
            if (!empty($encounters)) {
                error_log("Using first available encounter: " . $encounters[0]['uuid']);
                return $encounters[0]['uuid'];
            }
            
            return null;
        } catch (Exception $e) {
            error_log("Error finding registration encounter: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Set Health Facility person attribute
     */
    public function setHealthFacilityAttribute($patientUuid, $locationUuid) {
        try {
            // Get patient to retrieve person UUID
            $patientResponse = $this->getPatient($patientUuid);
            if (!$patientResponse['success']) {
                throw new Exception('Failed to retrieve patient');
            }
            
            $personUuid = $patientResponse['patient']['person']['uuid'] ?? null;
            if (!$personUuid) {
                throw new Exception('Person UUID not found');
            }
            
            // Get person attribute types to find Health Facility attribute
            $attributeTypes = $this->getPersonAttributeTypes();
            $healthFacilityAttrUuid = null;
            
            foreach ($attributeTypes as $attrType) {
                if (stripos($attrType['display'], 'health facility') !== false ||
                    stripos($attrType['display'], 'health center') !== false) {
                    $healthFacilityAttrUuid = $attrType['uuid'];
                    error_log("Found Health Facility attribute type: " . $attrType['display']);
                    break;
                }
            }
            
            if (!$healthFacilityAttrUuid) {
                throw new Exception('Health Facility person attribute type not found');
            }
            
            // Set the attribute
            $attributes = [
                [
                    'attributeType' => $healthFacilityAttrUuid,
                    'value' => $locationUuid
                ]
            ];
            
            $updateData = ['attributes' => $attributes];
            $this->makeRequest('/person/' . $personUuid, 'POST', $updateData);
            
            error_log("Successfully set Health Facility attribute to: " . $locationUuid);
            
            return [
                'success' => true,
                'message' => 'Health Facility attribute set successfully'
            ];
            
        } catch (Exception $e) {
            error_log("Error setting Health Facility attribute: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Add insurance as person attribute (for billing module compatibility)
     */
    private function addInsuranceAsPersonAttribute($personUuid, $insuranceData, $insuranceName) {
        try {
            // Get person attribute types
            $attributeTypes = $this->getPersonAttributeTypes();
            
            $attributes = [];
            
            // Look for insurance-related attribute types
            foreach ($attributeTypes as $attrType) {
                $attrName = strtolower($attrType['display']);
                
                // Insurance Type/Name attribute
                if (strpos($attrName, 'insurance') !== false && 
                    (strpos($attrName, 'type') !== false || strpos($attrName, 'name') !== false)) {
                    $attributes[] = [
                        'attributeType' => $attrType['uuid'],
                        'value' => $insuranceName
                    ];
                    error_log("Adding insurance type attribute: " . $attrType['display']);
                }
                
                // Insurance Number/Card attribute
                if (strpos($attrName, 'insurance') !== false && 
                    (strpos($attrName, 'number') !== false || strpos($attrName, 'card') !== false || 
                     strpos($attrName, 'policy') !== false || strpos($attrName, 'id') !== false)) {
                    if (!empty($insuranceData['card_number'])) {
                        $attributes[] = [
                            'attributeType' => $attrType['uuid'],
                            'value' => $insuranceData['card_number']
                        ];
                        error_log("Adding insurance number attribute: " . $attrType['display']);
                    }
                }
            }
            
            // Update person with attributes if any were found
            if (!empty($attributes)) {
                $updateData = ['attributes' => $attributes];
                $this->makeRequest('/person/' . $personUuid, 'POST', $updateData);
                error_log("Successfully added insurance as person attributes");
            } else {
                error_log("No person attribute types found for insurance. Billing module may not recognize insurance.");
            }
        } catch (Exception $e) {
            // Don't fail if person attributes don't work - observation is the primary storage
            error_log("Warning: Could not add insurance as person attribute: " . $e->getMessage());
        }
    }
}
?>
