<?php
/* Section V: Hospitalizations including maternity - national form, 2025_03.
   Maternity stays come from fp_v_deliveries; IPD stays come from HmisFormModel.
   An IPD stay overlapping a delivery for the same patient is omitted from IPD
   totals so a maternity admission is counted once. Fields without reliable
   source data remain blank for manual completion. */
require_once __DIR__ . '/_hmis_counts.php';

/* ---- maternity stays of the month (fp_v_deliveries = every delivery source) */
function hmis_hosp_maternity(): array
{
    static $out = null;
    if ($out !== null) return $out;
    $out = [
        'adm_total' => 0, 'disch_total' => 0,
        'adm_age'   => ['u1' => 0, 'a1_4' => 0, 'o5' => 0],
    ];

    $month = $_POST['period'] ?? $_GET['month'] ?? '';
    $month = trim((string) $month, "\"' ");
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');
    $from = $month . '-01';
    $to = date('Y-m-t', strtotime($from));

    try {
        require_once __DIR__ . '/../../link2.php';
        $db = (new Database())->connect();
        if (!$db instanceof PDO) return $out;
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $st = $db->query("SHOW TABLES LIKE 'fp_v_deliveries'");
        if (!$st || !$st->fetchColumn()) return $out;

        $q = $db->prepare("SELECT COUNT(*) FROM fp_v_deliveries
                            WHERE delivery_date >= ? AND delivery_date <= ?");
        $q->execute([$from, $to]);
        $out['adm_total'] = (int) $q->fetchColumn();

        /* Age bands are reported only when age is available; unknown age is
           not assigned to the 5+ group. */
        $q = $db->prepare("SELECT CASE WHEN v.age_years < 1 THEN 'u1'
                                       WHEN v.age_years < 5 THEN 'a1_4'
                                       WHEN v.age_years >= 5 THEN 'o5' END AS band,
                                  COUNT(*) n
                             FROM fp_v_deliveries v
                            WHERE v.delivery_date >= ? AND v.delivery_date <= ?
                              AND v.age_years IS NOT NULL GROUP BY band");
        $q->execute([$from, $to]);
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (isset($out['adm_age'][$r['band']])) $out['adm_age'][$r['band']] = (int) $r['n'];
        }

        /* discharges of the month */
        $q = $db->prepare("SELECT COUNT(*) FROM fp_v_deliveries
                            WHERE discharge_date IS NOT NULL AND discharge_date >= ? AND discharge_date <= ?");
        $q->execute([$from, $to]);
        $out['disch_total'] = (int) $q->fetchColumn();
    } catch (Throwable $e) {
        error_log('[hmis hospitalizations] ' . $e->getMessage());
    }
    return $out;
}

$hmisHosp = hmis_hosp_maternity();
$hmisIpd = hmis_section('hospitalizations');
$hmisHosp['adm_total'] += (int) ($hmisIpd['admissions'] ?? 0);
$hmisHosp['disch_total'] += (int) ($hmisIpd['discharges'] ?? 0);
$hmisHosp['death_total'] = (int) ($hmisIpd['deaths'] ?? 0);
foreach (['u1', 'a1_4', 'o5'] as $band) {
    $hmisHosp['adm_age'][$band] += (int) ($hmisIpd['adm'][$band] ?? 0);
    $hmisHosp['death_age'][$band] = (int) ($hmisIpd['death'][$band] ?? 0);
}
$hmisHospBlank = '';   /* a cell the system cannot fill - blank, never an invented zero */

/* K) causes of hospitalization and death at discharge - the form's 27 rows */
$hmisHospCauses = [
    1  => 'Pneumonia/ Pneumonie',
    2  => 'Other respiratory diseases / Autre maladies respiratoire',
    3  => 'HIV/AIDS related opportunistic Infection/ Infection opportuniste due VIH',
    4  => 'Sexual transmitted Infections (STI)/ Maladies sexuellement transmissible',
    5  => 'Diarrhea diseases/ Maladies Diarrhéiques',
    6  => 'Skin disease/ Maladies de la peau',
    7  => 'Burns/ Brulures',
    8  => 'Bone and joint disease Maladies des os et des articulations, autres que les traumatismes',
    9  => 'Bone and joint injuries/ Fracture osseuse et articulaire',
    10 => 'Diseases of the stomach or the duodenum/ Gastrites et maladies duodénale',
    11 => 'Diseases of intestine /Maladies intestinales',
    12 => 'Mental disorders / Troubles mentaux',
    13 => 'Tuberculosis/ Tuberculoses',
    14 => 'Snake bites Envenomation',
    15 => 'Intestinal parasites',
    16 => 'Hypoxemia',
    17 => 'Gynecological problems / Affections gynécologiques',
    18 => 'Suspected Cancer',
    19 => 'Asthma/ Asthme',
    20 => 'Other Chronic respiratory diseases/ Autre maladies respiratoires chroniques',
    21 => 'Diabetes - Type 1',
    22 => 'Diabetes - Type 2',
    23 => 'Diabetes gestational /Diabetes sur grossesse',
    24 => 'Hypertension/ Hypertension',
    25 => 'Suspected notifiable diseases( outbreak)',
    26 => 'Road traffic accidents/ Accidents de circulation routière',
    27 => 'Natural or man -made disasters due (earthquake war)',
];
?>

<!-- Section V: Hospitalizations (form pages 9-10, VIII. maternite inclue) -->
<table>
  <tr>
    <th colspan="4" class="section-title">V. Hospitalizations including maternity/ Hospitalisations maternite inclue</th>
  </tr>
</table>

<table>
  <tr>
    <td align="left">A) Present at the beginning of the month / Présents début du mois</td>
    <td><?= $hmisHospBlank ?></td>
    <td align="left">E) Number of beds (a) Nombre de lits</td>
    <td><?= $hmisHospBlank ?></td>
  </tr>
  <tr>
    <td align="left">B) Admissions during the month /) Entrants du mois</td>
    <td><?= (int) $hmisHosp['adm_total'] ?></td>
    <td align="left">F) Admissions who are insured /F) Entrants membres d'une assurance</td>
    <td><?= $hmisHospBlank ?></td>
  </tr>
  <tr>
    <td align="left">C) Discharges during the month (b)/ Sortants du mois</td>
    <td><?= (int) $hmisHosp['disch_total'] ?></td>
    <td align="left">G) Potential Number of hospitalization days (Beds x Days in Month) / Nombre de jours d'hospitalisation potentielle (Lits x jours du mois en cours</td>
    <td><?= $hmisHospBlank ?></td>
  </tr>
  <tr>
    <td align="left">&nbsp;&nbsp;Of which 1. Cured / Guéris</td>
    <td><?= $hmisHospBlank ?></td>
    <td align="left">H) Actual hospitalization days (This month)(d)/ Nb journées. hosp. Effectives (d)</td>
    <td><?= $hmisHospBlank ?></td>
  </tr>
  <tr>
    <td align="left">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;2. Deaths/ Décès</td>
    <td><?= (int) $hmisHosp['death_total'] ?></td>
    <td align="left">I) Total hospitalization days for discharged patients (c)/ Somme total séjour des sortants (c)</td>
    <td><?= $hmisHospBlank ?></td>
  </tr>
  <tr>
    <td align="left">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;3. Unauthorized discharge/ Evadés</td>
    <td><?= $hmisHospBlank ?></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td align="left">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;4. Referred to the district hospital / Référés à l'hôpital de district</td>
    <td><?= $hmisHospBlank ?></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td align="left">D) Present at the end of the month / Présents fin du mois (D=A+B -C)</td>
    <td><?= $hmisHospBlank ?></td>
    <td></td>
    <td></td>
  </tr>
