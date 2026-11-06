<?php
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/models/ipd/IpdRules.php';
require_once $ROOT . '/app/models/ipd/IpdCatalogue.php';
$cat = IpdCatalogue::all();
$patterns = $cat['mar']['patterns'];
$max = (int) $cat['mar']['max_days'];

echo "nights and oxygen\n";
ok(IpdRules::nights('2026-10-25', '2026-10-25') === 1, 'the same calendar day is 1 night');
ok(IpdRules::nights('2026-10-25 07:00:00', '2026-10-27 01:00:00') === 2, 'nights use calendar dates');
ok(IpdRules::oxygenHours('2026-10-25 10:00:00', '2026-10-25 11:30:00') === 1.5, 'ninety minutes is 1.50 hours');
ok(IpdRules::billableWholeHours(1.5) === 2, 'orders.quantity uses the nearest whole hour');
ok(IpdRules::billableWholeHours(0.2) === 1, 'a started hour bills at least 1');
throws(fn() => IpdRules::nights('2026-10-27', '2026-10-25'), 'a discharge before admission is rejected', 'before');

echo "administration clocks\n";
$a = IpdRules::marSlots('1-0-1', '2', '2026-10-25', $patterns, $max, '2026-10-25 07:00:00');
ok(!empty($a['ok']) && $a['slots'] === [
    '2026-10-25 08:00:00', '2026-10-25 20:00:00', '2026-10-26 08:00:00', '2026-10-26 20:00:00',
], '1-0-1 is 08:00 and 20:00');
$b = IpdRules::marSlots('1-1-1', '1', '2026-10-25', $patterns, $max);
ok(!empty($b['ok']) && $b['slots'][1] === '2026-10-25 14:00:00', '1-1-1 keeps 14:00');
ok(IpdRules::marSlots('tds', '5', '2026-10-25', $patterns, $max)['ok'] === false, 'an unlisted posology gets no time');
$early = IpdRules::marSlots('1-0-1', '1', '2026-10-25', $patterns, $max, '2026-10-25 09:00:00');
ok(!empty($early['ok']) && $early['slots'] === ['2026-10-25 20:00:00'], 'a slot before the prescription start is dropped');
$drop = IpdRules::pendingIdsToDrop([
    ['id' => 1, 'status' => 2, 'scheduled_at' => '2026-10-26 08:00:00'],
    ['id' => 2, 'status' => 1, 'scheduled_at' => '2026-10-26 08:00:00'],
    ['id' => 3, 'status' => 1, 'scheduled_at' => '2026-10-25 08:00:00'],
], ['2026-10-26 20:00:00'], '2026-10-25 12:00:00');
ok($drop === [2], 'only a future pending slot that left the schedule is dropped');
done();
