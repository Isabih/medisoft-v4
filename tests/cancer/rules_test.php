<?php
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/models/cancer/CancerRules.php';

echo "rules_test\n";
ok(CancerRules::validDate('2026-11-17'), 'valid date');
ok(!CancerRules::validDate('17-11-2026'), 'invalid date');
ok(CancerRules::inList('via', CancerRules::SCREENING_METHODS), 'via method');
$w = CancerRules::cervicalWarnings([]);
ok(count($w) >= 3, 'cervical missing required warns');
$w2 = CancerRules::cervicalWarnings([
    'service_unit' => 'opd',
    'past_screened' => 'yes',
    'hiv_status' => 'negative',
    'screening_method' => 'via',
]);
ok(in_array('Past screening method is required when previously screened', $w2, true), 'past method conditional');
$w3 = CancerRules::breastWarnings(['entry_mode' => 'followup']);
ok(in_array('Breast follow-up reason is required when entry mode is Follow-up', $w3, true), 'breast followup reason');
$json = CancerRules::encodeJson(['a' => 1]);
ok($json === '{"a":1}', 'encode json');
ok(CancerRules::decodeJson($json)['a'] === 1, 'decode json');
done();
