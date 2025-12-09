<?php
/**
 * Outpatient Component
 * Dynamically retrieves Outpatient section from HMIS API.
 */

// Get selected month from POST/GET
$selectedMonth = $_POST['period'] ?? $_GET['month'] ?? null;
$selectedMonth = trim($selectedMonth, "\"' ");

// Build API endpoint URL
$apiUrl = "http://localhost/hie/medisoft/app/api/hmis/outpatient.php";
if ($selectedMonth) {
    $apiUrl .= "?month=" . urlencode($selectedMonth);
}

// Request API
$apiResponse = @file_get_contents($apiUrl);
$data = null;

if ($apiResponse !== false) {
    $json = json_decode($apiResponse, true);
    if (isset($json['status']) && $json['status'] === 'success') {
        $data = $json['outpatient'] ?? null;
    }
}

// Fallback if API unavailable
if (!$data) {
    $data = [];
}

// Helper function to safely extract values by ID
function opd($data, $id)
{
    return isset($data[$id]['value']) ? (int)$data[$id]['value'] : 0;
}

/**
 * NOTE:
 * Replace these placeholder IDs with the REAL indicator IDs
 * once we finalize the outpatient mapping.
 *
 * These are placeholder variables so your component shows
 * real numbers immediately after mapping.
 */
$NC_under5_male   = opd($data, "NC_U5_M");  // <-- replace with real ID
$NC_under5_female = opd($data, "NC_U5_F");
$NC_over5_male    = opd($data, "NC_O5_M");
$NC_over5_female  = opd($data, "NC_O5_F");

$OC_under5_male   = opd($data, "OC_U5_M");
$OC_under5_female = opd($data, "OC_U5_F");
$OC_over5_male    = opd($data, "OC_O5_M");
$OC_over5_female  = opd($data, "OC_O5_F");

$referral_to_other = opd($data, "REF_OUT");   // Replace with real IDs
$counter_referrals = opd($data, "REF_IN");

$newcases_zone     = opd($data, "ORIGIN_ZONE");
$newcases_outzone  = opd($data, "ORIGIN_OUTZONE");

?>

<!-- Section II: Outpatient Consultations -->
<table>
    <tr class="header-row">
        <th colspan="8">II. Outpatient Consultations / Consultations Externes</th>
    </tr>

    <tr>
        <td align='center' colspan="5">
            A) Outpatient Morbidity summary table / Tableau synthétique : Consultations externes
        </td>
        <td rowspan="5" width="45"></td>
        <td align='center'>
            B) Health insurance status of new cases / Assurance maladies pour nouveaux cas
        </td>
        <td align='center' width="110">Total</td>
    </tr>

    <tr>
        <td align='center' rowspan="2">Outpatient visits / Consultations Externes</td>
        <td align='center' colspan="2" width="110">&lt;5 yr</td>
        <td align='center' colspan="2">5 year and above</td>
        <td align='center' rowspan="4">
            Insured (Mutuelle or other insurance members)
        </td>
        <td align='center' rowspan="4"></td>
    </tr>

    <tr>
        <td align='center'>M</td>
        <td align='center'>F</td>
        <td align='center'>M</td>
        <td align='center'>F</td>
    </tr>

    <!-- NEW CASES -->
    <tr>
        <td align='center'>New cases (NC)</td>

        <td><?php echo $NC_under5_male; ?></td>
        <td><?php echo $NC_under5_female; ?></td>
        <td><?php echo $NC_over5_male; ?></td>
        <td><?php echo $NC_over5_female; ?></td>
    </tr>

    <!-- OLD CASES -->
    <tr>
        <td align='center'>Old cases (OC)</td>

        <td><?php echo $OC_under5_male; ?></td>
        <td><?php echo $OC_under5_female; ?></td>
        <td><?php echo $OC_over5_male; ?></td>
        <td><?php echo $OC_over5_female; ?></td>
    </tr>
</table>


<!-- C & D tables -->
<div style="display: flex; gap: 20px;">
    <table style="flex: 1;">
        <tr>
            <td>C) Referrals / Transferts</td>
            <td>Total</td>
        </tr>
        <tr>
            <td>1. Referred to other levels</td>
            <td><?php echo $referral_to_other; ?></td>
        </tr>
        <tr>
            <td>2. Counter referrals received</td>
            <td><?php echo $counter_referrals; ?></td>
        </tr>
    </table>

    <table style="flex: 1;">
        <tr>
            <td>D) Origin of outpatients</td>
            <td>Total</td>
        </tr>
        <tr>
            <td>1. New cases from the catchment area (zone)</td>
            <td><?php echo $newcases_zone; ?></td>
        </tr>
        <tr>
            <td>2. New cases (hors zone)</td>
            <td><?php echo $newcases_outzone; ?></td>
        </tr>
    </table>
</div>
