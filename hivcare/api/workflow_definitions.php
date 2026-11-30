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
