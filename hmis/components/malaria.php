<?php

/**
 * Section III: Malaria
 * Uses /app/api/hmis/malaria.php to populate Under 5 yrs and >=5 yrs columns.
 */

// Get selected month from POST (form) or GET (direct URL)
$selectedMonth = $_POST['period'] ?? $_GET['month'] ?? null;
$selectedMonth = trim($selectedMonth, "\"' ");

// Build API URL
$apiUrl = BASE_URL . "app/api/hmis/malaria.php";
if ($selectedMonth) {
    $apiUrl .= "?month=" . urlencode($selectedMonth);
}

// Fetch API
$apiResponse = @file_get_contents($apiUrl);
$malariaData = [];

if ($apiResponse !== false) {
    $json = json_decode($apiResponse, true);
    if (
        is_array($json)
        && isset($json['status']) && $json['status'] === 'success'
        && isset($json['malaria']) && is_array($json['malaria'])
    ) {
        $malariaData = $json['malaria'];
    }
}

// Helper to get a specific field for a given ID
function malaria_val(array $data, string $id, string $field): int
{
    return isset($data[$id][$field]) ? (int)$data[$id][$field] : 0;
}
?>

<!-- Section III: Malaria -->
<table>
    <tr>
        <th colspan="4" class="section-title">III. Malaria</th>
    </tr>
    <tr>
        <td></td>
        <td></td>
        <td>Under 5 yrs</td>
        <td>&gt;= 5 yrs</td>
    </tr>

    <!-- a) Simple Malaria (header row) -->
    <tr>
        <td>a</td>
        <td>Simple Malaria / Paludisme simple</td>
        <td></td>
        <td></td>
    </tr>

    <!-- 1. All fever cases received (ID: 16) -->
    <tr>
        <td>1</td>
        <td>All fever cases received / Tous les cas de fièvre reçus</td>
        <td><?php echo malaria_val($malariaData, '16', 'u5'); ?></td>
        <td><?php echo malaria_val($malariaData, '16', 'o5'); ?></td>
    </tr>

    <!-- 2. Simple Malaria not in Pregnancy (ID: 343) -->
    <tr>
        <td>2</td>
        <td>
            Simple Malaria not in Pregnancy (exclude post-partum) /
            Paludisme simple hormis les femmes enceintes et après l'accouchement
        </td>
        <td><?php echo malaria_val($malariaData, '343', 'u5'); ?></td>
        <td><?php echo malaria_val($malariaData, '343', 'o5'); ?></td>
    </tr>

    <!-- 3. Simple Malaria in Pregnancy (ID: 342) -->
    <tr>
        <td>3</td>
        <td>Simple Malaria in Pregnancy / Paludisme simple sur la grossesse</td>
        <td><?php echo malaria_val($malariaData, '342', 'u5'); ?></td>
        <td><?php echo malaria_val($malariaData, '342', 'o5'); ?></td>
    </tr>

    <!-- 4. Simple Malaria in post-partum (ID: 341) -->
    <tr>
        <td>4</td>
        <td>
            Simple Malaria in post-partum (within 42 days after delivery) /
            Paludisme simple durant la période du postpartum dans les 42 jours après accouchement
        </td>
        <td><?php echo malaria_val($malariaData, '341', 'u5'); ?></td>
        <td><?php echo malaria_val($malariaData, '341', 'o5'); ?></td>
    </tr>

    <!-- 5. Simple Malaria with Minor Digestive Symptoms, not in Pregnancy (ID: 344) -->
    <tr>
        <td>5</td>
        <td>
            Simple Malaria with Minor Digestive Symptoms (not in Pregnancy) /
            Paludisme simple avec troubles digestifs mineurs (exclure paludisme sur la grossesse)
        </td>
        <td><?php echo malaria_val($malariaData, '344', 'u5'); ?></td>
        <td><?php echo malaria_val($malariaData, '344', 'o5'); ?></td>
    </tr>

    <!-- 6. Simple Malaria with Minor Digestive Symptoms in Pregnancy (ID: 345) -->
    <tr>
        <td>6</td>
        <td>
            Simple Malaria with Minor Digestive Symptoms in Pregnancy /
            Paludisme simple avec troubles digestifs mineurs sur la grossesse
        </td>
        <td><?php echo malaria_val($malariaData, '345', 'u5'); ?></td>
        <td><?php echo malaria_val($malariaData, '345', 'o5'); ?></td>
    </tr>

    <!-- 7. Simple Malaria with Minor Digestive Symptoms in post-partum (ID: 346) -->
    <tr>
        <td>7</td>
        <td>
            Simple Malaria with Minor Digestive Symptoms in post-partum
            (within 42 days after delivery) /
            Paludisme simple avec troubles digestifs mineurs en postpartum
            (dans les 42 jours après accouchement)
        </td>
        <td><?php echo malaria_val($malariaData, '346', 'u5'); ?></td>
        <td><?php echo malaria_val($malariaData, '346', 'o5'); ?></td>
    </tr>

    <!-- b) Severe Malaria (header – left for later mapping) -->
    <tr>
        <td>b</td>
        <td>Severe Malaria</td>
        <td></td>
        <td></td>
    </tr>

    <!-- 8. Severe Malaria Referred to upper level (no ID mapped yet) -->
    <tr>
        <td>8</td>
        <td>Severe Malaria Referred to upper level / Paludisme sévère référés au niveau supérieur</td>
        <td></td>
        <td></td>
    </tr>

    <!-- c) Treatment (headers – to be mapped to treatment indicators later if needed) -->
    <tr>
        <td>c</td>
        <td>Treatment</td>
        <td></td>
        <td></td>
    </tr>
    <tr>
        <td>1</td>
        <td>Number of persons who received first line treatment with ACTs (Total)</td>
        <td></td>
        <td></td>
    </tr>
    <tr>
        <td>2</td>
        <td>Number of persons who received first line treatment with Quinine (Total)</td>
        <td></td>
        <td></td>
    </tr>
    <tr>
        <td>3</td>
        <td>Number of persons who were treated with Artesunate (Total)</td>
        <td></td>
        <td></td>
    </tr>
</table>

<!-- Malaria Cases Summary (still placeholder – to be wired to a dedicated endpoint later) -->
<table>
    <tr>
        <th rowspan="2">d</th>
        <th rowspan="2" align="left">Malaria cases Summary</th>
        <th colspan="2" style="text-align:center;">Under 5 yrs</th>
        <th colspan="2" style="text-align:center;">&gt;= 5 Yrs</th>
    </tr>
    <tr>
        <th>Male</th>
        <th>Female</th>
        <th>Male</th>
        <th>Female</th>
    </tr>
    <tr>
        <td rowspan="2">1</td>
        <td rowspan="2" align="left">Malaria cases received in OPD</td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
    </tr>
</table>
