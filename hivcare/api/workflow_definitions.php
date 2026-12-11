<?php

function hiv_workflow_definitions()
{
    return [
        'hiv-testing' => ['label' => 'HIV Testing', 'prefix' => 'HTS'],
        'adult-hiv-enrollment' => ['label' => 'Adult HIV Enrollment', 'prefix' => 'AHE'],
        'pediatric-hiv-enrollment' => ['label' => 'Pediatric HIV Enrollment', 'prefix' => 'PHE'],
        'exposed-infant-enrollment' => ['label' => 'Exposed Infant Follow-up', 'prefix' => 'EIE'],
        'adult-hiv-followup' => ['label' => 'Adult HIV Follow-up', 'prefix' => 'AFU'],
        'pediatric-hiv-followup' => ['label' => 'Pediatric HIV Follow-up', 'prefix' => 'PFU'],
        'hiv-cbs' => ['label' => 'HIV Case-Based Surveillance', 'prefix' => 'CBS'],
        'vmmc' => ['label' => 'VMMC', 'prefix' => 'VMMC'],
        'prep-management' => ['label' => 'PrEP Management', 'prefix' => 'PREP'],
        'pep-management' => ['label' => 'PEP Management', 'prefix' => 'PEP'],
        'kpop-management' => ['label' => 'KPOP Management', 'prefix' => 'KPOP'],
        'discordant-couples' => ['label' => 'Discordant Couples Management', 'prefix' => 'DC'],
        'queue-management' => ['label' => 'Queue Management', 'prefix' => 'QUE'],
        'vital-signs' => ['label' => 'Vital Signs', 'prefix' => 'VS'],
        'family-planning' => ['label' => 'Family Planning', 'prefix' => 'FP']
    ];
}

function hiv_workflow_definition($type)
{
    $definitions = hiv_workflow_definitions();
    return $definitions[$type] ?? null;
}

/* Option lists of the treatment fields shared by HIV Enrollment, ART Initiation
   and HIV Follow-up. Mirrors the definitions rendered by the frontend
   (hivcare-frontend/src/workflows/medisoftWorkflows.js) - keep the two in sync.
   Values completed from one service are matched against these lists. */
function hiv_workflow_field_options($key)
{
    switch ($key) {
        case 'whoStage':
            return ['Stade OMS I / WHO Stage I', 'Stade OMS II / WHO Stage II', 'Stade OMS III / WHO Stage III', 'Stade OMS IV / WHO Stage IV'];
        case 'regimenLine':
            return ['First line', 'Second line', 'Third line'];
        case 'regimen':
            return [
                'TDF/3TC/DTG', 'ABC/3TC + DTG', 'TDF/3TC/EFV', 'ABC/3TC + EFV', 'AZT/3TC/ATV/r',
                'AZT/3TC/LPV/r', 'AZT/3TC/DTG', 'TDF/3TC/ATV/r', 'TDF/3TC/LPV/r', 'ABC/3TC/ATV/r',
                'ABC/3TC/LPV/r', 'DRV/r + DTG + optimized NRTIs', 'RAL/ETV/DRV/r', 'AZT + NVP',
                'AZT + 3TC + NVP', 'NVP prophylaxis', 'Other / specialist regimen'
            ];
        case 'line':
            return ['Première ligne / First line', 'Deuxième ligne / Second line', 'Troisième ligne / Third line'];
        case 'dsdmGroup':
        case 'dsdModel':
            return [
                'Stable / Stable', 'Instable / Unstable', 'Nouveau TAR (initié récemment) / New ART (newly initiated)',
                'Enceinte ou allaitante / Pregnant or breastfeeding', 'Enfant / Adolescent / Child / adolescent',
                'Maladie avancée du VIH / Advanced HIV disease', 'Charge virale non supprimée / Unsuppressed viral load',
                'TAR de troisième ligne / Third-line ART', 'PTME / PMTCT', 'Population clé / Key population',
                'Groupe communautaire TAR / Community ART group', 'Autre / Other'
            ];
        default:
            return [];
    }
}
