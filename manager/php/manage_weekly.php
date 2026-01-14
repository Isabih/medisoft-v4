<?php
/**
 * IDSR Weekly Reporting System
 * Functions to retrieve real-time disease data for weekly reports
 */

// ============================================================================
// DATABASE CONNECTION FUNCTIONS
// ============================================================================

/**
 * Get health center name
 */
function hc($link) {
    $query = "SELECT hc FROM address LIMIT 1";
    $result = mysqli_query($link, $query);
    if ($result && $row = mysqli_fetch_assoc($result)) {
        return strtoupper($row['hc']);
    }
    return 'N/A';
}

// ============================================================================
// HTML TABLE GENERATION FUNCTIONS
// ============================================================================

/**
 * Generate 3-column table row
 */
function td_three($num, $label, $value) {
    echo '<tr>';
    echo '<th style="width: 5%;">' . $num . '</th>';
    echo '<th style="width: 45%;">' . htmlspecialchars($label) . '</th>';
    echo '<th style="width: 50%;">' . htmlspecialchars($value) . '</th>';
    echo '</tr>';
}

/**
 * Generate 4-column table header
 */
function th_four($col1, $col2, $col3, $col4) {
    echo '<tr>';
    echo '<th style="width: 5%;">' . htmlspecialchars($col1) . '</th>';
    echo '<th style="width: 55%;">' . htmlspecialchars($col2) . '</th>';
    echo '<th style="width: 20%;">' . htmlspecialchars($col3) . '</th>';
    echo '<th style="width: 20%;">' . htmlspecialchars($col4) . '</th>';
    echo '</tr>';
}

/**
 * Generate section header
 */
function th_head($title) {
    echo '<tr>';
    echo '<th colspan="4" class="text-center bg-info text-white">' . htmlspecialchars($title) . '</th>';
    echo '</tr>';
}

/**
 * Generate last row with 4 columns (for signatures)
 */
function td_last_four($label1, $value1, $label2, $value2) {
    echo '<tr>';
    echo '<th style="width: 25%;">' . htmlspecialchars($label1) . '</th>';
    echo '<th style="width: 25%;">' . htmlspecialchars($value1) . '</th>';
    echo '<th style="width: 25%;">' . htmlspecialchars($label2) . '</th>';
    echo '<th style="width: 25%;">' . htmlspecialchars($value2) . '</th>';
    echo '</tr>';
}

// ============================================================================
// DATA RETRIEVAL FUNCTIONS
// ============================================================================

/**
 * Get disease cases and deaths for a specific disease and date range
 * 
 * @param mysqli $link Database connection
 * @param string $from Start date (Y-m-d)
 * @param string $to End date (Y-m-d)
 * @param int $diseaseId Disease ID from diags table
 * @return array ['cases' => int, 'deaths' => int]
 */
function getDiseaseData($link, $from, $to, $diseaseId) {
    if ($diseaseId == 0) {
        return ['cases' => 0, 'deaths' => 0];
    }
    
    // Get total cases
    $casesQuery = "
        SELECT COUNT(DISTINCT dc.client_id) as total_cases
        FROM diag_client dc
        WHERE dc.diag_id = ?
        AND dc.date BETWEEN ? AND ?
        AND dc.deleted = 0
    ";
    
    $stmt = mysqli_prepare($link, $casesQuery);
    mysqli_stmt_bind_param($stmt, 'iss', $diseaseId, $from, $to);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $cases = 0;
    
    if ($row = mysqli_fetch_assoc($result)) {
        $cases = (int)$row['total_cases'];
    }
    mysqli_stmt_close($stmt);
    
    // Get deaths for this disease
    // Assuming you have a deaths table or a status field in patients table
    $deathsQuery = "
        SELECT COUNT(DISTINCT dc.client_id) as total_deaths
        FROM diag_client dc
        INNER JOIN patients p ON dc.client_id = p.patient_id
        WHERE dc.diag_id = ?
        AND dc.date BETWEEN ? AND ?
        AND dc.deleted = 0
        AND (p.status = 'deceased' OR p.status = 'dead' OR p.death_date IS NOT NULL)
    ";
    
    $stmt = mysqli_prepare($link, $deathsQuery);
    mysqli_stmt_bind_param($stmt, 'iss', $diseaseId, $from, $to);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $deaths = 0;
    
    if ($row = mysqli_fetch_assoc($result)) {
        $deaths = (int)$row['total_deaths'];
    }
    mysqli_stmt_close($stmt);
    
    return [
        'cases' => $cases,
        'deaths' => $deaths
    ];
}

/**
 * Get disease data by disease name (for diseases not in diags table)
 * This searches for disease names in diagnostic keywords
 */
