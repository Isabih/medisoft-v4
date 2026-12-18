<?php
/**
 * settings/layout/registry.php — the ONE list of every Settings area (23 Nov 2026).
 *
 * settings/index.php (the overview cards) and settings/layout/sidebar.php (the menu) are both drawn from it, so a new
 * page is added in one place and can no longer appear in one and be missing from the other.
 *
 * Each item:
 *   id      the $hz_settings_page value the page sets (highlights the menu item)
 *   label   title on the card;  menu: shorter title for the sidebar (defaults to label)
 *   icon    Font Awesome 5 class;  href: relative to <base> (the Medisoft root)
 *   what    one sentence: what this area is, in plain words
 *   when    one sentence: when an administrator opens it
 *   schema  ModuleSchemaHealer module ids whose tables/columns belong to it (live status on the overview), or []
 *   danger  true for a page that can delete or rewrite data (shown with a warning on the overview)
 */
const HZ_SETTINGS_GROUPS = [
    'config' => [
        'label' => 'Billing & payments',
        'help'  => 'How patients are charged and how payments reach the facility. Changes here apply to every service at once.',
        'items' => [
            ['id' => 'insurance-billing', 'label' => 'Insurance Billing', 'icon' => 'fa-shield-alt', 'href' => 'settings/insurance-billing.php',
             'what' => 'How the insured part of a bill is calculated: one insurance percentage, or Ticket Modérateur.',
             'when' => 'When the facility changes its billing method, or a bill shows the wrong patient share.', 'schema' => []],
            ['id' => 'irembo', 'label' => 'Irembo', 'icon' => 'fa-credit-card', 'href' => 'settings/irembo.php',
             'what' => 'The Irembo e-payment account: keys (stored encrypted), status checks, recent activity and the log.',
             'when' => 'When setting up Irembo, renewing keys, or a payment confirmation does not arrive.', 'schema' => []],
            ['id' => 'irembo-payment', 'label' => 'IremboPay', 'icon' => 'fa-money-check-alt', 'href' => 'settings/irembo-payment.php',
             'what' => 'Which payment route is active: the automatic central IremboPay, or the local backup.',
             'when' => 'When central IremboPay is down and the facility must switch to the local backup (or back).', 'schema' => []],
        ],
    ],
    'maternal' => [
        'label' => 'Mother & child',
        'help'  => 'Pregnancy, delivery, family planning and child health. Opening a page checks its files and database and repairs what is missing.',
        'items' => [
            ['id' => 'cpn', 'label' => 'CPN (Antenatal care)', 'menu' => 'CPN', 'icon' => 'fa-baby-carriage', 'href' => 'settings/cpn_deployment.php',
             'what' => 'The antenatal record (service 2): patient details, consultation, investigations, treatment, the follow-up package, TD vaccination and discharge, in the anc_ tables.',
             'when' => 'After an update, or when an ANC form does not save or the ANC dashboard is empty.', 'schema' => ['anc']],
            ['id' => 'maternity', 'label' => 'Maternity', 'icon' => 'fa-baby', 'href' => 'settings/maternity_deployment.php',
             'what' => 'The maternity ward record (labour, delivery, newborn, postpartum) and the follow-up of expected deliveries and postnatal checks.',
             'when' => 'After an update, or when a maternity form does not save or the follow-up list is empty.', 'schema' => ['maternity']],
            ['id' => 'pf', 'label' => 'Family Planning (PF)', 'menu' => 'Family Planning', 'icon' => 'fa-notes-medical', 'href' => 'settings/dashboard.php',
             'what' => 'The Family Planning module: its fp_ tables and views, migrations, billing rules and the link to maternity deliveries.',
             'when' => 'After an update, or when PF billing or postpartum (PPFP) figures look wrong.', 'schema' => ['fp']],
            ['id' => 'nutrition', 'label' => 'Nutrition', 'icon' => 'fa-apple-alt', 'href' => 'settings/nutrition_deployment.php',
             'what' => 'Malnutrition, FBF distribution and growth monitoring: the nut_ tables, the Nutrition service (18) and its products.',
             'when' => 'After an update, or before starting nutrition registers at a new facility.', 'schema' => ['nutrition']],
            ['id' => 'asrh', 'label' => 'ASRH', 'icon' => 'fa-user-friends', 'href' => 'settings/asrh_deployment.php',
             'what' => 'Adolescent sexual and reproductive health registers: IEC group sessions and individual counselling (service 19).',
             'when' => 'After an update, or when an ASRH register does not save.', 'schema' => ['asrh']],
        ],
    ],
    'hiv' => [
        'label' => 'HIV care & prevention',
        'help'  => 'Antiretroviral treatment and the five prevention services. Each prevention service has its own clients and records tables and shares lab_visit_status.',
        'items' => [
            ['id' => 'hiv', 'label' => 'HIV Care (ARV)', 'menu' => 'HIV Care', 'icon' => 'fa-ribbon', 'href' => 'settings/hiv_deployment.php',
             'what' => 'Antiretroviral therapy: the hiv_ tables and views, migrations and the OpenMRS imports.',
             'when' => 'After an update, or when importing patients from OpenMRS.', 'schema' => ['hivcare']],
            ['id' => 'prep', 'label' => 'PrEP Management', 'menu' => 'PrEP', 'icon' => 'fa-pills', 'href' => 'settings/prep_deployment.php',
             'what' => 'Pre-exposure prophylaxis: its clients, records and settings tables, and the PrEP service (21).',
             'when' => 'After an update, or before the first PrEP client at a facility.', 'schema' => ['prep']],
            ['id' => 'pep', 'label' => 'PEP Management', 'menu' => 'PEP', 'icon' => 'fa-user-shield', 'href' => 'settings/pep_deployment.php',
             'what' => 'Post-exposure prophylaxis: its clients, records and settings tables, and the PEP service (23).',
             'when' => 'After an update, or before the first PEP client at a facility.', 'schema' => ['pep']],
            ['id' => 'hts', 'label' => 'HIV Testing Services', 'menu' => 'HIV Testing (HTS)', 'icon' => 'fa-vial', 'href' => 'settings/hts_deployment.php',
             'what' => 'HIV testing and counselling: its clients, records and settings tables, and the HTS service (22).',
             'when' => 'After an update, or before the first HTS client at a facility.', 'schema' => ['hts']],
            ['id' => 'kpop', 'label' => 'Key Population', 'icon' => 'fa-users', 'href' => 'settings/kpop_deployment.php',
             'what' => 'Key population prevention services: its clients, records and settings tables, and the KPOP service (25).',
             'when' => 'After an update, or before the first KPOP client at a facility.', 'schema' => ['kpop']],
            ['id' => 'vmmc', 'label' => 'VMMC', 'icon' => 'fa-cut', 'href' => 'settings/vmmc_deployment.php',
             'what' => 'Voluntary medical male circumcision: its clients, records and settings tables, and the VMMC service (26).',
             'when' => 'After an update, or before the first VMMC client at a facility.', 'schema' => ['vmmc']],
            ['id' => 'disco', 'label' => 'Discordant Couples', 'icon' => 'fa-venus-mars', 'href' => 'settings/disco_deployment.php',
             'what' => 'Care for couples where one partner is HIV-positive: its clients, records and settings tables (service 24).',
             'when' => 'After an update, or before the first discordant couple at a facility.', 'schema' => ['disco']],
        ],
    ],
    'specialised' => [
        'label' => 'Chronic & specialised care',
        'help'  => 'Long-term conditions and specialised clinics. Each has its own tables (with a prefix such as ncd_, eye_, dn_, mh_) and its own self-test.',
        'items' => [
            ['id' => 'ncd', 'label' => 'NCDs (HEARTS360)', 'menu' => 'NCDs', 'icon' => 'fa-heartbeat', 'href' => 'settings/ncd_deployment.php',
             'what' => 'Hypertension and diabetes (HEARTS360): the ncd_ tables and views, migrations and the nightly job.',
             'when' => 'After an update, or when the NCD follow-up or nightly job reports a problem.', 'schema' => ['hearts360']],
            ['id' => 'eye', 'label' => 'Eye care', 'icon' => 'fa-eye', 'href' => 'settings/eye_deployment.php',
             'what' => 'The eye clinic: the eye_ tables, migrations and the self-test.',
             'when' => 'After an update, or when an eye visit does not save.', 'schema' => ['eye']],
            ['id' => 'dental', 'label' => 'Dental', 'icon' => 'fa-tooth', 'href' => 'settings/dental_deployment.php',
             'what' => 'The dental clinic (service 9): tooth chart, presumptive diagnoses and act notes in the dn_ tables, and the self-test.',
             'when' => 'After an update, or when a dental visit or tooth chart does not save.', 'schema' => ['dental']],
            ['id' => 'mental', 'label' => 'Mental Health', 'icon' => 'fa-brain', 'href' => 'settings/mental_deployment.php',
             'what' => 'The mental health programme (service 11): enrolment, visits, mental state exam and PHQ-9 in the mh_ tables.',
             'when' => 'After an update, or when the mental health programme page does not load or save.', 'schema' => ['mental']],
            ['id' => 'cancer', 'label' => 'Cancer Screening', 'icon' => 'fa-hand-holding-medical', 'href' => 'settings/cancer_deployment.php',
             'what' => 'Breast and cervical cancer screening: the cancer_ tables, the screening service, consult acts and the self-test.',
             'when' => 'After an update, or before starting screening at a facility.', 'schema' => ['cancer']],
            ['id' => 'surgery', 'label' => 'Surgery', 'icon' => 'fa-procedures', 'href' => 'settings/surgery_deployment.php',
             'what' => 'The surgery service (8): procedures and the safety checklist in the sg_ tables, and the self-test.',
             'when' => 'After an update, or when a procedure or checklist does not save.', 'schema' => ['surgery']],
            ['id' => 'physio', 'label' => 'Physiotherapy', 'icon' => 'fa-walking', 'href' => 'settings/physio_deployment.php',
             'what' => 'The physiotherapy service (15): the Physio exam, appointments (Next RDV) and the unit settings in the phy_ tables, and the self-test.',
             'when' => 'After an update, or when a Physio exam, the Calendar or Physiotherapy settings do not load or save.', 'schema' => ['physio']],
            ['id' => 'ipd', 'label' => 'Inpatient (IPD)', 'menu' => 'Inpatient', 'icon' => 'fa-bed', 'href' => 'settings/ipd_deployment.php',
             'what' => 'Hospitalisation: rooms and beds, admissions, transfers, medication administration (MAR), observations, oxygen and therapy.',
             'when' => 'After an update, before opening the ward, or when the bed census looks wrong.', 'schema' => ['ipd']],
        ],
    ],
    'flow' => [
        'label' => 'Patient flow & shared services',
        'help'  => 'What every service relies on: the shared visit record, moving patients between services or facilities, and the pharmacy.',
        'items' => [
            ['id' => 'care', 'label' => 'Shared care record', 'menu' => 'Shared care record', 'icon' => 'fa-clipboard-list', 'href' => 'settings/care_deployment.php',
             'what' => 'The visit history and physical exam every consultation page shares (care_ tables). Mental Health, Inpatient and Surgery need it first.',
             'when' => 'After an update, or when the visit history or physical exam is missing on a consultation.', 'schema' => ['care']],
            ['id' => 'etransfer', 'label' => 'E-transfer (RHIE)', 'menu' => 'E-transfer', 'icon' => 'fa-exchange-alt', 'href' => 'settings/etransfer_deployment.php',
             'what' => 'Referrals to other facilities through the national HIE: the transfer tables, the upload service, transfer IDs and staff licences.',
             'when' => 'When a transfer does not reach the HIE, or a clinician has no licence number.', 'schema' => ['core']],
            ['id' => 'internal-transfer', 'label' => 'Internal Transfer', 'icon' => 'fa-random', 'href' => 'settings/internal_transfer_deployment.php',
             'what' => 'Sending a patient from one service to another inside the facility: the internal_transfers log and the Doctors & Specialist queue.',
             'when' => 'When a patient sent to another service does not appear in its queue.', 'schema' => ['core']],
            ['id' => 'pharmacy', 'label' => 'Pharmacy', 'icon' => 'fa-prescription-bottle-alt', 'href' => 'settings/pharmacy_deployment.php',
             'what' => 'Dispensing and stock, and the daily sending of consumption and stock levels to RMS.',
             'when' => 'When setting up the pharmacy, switching RMS sending on or off, or a sending fails.', 'schema' => ['pharmacy']],
        ],
    ],
    'database' => [
        'label' => 'Database & maintenance',
        'help'  => 'Tools that act on the whole database. Migrations is safe (it only adds). The other two can delete or rewrite data: take a backup first.',
        'items' => [
            ['id' => 'migrations', 'label' => 'Database Migrations', 'menu' => 'Migrations', 'icon' => 'fa-layer-group', 'href' => 'settings/migrations.php',
             'what' => 'Every module in one place: checks all tables and columns, applies pending migrations and repairs what is missing, with a history of each attempt.',
             'when' => 'After every update (git pull), or when any module reports a missing table or column.', 'schema' => []],
            ['id' => 'server-speed', 'label' => 'Server speed', 'icon' => 'fa-tachometer-alt', 'href' => 'settings/server_speed.php',
             'what' => 'What makes Medisoft slow on the server computer itself (OPcache, compression, database memory, free disk and memory), with the fix for each; on Ubuntu, the automatic setup that runs at sign-in.',
             'when' => 'When pages are slow for everyone, after installing a new server, or to see the last automatic run on Ubuntu.', 'schema' => []],
            ['id' => 'collect-upids', 'label' => 'UPID Collection', 'icon' => 'fa-id-card', 'href' => 'tools/collect_upids.php',
             'what' => 'Patients who still have a temporary UP- ID or a UPID with spaces: fetches their real UPID from the HIE, one by one or a page at a time.',
             'when' => 'Before RHIE uploads, or when an upload or transfer fails because of an invalid UPID.', 'schema' => []],
            ['id' => 'tables', 'label' => 'Table Resets', 'icon' => 'fa-eraser', 'href' => 'settings/tables.php', 'danger' => true,
             'what' => 'Empties a chosen table (patients, orders, queue…) and restarts its numbering, or sets the HIE status back.',
             'when' => 'Only to clear test data before go-live. It cannot be undone.', 'schema' => []],
            ['id' => 'auto-increment', 'label' => 'Auto Increment / Primary Keys', 'menu' => 'Auto Increment / PKs', 'icon' => 'fa-key', 'href' => 'settings/auto_increment.php', 'danger' => true,
             'what' => 'Finds tables that lost their primary key and restores AUTO_INCREMENT + PRIMARY KEY on them.',
             'when' => 'When saving fails with "Duplicate entry \'0\'" or "Field id doesn\'t have a default value", typically after an import.', 'schema' => []],
        ],
    ],
    'help' => [
        'label' => 'Guides',
        'help'  => 'Reference documents for whoever installs or updates Medisoft at a facility.',
        'items' => [
            ['id' => 'guides', 'label' => 'Deployment Guides', 'icon' => 'fa-book', 'href' => 'settings/deployment-guides.html',
             'what' => 'The deployment reference for the prevention modules: files to copy, files changed in Medisoft, database objects and go-live steps.',
             'when' => 'Before installing a prevention module at a new facility.', 'schema' => []],
        ],
    ],
];

/** Every item with its group key, in order. */
function hz_settings_items(): array
{
    $out = [];
    foreach (HZ_SETTINGS_GROUPS as $g => $grp) foreach ($grp['items'] as $it) $out[] = $it + ['group' => $g, 'danger' => false, 'schema' => []];
    return $out;
}
