<?php
require_once __DIR__ . '/ChildRecordModel.php';

/**
 * PostnatalModel — the newborn's postnatal checks (`postnatal`), one row per check.
 * Replaces labour-guide/{fetch-postnatal,save-postnatal}.php (Phase 4, 6 Oct 2026); only
 * the date is required. Column names are the host's own, typos included (`obserrvation`,
 * `conjuctive_muqueuse`) — renaming them would break the Fiche. The seven counselling
 * columns are 1 = counselled, NULL = not recorded (migration 050).
 */
class PostnatalModel extends ChildRecordModel
{
    const TABLE = 'postnatal';
    const ORDER = 'done_on ASC, id ASC';

    const FIELDS = [
        'done_on', 'fc', 'temperature', 'respiration_rate', 'conjuctive_muqueuse', 'ombilic',
        'breastfeeding', 'obserrvation',
        // counselled on (Phase 4)
        'exclusive_breastfeeding', 'hand_washing', 'cord_care', 'thermal_care', 'supine_sleeping', 'body_massage', 'danger_signs',
    ];
    const NULL_IF_EMPTY = ['done_on'];
    const CHECKS = ['exclusive_breastfeeding', 'hand_washing', 'cord_care', 'thermal_care', 'supine_sleeping', 'body_massage', 'danger_signs'];

    protected function normalise(array $data): array
    {
        if (array_key_exists('done_on', $data) && $data['done_on'] === null) throw new InvalidArgumentException('Done on is required');
        foreach (['fc', 'temperature', 'respiration_rate'] as $f) {
            if (isset($data[$f]) && !is_numeric($data[$f])) throw new InvalidArgumentException("$f must be a number");
        }
        foreach (self::CHECKS as $f) {
            if (!array_key_exists($f, $data)) continue;
            $data[$f] = ((string) $data[$f] === '1') ? '1' : null;
        }
        return $data;
    }
}
