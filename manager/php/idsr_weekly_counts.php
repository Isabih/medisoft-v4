<?php
/* manager/php/idsr_weekly_counts.php - 30 Nov 2026.
   Cases of the IDSR weekly form, from the real Medisoft records, with the same criteria as the OPD HMIS form:
     - the period is From..To inclusive (whole days);
     - whole facility = consultation visits: a diagnosis made on a day the patient was only in ANC (CPN), family
       planning, maternity or reception is left out, as on the OPD form; a diagnosis on a day with no queue visit
       at all (entered without the patient in a queue) is counted;
     - a case = one patient for that disease in the period (IDSR counts cases, not visits), deleted diagnoses left out;
     - age on the day of the diagnosis (under-5 rows);
     - each row counts the Medisoft diagnoses whose name matches the disease (English or French), found when the
       report runs, so a new diagnosis added to the list is picked up; malaria also counts a positive blood smear / RDT.
     - severe pneumonia under 5 also counts the PCIME classification; rabies exposure counts a dog / cat / animal
       bite written as the complaint (no bite diagnosis exists in the list).
   The previous version looked rows up by fixed diagnosis numbers that pointed to other diseases (Flu = 3 "Abortion",
   Simple malaria = 4 "Abscess furuncle", Severe malaria = 7, Meningitis = 45), kept only diagnoses whose deleted
   flag was 0 (not empty), and dropped the last day of the period.
   Deaths are still not recorded in Medisoft for these diseases (shown as "-"). */

function idsr_rules(): array
{
    // display name => [include pattern, exclude pattern|null, under5 only, extra source]
    return [
        'Flu syndrome'                                   => ['/syndrome grippal|influenza|flu[- ]?like|\bili\b|\bgrippe\b/iu', '/avian|h5n1|h7n9|new subtype|haemophilus/iu', false, null],
        'Non bloody Diarrhoea under 5yrs'                => ['/diarr|bowel infection|intestinal infection|gastro-?enterit/iu', '/bloody|dysent|sang|shigell|cholera|functional/iu', true, null],
        'Simple Malaria'                                 => ['/simple malaria|paludisme simple/iu', null, false, 'smear_simple'],
        'Severe pneumonia under 5yrs'                    => ['/(severe|very severe|grave).*pneumon|pneumon.*(severe|grave)/iu', null, true, 'pcime'],
        'Brucellosis'                                    => ['/brucell/iu', null, false, null],
        'COVID-19'                                       => ['/covid|sars-cov/iu', null, false, null],
        'Rabies exposure (Dog/mammals bite)'             => ['/dog bite|animal bite|mammal bite|morsure (de chien|d.animal)|rabies exposure|exposure to rabies|exposition .* rage/iu', null, false, 'complaint'],
        'Trypanosomiasis'                                => ['/trypanosom|sleeping sickness/iu', null, false, null],
        'Acute hemorrhagic fever syndrome Ebola'         => ['/ebola/iu', null, false, null],
        'Acute hemorrhagic fever syndrome Marburg'       => ['/marburg/iu', null, false, null],
        'Acute hemorrhagic fever syndrome Crimean Congo' => ['/crimean|congo h/iu', null, false, null],
        'Acute hemorrhagic fever syndrome Lassa Fever'   => ['/lassa/iu', null, false, null],
        'Anthrax'                                        => ['/anthrax|charbon/iu', '/carbuncle|furonc|furuncle|staphylococ|abc[eè]s/iu', false, null],   // 'anthrax' in French = carbuncle
        'Bacterial Meningitis'                           => ['/meningit|m[ée]ningite|meningococ|m[ée]ningococ/iu', '/viral|tubercul/iu', false, null],
        'Chikungunya'                                    => ['/chikungunya/iu', null, false, null],
        'Cholera'                                        => ['/chol[ée]ra/iu', null, false, null],
        'Dengue'                                         => ['/dengue/iu', null, false, null],
        'Diarrhea with bloody (Shigellosis)'             => ['/dysent|bloody diarr|diarr.*sang|shigell/iu', null, false, null],
        'Dracunculiasis (Guinea Worm disease)'           => ['/dracuncul|guinea worm/iu', null, false, null],
        'Epidemic Typhus'                                => ['/\btyphus\b/iu', null, false, null],
        'Foodborne illnesses'                            => ['/food ?borne|food poison|intoxication alimentaire|toxi-?infection alimentaire/iu', null, false, null],
        'Human influenza due to a new subtype'           => ['/avian|h5n1|h7n9|new subtype|nouveau sous-type/iu', null, false, null],
        'Human Rabies'                                   => ['/\brabies\b|\brage\b/iu', '/exposure|exposition|bite|morsure/iu', false, null],
        'Measles'                                        => ['/measles|rougeole/iu', null, false, null],
        'Neonatal tetanus'                               => ['/neonatal tetanus|t[ée]tanos n[ée]onatal/iu', null, false, null],
        'Plague'                                         => ['/\bplague\b|\bpeste\b/iu', null, false, null],
        'Public health event of international or national concern' => ['/public health event|pheic/iu', null, false, null],
        'Rift valley fever'                              => ['/rift valley/iu', null, false, null],
        'Rubella'                                        => ['/rubella|rub[ée]ole/iu', null, false, null],
        'SARI'                                           => ['/severe acute respiratory infection|\bsari\b|ira s[ée]v[èe]re/iu', null, false, null],
        'SARS'                                           => ['/\bsars\b|severe acute respiratory syndrome/iu', '/cov-?2|covid/iu', false, null],
        'Severe Malaria'                                 => ['/severe malaria|paludisme grave|malaria with cerebral/iu', null, false, null],
        'Smallpox'                                       => ['/smallpox|variole/iu', '/monkey|mpox/iu', false, null],
        'Snake bite'                                     => ['/snake ?bite|morsure de serpent|envenom/iu', null, false, null],
        'Typhoid fever'                                  => ['/typho[iï]d/iu', '/paratyph/iu', false, null],
                'Yaws or endemic syphilis or bejel'              => ['/\byaws\b|bejel|endemic syphilis|pian/iu', null, false, null],
        'Yellow fever'                                   => ['/yellow fever|fi[èe]vre jaune/iu', null, false, null],
        'Zika virus disease'                             => ['/\bzika\b/iu', null, false, null],
    ];
}