</table>

<table>
  <tr>
    <td></td>
    <td align='left'>J) Summary by age/ Synthèse par age</td>
    <td>Under 1 years (include neonates)</td>
    <td>1 to 4 years</td>
    <td>5 Years and above</td>
  </tr>
  <tr>
    <td>1</td>
    <td align='left'>Hospitalized/ (Admissions during the month)/ Hospitalisé</td>
    <td><?= (int) $hmisHosp['adm_age']['u1'] ?></td>
    <td><?= (int) $hmisHosp['adm_age']['a1_4'] ?></td>
    <td><?= (int) $hmisHosp['adm_age']['o5'] ?></td>
  </tr>
  <tr>
    <td>2</td>
    <td align='left'>Deaths/ Décès</td>
    <td><?= (int) $hmisHosp['death_age']['u1'] ?></td>
    <td><?= (int) $hmisHosp['death_age']['a1_4'] ?></td>
    <td><?= (int) $hmisHosp['death_age']['o5'] ?></td>
  </tr>
</table>

<table>
  <tr class="header-row">
    <th rowspan="3">#</th>
    <th rowspan="3">K) Causes of Hospitalization and death at discharge / Causes principales d'hospitalisation à la sortie</th>
    <th colspan="4">Hospitalization</th>
    <th colspan="4">Deaths</th>
  </tr>
  <tr>
    <th colspan="2">&lt; 5 years</th>
    <th colspan="2">&gt;= 5 years</th>
    <th colspan="2">&lt; 5 years</th>
    <th colspan="2">&gt;= 5 years</th>
  </tr>
  <tr>
    <th>M</th>
    <th>F</th>
    <th>M</th>
    <th>F</th>
    <th>M</th>
    <th>F</th>
    <th>M</th>
    <th>F</th>
  </tr>
<?php foreach ($hmisHospCauses as $no => $label): ?>
  <tr>
    <td><?= $no ?></td>
    <td align="left"><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
    <td><?= $hmisHospBlank ?></td>
    <td><?= $hmisHospBlank ?></td>
    <td><?= $hmisHospBlank ?></td>
    <td><?= $hmisHospBlank ?></td>
    <td><?= $hmisHospBlank ?></td>
    <td><?= $hmisHospBlank ?></td>
    <td><?= $hmisHospBlank ?></td>
    <td><?= $hmisHospBlank ?></td>
  </tr>
<?php endforeach; ?>
</table>
