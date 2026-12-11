<?php
/**
 * care/config/worklist-profiles.php — what differs between the queues on worklist.php (7 Oct 2026,
 * code quality pass phase 2; the table itself dates from 13 Sep and lived at the top of worklist.php).
 *
 * One page, four kinds of queue: PCIME (service 7, the IMCI worklist it was built as), the adult
 * queues (OPD Adults and the services that share opd/opd-adult.php), CPN / antenatal (service 2) and
 * Maternity (service 5). Everything that differs is in the profile — wording, the care page "Open care"
 * goes to, the Fiche MUSA copy, the age groups, the vitals columns and the "clear" hint — so
 * js/worklist.js never tests a service id.
 *
 * Keys: title · label · one/many (wording) · care (consultation page) · fiche (nurse form) ·
 *       groups[] {k, label, hint, dot?} · vitals[] [label, key, unit] · clear / clearHint (optional) ·
 *       extra / extraLabel (optional: per-patient chips merged client-side; Dentistry, Eye-care).
 * Reads/writes: nothing.
 */

function hz_worklist_profile(bool $maternity, bool $anc, bool $adult, string $svcPretty, bool $dental = false, bool $nutrition = false, bool $mental = false, bool $eye = false, bool $cancer = false): array
{
    /* Nutrition (16 Oct 2026, PLANS/09-nutrition Phase 4): the adult queue, with weight and MUAC in the vitals
       columns, age groups worded for a programme that is mostly children (an under-5 stays here: nutrition
       visits open the nutrition page regardless of age), and 'extra' chips: arm, last degree, MUAC / oedema,
       next RDV (api/nut_worklist_extra.php, read only). */
    if ($nutrition && $adult) {
        $p = hz_worklist_profile(false, false, true, $svcPretty);
        $p['groups'] = [
            ['k' => 'Under5', 'label' => 'Under 5',     'hint' => 'Children under 5 (WHO 2006 growth standards)'],
            ['k' => 'Child',  'label' => '5 – 11',      'hint' => 'Child triage limits (WHO IITT, 5–12 year band)'],
            ['k' => 'Adult',  'label' => '12 and over', 'hint' => 'Adult triage limits (WHO IITT, age 12 and over)'],
        ];
        $p['vitals'] = [['Wt', 'weight', 'kg'], ['MUAC', 'muac', ''], ['T', 'temp', '°'], ['SpO₂', 'spo2', '%'], ['HR', 'hr', '']];
        return $p + ['extra' => 'api/nut_worklist_extra.php', 'extraLabel' => 'nutrition programme'];
    }
    /* Dentistry (14 Oct 2026, PLANS/08-dental §6 phase 4): the adult profile unchanged (adult triage
       kept) + 'extra', a read-only endpoint whose per-patient chips (new / follow-up, next RDV) the
       worklist merges client-side, so api/worklist.php is untouched. */
    /* Mental Health (service 11): adult triage kept. Chips come from a read-only endpoint.
       Defaulter day counts are not applied. */
    if ($mental && $adult) {
        return hz_worklist_profile(false, false, true, $svcPretty) + [
            'extra'         => 'api/mh_worklist_extra.php',
            'extraLabel'    => 'mental health programme',
            'programmePage' => 'mh-programme.php',
        ];
    }
    if ($dental && $adult) {
        return hz_worklist_profile(false, false, true, $svcPretty) + [
            'extra'      => 'api/dn_worklist_extra.php',
            'extraLabel' => 'dental follow-up',
        ];
    }
    /* Primary eye care (service 3): adult triage kept. Chips: campaign, and the worst assessed
       eye's distance-vision band once item 8 has an answer. Missing eyes are not inferred. */
    if ($eye && $adult) {
        return hz_worklist_profile(false, false, true, $svcPretty) + [
            'extra'      => 'api/eye_worklist_extra.php',
            'extraLabel' => 'eye care',
        ];
    }
    /* Cancer Screening (Breast + Cervical): adult triage; opens cancer/cancer-care.php. */
    if ($cancer && $adult) {
        $p = hz_worklist_profile(false, false, true, $svcPretty);
        $p['care'] = '../cancer/cancer-care.php';
        $p['title'] = 'Cancer Screening worklist';
        $p['label'] = 'Breast & Cervical Cancer Screening';
        $p['one'] = 'client';
        $p['many'] = 'clients';
        $p['extra'] = 'api/cancer_worklist_extra.php';
        $p['extraLabel'] = 'cancer screening';

        return $p;
    }
    return $maternity ? [
        'title'   => 'Maternity worklist',
        'label'   => 'Maternity · labour & delivery',
        'one'     => 'woman',
        'many'    => 'women',
        'care'    => '../maternity/maternity.php',
        'fiche'   => '../app/views/forms/form_copy_nurse.php',
        'groups'  => [
            ['k' => 'Age18to35', 'label' => '18 – 35',  'hint' => 'Usual maternal-age band'],
            ['k' => 'Under18',   'label' => 'Under 18', 'hint' => 'Adolescent pregnancy (under 18)'],
            ['k' => 'Over35',    'label' => 'Over 35',  'hint' => 'Advanced maternal age (over 35)'],
        ],
        'vitals'  => [['BP', 'bp', ''], ['T', 'temp', '°'], ['HR', 'hr', ''], ['Wt', 'weight', 'kg']],
        'clear'   => 'clear',
        'clearHint' => 'Temperature, SpO₂, heart rate, breathing rate and pain within the general adult limits. Blood pressure is shown but NOT graded here, and maternity danger signs (pregnancy BP ≥ 140/90, haemorrhage, eclampsia, fetal distress) are not configured — clinical thresholds pending.',
    ] : ($anc ? [
        'title'   => 'ANC worklist',
        'label'   => 'CPN · antenatal care',
        'one'     => 'woman',
        'many'    => 'women',
        'care'    => '../cpn/cpn.php',
        'fiche'   => '../app/views/forms/form_copy_nurse.php',
        /* the ANC record's own age-risk question ("age < 18 or > 35"), on today's age */
        'groups'  => [
            ['k' => 'Age18to35', 'label' => '18 – 35',  'hint' => 'Outside the ANC age-risk bands'],
            ['k' => 'Under18',   'label' => 'Under 18', 'hint' => 'Age risk in the ANC record (under 18)'],
            ['k' => 'Over35',    'label' => 'Over 35',  'hint' => 'Age risk in the ANC record (over 35)'],
        ],
        'vitals'  => [['BP', 'bp', ''], ['T', 'temp', '°'], ['HR', 'hr', ''], ['Wt', 'weight', 'kg'], ['MUAC', 'muac', '']],
        /* graded: general IITT limits + the ANC blood-pressure rule (>= 140/90, Festus 13 Sep 2026) */
        'clear'   => 'clear',
        'clearHint' => 'Temperature, SpO₂, heart rate, breathing rate and pain within the general adult limits; blood pressure below 140/90 (140/90 raised, 160/110 severe). Other ANC danger signs (bleeding, fetal movement) are not graded here.',
    ] : ($adult ? [
        'title'   => $svcPretty . ' worklist',
        'label'   => $svcPretty,
        'one'     => 'patient',
        'many'    => 'patients',
        'care'    => '../opd/opd-adult.php',
        /* the adult page links the newer app/views/forms copy of the Fiche MUSA (it takes
           the service); PCIME links the older root copy. Each queue opens the one its own
           consultation page opens, so the nurse gets the same form from both places. */
        'fiche'   => '../app/views/forms/form_copy_nurse.php',
        'groups'  => [
            ['k' => 'Adult',  'label' => '12 and over', 'hint' => 'Adult triage limits (WHO IITT, age 12 and over)'],
            ['k' => 'Child',  'label' => '5 – 11',      'hint' => 'Child triage limits (WHO IITT, 5–12 year band)'],
            ['k' => 'Under5', 'label' => 'Under 5',     'hint' => 'Under 5: belongs in PCIME'],
        ],
        'vitals'  => [['T', 'temp', '°'], ['SpO₂', 'spo2', '%'], ['BP', 'bp', ''], ['HR', 'hr', ''], ['RR', 'resp', '']],
    ] : [
        'title'   => 'IMCI worklist',
        'label'   => 'PCIME',
        'max_age_years' => 5,        // 10 Dec 2026: PCIME takes children up to 5 years; older ones go to OPD (Open care refuses, server too)
        'over_service'  => 1,        // where an older patient is sent (OPD Adults)
        'over_label'    => 'OPD Adults',
        'one'     => 'child',
        'many'    => 'children',
        'care'    => '../pcmi/pcmi.php',
        'fiche'   => '../form_copy_nurse.php',
        'groups'  => [
            ['k' => 'White',  'label' => 'White',  'hint' => '2 months – 5 years', 'dot' => 1],
            ['k' => 'Red',    'label' => 'Red',    'hint' => '8 days – 2 months',  'dot' => 1],
            ['k' => 'Yellow', 'label' => 'Yellow', 'hint' => '0 – 7 days',         'dot' => 1],
        ],
        'vitals'  => [['T', 'temp', '°'], ['SpO₂', 'spo2', '%'], ['MUAC', 'muac', ''], ['RR', 'resp', ''], ['Wt', 'weight', 'kg']],
    ]));
}