/** @return array name => ['cases' => int, 'dx' => [diagnosis names matched]] */
function idsr_counts(PDO $db, string $from, string $to): array
{
    $next = date('Y-m-d', strtotime($to . ' +1 day'));
    $rules = idsr_rules();
    $out = [];
    foreach ($rules as $name => $_) $out[$name] = ['cases' => 0, 'dx' => []];

    /* which diagnoses belong to which row */
    $rowsOf = [];   // diag id => [row names]
    foreach ($db->query("SELECT id, english, french FROM diags") as $d) {
        $txt = mb_convert_encoding(trim((string) $d['english']) . ' | ' . trim((string) $d['french']), 'UTF-8', 'UTF-8');
        foreach ($rules as $name => [$inc, $exc]) {
            if (!preg_match($inc, $txt) || ($exc && preg_match($exc, $txt))) continue;
            $rowsOf[(int) $d['id']][] = $name;
            $out[$name]['dx'][] = trim((string) $d['english']);
        }
    }

    /* visit days of the period: consultation services vs only ANC / FP / maternity / reception */
    $consult = []; $any = [];
    $st = $db->prepare("SELECT c.client_id, DATE(c.`date`) d, MAX(UPPER(COALESCE(s.service, '')) NOT REGEXP '^(CPN|ANC|PF|RECEPTION)\$|ANTENAT|FAMILY PLANNING|MATERN|LABORATOR|PHARMAC|VACCIN') ok
                          FROM clientts c LEFT JOIN services s ON s.id = c.service_id
                         WHERE c.`date` >= ? AND c.`date` < ? AND (c.deleted IS NULL OR c.deleted = 0)
                         GROUP BY c.client_id, DATE(c.`date`)");
    $st->execute([$from, $next]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) { $k = $r['client_id'] . '|' . $r['d']; $any[$k] = true; if ((int) $r['ok'] === 1) $consult[$k] = true; }
    $inScope = function (string $k) use ($consult, $any) { return isset($consult[$k]) || !isset($any[$k]); };

    /* date of birth, for the under-5 rows */
    $dobOf = function (array $ids) use ($db) {
        $o = [];
        foreach (array_chunk(array_values(array_unique($ids)), 800) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            $st = $db->prepare("SELECT patient_id, age FROM patients WHERE patient_id IN ($in)");
            $st->execute($chunk);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $p) {
                $a = trim((string) $p['age']); $dob = null;
                if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $a, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) $dob = "$m[1]-$m[2]-$m[3]";
                elseif (preg_match('/^(\d{2})-(\d{2})-(\d{4})/', $a, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) $dob = "$m[3]-$m[2]-$m[1]";
                $o[(int) $p['patient_id']] = $dob;
            }
        }
        return $o;
    };

    $patients = [];   // row => [client => true]
    $hits = [];       // [client, day, row]
    if ($rowsOf) {
        $ids = array_keys($rowsOf);
        $in = implode(',', $ids);
        $st = $db->prepare("SELECT DISTINCT client_id, DATE(`date`) d, diag_id FROM diag_client
                             WHERE diag_id IN ($in) AND `date` >= ? AND `date` < ? AND (deleted IS NULL OR deleted = 0)");
        $st->execute([$from, $next]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $k = $r['client_id'] . '|' . $r['d'];
            if (!$inScope($k)) continue;
            foreach ($rowsOf[(int) $r['diag_id']] as $row) $hits[] = [(int) $r['client_id'], $r['d'], $row];
        }
    }
    /* malaria: a positive blood smear / RDT counts as simple malaria when no severe malaria was diagnosed */
    $st = $db->prepare("SELECT lr.client_id, DATE(lr.`date`) d, lr.pos_neg_result res, lr.comment FROM lab_results lr JOIN acts a ON a.act_id = lr.exam_id
                         WHERE lr.`date` >= ? AND lr.`date` < ? AND (lr.deleted IS NULL OR lr.deleted = 0)
                           AND LOWER(a.act) REGEXP 'smear|goutte|malaria|palu|rdt|tdr|thick film|thin film'");
    $st->execute([$from, $next]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $c = mb_convert_encoding((string) $r['comment'], 'UTF-8', 'UTF-8');
        if (preg_match('/none seen|not seen|negati|absent|\bnil\b/iu', $c)) continue;
        if ((int) $r['res'] !== 1 && !preg_match('/plasmod|falcip|tropho|gameto|schizo|\bpf\b|pf\W|positi/iu', $c)) continue;
        if ($inScope($r['client_id'] . '|' . $r['d'])) $hits[] = [(int) $r['client_id'], $r['d'], 'Simple Malaria'];
    }
    /* severe pneumonia under 5: the PCIME classification ticked by the clinician - 2-59 months "Pneumonie grave ou
       maladie tres grave" (13); under 2 months "possible serious bacterial infection" (237, 260 / 321, 358) with
       fast breathing or severe chest indrawing on the same day (226, 227 / 312, 313) */
    $pc = [];
    foreach (['evaluations' => [13], 'evaluations_red' => [237, 260, 226, 227], 'evaluations_yellow' => [321, 358, 312, 313]] as $t => $ids) {
        try {
            $st = $db->prepare("SELECT DISTINCT client_id, DATE(`date`) d, pcmid FROM `$t` WHERE `date` >= ? AND `date` < ? AND pcmid IN (" . implode(',', $ids) . ")");
            $st->execute([$from, $next]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $pc[$r['client_id'] . '|' . $r['d']][(int) $r['pcmid']] = true;
        } catch (Throwable $e) { /* table missing */ }
    }
    foreach ($pc as $k => $set) {
        $sev = isset($set[13]) || ((isset($set[237]) || isset($set[260])) && (isset($set[226]) || isset($set[227])))
                               || ((isset($set[321]) || isset($set[358])) && (isset($set[312]) || isset($set[313])));
        [$c, $d] = explode('|', $k);
        if ($sev && $inScope($k)) $hits[] = [(int) $c, $d, 'Severe pneumonia under 5yrs'];
    }
    /* rabies exposure: dog / cat / animal bite written as the complaint (vital 9 -> plaintes) */
    try {
        $st = $db->prepare("SELECT DISTINCT vs.patient_id client_id, DATE(vs.`date`) d FROM vital_sign vs JOIN plaintes pl ON pl.id = vs.`value`
                             WHERE vs.vital_id = 9 AND vs.`date` >= ? AND vs.`date` < ?
                               AND LOWER(pl.plainte) REGEXP '(dog|cat|animal|monkey|mammal|chien|chat|singe)[^a-z]*(bite|bitten|morsure)|(bite|bitten|morsure|mordu)[^a-z]*(by|de|par|d.)?[^a-z]*(a |un |une )?(dog|cat|animal|monkey|chien|chat|singe)'");
        $st->execute([$from, $next]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r)
            if ($inScope($r['client_id'] . '|' . $r['d'])) $hits[] = [(int) $r['client_id'], $r['d'], 'Rabies exposure (Dog/mammals bite)'];
    } catch (Throwable $e) { /* no complaint list */ }
    $dob = $dobOf(array_column($hits, 0));
    $severe = [];
    foreach ($hits as [$c, $d, $row]) if ($row === 'Severe Malaria') $severe[$c] = true;
    foreach ($hits as [$c, $d, $row]) {
        if (!isset($rules[$row])) continue;
        if ($rules[$row][2]) {                                        // under 5 on the day
            $b = $dob[$c] ?? null;
            if ($b === null || $b > $d || (new DateTime($b))->diff(new DateTime($d))->y >= 5) continue;
        }
        if ($row === 'Simple Malaria' && isset($severe[$c])) continue;  // counted once, as severe
        $patients[$row][$c] = true;
    }
    foreach ($patients as $row => $set) $out[$row]['cases'] = count($set);
    $out['Simple Malaria']['dx'][] = 'positive blood smear / malaria RDT';
    $out['Severe pneumonia under 5yrs']['dx'][] = 'PCIME: Pneumonie grave ou maladie tres grave / young infant serious infection with fast breathing or chest indrawing';
    $out['Rabies exposure (Dog/mammals bite)']['dx'][] = 'complaint: dog / cat / animal bite';
    return $out;
}
