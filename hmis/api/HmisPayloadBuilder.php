<?php
/**
 * Turns Medisoft report values (keyed by mapping key) into one DHIS2 payload per dataset.
 *
 * Rules:
 *  - a key that is absent or null is NOT sent (never invent a 0)
 *  - values are checked against the HMIS value type before sending
 *  - quarterly datasets are only included for the last month of a quarter
 */
final class HmisPayloadBuilder
{
    /** @var array<string, array{dataSet: array, field: array}> */
    private array $index = [];
    private array $datasets = [];

    public function __construct(string $mappingFile)
    {
        $map = json_decode((string)file_get_contents($mappingFile), true);
        if (!is_array($map) || empty($map['datasets'])) {
            throw new RuntimeException('HMIS mapping file missing or invalid: ' . $mappingFile);
        }
        foreach ($map['datasets'] as $ds) {
            $this->datasets[$ds['id']] = $ds;
            foreach ($ds['fields'] as $f) {
                $this->index[$f['key']] = ['dataSet' => $ds, 'field' => $f];
            }
        }
    }

    /**
     * @param string $month  YYYYMM, e.g. 202610
     * @param array  $values mapping key => number|string|null
     * @return array{payloads: array, keysByDataset: array, errors: array, skipped: array}
     */
    public function build(string $orgUnit, string $month, array $values): array
    {
        if (!preg_match('/^(\d{4})(0[1-9]|1[0-2])$/', $month, $m)) {
            throw new InvalidArgumentException('Period must be YYYYMM.');
        }
        [$year, $mon] = [(int)$m[1], (int)$m[2]];

        $payloads = $keysByDataset = $errors = $skipped = $warnings = [];
        $blockUnmapped = defined('HMIS_BLOCK_UNMAPPED') && HMIS_BLOCK_UNMAPPED;
        foreach ($values as $key => $value) {
            $key = (string)$key;
            if ($value === null || $value === '') {
                continue;
            }
            $hit = $this->index[$key] ?? null;
            if (!$hit) {
                $errors[] = ['key' => $key, 'error' => 'Unknown mapping key'];
                continue;
            }
            // Only plain numbers: true would become "1" and an array would print a PHP warning.
            if (!is_int($value) && !is_float($value) && !(is_string($value) && is_numeric(trim($value)))) {
                $errors[] = ['key' => $key, 'value' => is_scalar($value) ? $value : null, 'error' => 'Must be a number'];
                continue;
            }
            if (is_string($value)) {
                $value = trim($value);
            }
            $ds = $hit['dataSet'];
            $f = $hit['field'];

            if (($f['inMedisoftReport'] ?? null) === 'no') {
                if ($blockUnmapped) {
                    $errors[] = ['key' => $key, 'value' => $value, 'error' => 'Not produced by Medisoft yet (mapping says no)'];
                    continue;
                }
                $warnings[] = ['key' => $key, 'warning' => 'Mapping marks this field as not produced by Medisoft; check the figure'];
            }

            $period = $this->periodFor($ds['periodType'], $year, $mon);
            if ($period === null) {
                $skipped[$ds['code']] = $ds['periodType'] . ' dataset: send it with the last month of the quarter';
                continue;
            }
            $err = $this->checkValue($f['valueType'], $value);
            if ($err) {
                $errors[] = ['key' => $key, 'value' => $value, 'error' => $err];
                continue;
            }
            $id = $ds['id'];
            $payloads[$id] ??= ['dataSet' => $id, 'period' => $period, 'orgUnit' => $orgUnit, 'dataValues' => []];
            $payloads[$id]['dataValues'][] = [
                'dataElement'         => $f['dataElement'],
                'categoryOptionCombo' => $f['categoryOptionCombo'],
                'value'               => (string)$value,
            ];
            $keysByDataset[$id][] = $key; // same order as dataValues -> maps conflict indexes back to keys
        }
        return compact('payloads', 'keysByDataset', 'errors', 'skipped', 'warnings');
    }

    /** The mapping entry for a key (formLabel, column, dataElement ...), or null. */
    public function field(string $key): ?array
    {
        return $this->index[$key]['field'] ?? null;
    }

    public function datasetName(string $id): string
    {
        return $this->datasets[$id]['name'] ?? $id;
    }

    private function periodFor(string $type, int $year, int $mon): ?string
    {
        if ($type === 'Quarterly') {
            return $mon % 3 === 0 ? sprintf('%dQ%d', $year, intdiv($mon, 3)) : null;
        }
        return sprintf('%d%02d', $year, $mon);
    }

    private function checkValue(string $type, $v): ?string
    {
        $s = (string)$v;
        return match ($type) {
            'INTEGER_ZERO_OR_POSITIVE' => preg_match('/^(0|[1-9]\d*)$/', $s) ? null : 'Must be a whole number >= 0',
            'INTEGER_POSITIVE'         => preg_match('/^[1-9]\d*$/', $s) ? null : 'Must be a whole number > 0',
            'INTEGER'                  => preg_match('/^-?(0|[1-9]\d*)$/', $s) ? null : 'Must be a whole number',
            'NUMBER'                   => is_numeric($s) ? null : 'Must be a number',
            'PERCENTAGE'               => (is_numeric($s) && $s >= 0 && $s <= 100) ? null : 'Must be 0-100',
            default                    => null,
        };
    }
}
