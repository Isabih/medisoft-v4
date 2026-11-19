<?php
/** DentalRules: FDI, age bands, act classification, set validation, tariff normalisation. Pure, no DB. */
require __DIR__ . '/_bootstrap.php';

echo "FDI\n";
$perm = DentalRules::teethOf('permanent'); $prim = DentalRules::teethOf('primary');
ok(count($perm) === 32 && count($prim) === 20, '32 permanent + 20 primary teeth');
foreach ([18, 11, 21, 28, 31, 38, 41, 48] as $t) ok(DentalRules::isValidTooth($t), "permanent $t valid");
foreach ([55, 51, 61, 65, 71, 75, 81, 85] as $t) ok(DentalRules::isValidTooth($t), "primary $t valid");
ok(count(array_filter($perm, fn($t) => intdiv($t, 10) === 4)) === 8, 'quadrant 4 (41-48) present (eBuzima bug not copied)');
ok(count(array_filter($prim, fn($t) => intdiv($t, 10) === 8)) === 5, 'quadrant 8 (81-85) present');
foreach ([0, 10, 19, 20, 29, 39, 49, 50, 56, 66, 76, 86, 99, 110, -11, '36a', '3 6', 36.5, null, true, [36]] as $bad) {
    ok(!DentalRules::isValidTooth($bad), 'invalid FDI ' . json_encode($bad));
}
ok(DentalRules::isValidTooth('36'), "digit string '36' accepted");
foreach ([1, 4, 5, 8] as $q) ok(DentalRules::isValidQuadrant($q), "quadrant $q valid");
foreach ([0, 9, -1, '1x'] as $q) ok(!DentalRules::isValidQuadrant($q), 'quadrant ' . json_encode($q) . ' invalid');
ok(DentalRules::isValidArch(1) && DentalRules::isValidArch(2) && !DentalRules::isValidArch(3) && !DentalRules::isValidArch(0), 'arch 1/2 only');

echo "age bands (eBuzima, pending dentist)\n";
$cases = [[0, 'primary'], [5, 'primary'], [5.99, 'primary'], [6, 'mixed'], [11, 'mixed'], [11.99, 'mixed'], [12, 'permanent'], [80, 'permanent'],
          [null, 'unknown'], ['', 'unknown'], [-1, 'unknown'], ['abc', 'unknown']];
foreach ($cases as [$y, $want]) ok(DentalRules::bandForAge($y) === $want, 'age ' . json_encode($y) . " -> $want");

echo "act classification\n";
ok(DentalRules::isDentalAct('Extraction adult', 'Dentistry'), 'Dentistry speciality is dental');
ok(DentalRules::isDentalAct('Frenectomy [frein lingual/ frenectomie ]', 'Dentistry'), 'Frenectomy (no keyword) is dental by speciality');
ok(!DentalRules::isDentalAct('Insertion of subdermal contraceptive implant', 'Ob/Gyn'), 'contraceptive implant is NOT dental (speciality wins)');
ok(!DentalRules::isDentalAct('Extraction of foreign body of skin and subcutaneous tissue', 'Dermatology'), 'skin foreign-body extraction is NOT dental');
ok(DentalRules::isDentalAct('Root canal therapy-two canals', null), 'no speciality: name rule matches root canal');
ok(DentalRules::isDentalAct('Pulpotomy of molar', ''), 'no speciality: name rule matches molar');
ok(!DentalRules::isDentalAct('Simple suture', null), 'no speciality: suture is not dental');
ok(DentalRules::unitOf('Gross scaling and polishing per quadrant') === 'quadrant', 'per quadrant');
ok(DentalRules::unitOf('External bleaching - chairside per arch') === 'arch', 'per arch');
ok(DentalRules::unitOf('Extraction adult') === 'tooth', 'per tooth by default');
ok(DentalRules::unitOf('Enameloplasty per tooth') === 'tooth', 'per tooth (explicit)');
ok(DentalRules::takesSurface('Permanent filling with composite-small'), 'composite filling takes a surface');
ok(DentalRules::takesSurface('Temporary filling with zoe'), 'temporary filling takes a surface');
ok(!DentalRules::takesSurface('Extraction adult'), 'extraction takes no surface');

echo "surfaces\n";
ok(DentalRules::normaliseSurface('dom') === 'MOD', "'dom' -> 'MOD' (canonical order)");
ok(DentalRules::normaliseSurface('') === null && DentalRules::normaliseSurface(null) === null, 'blank surface allowed');
throws(fn() => DentalRules::normaliseSurface('MX'), 'surface X refused', 'not one of');
throws(fn() => DentalRules::normaliseSurface('MM'), 'surface twice refused', 'twice');

