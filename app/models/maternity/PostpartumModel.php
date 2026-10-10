<?php
require_once __DIR__ . '/ChildRecordModel.php';

/**
 * PostpartumModel — the mother's postpartum checks (`postpartum`), one row per check.
 * Replaces labour-guide/{fetch-postpartum,save-postpartum}.php (Phase 4, 6 Oct 2026),
 * whose rule was "every field required" — so a midwife could not save a check without
 * inventing an observation. Here only the date is required; the rest is recorded as done.
 * The seven counselling columns are 1 = counselled, NULL = not recorded (migration 050).
 */
class PostpartumModel extends ChildRecordModel
{
    const TABLE = 'postpartum';
    const ORDER = 'done_on ASC, id ASC';

    const FIELDS = [
        'done_on', 'heart_rate', 'temperature', 'breast', 'respiratory_rate', 'paleur_conjoctive',
        'pertes', 'vaginal_bleeding', 'uterine_height_tone', 'obervation',
        // counselled on (Phase 4)
        'care_hygiene', 'nutrition', 'rest_help', 'ppfp', 'safer_sex', 'lochia_involution', 'danger_signs',
    ];
    const NULL_IF_EMPTY = ['done_on'];
    const CHECKS = ['care_hygiene', 'nutrition', 'rest_help', 'ppfp', 'safer_sex', 'lochia_involution', 'danger_signs'];

    protected function normalise(array $data): array
    {
        if (array_key_exists('done_on', $data) && $data['done_on'] === null) throw new InvalidArgumentException('Done on is required');
        foreach (['heart_rate', 'temperature', 'respiratory_rate'] as $f) {
            if (isset($data[$f]) && !is_numeric($data[$f])) throw new InvalidArgumentException("$f must be a number");
        }
        foreach (['breast' => ['1', '2'], 'paleur_conjoctive' => ['0', '1', '2']] as $f => $ok) {
            if (isset($data[$f]) && !in_array((string) $data[$f], $ok, true)) throw new InvalidArgumentException("Invalid value for $f");
        }
        foreach (self::CHECKS as $f) {
            if (!array_key_exists($f, $data)) continue;
            // a chip sends "1" when on and "" when off; off is stored as NULL ("not recorded" and "not counselled" are the same thing on a check that was saved)
            $data[$f] = ((string) $data[$f] === '1') ? '1' : null;
        }
        return $data;
    }
}
