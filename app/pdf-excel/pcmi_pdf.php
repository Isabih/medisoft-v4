<?php
declare(strict_types=1);

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../controllers/reports/PcmiReportController.php';
require_once __DIR__ . '/../models/reports/PcmiReportModel.php';

function exists_eval(array $grouped, int $pcmid): bool
{
    return isset($grouped[$pcmid]) && !empty($grouped[$pcmid]);
}

function first_eval(array $grouped, int $pcmid): ?array
{
    return $grouped[$pcmid][0] ?? null;
}

function eval_value(array $grouped, int $pcmid, string $default = ''): string
{
    $row = first_eval($grouped, $pcmid);
    return isset($row['value']) ? (string)$row['value'] : $default;
}

function eval_comment(array $grouped, int $pcmid, string $default = ''): string
{
    $row = first_eval($grouped, $pcmid);
    return isset($row['comment']) ? (string)$row['comment'] : $default;
}

function age_in_months(?string $ageDate): string
{
    if (empty($ageDate)) {
        return '';
    }

    $birth = strtotime($ageDate);
    if (!$birth) {
        return '';
    }

    return (string) round((strtotime(date('Y-m-d')) - $birth) / 60 / 60 / 24 / 30);
}

function tick(bool $condition): string
{
    return $condition ? '☑' : '☐';
}

$db = (new Database())->connect();

if (!$db instanceof PDO) {
    http_response_code(500);
    exit('PDO connection could not be created.');
}

$model = new PcmiReportModel($db);
$controller = new PcmiReportController($model);

