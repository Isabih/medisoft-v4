<?php
/* =============================================================================
   GET /api/reference.php - reference lists for dropdowns.
   Methods come from the fp_methods table; the remaining lists are served
   from configuration here until they get admin screens of their own.
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('GET');

$methods = db()->query(
    "SELECT method_key AS `key`, name, icon_key AS iconKey, color_class AS color, swatch
     FROM fp_methods WHERE active = 1 ORDER BY sort_order")->fetchAll();

json_ok([
    'methods'           => $methods,
    'consultationTypes' => ['New initiation','Method continuation','Method switch','Removal','Side-effect review','Counseling only'],
    'educationLevels'   => ['Primary','Secondary','Tertiary','University','None'],
    'professions'       => ['Farmer','Teacher','Trader','Health worker','Student','Civil servant','Other'],
    'maritalStatuses'   => ['Single','Married','Cohabiting','Separated','Divorced','Widowed'],
    'transportModes'    => ['Walking','Bicycle','Motorcycle','Car','Public transport'],
    /* Zone codes as Medisoft's reception form sets them
       (app/views/register_patient.php -> PatientController.php, written to
       patients.department_aff with 'Z' as the default). This used to be a list
       of Kigali sector names, which named no real catchment at any other
       centre and could never match what the host already held for a patient. */
    'catchmentAreas'    => [
        ['value' => 'Z',  'label' => 'Z - Zone'],
        ['value' => 'HZ', 'label' => 'HZ - Hors Zone'],
        ['value' => 'HD', 'label' => 'HD - Hors District'],
    ],
    'dischargeStatuses' => ['Phase out','Lost of support','Transferred Out'],
]);
