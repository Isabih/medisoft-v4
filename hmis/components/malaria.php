<?php

/**
 * Section III: Malaria
 * Under 5 yrs / >= 5 yrs from the HMIS indicator mapping (see _hmis_counts.php).
 */

// 25 Nov 2026: counted like "HMIS indicators by diagnosis" - each row = the diagnoses mapped to its
// indicator in app/models/hmis/HmisIndicatorModel.php (see _hmis_counts.php). Rows 6 and 7 used to show
// each other's diagnosis (pregnancy / post-partum crossed); severe malaria and the summary were blank.
require_once __DIR__ . '/_hmis_counts.php';
$hmisSevere = 'Severe Malaria Referred to Hospital/ Paludisme severe référés à l’hopital';
$hmisMalariaAll = [
    'Simple Malaria not in Pregnancy (exclude post-partum)', 'Simple Malaria in Pregnancy',
    'Simple Malaria in post-partum (42 days after delivery)', 'Simple Malaria with Minor Digestive Symptoms (not in Pregnancy)',
    'Simple Malaria with Minor Digestive Symptoms in Pregnancy',
    'Simple Malaria with Minor Digestive Symptoms in post-partum (within 42 days after delivery)',
    'Simple malaria', $hmisSevere,
];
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
        <td><?php echo hmis_n('All fever cases received/ tous les cas de fièvre reçus', 'u5'); ?></td>
        <td><?php echo hmis_n('All fever cases received/ tous les cas de fièvre reçus', 'o5'); ?></td>
    </tr>

    <!-- 2. Simple Malaria not in Pregnancy (ID: 343) -->
    <tr>
        <td>2</td>
        <td>
            Simple Malaria not in Pregnancy (exclude post-partum) /
            Paludisme simple hormis les femmes enceintes et après l'accouchement
        </td>
        <td><?php echo hmis_n('Simple Malaria not in Pregnancy (exclude post-partum)', 'u5'); ?></td>
        <td><?php echo hmis_n('Simple Malaria not in Pregnancy (exclude post-partum)', 'o5'); ?></td>
    </tr>

    <!-- 3. Simple Malaria in Pregnancy (ID: 342) -->
    <tr>
        <td>3</td>
        <td>Simple Malaria in Pregnancy / Paludisme simple sur la grossesse</td>
        <td><?php echo hmis_n('Simple Malaria in Pregnancy', 'u5'); ?></td>
        <td><?php echo hmis_n('Simple Malaria in Pregnancy', 'o5'); ?></td>
    </tr>

    <!-- 4. Simple Malaria in post-partum (ID: 341) -->
    <tr>
        <td>4</td>
        <td>
            Simple Malaria in post-partum (within 42 days after delivery) /
            Paludisme simple durant la période du postpartum dans les 42 jours après accouchement
        </td>
        <td><?php echo hmis_n('Simple Malaria in post-partum (42 days after delivery)', 'u5'); ?></td>
        <td><?php echo hmis_n('Simple Malaria in post-partum (42 days after delivery)', 'o5'); ?></td>
    </tr>

    <!-- 5. Simple Malaria with Minor Digestive Symptoms, not in Pregnancy (ID: 344) -->
    <tr>
        <td>5</td>
        <td>
            Simple Malaria with Minor Digestive Symptoms (not in Pregnancy) /
            Paludisme simple avec troubles digestifs mineurs (exclure paludisme sur la grossesse)
        </td>
        <td><?php echo hmis_n('Simple Malaria with Minor Digestive Symptoms (not in Pregnancy)', 'u5'); ?></td>
        <td><?php echo hmis_n('Simple Malaria with Minor Digestive Symptoms (not in Pregnancy)', 'o5'); ?></td>
    </tr>

    <!-- 6. Simple Malaria with Minor Digestive Symptoms in Pregnancy (diag 346) -->
    <tr>
        <td>6</td>
        <td>
            Simple Malaria with Minor Digestive Symptoms in Pregnancy /
            Paludisme simple avec troubles digestifs mineurs sur la grossesse
        </td>
        <td><?php echo hmis_n('Simple Malaria with Minor Digestive Symptoms in Pregnancy', 'u5'); ?></td>
        <td><?php echo hmis_n('Simple Malaria with Minor Digestive Symptoms in Pregnancy', 'o5'); ?></td>
    </tr>

    <!-- 7. Simple Malaria with Minor Digestive Symptoms in post-partum (diag 345) -->
    <tr>
        <td>7</td>
        <td>
            Simple Malaria with Minor Digestive Symptoms in post-partum
            (within 42 days after delivery) /
            Paludisme simple avec troubles digestifs mineurs en postpartum
            (dans les 42 jours après accouchement)
        </td>
        <td><?php echo hmis_n('Simple Malaria with Minor Digestive Symptoms in post-partum (within 42 days after delivery)', 'u5'); ?></td>
        <td><?php echo hmis_n('Simple Malaria with Minor Digestive Symptoms in post-partum (within 42 days after delivery)', 'o5'); ?></td>
    </tr>

    <!-- b) Severe Malaria (header – left for later mapping) -->
    <tr>
        <td>b</td>
        <td>Severe Malaria</td>
        <td></td>
        <td></td>
    </tr>

    <!-- 8. Severe Malaria Referred to upper level (severe malaria diagnoses) -->
    <tr>
        <td>8</td>
        <td>Severe Malaria Referred to upper level / Paludisme sévère référés au niveau supérieur</td>
        <td><?= hmis_n($hmisSevere, 'u5') ?></td>
        <td><?= hmis_n($hmisSevere, 'o5') ?></td>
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

<!-- Malaria Cases Summary: all simple + severe malaria diagnoses of the month, by age and sex -->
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
        <td><?= hmis_sum($hmisMalariaAll, 'u5_m') ?></td>
        <td><?= hmis_sum($hmisMalariaAll, 'u5_f') ?></td>
        <td><?= hmis_sum($hmisMalariaAll, 'o5_m') ?></td>
        <td><?= hmis_sum($hmisMalariaAll, 'o5_f') ?></td>
    </tr>
</table>
