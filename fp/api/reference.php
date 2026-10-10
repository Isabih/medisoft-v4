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
    'catchmentAreas'    => ['Kinyinya','Kimironko','Bumbogo','Gatsata','Nduba','Remera','Jali','Ndera','Muhima','Kacyiru','Kanombe','Niboye'],
    'dischargeStatuses' => ['Phase out','Lost of support','Transferred Out'],
]);
