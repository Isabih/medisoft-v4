<?php
header('Content-Type: application/json');

$level = $_GET['level'] ?? 'province';
$parent = $_GET['parent'] ?? null;

try {
    // Load Rwanda address data from JSON
    $jsonFile = __DIR__ . '/includes/locations.json';
    if (!file_exists($jsonFile)) {
        throw new Exception('Locations file not found');
    }
    
    $jsonData = file_get_contents($jsonFile);
    $addressData = json_decode($jsonData, true);
    
    if (!$addressData || !isset($addressData['provinces'])) {
        throw new Exception('Invalid locations data');
    }
    
    $result = [];
    
    switch ($level) {
        case 'province':
            // Return provinces
            foreach ($addressData['provinces'] as $province) {
                $result[] = [
                    'id' => $province['name'],
                    'name' => $province['name']
                ];
            }
            break;
            
        case 'district':
            // Return districts for a province
            if ($parent) {
                foreach ($addressData['provinces'] as $province) {
                    if ($province['name'] === $parent) {
                        foreach ($province['districts'] as $district) {
                            $result[] = [
                                'id' => $parent . '|' . $district['name'],
                                'name' => $district['name'],
                                'parent' => $parent
                            ];
                        }
                        break;
                    }
                }
            }
            break;
            
        case 'sector':
            // Return sectors for a district
            if ($parent) {
                $parts = explode('|', $parent);
                if (count($parts) == 2) {
                    $provinceName = $parts[0];
                    $districtName = $parts[1];
                    
                    foreach ($addressData['provinces'] as $province) {
                        if ($province['name'] === $provinceName) {
                            foreach ($province['districts'] as $district) {
                                if ($district['name'] === $districtName) {
                                    foreach ($district['sectors'] as $sector) {
                                        $result[] = [
                                            'id' => $parent . '|' . $sector['name'],
                                            'name' => $sector['name'],
                                            'parent' => $parent
                                        ];
                                    }
                                    break 2;
                                }
                            }
                        }
                    }
                }
            }
            break;
            
        case 'cell':
            // Return cells for a sector
            if ($parent) {
                $parts = explode('|', $parent);
                if (count($parts) == 3) {
                    $provinceName = $parts[0];
                    $districtName = $parts[1];
                    $sectorName = $parts[2];
                    
                    foreach ($addressData['provinces'] as $province) {
                        if ($province['name'] === $provinceName) {
                            foreach ($province['districts'] as $district) {
                                if ($district['name'] === $districtName) {
                                    foreach ($district['sectors'] as $sector) {
                                        if ($sector['name'] === $sectorName) {
                                            foreach ($sector['cells'] as $cell) {
                                                $result[] = [
                                                    'id' => $parent . '|' . $cell['name'],
                                                    'name' => $cell['name'],
                                                    'parent' => $parent
                                                ];
                                            }
                                            break 3;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
            break;
            
        case 'village':
            // Return villages for a cell
            if ($parent) {
                $parts = explode('|', $parent);
                if (count($parts) == 4) {
                    $provinceName = $parts[0];
                    $districtName = $parts[1];
                    $sectorName = $parts[2];
                    $cellName = $parts[3];
                    
                    foreach ($addressData['provinces'] as $province) {
                        if ($province['name'] === $provinceName) {
                            foreach ($province['districts'] as $district) {
                                if ($district['name'] === $districtName) {
                                    foreach ($district['sectors'] as $sector) {
                                        if ($sector['name'] === $sectorName) {
                                            foreach ($sector['cells'] as $cell) {
                                                if ($cell['name'] === $cellName) {
                                                    foreach ($cell['villages'] as $village) {
                                                        $result[] = [
                                                            'id' => $parent . '|' . $village['name'],
                                                            'name' => $village['name'],
                                                            'parent' => $parent
                                                        ];
                                                    }
                                                    break 4;
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
            break;
    }
    
    echo json_encode([
        'success' => true,
        'data' => $result
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
