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
function hc($link)
{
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
function td_three($num, $label, $value)
{
    echo '<tr>';
    echo '<th style="width: 5%;">' . $num . '</th>';
    echo '<th style="width: 45%;">' . htmlspecialchars($label) . '</th>';
    echo '<th style="width: 50%;">' . htmlspecialchars($value) . '</th>';
    echo '</tr>';
}

/**
 * Generate 4-column table header
 */
function th_four($col1, $col2, $col3, $col4)
{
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
function th_head($title)
{
    echo '<tr>';
    echo '<th colspan="4" class="text-center bg-info text-white">' . htmlspecialchars($title) . '</th>';
    echo '</tr>';
}

/**
 * Generate last row with 4 columns (for signatures)
 */
function td_last_four($label1, $value1, $label2, $value2)
{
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
function getDiseaseData($link, $from, $to, $diseaseId)
{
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

    // Deaths: Medisoft does not record patient deaths for OPD diagnoses (verified 2026-09-26:
    // no death/outcome column on patients, diag_client or any visit table). The previous query
    // counted diagnosed patients, i.e. it repeated the case count. Report "not recorded" (null).
    $deaths = null;

    return [
        'cases' => $cases,
        'deaths' => $deaths
    ];
}

/**
 * Get disease data by disease name (for diseases not in diags table)
 * This searches for disease names in diagnostic keywords
 */
function getDiseaseDataByName($link, $from, $to, $diseaseName)
{
    if (empty($diseaseName)) {
        return ['cases' => 0, 'deaths' => 0];
    }

    $searchTerm = '%' . $diseaseName . '%';

    /* ===================== CASES ===================== */
    $casesQuery = "
        SELECT COUNT(DISTINCT dc.client_id) AS total_cases
        FROM diag_client dc
        INNER JOIN diags d ON dc.diag_id = d.id
        WHERE (d.english LIKE ? OR d.french LIKE ?)
        AND dc.date BETWEEN ? AND ?
        AND dc.deleted = 0
    ";

    $stmt = mysqli_prepare($link, $casesQuery);
    mysqli_stmt_bind_param(
        $stmt,
        'ssss',
        $searchTerm,
        $searchTerm,
        $from,
        $to
    );
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $cases = 0;
    if ($row = mysqli_fetch_assoc($result)) {
        $cases = (int)$row['total_cases'];
    }
    mysqli_stmt_close($stmt);

    /* Deaths: not recorded in Medisoft for OPD diagnoses — see getDiseaseData(). */
    $deaths = null;

    return [
        'cases' => $cases,
        'deaths' => $deaths
    ];
}


/**
 * Maternal, perinatal and under-5 deaths.
 *
 * The previous versions counted every woman aged 15-49, every newborn and every child under 5
 * in the patients table, ignoring the reporting period. They were not death counts.
 * Until a verified death source is wired in (maternity.maternal_outcome, newborn_details),
 * these return null so the form shows "not recorded" instead of a false number.
 */
function getMaternalDeaths($link, $from = null, $to = null)
{
    return null;
}

function getPerinatalDeaths($link, $from = null, $to = null)
{
    return null;
}

function getUnder5Deaths($link, $from = null, $to = null)
{
    return null;
}

/**
 * SQL expression: patient's age in whole years on the diagnosis date.
 * patients.age is VARCHAR and holds a date of birth (YYYY-MM-DD) at this site, sometimes a plain
 * number of years. Anything else yields NULL (excluded), instead of being compared as a string.
 */
function sqlAgeAtDiagnosis($ageCol = 'p.age', $dateCol = 'dc.date')
{
    return "(CASE
        WHEN $ageCol REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$' AND $ageCol > '1900-01-01'
            THEN TIMESTAMPDIFF(YEAR, STR_TO_DATE($ageCol, '%Y-%m-%d'), $dateCol)
        WHEN $ageCol REGEXP '^[0-9]{1,3}$' THEN CAST($ageCol AS UNSIGNED)
        ELSE NULL END)";
}

/**
 * Get diarrhea cases under 5 years (non-bloody)
 */
function getDiarrheaUnder5($link, $from, $to)
{
    $query = "
        SELECT COUNT(DISTINCT dc.client_id) as total_cases
        FROM diag_client dc
        INNER JOIN diags d ON dc.diag_id = d.id
        INNER JOIN patients p ON dc.client_id = p.patient_id
        WHERE (d.english LIKE '%diarr%' OR d.french LIKE '%diarrh%')
        AND d.english NOT LIKE '%bloody%'
        AND d.french NOT LIKE '%sang%'
        AND " . sqlAgeAtDiagnosis() . " < 5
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
function getSeverePneumoniaUnder5($link, $from, $to)
{
    $query = "
        SELECT COUNT(DISTINCT dc.client_id) as total_cases
        FROM diag_client dc
        INNER JOIN diags d ON dc.diag_id = d.id
        INNER JOIN patients p ON dc.client_id = p.patient_id
        WHERE (d.english LIKE '%pneumonia%' OR d.french LIKE '%pneumonie%')
        AND (d.english LIKE '%severe%' OR d.french LIKE '%grave%' OR d.english LIKE '%sever%')
        AND " . sqlAgeAtDiagnosis() . " < 5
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
function td_four($num, $diseaseName, $from, $to, $searchName = '', $diseaseId = 0)
{
    global $link, $dbh;

    /* 30 Nov 2026: cases come from idsr_weekly_counts.php (real diagnoses + positive malaria tests, OPD criteria).
       The fixed ids passed by weekly.php pointed to other diseases and are no longer used. */
    static $idsr = null;
    if ($idsr === null) {
        require_once __DIR__ . '/idsr_weekly_counts.php';
        try { $idsr = idsr_counts($dbh, $from, $to); }
        catch (Throwable $e) { error_log('IDSR weekly: ' . $e->getMessage()); $idsr = []; }
    }
    $dxList = '';
    if (isset($idsr[$diseaseName])) {
        $data = ['cases' => $idsr[$diseaseName]['cases'], 'deaths' => null];
        $dxList = implode(', ', array_unique($idsr[$diseaseName]['dx']));
        $diseaseId = -1; $searchName = '';
    }

    // Determine search method
    if ($diseaseId === -1) {
        // counted above
    } elseif ($diseaseId > 0) {
        $data = getDiseaseData($link, $from, $to, $diseaseId);
    } elseif (!empty($searchName)) {
        $data = getDiseaseDataByName($link, $from, $to, $searchName);
    } else {
        // Try to find disease by name
        $data = getDiseaseDataByName($link, $from, $to, $diseaseName);
    }

    // Handle special cases
    if ($diseaseId === -1) {
        // counted above
    } elseif ($diseaseName === 'Non bloody Diarrhoea under 5yrs') {
        $cases = getDiarrheaUnder5($link, $from, $to);
        $data = ['cases' => $cases, 'deaths' => null];
    } elseif ($diseaseName === 'Severe pneumonia under 5yrs') {
        $cases = getSeverePneumoniaUnder5($link, $from, $to);
        $data = ['cases' => $cases, 'deaths' => null];
    } elseif ($diseaseName === 'Maternal death') {
        $deaths = getMaternalDeaths($link, $from, $to);
        $data = ['cases' => null, 'deaths' => $deaths];
    } elseif ($diseaseName === 'Perinatal death') {
        $deaths = getPerinatalDeaths($link, $from, $to);
        $data = ['cases' => null, 'deaths' => $deaths];
    } elseif ($diseaseName === 'Under 5 death') {
        $deaths = getUnder5Deaths($link, $from, $to);
        $data = ['cases' => null, 'deaths' => $deaths];
    }

    // Display row. null = not recorded in Medisoft (shown as "–"), never as 0.
    $cell = function ($v) {
        return $v === null
            ? '<td style="width: 20%; text-align: center;" class="nr" title="Not recorded in Medisoft">–</td>'
            : '<td style="width: 20%; text-align: center;"><strong>' . (int) $v . '</strong></td>';
    };
    echo '<tr>';
    echo '<td style="width: 5%;">' . htmlspecialchars($num) . '</td>';
    echo '<td style="width: 55%;"' . ($dxList !== '' ? ' title="Medisoft diagnoses counted: ' . htmlspecialchars($dxList) . '"' : '') . '>' . htmlspecialchars($diseaseName) . '</td>';
    echo $cell($data['cases']);
    echo $cell($data['deaths']);
    echo '</tr>';
}

/**
 * Get all available diseases from the database
 * This helps you map disease IDs correctly
 */
function listAllDiseases($link)
{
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
function findDiseaseId($link, $keywords)
{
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