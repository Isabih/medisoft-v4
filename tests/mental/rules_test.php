<?php
/** PHQ-9 rules. No database. Kroenke, Spitzer & Williams 2001. */
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/models/mental/Phq9Rules.php';
require_once $ROOT . '/app/models/mental/MentalCatalogue.php';

echo "severity bands\n";
foreach ([0 => 1, 4 => 1, 5 => 2, 9 => 2, 10 => 3, 14 => 3, 15 => 4, 19 => 4, 20 => 5, 27 => 5] as $total => $band) {
    ok(Phq9Rules::severity($total) === $band, "total $total → severity $band");
}
throws(fn() => Phq9Rules::severity(28), 'total 28 refused', 'between 0 and 27');

echo "provisional diagnosis\n";
$all = function (int $n) { $s = []; for ($i = 1; $i <= 9; $i++) $s[$i] = $n; return $s; };
$z = $all(0);
ok(Phq9Rules::algorithm($z) === 'none' && Phq9Rules::summarise($z)['total'] === 0, 'all zeros: none, total 0');
ok(Phq9Rules::summarise($all(3))['algorithm'] === 'mdd_possible' && Phq9Rules::summarise($all(3))['total'] === 27, 'all 3s: major depressive, total 27');

$five = [1 => 2, 2 => 0, 3 => 2, 4 => 2, 5 => 2, 6 => 2, 7 => 0, 8 => 0, 9 => 0];
$sum = Phq9Rules::summarise($five);
ok($sum['algorithm'] === 'mdd_possible' && $sum['total'] === 10 && $sum['severity'] === 3 && $sum['item9_positive'] === 0, 'five items at 2, including item 1: major depressive, moderate');

$other = [1 => 2, 2 => 2, 3 => 0, 4 => 0, 5 => 0, 6 => 0, 7 => 0, 8 => 0, 9 => 0];
ok(Phq9Rules::algorithm($other) === 'other_depressive' && Phq9Rules::summarise($other)['total'] === 4, 'items 1 and 2 at 2: other depressive, total 4');

$noCore = [1 => 0, 2 => 1, 3 => 2, 4 => 2, 5 => 2, 6 => 2, 7 => 2, 8 => 0, 9 => 0];
ok(Phq9Rules::algorithm($noCore) === 'none', 'five counted without item 1 or 2 at ≥ 2: none');

$item9 = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0, 6 => 0, 7 => 0, 8 => 0, 9 => 1];
$sum = Phq9Rules::summarise($item9);
ok($sum['item9_positive'] === 1 && $sum['algorithm'] === 'none' && $sum['total'] === 1 && $sum['severity'] === 1, 'item 9 alone: flag, no syndrome, minimal');

$score2 = [1 => 2, 2 => 2, 3 => 2, 4 => 2, 5 => 2, 6 => 0, 7 => 0, 8 => 0, 9 => 0];
ok(Phq9Rules::algorithm($score2) === 'mdd_possible', 'a score of 2 counts (the published rule, not eBuzima’s score-of-3 rule)');

ok(Phq9Rules::summarise([1 => 0, 9 => 1]) === null, 'an incomplete form has no total');
ok(Phq9Rules::ITEM9_FLAG_APPROVED === false && Phq9Rules::ITEM9_FLAG_TEXT !== '', 'item-9 wording is an explicit placeholder');
ok(Phq9Rules::RULE_VERSION === 'kroenke2001', 'rule version is kroenke2001');

echo "catalogue\n";
$cat = MentalCatalogue::all();
ok(count($cat['mse']) === 23, '23 MSE items');
ok(count($cat['phq9']) === 9 && count($cat['classification']) === 11, '9 PHQ items and 11 classifications');
ok(MentalCatalogue::mseResponseOk('hallucinations', 'auditory') && !MentalCatalogue::mseResponseOk('hallucinations', 'Auditory'), 'MSE stores codes, not labels');
ok(!MentalCatalogue::mseResponseOk('mood', 'other'), 'mood has no Other answer');
ok(MentalCatalogue::has('classification', 5) && !MentalCatalogue::has('classification', 12), 'classification 5 is valid, 12 is not');
done();
