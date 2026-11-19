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

function yes_no(bool $condition): string
{
    return $condition ? 'Oui' : 'No';
}

function mark(bool $condition): string
{
    return $condition ? 'Checked' : '';
}

function medicines_text(array $medicines): string
{
    if (empty($medicines)) {
        return '';
    }

    $items = [];
    foreach ($medicines as $i => $med) {
        $name = $med['description'] ?? '';
        $posologie = $med['posologie'] ?? '';
        $items[] = ($i + 1) . '-' . $name . ($posologie !== '' ? ' (' . $posologie . ')' : '');
    }

    return implode(' | ', $items);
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

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="pcmi_report_' . ($dateFrom ?: 'from') . '_' . ($dateTo ?: 'to') . '.csv"');

$output = fopen('php://output', 'w');

fputcsv($output, [
    'Date',
    'Client Code',
    'Child Name',
    'Parent Name',
    'Age in Months',
    'Sex',
    'Weight',
    'Height',
    'Temperature',
    'NC',
    'AC',
    'Complaints',
    'Danger Signs Present',
    'Cough/Respiratory Problem',
    'Diarrhea',
    'Fever',
    'Ear Problem',
    'Anemia',
    'Nutrition Status',
    'HIV Infection',
    'TB Risk',
    'Vaccination Status',
    'Vitamin A / Deworming',
    'Feeding Evaluation',
    'Other Problems',
    'Medicines',
    'Advice to Mother/Guardian',
    'When to Return Immediately',
    'Follow Up Date',
    'Follow Up Result Improved',
    'Follow Up Result Deteriorated',
    'Follow Up Result Stationary',
    'Follow Up Result Undocumented',
    'Follow Up Result Dead',
    'Follow Up Action',
    'Provider Name'
]);

foreach ($rows as $row) {
    $g = $row['evaluations_grouped'] ?? [];
    $patient = $row['patient'] ?? [];
    $provider = $row['provider'] ?? [];

    $dangerSigns = implode(' | ', array_filter([
        exists_eval($g, 1) ? 'Incapable de boire' : '',
        exists_eval($g, 2) ? 'Vomit tout' : '',
        exists_eval($g, 3) ? 'Antecedents de convulsions' : '',
        exists_eval($g, 4) ? 'Lethargique/inconscient' : '',
        exists_eval($g, 5) ? 'Convulsions actuelles' : '',
    ]));

    $cough = implode(' | ', array_filter([
        yes_no(exists_eval($g, 7)),
        eval_value($g, 8) !== '' ? 'Days: ' . eval_value($g, 8) : '',
        eval_value($g, 9) !== '' ? 'Resp/min: ' . eval_value($g, 9) : '',
        exists_eval($g, 10) ? 'Respiration rapide' : '',
        exists_eval($g, 11) ? 'Tirage sous-costal' : '',
        exists_eval($g, 12) ? 'Stridor' : '',
        exists_eval($g, 13) ? 'Pneumonie Grave' : '',
        exists_eval($g, 14) ? 'Pneumonie' : '',
        exists_eval($g, 15) ? 'Pas de pneumonie' : '',
    ]));

    $diarrhea = implode(' | ', array_filter([
        yes_no(exists_eval($g, 16)),
        eval_value($g, 216) !== '' ? 'Days: ' . eval_value($g, 216) : '',
        exists_eval($g, 17) ? '14 days' : '',
        exists_eval($g, 18) ? 'Blood in stool' : '',
        exists_eval($g, 26) ? 'Dehydratation severe' : '',
        exists_eval($g, 27) ? 'Signes evidents' : '',
        exists_eval($g, 28) ? 'Pas de dehydration' : '',
        exists_eval($g, 29) ? 'Diarrhee persistante severe' : '',
        exists_eval($g, 30) ? 'Diarrhee persistante' : '',
        exists_eval($g, 31) ? 'Diarrhee sanglante' : '',
    ]));

    $fever = implode(' | ', array_filter([
        yes_no(exists_eval($g, 32)),
        eval_value($g, 33) !== '' ? 'Days: ' . eval_value($g, 33) : '',
        exists_eval($g, 34) ? '7 jours' : '',
        exists_eval($g, 37) ? 'Raideur nuque' : '',
        exists_eval($g, 39) ? 'Paludisme Grave' : '',
        exists_eval($g, 40) ? 'Maladie febrile tres grave' : '',
        exists_eval($g, 41) ? 'Paludisme simple avec troubles digestifs' : '',
        exists_eval($g, 42) ? 'Paludisme simple' : '',
        exists_eval($g, 43) ? 'Paludisme peu probable' : '',
    ]));

    $ear = implode(' | ', array_filter([
        yes_no(exists_eval($g, 57)),
        exists_eval($g, 58) ? 'Douleur oreille' : '',
        exists_eval($g, 59) ? 'Ecoulement' : '',
        eval_value($g, 60) !== '' ? 'Days: ' . eval_value($g, 60) : '',
        exists_eval($g, 63) ? 'Mastoidite' : '',
        exists_eval($g, 64) ? 'Infection Aigue' : '',
        exists_eval($g, 65) ? 'Infection chronique' : '',
        exists_eval($g, 66) ? 'Pas infection oreille' : '',
    ]));

    $anemia = implode(' | ', array_filter([
        exists_eval($g, 67) ? 'Paleur severe' : '',
        exists_eval($g, 68) ? 'Paleur legere' : '',
        exists_eval($g, 69) ? 'Paleur absente' : '',
        exists_eval($g, 70) ? 'Anemie severe' : '',
        exists_eval($g, 71) ? 'Anemie legere' : '',
        exists_eval($g, 72) ? 'Pas anemie' : '',
    ]));

    $nutrition = implode(' | ', array_filter([
        exists_eval($g, 73) ? 'Oedeme deux pieds' : '',
        exists_eval($g, 74) ? 'Signe gravite' : '',
        eval_value($g, 75) !== '' ? 'MUAC: ' . eval_value($g, 75) : '',
        exists_eval($g, 85) ? 'MAS avec complication' : '',
        exists_eval($g, 86) ? 'MAM avec complication' : '',
        exists_eval($g, 87) ? 'MAS sans complication' : '',
        exists_eval($g, 88) ? 'MAM sans complication' : '',
        exists_eval($g, 89) ? 'Malnutrition chronique severe' : '',
        exists_eval($g, 90) ? 'Malnutrition chronique moderee' : '',
        exists_eval($g, 91) ? 'Pas de malnutrition' : '',
    ]));

    $hiv = implode(' | ', array_filter([
        exists_eval($g, 117) ? 'Infection VIH confirmee' : '',
        exists_eval($g, 118) ? 'Infection VIH possible/exposition' : '',
        exists_eval($g, 217) ? 'Infection VIH probable' : '',
        exists_eval($g, 119) ? 'Pas infection VIH' : '',
    ]));

    $tb = implode(' | ', array_filter([
        exists_eval($g, 120) ? 'Contact TPB+' : '',
        exists_eval($g, 121) ? 'Toux 14 jours+' : '',
        exists_eval($g, 122) ? 'Fievre 14 jours+' : '',
        exists_eval($g, 123) ? 'Perte de poids' : '',
        exists_eval($g, 124) ? 'Risque Haut' : 'Risque Faible',
        exists_eval($g, 137) ? 'TB bacteriologiquement confirmee' : '',
        exists_eval($g, 138) ? 'TB cliniquement diagnostiquee' : '',
        exists_eval($g, 139) ? 'Exposition TB' : '',
        exists_eval($g, 140) ? 'TB possible' : '',
        exists_eval($g, 141) ? 'TB peu probable' : '',
    ]));

    $vaccination = implode(' | ', array_filter([
        exists_eval($g, 142) ? 'BCG' : '',
        exists_eval($g, 143) ? 'Polio 0' : '',
        exists_eval($g, 144) ? 'Polio 1' : '',
        exists_eval($g, 145) ? 'Polio 2' : '',
        exists_eval($g, 146) ? 'Polio 3' : '',
        exists_eval($g, 147) ? 'Penta 1' : '',
        exists_eval($g, 148) ? 'Penta 2' : '',
        exists_eval($g, 149) ? 'Penta 3' : '',
        exists_eval($g, 150) ? 'Rota 1' : '',
        exists_eval($g, 151) ? 'Rota 2' : '',
        exists_eval($g, 152) ? 'PCV 1' : '',
        exists_eval($g, 153) ? 'PCV 2' : '',
        exists_eval($g, 154) ? 'PCV 3' : '',
        exists_eval($g, 155) ? 'Rougeole/Rubeole 9 mois' : '',
        exists_eval($g, 156) ? 'Rougeole/Rubeole 15 mois' : '',
        exists_eval($g, 157) ? 'Vaccins a administrer: ' . eval_comment($g, 158) : '',
    ]));

    $vitA = implode(' | ', array_filter([
        exists_eval($g, 159) ? 'Vit A recu: Oui' : '',
        exists_eval($g, 160) ? 'Vit A recu: No' : '',
        exists_eval($g, 161) ? 'Vit A recu: N/A' : '',
        exists_eval($g, 162) ? 'Deworming recu: Oui' : '',
        exists_eval($g, 163) ? 'Deworming recu: No' : '',
        exists_eval($g, 164) ? 'Deworming recu: N/A' : '',
        exists_eval($g, 165) ? 'Vit A a administrer: ' . eval_comment($g, 166) : '',
        exists_eval($g, 167) ? 'Deparasitage a administrer: ' . eval_comment($g, 168) : '',
    ]));

    $feeding = implode(' | ', array_filter([
        exists_eval($g, 169) ? 'Allaitement: Oui' : 'Allaitement: No',
        exists_eval($g, 170) ? 'La nuit: Oui' : 'La nuit: No',
        eval_value($g, 171) !== '' ? 'Nbre 24h: ' . eval_value($g, 171) : '',
        exists_eval($g, 172) ? 'Autres aliments: Oui' : 'Autres aliments: No',
        eval_comment($g, 173) !== '' ? 'Lesquels: ' . eval_comment($g, 173) : '',
        eval_value($g, 174) !== '' ? 'Autres aliments 24h: ' . eval_value($g, 174) : '',
        eval_value($g, 175) !== '' ? 'Quantite/repas: ' . eval_value($g, 175) : '',
        eval_comment($g, 176) !== '' ? 'Qui nourrit: ' . eval_comment($g, 176) : '',
        eval_comment($g, 177) !== '' ? 'Comment: ' . eval_comment($g, 177) : '',
        exists_eval($g, 178) ? 'Probleme alimentation' : '',
        exists_eval($g, 179) ? 'Pas de probleme alimentation' : '',
    ]));

    $otherProblems = implode(' | ', array_filter([
        exists_eval($g, 180) ? 'Eruption cutanee non specifique' : '',
        exists_eval($g, 395) ? 'Gale' : '',
        exists_eval($g, 181) ? 'Mycoses superficielles' : '',
        exists_eval($g, 182) ? 'Autres infections cutanees' : '',
        exists_eval($g, 183) ? 'Parassitoses/meningite presumee' : '',
        exists_eval($g, 184) ? 'Infections dents/gencives' : '',
        exists_eval($g, 185) ? 'IVU' : '',
        exists_eval($g, 186) ? 'Intoxications alimentaires' : '',
        exists_eval($g, 187) ? 'Fractures' : '',
        exists_eval($g, 188) ? 'Traumatismes physiques' : '',
        exists_eval($g, 189) ? 'Autre probleme: ' . eval_comment($g, 189) : '',
    ]));

    $advice = implode(' | ', array_filter([
        exists_eval($g, 190) ? 'Allaitement' : '',
        exists_eval($g, 191) ? 'Chauffer enfant' : '',
        exists_eval($g, 192) ? 'Espacement naissances' : '',
        exists_eval($g, 193) ? 'Conseils alimentation' : '',
        exists_eval($g, 194) ? 'Position au sein' : '',
        exists_eval($g, 397) ? 'Traitement a domicile' : '',
        exists_eval($g, 398) ? 'Quand revenir: ' . eval_comment($g, 398) : '',
    ]));

    $returnNow = implode(' | ', array_filter([
        exists_eval($g, 195) ? 'Est incapable de' : '',
        exists_eval($g, 196) ? 'Devient plus malade' : '',
        exists_eval($g, 197) ? 'Developpe de la' : '',
        exists_eval($g, 198) ? 'Respiration rapide' : '',
        exists_eval($g, 199) ? 'Respiration difficile' : '',
        exists_eval($g, 200) ? 'Sang dans selles' : '',
        exists_eval($g, 201) ? 'Boit difficilement' : '',
    ]));

    fputcsv($output, [
        $row['meta']['date'] ?? '',
        $row['meta']['client_id'] ?? '',
        $patient['beneficiary'] ?? '',
        $patient['chef'] ?? '',
        age_in_months($patient['age'] ?? ''),
        $patient['sex'] ?? '',
        eval_value($g, 210),
        eval_value($g, 211),
        eval_value($g, 212),
        mark(exists_eval($g, 214)),
        mark(exists_eval($g, 213)),
        eval_comment($g, 215),
        $dangerSigns,
        $cough,
        $diarrhea,
        $fever,
        $ear,
        $anemia,
        $nutrition,
        $hiv,
        $tb,
        $vaccination,
        $vitA,
        $feeding,
        $otherProblems,
        medicines_text($row['medicines'] ?? []),
        $advice,
        $returnNow,
        eval_comment($g, 203),
        mark(exists_eval($g, 204)),
        mark(exists_eval($g, 205)),
        mark(exists_eval($g, 206)),
        mark(exists_eval($g, 207)),
        mark(exists_eval($g, 208)),
        eval_comment($g, 209),
        $provider['fullname'] ?? '',
    ]);
}

fclose($output);
exit;