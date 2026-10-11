<?php

/**
 * Maps Medisoft vital_id values to LOINC codes and UCUM units per swagger ObservationVitalSigns.
 */
final class RhieVitalSignLoincMapper
{
    /** @var array<int, array{loinc: string, display: string, unit: string, ucum_code: string, value_type: string, excluded?: bool, exclusion_reason?: string, exclusion_class?: string}> */
    private const MAP = [
        1  => ['loinc' => '39156-5', 'display' => 'Body mass index (BMI)', 'unit' => 'kg/m2', 'ucum_code' => 'kg/m2', 'value_type' => 'quantity'],
        2  => ['loinc' => '8302-2',  'display' => 'Body height', 'unit' => 'cm', 'ucum_code' => 'cm', 'value_type' => 'quantity'],
        3  => ['loinc' => '29463-7', 'display' => 'Body weight', 'unit' => 'kg', 'ucum_code' => 'kg', 'value_type' => 'quantity'],
        8  => ['loinc' => '', 'display' => 'Triage Zone', 'unit' => '', 'ucum_code' => '', 'value_type' => 'quantity',
                'excluded' => true, 'exclusion_reason' => 'Triage zone classification — not a measurable vital sign', 'exclusion_class' => 'Business Rule'],
        9  => ['loinc' => '', 'display' => 'Chief Complaint reference', 'unit' => '', 'ucum_code' => '', 'value_type' => 'quantity',
                'excluded' => true, 'exclusion_reason' => 'Plainte ID stored as vital — uploaded as complaint in Phase 5', 'exclusion_class' => 'Software Bug'],
        11 => ['loinc' => '8480-6',  'display' => 'Systolic blood pressure', 'unit' => 'mm[Hg]', 'ucum_code' => 'mm[Hg]', 'value_type' => 'quantity'],
        12 => ['loinc' => '8462-4',  'display' => 'Diastolic blood pressure', 'unit' => 'mm[Hg]', 'ucum_code' => 'mm[Hg]', 'value_type' => 'quantity'],
        20 => ['loinc' => '59408-5', 'display' => 'Oxygen saturation in arterial blood by pulse oximetry', 'unit' => '%', 'ucum_code' => '%', 'value_type' => 'quantity'],
        27 => ['loinc' => '56072-1', 'display' => 'Mid upper arm circumference', 'unit' => 'cm', 'ucum_code' => 'cm', 'value_type' => 'quantity'],
        28 => ['loinc' => '72514-3', 'display' => 'Pain severity - 0-10 verbal numeric rating', 'unit' => '{score}', 'ucum_code' => '{score}', 'value_type' => 'integer'],
        29 => ['loinc' => '8310-5',  'display' => 'Body temperature', 'unit' => 'Cel', 'ucum_code' => 'Cel', 'value_type' => 'quantity'],
        30 => ['loinc' => '8867-4',  'display' => 'Heart rate', 'unit' => '/min', 'ucum_code' => '/min', 'value_type' => 'quantity'],
    ];

    /**
     * @return array{loinc: string, display: string, unit: string, ucum_code: string, value_type: string}|null
     */
    public static function map(int $vitalId): ?array
    {
        $entry = self::MAP[$vitalId] ?? null;
        if ($entry === null || !empty($entry['excluded'])) {
            return null;
        }

        return [
            'loinc'       => $entry['loinc'],
            'display'     => $entry['display'],
            'unit'        => $entry['unit'],
            'ucum_code'   => $entry['ucum_code'],
            'value_type'  => $entry['value_type'],
        ];
    }

    public static function isExcluded(int $vitalId): bool
    {
        return isset(self::MAP[$vitalId]['excluded']) && self::MAP[$vitalId]['excluded'] === true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function exclusionReport(): array
    {
        $report = [];
        foreach (self::MAP as $vitalId => $entry) {
            if (!empty($entry['excluded'])) {
                $report[] = [
                    'vital_id' => $vitalId,
                    'name'     => $entry['display'],
                    'reason'   => $entry['exclusion_reason'] ?? 'Excluded',
                    'class'    => $entry['exclusion_class'] ?? 'Business Rule',
                ];
            }
        }

        return $report;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function supportedMappings(): array
    {
        $list = [];
        foreach (self::MAP as $vitalId => $entry) {
            if (empty($entry['excluded'])) {
                $list[] = array_merge(['vital_id' => $vitalId], $entry);
            }
        }

        return $list;
    }
}