function getDiseaseDataByName($link, $from, $to, $diseaseName) {
    if (empty($diseaseName)) {
        return ['cases' => 0, 'deaths' => 0];
    }
    
    // Get cases by searching disease name
    $casesQuery = "
        SELECT COUNT(DISTINCT dc.client_id) as total_cases
        FROM diag_client dc
        INNER JOIN diags d ON dc.diag_id = d.id
        WHERE (d.english LIKE ? OR d.french LIKE ? OR d.kiny LIKE ?)
        AND dc.date BETWEEN ? AND ?
        AND dc.deleted = 0
    ";
    
    $searchTerm = '%' . $diseaseName . '%';
    $stmt = mysqli_prepare($link, $casesQuery);
    mysqli_stmt_bind_param($stmt, 'sssss', $searchTerm, $searchTerm, $searchTerm, $from, $to);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $cases = 0;
    
    if ($row = mysqli_fetch_assoc($result)) {
        $cases = (int)$row['total_cases'];
    }
    mysqli_stmt_close($stmt);
    
    // Get deaths
    $deathsQuery = "
        SELECT COUNT(DISTINCT dc.client_id) as total_deaths
        FROM diag_client dc
        INNER JOIN diags d ON dc.diag_id = d.id
        INNER JOIN patients p ON dc.client_id = p.patient_id
        WHERE (d.english LIKE ? OR d.french LIKE ? OR d.kiny LIKE ?)
        AND dc.date BETWEEN ? AND ?
        AND dc.deleted = 0
        AND (p.status = 'deceased' OR p.status = 'dead' OR p.death_date IS NOT NULL)
    ";
    
    $stmt = mysqli_prepare($link, $deathsQuery);
    mysqli_stmt_bind_param($stmt, 'sssss', $searchTerm, $searchTerm, $searchTerm, $from, $to);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $deaths = 0;
    
    if ($row = mysqli_fetch_assoc($result)) {
        $deaths = (int)$row['total_deaths'];
    }
    mysqli_stmt_close($stmt);
    
    return [
        'cases' => $cases,
        'deaths' => $deaths
    ];
}

/**
 * Get maternal deaths
 */
function getMaternalDeaths($link, $from, $to) {
    $query = "
        SELECT COUNT(DISTINCT p.patient_id) as total_deaths
        FROM patients p
        WHERE p.sex = 2
        AND p.age BETWEEN 15 AND 49
        AND (p.status = 'deceased' OR p.status = 'dead' OR p.death_date IS NOT NULL)
        AND p.death_date BETWEEN ? AND ?
    ";
    
    $stmt = mysqli_prepare($link, $query);
    mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        return (int)$row['total_deaths'];
    }
    
    mysqli_stmt_close($stmt);
    return 0;
}

/**
 * Get perinatal deaths (newborns 0-7 days)
 */
function getPerinatalDeaths($link, $from, $to) {
    $query = "
        SELECT COUNT(DISTINCT p.patient_id) as total_deaths
        FROM patients p
        WHERE p.age <= 0.02 
        AND (p.status = 'deceased' OR p.status = 'dead' OR p.death_date IS NOT NULL)
        AND p.death_date BETWEEN ? AND ?
    ";
    
    $stmt = mysqli_prepare($link, $query);
    mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        return (int)$row['total_deaths'];
    }
    
    mysqli_stmt_close($stmt);
    return 0;
}

/**
 * Get under-5 deaths
 */
function getUnder5Deaths($link, $from, $to) {
    $query = "
        SELECT COUNT(DISTINCT p.patient_id) as total_deaths
        FROM patients p
        WHERE p.age < 5
        AND (p.status = 'deceased' OR p.status = 'dead' OR p.death_date IS NOT NULL)
        AND p.death_date BETWEEN ? AND ?
    ";
    
    $stmt = mysqli_prepare($link, $query);
    mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        return (int)$row['total_deaths'];
    }
    
    mysqli_stmt_close($stmt);
    return 0;
}

/**
 * Get diarrhea cases under 5 years (non-bloody)
 */
function getDiarrheaUnder5($link, $from, $to) {
    $query = "
        SELECT COUNT(DISTINCT dc.client_id) as total_cases
        FROM diag_client dc
        INNER JOIN diags d ON dc.diag_id = d.id
        INNER JOIN patients p ON dc.client_id = p.patient_id
        WHERE (d.english LIKE '%diarr%' OR d.french LIKE '%diarrh%')
        AND d.english NOT LIKE '%bloody%'
        AND d.french NOT LIKE '%sang%'
        AND p.age < 5
        AND dc.date BETWEEN ? AND ?
        AND dc.deleted = 0
    ";
    
    $stmt = mysqli_prepare($link, $query);
    mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $cases = 0;
    if ($row = mysqli_fetch_assoc($result)) {
        $cases = (int)$row['total_cases'];
    }
    
    mysqli_stmt_close($stmt);
    return $cases;
}

/**
 * Get severe pneumonia under 5 years
 */
