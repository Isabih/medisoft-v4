<?php
/**
 * IDSR Disease Mapping Configuration
 * This file maps IDSR disease names to your database disease IDs
 * 
 * HOW TO USE:
 * 1. Run listAllDiseases($link) once to see all your disease IDs
 * 2. Update the IDs below to match your database
 * 3. For diseases not in your database, keep ID as 0
 */

// ============================================================================
// DISEASE ID MAPPING
// ============================================================================

// PRIORITY DISEASES (First table)
define('DISEASE_FLU', 3);                    // Upper Respiratory Tract Infection
define('DISEASE_DIARRHEA_UNDER5', 0);        // Not in database - calculated separately
define('DISEASE_SIMPLE_MALARIA', 4);         // Simple malaria Adult
define('DISEASE_SEVERE_PNEUMONIA', 0);       // Not in database - calculated separately
define('DISEASE_BRUCELLOSIS', 0);            // Search by name
define('DISEASE_COVID19', 0);                // Search by name
define('DISEASE_RABIES_EXPOSURE', 0);        // Search by name
define('DISEASE_TRYPANOSOMIASIS', 0);        // Search by name

// IMMEDIATE REPORTABLE DISEASES (Second table)
define('DISEASE_EBOLA', 0);
define('DISEASE_MARBURG', 0);
define('DISEASE_CRIMEAN_CONGO', 0);
define('DISEASE_LASSA_FEVER', 0);
define('DISEASE_ANTHRAX', 0);
define('DISEASE_BACTERIAL_MENINGITIS', 45);  // Update with your meningitis ID
define('DISEASE_CHIKUNGUNYA', 0);
define('DISEASE_CHOLERA', 0);
define('DISEASE_DENGUE', 0);
define('DISEASE_BLOODY_DIARRHEA', 0);
define('DISEASE_GUINEA_WORM', 0);
define('DISEASE_TYPHUS', 0);
define('DISEASE_FOODBORNE', 0);
define('DISEASE_INFLUENZA_NEW', 0);
define('DISEASE_HUMAN_RABIES', 0);
define('DISEASE_MEASLES', 0);
define('DISEASE_NEONATAL_TETANUS', 0);
define('DISEASE_PLAGUE', 0);
define('DISEASE_RIFT_VALLEY', 0);
define('DISEASE_RUBELLA', 0);
define('DISEASE_SARI', 0);
define('DISEASE_SARS', 0);
define('DISEASE_SEVERE_MALARIA', 7);         // Update with your severe malaria ID
define('DISEASE_SMALLPOX', 0);
define('DISEASE_SNAKE_BITE', 0);
define('DISEASE_TYPHOID', 0);
define('DISEASE_YELLOW_FEVER', 0);
define('DISEASE_ZIKA', 0);

// ============================================================================
// AUTO-DISCOVERY HELPER
// ============================================================================

/**
 * Automatically find and suggest disease IDs
 * Call this function once to help map your diseases
 */
function autoDiscoverDiseases($link) {
    $diseaseMap = [
        'Flu/Respiratory' => ['flu', 'respiratory', 'URTI', 'grippe'],
        'Malaria (Simple)' => ['malaria', 'simple malaria', 'paludisme simple'],
        'Malaria (Severe)' => ['severe malaria', 'complicated malaria', 'paludisme grave'],
        'Meningitis' => ['meningitis', 'méningite'],
        'Pneumonia' => ['pneumonia', 'pneumonie'],
        'Diarrhea' => ['diarrhea', 'diarrhoea', 'diarrhée'],
        'COVID-19' => ['covid', 'coronavirus', 'sars-cov'],
        'Measles' => ['measles', 'rougeole'],
        'Cholera' => ['cholera', 'choléra'],
        'Typhoid' => ['typhoid', 'typhoïde'],
        'Brucellosis' => ['brucellosis', 'brucellose'],
        'Rabies' => ['rabies', 'rage'],
        'Tetanus' => ['tetanus', 'tétanos'],
    ];
    
    echo '<div class="alert alert-warning">';
    echo '<h3>Disease ID Discovery Tool</h3>';
    echo '<p>Use these IDs in your configuration:</p>';
    echo '<table class="table table-bordered table-sm">';
    echo '<tr><th>Disease Category</th><th>Found ID</th><th>Disease Name</th></tr>';
    
    foreach ($diseaseMap as $category => $keywords) {
        $id = findDiseaseId($link, $keywords);
        $color = $id > 0 ? 'success' : 'danger';
        $status = $id > 0 ? "ID: $id" : "Not Found";
        
        echo '<tr class="table-' . $color . '">';
        echo '<td><strong>' . htmlspecialchars($category) . '</strong></td>';
        echo '<td><strong>' . $status . '</strong></td>';
        
        if ($id > 0) {
            $query = "SELECT english FROM diags WHERE id = $id";
            $result = mysqli_query($link, $query);
            if ($row = mysqli_fetch_assoc($result)) {
                echo '<td>' . htmlspecialchars($row['english']) . '</td>';
            }
        } else {
            echo '<td>-</td>';
        }
        echo '</tr>';
    }
    
    echo '</table>';
    echo '<p class="mt-3"><strong>Instructions:</strong></p>';
    echo '<ol>';
    echo '<li>Copy the IDs shown above</li>';
    echo '<li>Update the define() statements in sections/manage_weekly.php</li>';
    echo '<li>Refresh the page to see real data</li>';
    echo '</ol>';
    echo '</div>';
}

// ============================================================================
// ENHANCED REPORTING FUNCTIONS
// ============================================================================

/**
 * Generate comprehensive disease report with all data
 */
