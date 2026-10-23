<?php
/** Pure rules: catalogue shape, code validation. No database. */
require __DIR__ . '/_bootstrap.php';
echo "catalogue\n";
$c = EyeRules::catalogue();
$codes = EyeRules::symptomCodes();
ok($codes === range(1, 24), '24 leaf symptom codes, 1..24 in order');
ok(count($c['assessment_items']) === 11 && array_column($c['assessment_items'], 'no') === range(1, 11), '11 assessment items numbered 1..11');
ok(EyeRules::otherSymptomCode() === 24, 'Other symptoms = code 24');
$g = array_column($c['symptom_groups'], 'symptoms', 'key');
ok(array_column($g['vision'], 'code') === [9, 10, 11, 12] && array_column($g['injury'], 'code') === [13, 14, 15, 16], 'groups keep eBuzima order (vision 9-12, injury 13-16)');
ok(!isset($c['symptom_groups'][0]['code']), 'headings carry no code (not stored)');
ok($c['service_id'] === 3 && $c['host_service_name'] === 'OPHTALMOLOGY', 'service 3, host spelling kept');
ok(EyeRules::codes('context') === [1, 2] && EyeRules::codes('eye') === [1, 2, 3, 4] && EyeRules::codes('treatment') === [1, 2, 3], 'context 1-2, eye 1-4, treatment 1-3');
ok($c['default_context'] === 2, 'default context is Regular');

echo "validation\n";
ok(EyeRules::isSymptom(24) && EyeRules::isSymptom('1') && !EyeRules::isSymptom(0) && !EyeRules::isSymptom(25) && !EyeRules::isSymptom('x') && !EyeRules::isSymptom(1.5) && !EyeRules::isSymptom(null), 'symptom codes: 1..24 only, integers only');
ok(EyeRules::isCode('eye', 4) && !EyeRules::isCode('eye', 5) && !EyeRules::isCode('context', 3) && !EyeRules::isCode('treatment', 0), 'list codes');
foreach ([1, 2, 3, 4, 5, 6, 7] as $n) ok(EyeRules::itemCodes($n) === [1, 2], "item $n: Yes/No = 1,2");
ok(EyeRules::itemCodes(8) === [1, 2, 3] && EyeRules::itemCodes(9) === [1, 2] && EyeRules::itemCodes(10) === [1, 2] && EyeRules::itemCodes(11) === [1, 2], 'items 8-11 codes');
ok(EyeRules::isItemCode(8, 3) && !EyeRules::isItemCode(8, 4) && !EyeRules::isItemCode(9, 3) && EyeRules::itemCodes(12) === [], 'item 8 has 3 answers, item 9 two, item 12 does not exist');
ok(EyeRules::isBothEyesItem(3) && EyeRules::isBothEyesItem(4) && !EyeRules::isBothEyesItem(1) && !EyeRules::isBothEyesItem(8), 'items 3 and 4 are answered once for both eyes');

echo "distance vision\n";
ok(EyeRules::worstDistance(1, 3) === 1 && EyeRules::worstDistance(3, 2) === 2 && EyeRules::worstDistance(null, 3) === 3 && EyeRules::worstDistance(null, null) === null, 'worst eye = lowest code; an unanswered eye is ignored; none → null');
ok(EyeRules::distanceLabel(1) === '< 6/60' && EyeRules::distanceLabel(3) === '6/12 +' && EyeRules::distanceLabel(null) === null, 'distance labels');
done();