function getSeverePneumoniaUnder5($link, $from, $to) {
    $query = "
        SELECT COUNT(DISTINCT dc.client_id) as total_cases
        FROM diag_client dc
        INNER JOIN diags d ON dc.diag_id = d.id
        INNER JOIN patients p ON dc.client_id = p.patient_id
        WHERE (d.english LIKE '%pneumonia%' OR d.french LIKE '%pneumonie%')
        AND (d.english LIKE '%severe%' OR d.french LIKE '%grave%' OR d.english LIKE '%sever%')
        AND p.age < 5
        AND dc.date BETWEEN ? AND ?
        AND dc.deleted = 0
    ";
    
    $stmt = mysqli_prepare($link, $query);
    mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $cases = 0;
    if ($row = mysqli_fetch_assoc($result)) {
        $cases = (int)$row['total_cases'];
    }
    
    mysqli_stmt_close($stmt);
    return $cases;
}

// ============================================================================
// MAIN DISPLAY FUNCTION
// ============================================================================

/**
 * Generate table row with disease data
 * 
 * @param string|int $num Row number
 * @param string $diseaseName Disease name to display
 * @param string $from Start date
 * @param string $to End date
 * @param string $searchName Disease name for search (if different from display name)
 * @param int $diseaseId Disease ID (0 if not in database)
 */
function td_four($num, $diseaseName, $from, $to, $searchName = '', $diseaseId = 0) {
    global $link;
    
    // Determine search method
    if ($diseaseId > 0) {
        $data = getDiseaseData($link, $from, $to, $diseaseId);
    } elseif (!empty($searchName)) {
        $data = getDiseaseDataByName($link, $from, $to, $searchName);
    } else {
        // Try to find disease by name
        $data = getDiseaseDataByName($link, $from, $to, $diseaseName);
    }
    
    // Handle special cases
    if ($diseaseName === 'Non bloody Diarrhoea under 5yrs') {
        $cases = getDiarrheaUnder5($link, $from, $to);
        $data = ['cases' => $cases, 'deaths' => 0];
    } elseif ($diseaseName === 'Severe pneumonia under 5yrs') {
        $cases = getSeverePneumoniaUnder5($link, $from, $to);
        $data = ['cases' => $cases, 'deaths' => 0];
    } elseif ($diseaseName === 'Maternal death') {
        $deaths = getMaternalDeaths($link, $from, $to);
        $data = ['cases' => 0, 'deaths' => $deaths];
    } elseif ($diseaseName === 'Perinatal death') {
        $deaths = getPerinatalDeaths($link, $from, $to);
        $data = ['cases' => 0, 'deaths' => $deaths];
    } elseif ($diseaseName === 'Under 5 death') {
        $deaths = getUnder5Deaths($link, $from, $to);
        $data = ['cases' => 0, 'deaths' => $deaths];
    }
    
    // Display row
    echo '<tr>';
    echo '<td style="width: 5%;">' . htmlspecialchars($num) . '</td>';
    echo '<td style="width: 55%;">' . htmlspecialchars($diseaseName) . '</td>';
    echo '<td style="width: 20%; text-align: center;"><strong>' . $data['cases'] . '</strong></td>';
    echo '<td style="width: 20%; text-align: center;"><strong>' . $data['deaths'] . '</strong></td>';
    echo '</tr>';
}

/**
 * Get all available diseases from the database
 * This helps you map disease IDs correctly
 */
function listAllDiseases($link) {
    $query = "SELECT id, english, french, kiny FROM diags ORDER BY english";
    $result = mysqli_query($link, $query);
    
    echo '<div class="alert alert-info">';
    echo '<h4>Available Diseases in Database:</h4>';
    echo '<table class="table table-sm">';
    echo '<tr><th>ID</th><th>English</th><th>French</th><th>Kinyarwanda</th></tr>';
    
    while ($row = mysqli_fetch_assoc($result)) {
        echo '<tr>';
        echo '<td>' . $row['id'] . '</td>';
        echo '<td>' . htmlspecialchars($row['english']) . '</td>';
        echo '<td>' . htmlspecialchars($row['french']) . '</td>';
        echo '<td>' . htmlspecialchars($row['kiny']) . '</td>';
        echo '</tr>';
    }
    
    echo '</table>';
    echo '</div>';
}

// ============================================================================
// DISEASE ID MAPPING
// ============================================================================

/**
 * Get disease ID by searching for keywords
 * This helps automatically find disease IDs
 */
function findDiseaseId($link, $keywords) {
    $conditions = [];
    $params = [];
    
    foreach ($keywords as $keyword) {
        $conditions[] = "(english LIKE ? OR french LIKE ? OR kiny LIKE ?)";
        $searchTerm = '%' . $keyword . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $query = "SELECT id, english FROM diags WHERE " . implode(' OR ', $conditions) . " LIMIT 1";
    $stmt = mysqli_prepare($link, $query);
    
    // Bind parameters dynamically
    $types = str_repeat('s', count($params));
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        mysqli_stmt_close($stmt);
        return $row['id'];
    }
    
    mysqli_stmt_close($stmt);
    return 0;
}
?>