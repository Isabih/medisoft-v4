<?php
/**
 * HIVCARE db/test_openmrs.php - Test OpenMRS connection.
 *
 * Simple diagnostic tool to test OpenMRS REST API connectivity.
 */
declare(strict_types=1);
ini_set('display_errors', '1'); error_reporting(E_ALL);
header('Content-Type: text/plain; charset=utf-8');

echo "=== OpenMRS Connection Test ===\n\n";

if (isset($_GET['url']) && isset($_GET['username']) && isset($_GET['password'])) {
    $url = trim($_GET['url']);
    $username = trim($_GET['username']);
    $password = trim($_GET['password']);
    
    // Add protocol if not provided
    if (!preg_match('/^https?:\/\//', $url)) {
        $url = 'http://' . $url;
    }
    $url = rtrim($url, '/');
    
    echo "Testing connection to: $url\n";
    echo "Username: $username\n\n";
    
    // Test 1: Basic connection to session endpoint
    echo "Test 1: Testing session endpoint...\n";
    $testUrl = $url . "/ws/rest/v1/session";
    $authHeader = 'Authorization: Basic ' . base64_encode($username . ':' . $password);
    
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => $authHeader . "\r\n",
            'timeout' => 30
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false
        ]
    ]);
    
    $result = @file_get_contents($testUrl, false, $context);
    if ($result === false) {
        echo "FAILED: Could not connect to $testUrl\n";
        echo "Error: " . error_get_last()['message'] . "\n\n";
    } else {
        echo "SUCCESS: Connected to session endpoint\n";
        echo "Response length: " . strlen($result) . " bytes\n";
        
        if (stripos($result, '<html') !== false) {
            echo "WARNING: Response is HTML (expected JSON)\n";
            echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
        } else {
            echo "Response appears to be JSON\n";
            $data = json_decode($result, true);
            if ($data) {
                echo "Decoded JSON: " . json_encode($data, JSON_PRETTY_PRINT) . "\n\n";
            } else {
                echo "ERROR: Could not decode JSON\n";
                echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
            }
        }
    }
    
    // Test 2: Try to fetch patients (simple version first)
    echo "Test 2: Testing patient endpoint (simple)...\n";
    $patientUrl = $url . "/ws/rest/v1/patient";
    
    $result = @file_get_contents($patientUrl, false, $context);
    if ($result === false) {
        echo "FAILED: Could not connect to $patientUrl\n";
        echo "Error: " . error_get_last()['message'] . "\n\n";
    } else {
        echo "SUCCESS: Connected to patient endpoint\n";
        echo "Response length: " . strlen($result) . " bytes\n";
        
        if (stripos($result, '<html') !== false) {
            echo "WARNING: Response is HTML (expected JSON)\n";
            echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
        } else {
            echo "Response appears to be JSON\n";
            $data = json_decode($result, true);
            if ($data) {
                echo "Decoded JSON structure:\n";
                echo json_encode($data, JSON_PRETTY_PRINT) . "\n\n";
            } else {
                echo "ERROR: Could not decode JSON\n";
                echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
            }
        }
    }
    
    // Test 3: Try patient search endpoint
    echo "Test 3: Testing patient search endpoint...\n";
    $searchUrl = $url . "/ws/rest/v1/patient?q=" . urlencode('*');
    
    $result = @file_get_contents($searchUrl, false, $context);
    if ($result === false) {
        echo "FAILED: Could not connect to $searchUrl\n";
        echo "Error: " . error_get_last()['message'] . "\n\n";
    } else {
        echo "SUCCESS: Connected to patient search endpoint\n";
        echo "Response length: " . strlen($result) . " bytes\n";
        
        if (stripos($result, '<html') !== false) {
            echo "WARNING: Response is HTML (expected JSON)\n";
            echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
        } else {
            echo "Response appears to be JSON\n";
            $data = json_decode($result, true);
            if ($data) {
                echo "Decoded JSON structure:\n";
                echo json_encode($data, JSON_PRETTY_PRINT) . "\n\n";
            } else {
                echo "ERROR: Could not decode JSON\n";
                echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
            }
        }
    }
    
    // Test 4: Try patient search with v=full
    echo "Test 4: Testing patient search endpoint (with v=full)...\n";
    $searchUrl = $url . "/ws/rest/v1/patient?q=" . urlencode('*') . "&v=full";
    
    $result = @file_get_contents($searchUrl, false, $context);
    if ($result === false) {
        echo "FAILED: Could not connect to $searchUrl\n";
        echo "Error: " . error_get_last()['message'] . "\n\n";
    } else {
        echo "SUCCESS: Connected to patient search endpoint with v=full\n";
        echo "Response length: " . strlen($result) . " bytes\n";
        
        if (stripos($result, '<html') !== false) {
            echo "WARNING: Response is HTML (expected JSON)\n";
            echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
        } else {
            echo "Response appears to be JSON\n";
            $data = json_decode($result, true);
            if ($data) {
                echo "Decoded JSON structure:\n";
                echo json_encode($data, JSON_PRETTY_PRINT) . "\n\n";
            } else {
                echo "ERROR: Could not decode JSON\n";
                echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
            }
        }
    }
    
    // Test 5: Try search with empty string
    echo "Test 5: Testing patient search with empty string...\n";
    $searchUrl = $url . "/ws/rest/v1/patient?q=&v=full";
    
    $result = @file_get_contents($searchUrl, false, $context);
    if ($result === false) {
        echo "FAILED: Could not connect to $searchUrl\n";
        echo "Error: " . error_get_last()['message'] . "\n\n";
    } else {
        echo "SUCCESS: Connected to patient search with empty string\n";
        echo "Response length: " . strlen($result) . " bytes\n";
        
        if (stripos($result, '<html') !== false) {
            echo "WARNING: Response is HTML (expected JSON)\n";
            echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
        } else {
            echo "Response appears to be JSON\n";
            $data = json_decode($result, true);
            if ($data) {
                echo "Decoded JSON structure:\n";
                echo json_encode($data, JSON_PRETTY_PRINT) . "\n\n";
            } else {
                echo "ERROR: Could not decode JSON\n";
                echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
            }
        }
    }
    
    // Test 6: Try alternative patientsearch endpoint
    echo "Test 6: Testing alternative patientsearch endpoint...\n";
    $searchUrl = $url . "/ws/rest/v1/patientsearch?q=&v=full";
    
    $result = @file_get_contents($searchUrl, false, $context);
    if ($result === false) {
        echo "FAILED: Could not connect to $searchUrl\n";
        echo "Error: " . error_get_last()['message'] . "\n\n";
    } else {
        echo "SUCCESS: Connected to patientsearch endpoint\n";
        echo "Response length: " . strlen($result) . " bytes\n";
        
        if (stripos($result, '<html') !== false) {
            echo "WARNING: Response is HTML (expected JSON)\n";
            echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
        } else {
            echo "Response appears to be JSON\n";
            $data = json_decode($result, true);
            if ($data) {
                echo "Decoded JSON structure:\n";
                echo json_encode($data, JSON_PRETTY_PRINT) . "\n\n";
            } else {
                echo "ERROR: Could not decode JSON\n";
                echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
            }
        }
    }
    
    // Test 7: Try searching for single letter 'a'
    echo "Test 7: Testing patient search with single letter 'a'...\n";
    $searchUrl = $url . "/ws/rest/v1/patient?q=a&v=full";
    
    $result = @file_get_contents($searchUrl, false, $context);
    if ($result === false) {
        echo "FAILED: Could not connect to $searchUrl\n";
        echo "Error: " . error_get_last()['message'] . "\n\n";
    } else {
        echo "SUCCESS: Connected to patient search with 'a'\n";
        echo "Response length: " . strlen($result) . " bytes\n";
        
        if (stripos($result, '<html') !== false) {
            echo "WARNING: Response is HTML (expected JSON)\n";
            echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
        } else {
            echo "Response appears to be JSON\n";
            $data = json_decode($result, true);
            if ($data) {
                echo "Decoded JSON structure:\n";
                echo json_encode($data, JSON_PRETTY_PRINT) . "\n\n";
            } else {
                echo "ERROR: Could not decode JSON\n";
                echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
            }
        }
    }
    
    // Test 8: Check if there are any patients at all using a very broad search
    echo "Test 8: Testing with broad search pattern...\n";
    $searchUrl = $url . "/ws/rest/v1/patient?q=*a*&v=full";
    
    $result = @file_get_contents($searchUrl, false, $context);
    if ($result === false) {
        echo "FAILED: Could not connect to $searchUrl\n";
        echo "Error: " . error_get_last()['message'] . "\n\n";
    } else {
        echo "SUCCESS: Connected to patient search with '*a*'\n";
        echo "Response length: " . strlen($result) . " bytes\n";
        
        if (stripos($result, '<html') !== false) {
            echo "WARNING: Response is HTML (expected JSON)\n";
            echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
        } else {
            echo "Response appears to be JSON\n";
            $data = json_decode($result, true);
            if ($data) {
                echo "Decoded JSON structure:\n";
                echo json_encode($data, JSON_PRETTY_PRINT) . "\n\n";
            } else {
                echo "ERROR: Could not decode JSON\n";
                echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
            }
        }
    }
    
    // Test 9: Try to get programs
    echo "Test 9: Testing programs endpoint...\n";
    $programsUrl = $url . "/ws/rest/v1/program?v=full";
    
    $result = @file_get_contents($programsUrl, false, $context);
    if ($result === false) {
        echo "FAILED: Could not connect to $programsUrl\n";
        echo "Error: " . error_get_last()['message'] . "\n\n";
    } else {
        echo "SUCCESS: Connected to programs endpoint\n";
        echo "Response length: " . strlen($result) . " bytes\n";
        
        if (stripos($result, '<html') !== false) {
            echo "WARNING: Response is HTML (expected JSON)\n";
            echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
        } else {
            echo "Response appears to be JSON\n";
            $data = json_decode($result, true);
            if ($data) {
                echo "Decoded JSON structure:\n";
                echo json_encode($data, JSON_PRETTY_PRINT) . "\n\n";
            } else {
                echo "ERROR: Could not decode JSON\n";
                echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
            }
        }
    }
    
    // Test 10: Try to get program enrollments
    echo "Test 10: Testing program enrollment endpoint...\n";
    $enrollmentUrl = $url . "/ws/rest/v1/programenrollment?v=full";
    
    $result = @file_get_contents($enrollmentUrl, false, $context);
    if ($result === false) {
        echo "FAILED: Could not connect to $enrollmentUrl\n";
        echo "Error: " . error_get_last()['message'] . "\n\n";
    } else {
        echo "SUCCESS: Connected to program enrollment endpoint\n";
        echo "Response length: " . strlen($result) . " bytes\n";
        
        if (stripos($result, '<html') !== false) {
            echo "WARNING: Response is HTML (expected JSON)\n";
            echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
        } else {
            echo "Response appears to be JSON\n";
            $data = json_decode($result, true);
            if ($data) {
                echo "Decoded JSON structure (first 1000 chars):\n";
                echo substr(json_encode($data, JSON_PRETTY_PRINT), 0, 1000) . "\n\n";
                if (isset($data['results'])) {
                    echo "Number of results: " . count($data['results']) . "\n";
                    if (count($data['results']) > 0) {
                        echo "First enrollment structure:\n";
                        echo json_encode($data['results'][0], JSON_PRETTY_PRINT) . "\n\n";
                    }
                }
            } else {
                echo "ERROR: Could not decode JSON\n";
                echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
            }
        }
    }
    
    // Test 11: Try to get program enrollments for HIV Care program
    echo "Test 11: Testing program enrollment endpoint for HIV Care program...\n";
    $hivProgramUuid = '5ea0ebfb-cec3-4cce-9479-58cf2ac5b7fa';
    $enrollmentUrl = $url . "/ws/rest/v1/programenrollment?program=" . $hivProgramUuid . "&v=full&limit=5";
    
    $result = @file_get_contents($enrollmentUrl, false, $context);
    if ($result === false) {
        echo "FAILED: Could not connect to $enrollmentUrl\n";
        echo "Error: " . error_get_last()['message'] . "\n\n";
    } else {
        echo "SUCCESS: Connected to program enrollment endpoint\n";
        echo "Response length: " . strlen($result) . " bytes\n";
        
        if (stripos($result, '<html') !== false) {
            echo "WARNING: Response is HTML (expected JSON)\n";
            echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
        } else {
            echo "Response appears to be JSON\n";
            $data = json_decode($result, true);
            if ($data) {
                echo "Decoded JSON structure:\n";
                echo json_encode($data, JSON_PRETTY_PRINT) . "\n\n";
            } else {
                echo "ERROR: Could not decode JSON\n";
                echo "First 200 chars: " . substr($result, 0, 200) . "\n\n";
            }
        }
    }
    
} else {
    echo "Usage: test_openmrs.php?url=http://192.168.1.15:8080/openmrs&username=charles&password=Admin123\n\n";
    echo "This script will test:\n";
    echo "1. Connection to OpenMRS session endpoint\n";
    echo "2. Connection to OpenMRS patient endpoint\n";
    echo "3. Response format validation\n\n";
    echo "Open this URL in your browser with your credentials to test:\n";
    echo "http://localhost/hie/medisoft/hivcare/db/test_openmrs.php?url=http://192.168.1.15:8080/openmrs&username=charles&password=Admin123\n";
}