echo "set validation\n";
$r = DentalRules::validateSet('Extraction adult', 2, [['tooth' => 36], ['tooth' => '46']]);
ok(count($r) === 2 && $r[1]['tooth'] === 46 && $r[0]['quadrant'] === null, 'per-tooth: 2 teeth for qty 2');
ok(DentalRules::validateSet('Extraction adult', 2, [['tooth' => 36]]) !== [], 'fewer teeth than quantity is fine (filled progressively)');
ok(DentalRules::validateSet('Extraction adult', 2, []) === [], 'empty set is fine (clears)');
throws(fn() => DentalRules::validateSet('Extraction adult', 1, [['tooth' => 36], ['tooth' => 46]]), 'more teeth than quantity refused', 'for 1 tooth');
throws(fn() => DentalRules::validateSet('Extraction adult', 3, [['tooth' => 36], ['tooth' => 36]]), 'duplicate tooth refused', 'twice');
throws(fn() => DentalRules::validateSet('Extraction adult', 1, [['tooth' => 19]]), 'invalid FDI refused', 'not an FDI');
throws(fn() => DentalRules::validateSet('Extraction adult', 1, [['quadrant' => 1]]), 'quadrant on a per-tooth act refused', 'per tooth');
throws(fn() => DentalRules::validateSet('Extraction adult', 1, [['tooth' => 36, 'surface' => 'O']]), 'surface on an extraction refused', 'fillings only');
$r = DentalRules::validateSet('Permanent filling with composite-small', 1, [['tooth' => 36, 'surface' => 'om']]);
ok($r[0]['surface'] === 'MO', 'filling surface normalised to MO');
$r = DentalRules::validateSet('Gross scaling and polishing per quadrant', 4, [['quadrant' => 1], ['quadrant' => 4]]);
ok($r[1]['quadrant'] === 4 && $r[1]['tooth'] === null, 'per-quadrant act takes quadrants (incl. 4)');
throws(fn() => DentalRules::validateSet('Gross scaling and polishing per quadrant', 2, [['tooth' => 36]]), 'tooth on a per-quadrant act refused', 'per quadrant');
throws(fn() => DentalRules::validateSet('Gross scaling and polishing per quadrant', 2, [['quadrant' => 9]]), 'quadrant 9 refused', 'not a quadrant');
$r = DentalRules::validateSet('External bleaching - full tray per arch', 2, [['arch' => 1], ['arch' => 2]]);
ok($r[0]['arch'] === 1 && $r[1]['arch'] === 2, 'per-arch act takes upper and lower');
throws(fn() => DentalRules::validateSet('External bleaching - full tray per arch', 1, [['arch' => 3]]), 'arch 3 refused', 'not an arch');

echo "quantity reduced below the chosen teeth\n";
// host line went from 3 to 1 after 36, 46, 47 were chosen
throws(fn() => DentalRules::validateSet('Extraction adult', 1, [['tooth' => 36], ['tooth' => 46], ['tooth' => 47], ['tooth' => 48]], [36, 46, 47]), 'adding while over quantity refused', 'for 1 tooth');
throws(fn() => DentalRules::validateSet('Extraction adult', 1, [['tooth' => 36], ['tooth' => 48]], [36, 46, 47]), 'swapping while over quantity refused', 'for 1 tooth');
ok(count(DentalRules::validateSet('Extraction adult', 1, [['tooth' => 36], ['tooth' => 46]], [36, 46, 47])) === 2, 'removing one while still over quantity accepted');
ok(count(DentalRules::validateSet('Extraction adult', 1, [['tooth' => 36]], [36, 46, 47])) === 1, 'removing down to the quantity accepted');
throws(fn() => DentalRules::validateSet('Extraction adult', 1, [['tooth' => 36], ['tooth' => 46], ['tooth' => 47]], [36, 46, 47]), 'resaving the same over-quantity set refused', 'for 1 tooth');

echo "tariff normalisation\n";
ok(DentalRules::norm('Flouride application') === DentalRules::norm('Fluoride Application'), 'flouride == fluoride, case-insensitive');
ok(DentalRules::norm('Extraction of decidous tooth') === DentalRules::norm('Extraction of deciduous tooth'), 'decidous == deciduous');
ok(DentalRules::norm('Indirect pulp caping') === DentalRules::norm('Indirect pulp capping'), 'caping == capping');
ok(DentalRules::norm('Curretage of alveolar socket per quadrant') === DentalRules::norm('Curettage of alveolar socket per quadrant'), 'curretage == curettage');
ok(DentalRules::norm('Curetage of periodontal pocket') === DentalRules::norm('curettage of periodontal pocket'), 'curetage == curettage');
ok(DentalRules::norm('Impression taking and casting, arginate, per arch') === DentalRules::norm('Impression taking and casting alginate per arch'), 'arginate == alginate, punctuation ignored');
ok(DentalRules::norm('Détartrage') === 'detartrage', 'accents folded');
ok(DentalRules::norm('Filling with glass ionomer cement (GIC)-large') === 'filling with glass ionomer cement gic large', 'hyphen/brackets -> spaces');
ok(in_array('frenectomy', DentalRules::nameKeys('Frenectomy [frein lingual/ frenectomie ]'), true), 'bracketed aside dropped in the second key');
ok(DentalRules::norm('Gross scaling and polishing') !== DentalRules::norm('Gross scaling and polishing per quadrant'), 'per-quadrant variant stays a different act');

$acts = [
    ['act_id' => 1, 'act' => 'FLUORIDE APPLICATION', 'ta' => 100],
    ['act_id' => 2, 'act' => 'Extraction of deciduous tooth'],
    ['act_id' => 3, 'act' => 'Gross scaling and polishing per quadrant'],
    ['act_id' => 4, 'act' => 'Frenectomy [frein lingual/ frenectomie ]'],
    ['act_id' => 5, 'act' => 'Insertion of subdermal contraceptive implant'],
];
$g = DentalRules::tariffGap($acts);
ok(count($g['present']) + count($g['missing']) === 56, 'gap list covers all 56 eBuzima procedures');
$names = array_column($g['present'], 'procedure');
ok($names === ['Extraction of decidous tooth', 'Flouride application', 'Frenectomy', 'Gross scaling and polishing per quadrant'], 'present: ' . implode(', ', $names));
ok(!in_array('Gross scaling and polishing', $names, true), 'plain scaling not matched by the per-quadrant act');
ok($g['present'][1]['acts'][0]['ta'] === 100, 'host price passed through untouched for a matched act');
ok(!array_key_exists('ta', $g['missing'][0]), 'a missing procedure carries no price');
ok(DentalRules::tariffGap([])['missing'][0]['procedure'] === 'Apexification' && count(DentalRules::tariffGap([])['missing']) === 56, 'empty catalogue: all 56 missing, in eBuzima order');
done();