function generateDiseaseReport($link, $from, $to, $diseaseName, $diseaseId, $searchKeywords = []) {
    // Try multiple methods to find data
    $data = ['cases' => 0, 'deaths' => 0, 'method' => 'none'];
    
    // Method 1: Direct ID lookup
    if ($diseaseId > 0) {
        $result = getDiseaseData($link, $from, $to, $diseaseId);
        if ($result['cases'] > 0 || $result['deaths'] > 0) {
            $data = $result;
            $data['method'] = 'id';
            return $data;
        }
    }
    
    // Method 2: Search by keywords
    if (!empty($searchKeywords)) {
        foreach ($searchKeywords as $keyword) {
            $result = getDiseaseDataByName($link, $from, $to, $keyword);
            if ($result['cases'] > 0 || $result['deaths'] > 0) {
                $data['cases'] += $result['cases'];
                $data['deaths'] += $result['deaths'];
                $data['method'] = 'keyword';
            }
        }
        if ($data['cases'] > 0 || $data['deaths'] > 0) {
            return $data;
        }
    }
    
    // Method 3: Search by disease name
    $result = getDiseaseDataByName($link, $from, $to, $diseaseName);
    if ($result['cases'] > 0 || $result['deaths'] > 0) {
        $data = $result;
        $data['method'] = 'name';
        return $data;
    }
    
    return $data;
}

/**
 * Enhanced td_four with better data retrieval
 */
function td_four_enhanced($num, $diseaseName, $from, $to, $diseaseId, $searchKeywords = []) {
    global $link;
    
    $data = generateDiseaseReport($link, $from, $to, $diseaseName, $diseaseId, $searchKeywords);
    
    // Add visual indicator if data found
    $indicator = '';
    if ($data['cases'] > 0 || $data['deaths'] > 0) {
        $indicator = ' <span class="badge badge-success">✓</span>';
    }
    
    echo '<tr>';
    echo '<td style="width: 5%;">' . htmlspecialchars($num) . '</td>';
    echo '<td style="width: 55%;">' . htmlspecialchars($diseaseName) . $indicator . '</td>';
    echo '<td style="width: 20%; text-align: center;"><strong>' . $data['cases'] . '</strong></td>';
    echo '<td style="width: 20%; text-align: center;"><strong>' . $data['deaths'] . '</strong></td>';
    echo '</tr>';
}

/**
 * Get weekly summary statistics
 */
function getWeeklySummary($link, $from, $to) {
    $summary = [
        'total_consultations' => 0,
        'total_cases' => 0,
        'total_deaths' => 0,
        'unique_patients' => 0,
        'priority_diseases' => 0,
        'reportable_diseases' => 0
    ];
    
    // Total consultations
    $query = "
        SELECT COUNT(*) as total
        FROM orders
        WHERE type = 'consultation'
        AND date BETWEEN ? AND ?
        AND deleted = 0
    ";
    $stmt = mysqli_prepare($link, $query);
    mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($result)) {
        $summary['total_consultations'] = (int)$row['total'];
    }
    mysqli_stmt_close($stmt);
    
    // Total unique patients with diagnoses
    $query = "
        SELECT COUNT(DISTINCT client_id) as total
        FROM diag_client
        WHERE date BETWEEN ? AND ?
        AND deleted = 0
    ";
    $stmt = mysqli_prepare($link, $query);
    mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($result)) {
        $summary['unique_patients'] = (int)$row['total'];
        $summary['total_cases'] = (int)$row['total'];
    }
    mysqli_stmt_close($stmt);
    
    // Total deaths
    $query = "
        SELECT COUNT(*) as total
        FROM patients
        WHERE (status = 'deceased' OR status = 'dead' OR death_date IS NOT NULL)
        AND death_date BETWEEN ? AND ?
    ";
    $stmt = mysqli_prepare($link, $query);
    mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($result)) {
        $summary['total_deaths'] = (int)$row['total'];
    }
    mysqli_stmt_close($stmt);
    
    return $summary;
}

/**
 * Display weekly summary at the top
 */
function displayWeeklySummary($link, $from, $to) {
    $summary = getWeeklySummary($link, $from, $to);
    
    echo '<div class="row mb-3">';
    echo '<div class="col-md-12">';
    echo '<div class="alert alert-info">';
    echo '<h4>Weekly Summary (' . date('d M Y', strtotime($from)) . ' - ' . date('d M Y', strtotime($to)) . ')</h4>';
    echo '<div class="row">';
    
    echo '<div class="col-md-3">';
    echo '<div class="card bg-primary text-white">';
    echo '<div class="card-body text-center">';
    echo '<h2>' . $summary['total_consultations'] . '</h2>';
    echo '<p>Total Consultations</p>';
    echo '</div></div></div>';
    
    echo '<div class="col-md-3">';
    echo '<div class="card bg-success text-white">';
    echo '<div class="card-body text-center">';
    echo '<h2>' . $summary['unique_patients'] . '</h2>';
    echo '<p>Unique Patients</p>';
    echo '</div></div></div>';
    
    echo '<div class="col-md-3">';
    echo '<div class="card bg-warning text-white">';
    echo '<div class="card-body text-center">';
    echo '<h2>' . $summary['total_cases'] . '</h2>';
    echo '<p>Total Cases</p>';
    echo '</div></div></div>';
    
    echo '<div class="col-md-3">';
    echo '<div class="card bg-danger text-white">';
    echo '<div class="card-body text-center">';
    echo '<h2>' . $summary['total_deaths'] . '</h2>';
    echo '<p>Total Deaths</p>';
    echo '</div></div></div>';
    
    echo '</div>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
}
?>