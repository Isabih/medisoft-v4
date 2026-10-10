<?php

/**
 * Maps Medisoft acts.act_id to SNOMED CT (ServiceRequest) and LOINC (Observation) codes.
 *
 * acts.code is uniformly "0" (placeholder) — mapping uses act_id + act name.
 */
final class RhieLaboratoryActMapper
{
    /** @var array<int, array{snomed: string, snomed_display: string, loinc: string, loinc_display: string}> */
    private const MAP = [
        140 => [
            'snomed'         => '167096001',
            'snomed_display' => 'Measurement of protein in urine specimen using reagent test strip',
            'loinc'          => '5804-0',
            'loinc_display'  => 'Protein [Mass/volume] in Urine by Test strip',
        ],
        138 => [
            'snomed'         => '271710005',
            'snomed_display' => 'Microscopic examination of urine specimen',
            'loinc'          => '24357-6',
            'loinc_display'  => 'Urinalysis microscopic panel',
        ],
        148 => [
            'snomed'         => '117065004',
            'snomed_display' => 'Malaria thick smear',
            'loinc'          => '58433-2',
            'loinc_display'  => 'Malaria smear [Identifier]',
        ],
        157 => [
            'snomed'         => '167252002',
            'snomed_display' => 'Urine pregnancy test',
            'loinc'          => '81057-1',
            'loinc_display'  => 'Pregnancy test strip (Urine) [Interpretation]',
        ],
        159 => [
            'snomed'         => '104538003',
            'snomed_display' => 'Microscopic examination of stool specimen',
            'loinc'          => '10701-1',
            'loinc_display'  => 'Ova and parasites [Identifier] in Stool',
        ],
    ];

    /**
     * @return array{snomed: string, snomed_display: string, loinc: string, loinc_display: string, snomed_system: string, loinc_system: string}|null
     */
    public static function map(int $actId, string $actName = ''): ?array
    {
        $entry = self::MAP[$actId] ?? null;
        if ($entry === null) {
            return null;
        }

        $snomedDisplay = trim($actName) !== '' ? trim($actName) : $entry['snomed_display'];
        $loincDisplay  = trim($actName) !== '' ? trim($actName) : $entry['loinc_display'];

        return [
            'snomed'         => $entry['snomed'],
            'snomed_display' => $snomedDisplay,
            'loinc'          => $entry['loinc'],
            'loinc_display'  => $loincDisplay,
            'snomed_system'  => 'http://snomed.info/sct',
            'loinc_system'   => 'http://loinc.org',
        ];
    }

    /**
     * Resolve lab result value from pos_neg_result + comment.
     *
     * @return array{value: string, excluded: bool, exclusion_reason: string|null, exclusion_class: string|null}
     */
    public static function resolveResultValue(string $posNegResult, string $comment = ''): array
    {
        $code = trim($posNegResult);
        $comment = trim($comment);

        return match ($code) {
            '1'     => ['value' => 'Positive', 'excluded' => false, 'exclusion_reason' => null, 'exclusion_class' => null],
            '3'     => ['value' => 'Negative', 'excluded' => false, 'exclusion_reason' => null, 'exclusion_class' => null],
            '2'     => $comment !== ''
                ? ['value' => $comment, 'excluded' => false, 'exclusion_reason' => null, 'exclusion_class' => null]
                : ['value' => '', 'excluded' => true, 'exclusion_reason' => 'Text result (pos_neg_result=2) with empty comment', 'exclusion_class' => 'Data Quality'],
            '4'     => ['value' => '', 'excluded' => true, 'exclusion_reason' => 'Result marked Not Done (pos_neg_result=4)', 'exclusion_class' => 'Business Rule'],
            default => ['value' => '', 'excluded' => true, 'exclusion_reason' => 'Unknown or empty result code: ' . $code, 'exclusion_class' => 'Data Quality'],
        };
    }

    public static function isInvalidDbCode(?string $code): bool
    {
        $code = trim((string) $code);

        return $code === '' || $code === '0' || strtoupper($code) === 'NUM-00';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function supportedMappings(): array
    {
        $list = [];
        foreach (self::MAP as $actId => $entry) {
            $list[] = array_merge(['act_id' => $actId], $entry);
        }

        return $list;
    }
}