$dateFrom = $_GET['date_from'] ?? null;
$dateTo = $_GET['date_to'] ?? null;
$rows = $controller->index($dateFrom, $dateTo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PCMI Report PDF</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; margin: 16px; }
        h2 { text-align: center; margin-bottom: 16px; }
        .meta { margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th, td { border: 1px solid #000; padding: 6px; vertical-align: top; }
        th { background: #f2f2f2; text-align: left; }
        .row-card { page-break-inside: avoid; margin-bottom: 20px; }
    </style>
</head>
<body onload="window.print()">
<h2>PCMI Report</h2>
<div class="meta">
    <strong>Date From:</strong> <?= htmlspecialchars((string)$dateFrom) ?>
    &nbsp;&nbsp;
    <strong>Date To:</strong> <?= htmlspecialchars((string)$dateTo) ?>
</div>

<?php foreach ($rows as $row): ?>
    <?php
    $g = $row['evaluations_grouped'] ?? [];
    $patient = $row['patient'] ?? [];
    $provider = $row['provider'] ?? [];
    $medicines = array_map(function ($m) {
        $desc = $m['description'] ?? '';
        $pos = $m['posologie'] ?? '';
        return $desc . ($pos !== '' ? ' (' . $pos . ')' : '');
    }, $row['medicines'] ?? []);
    ?>
    <div class="row-card">
        <table>
            <tr>
                <th style="width: 18%;">Date</th>
                <td><?= htmlspecialchars((string)($row['meta']['date'] ?? '')) ?></td>
                <th style="width: 18%;">Client Code</th>
                <td><?= htmlspecialchars((string)($row['meta']['client_id'] ?? '')) ?></td>
            </tr>
            <tr>
                <th>Child Name</th>
                <td><?= htmlspecialchars((string)($patient['beneficiary'] ?? '')) ?></td>
                <th>Parent Name</th>
                <td><?= htmlspecialchars((string)($patient['chef'] ?? '')) ?></td>
            </tr>
            <tr>
                <th>Age in Months</th>
                <td><?= htmlspecialchars(age_in_months($patient['age'] ?? '')) ?></td>
                <th>Sex</th>
                <td><?= htmlspecialchars((string)($patient['sex'] ?? '')) ?></td>
            </tr>
            <tr>
                <th>Weight / Height / Temp</th>
                <td colspan="3">
                    Weight: <?= htmlspecialchars(eval_value($g, 210)) ?> |
                    Height: <?= htmlspecialchars(eval_value($g, 211)) ?> |
                    Temperature: <?= htmlspecialchars(eval_value($g, 212)) ?>
                </td>
            </tr>
            <tr>
                <th>NC / AC</th>
                <td colspan="3">
                    NC <?= tick(exists_eval($g, 214)) ?>
                    &nbsp;&nbsp; AC <?= tick(exists_eval($g, 213)) ?>
                </td>
            </tr>
            <tr>
                <th>Complaints</th>
                <td colspan="3"><?= htmlspecialchars(eval_comment($g, 215)) ?></td>
            </tr>
            <tr>
                <th>Danger Signs</th>
                <td colspan="3">
                    <?= tick(exists_eval($g, 1)) ?> Incapable de boire,
                    <?= tick(exists_eval($g, 2)) ?> Vomit tout,
                    <?= tick(exists_eval($g, 3)) ?> Antécédents convulsions,
                    <?= tick(exists_eval($g, 4)) ?> Léthargique/inconscient,
                    <?= tick(exists_eval($g, 5)) ?> Convulsions actuelles
                </td>
            </tr>
            <tr>
                <th>Cough / Respiratory</th>
                <td colspan="3">
                    <?= tick(exists_eval($g, 7)) ?> Oui,
                    Days: <?= htmlspecialchars(eval_value($g, 8)) ?>,
                    Resp/min: <?= htmlspecialchars(eval_value($g, 9)) ?>,
                    <?= tick(exists_eval($g, 10)) ?> Respiration rapide,
                    <?= tick(exists_eval($g, 11)) ?> Tirage sous-costal,
                    <?= tick(exists_eval($g, 12)) ?> Stridor
                </td>
            </tr>
            <tr>
                <th>Diarrhea</th>
                <td colspan="3">
                    <?= tick(exists_eval($g, 16)) ?> Oui,
                    Days: <?= htmlspecialchars(eval_value($g, 216)) ?>,
                    <?= tick(exists_eval($g, 17)) ?> 14 jours,
                    <?= tick(exists_eval($g, 18)) ?> Sang dans selles
                </td>
            </tr>
            <tr>
                <th>Fever</th>
                <td colspan="3">
                    <?= tick(exists_eval($g, 32)) ?> Oui,
                    Days: <?= htmlspecialchars(eval_value($g, 33)) ?>,
                    <?= tick(exists_eval($g, 39)) ?> Paludisme Grave,
                    <?= tick(exists_eval($g, 42)) ?> Paludisme simple
                </td>
            </tr>
            <tr>
                <th>Ear Problem</th>
                <td colspan="3">
                    <?= tick(exists_eval($g, 57)) ?> Oui,
                    <?= tick(exists_eval($g, 58)) ?> Douleur oreille,
                    <?= tick(exists_eval($g, 59)) ?> Ecoulement,
                    Days: <?= htmlspecialchars(eval_value($g, 60)) ?>
                </td>
            </tr>
            <tr>
                <th>Anemia</th>
                <td colspan="3">
                    <?= tick(exists_eval($g, 70)) ?> Severe,
                    <?= tick(exists_eval($g, 71)) ?> Legere,
                    <?= tick(exists_eval($g, 72)) ?> Pas d'anemie
                </td>
            </tr>
            <tr>
                <th>Nutrition</th>
                <td colspan="3">
                    MUAC: <?= htmlspecialchars(eval_value($g, 75)) ?>,
                    <?= tick(exists_eval($g, 85)) ?> MAS avec complication,
                    <?= tick(exists_eval($g, 91)) ?> Pas de malnutrition
                </td>
            </tr>
            <tr>
                <th>HIV</th>
                <td colspan="3">
                    <?= tick(exists_eval($g, 117)) ?> Infection confirmee,
                    <?= tick(exists_eval($g, 118)) ?> Possible/exposition,
                    <?= tick(exists_eval($g, 119)) ?> Pas d'infection
                </td>
            </tr>
            <tr>
                <th>TB Risk</th>
                <td colspan="3">
                    <?= tick(exists_eval($g, 120)) ?> Contact,
                    <?= tick(exists_eval($g, 121)) ?> Toux 14 jours+,
                    <?= tick(exists_eval($g, 124)) ?> Haut risque
                </td>
            </tr>
            <tr>
                <th>Vaccination</th>
                <td colspan="3">
                    <?= tick(exists_eval($g, 142)) ?> BCG,
                    <?= tick(exists_eval($g, 143)) ?> Polio 0,
                    <?= tick(exists_eval($g, 147)) ?> Penta 1,
                    <?= tick(exists_eval($g, 157)) ?> Vaccins à administrer: <?= htmlspecialchars(eval_comment($g, 158)) ?>
                </td>
            </tr>
            <tr>
                <th>Vitamin A / Deworming</th>
                <td colspan="3">
                    Vit A: <?= tick(exists_eval($g, 159)) ?> Oui / <?= tick(exists_eval($g, 160)) ?> No / <?= tick(exists_eval($g, 161)) ?> N/A,
                    Deworming: <?= tick(exists_eval($g, 162)) ?> Oui / <?= tick(exists_eval($g, 163)) ?> No / <?= tick(exists_eval($g, 164)) ?> N/A
                </td>
            </tr>
            <tr>
                <th>Feeding</th>
                <td colspan="3">
                    Allaitement: <?= tick(exists_eval($g, 169)) ?> Oui,
                    Nuit: <?= tick(exists_eval($g, 170)) ?> Oui,
                    24h: <?= htmlspecialchars(eval_value($g, 171)) ?>,
                    Autres aliments: <?= tick(exists_eval($g, 172)) ?> Oui,
                    Lesquels: <?= htmlspecialchars(eval_comment($g, 173)) ?>
                </td>
            </tr>
            <tr>
                <th>Other Problems</th>
                <td colspan="3">
                    <?= tick(exists_eval($g, 180)) ?> Eruption,
                    <?= tick(exists_eval($g, 395)) ?> Gale,
                    <?= tick(exists_eval($g, 181)) ?> Mycoses,
                    <?= tick(exists_eval($g, 189)) ?> Other: <?= htmlspecialchars(eval_comment($g, 189)) ?>
                </td>
            </tr>
            <tr>
                <th>Medicines</th>
                <td colspan="3"><?= htmlspecialchars(implode(' | ', $medicines)) ?></td>
            </tr>
            <tr>
                <th>Advice</th>
                <td colspan="3">
                    <?= tick(exists_eval($g, 190)) ?> Allaitement,
                    <?= tick(exists_eval($g, 193)) ?> Conseils alimentation,
                    <?= tick(exists_eval($g, 398)) ?> Quand revenir: <?= htmlspecialchars(eval_comment($g, 398)) ?>
                </td>
            </tr>
            <tr>
                <th>Return Immediately</th>
                <td colspan="3">
                    <?= tick(exists_eval($g, 196)) ?> Devient plus malade,
                    <?= tick(exists_eval($g, 198)) ?> Respiration rapide,
                    <?= tick(exists_eval($g, 201)) ?> Boit difficilement
                </td>
            </tr>
            <tr>
                <th>Follow Up</th>
                <td colspan="3">
                    Date: <?= htmlspecialchars(eval_comment($g, 203)) ?> |
                    <?= tick(exists_eval($g, 204)) ?> Amélioré
                    <?= tick(exists_eval($g, 205)) ?> Détérioré
                    <?= tick(exists_eval($g, 206)) ?> Stationnaire
                    <?= tick(exists_eval($g, 207)) ?> Non documenté
                    <?= tick(exists_eval($g, 208)) ?> Décédé
                    | Action: <?= htmlspecialchars(eval_comment($g, 209)) ?>
                </td>
            </tr>
            <tr>
                <th>Provider</th>
                <td colspan="3"><?= htmlspecialchars((string)($provider['fullname'] ?? '')) ?></td>
            </tr>
        </table>
    </div>
<?php endforeach; ?>
</body>
</html>