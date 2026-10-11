<?php

/**
 * Maps Medisoft diags.id to ICD-11 MMS codes per swagger Condition schema.
 *
 * diags.code is uniformly NUM-00 (placeholder) — mapping uses diag_id + english name.
 * Codes sourced from ICD-11 MMS (https://icd.who.int).
 */
final class RhieDiagnosisIcd11Mapper
{
    /** @var array<int, array{code: string, display: string}> */
    private const MAP = [
        1   => ['code' => 'MD81.0',  'display' => 'Abdominal pain, unspecified'],
        6   => ['code' => '1B91.Z',  'display' => 'Abscess, unspecified'],
        11  => ['code' => 'AB00.0',  'display' => 'Acute mastoiditis'],
        16  => ['code' => 'MG43',    'display' => 'Fever, unspecified'],
        41  => ['code' => '1C4Z',    'display' => 'Bacterial infection, unspecified'],
        55  => ['code' => 'ND92.0',  'display' => 'Burn, unspecified degree'],
        61  => ['code' => 'MD30',    'display' => 'Chest pain, unspecified'],
        75  => ['code' => 'ME05.1',  'display' => 'Constipation'],
        81  => ['code' => 'ZA50.0',  'display' => 'Supervision of normal pregnancy'],
        91  => ['code' => 'DA09.0',  'display' => 'Dental caries'],
        101 => ['code' => 'DA90.0',  'display' => 'Acute diarrhoea'],
        122 => ['code' => 'AB0Z',    'display' => 'Disorder of external ear, unspecified'],
        138 => ['code' => '8A60.Z',  'display' => 'Epilepsy, unspecified'],
        142 => ['code' => '9A9Z',    'display' => 'Disorder of eye, unspecified'],
        143 => ['code' => '9A9Z',    'display' => 'Disorder of eye, unspecified'],
        149 => ['code' => 'JB20.0',  'display' => 'Fetal distress'],
        163 => ['code' => 'NC72.0',  'display' => 'Fracture of femur'],
        166 => ['code' => 'NC32.0',  'display' => 'Fracture of forearm'],
        171 => ['code' => 'NC53.0',  'display' => 'Fracture of rib'],
        174 => ['code' => 'NC92.0',  'display' => 'Fracture of tibia'],
        189 => ['code' => 'GA00.Z',  'display' => 'Gynaecological disorder, unspecified'],
        190 => ['code' => '8A80.Z',  'display' => 'Headache disorder, unspecified'],
        207 => ['code' => 'BA00.Z',  'display' => 'Essential hypertension, unspecified'],
        216 => ['code' => 'DC40.0',  'display' => 'Inguinal hernia'],
        218 => ['code' => '1F68',    'display' => 'Intestinal parasitic disease, unspecified'],
        227 => ['code' => 'ME93.0',  'display' => 'Low back pain'],
        233 => ['code' => 'ZA53.0',  'display' => 'Supervision of other normal pregnancy'],
        243 => ['code' => 'ME79.10', 'display' => 'Myalgia'],
        248 => ['code' => 'ME06.0',  'display' => 'Nausea and vomiting'],
        263 => ['code' => 'AB30.0',  'display' => 'Otalgia'],
        275 => ['code' => 'EA00.Z',  'display' => 'Disorder of skin, unspecified'],
        281 => ['code' => 'MG30.Z',  'display' => 'Pain, unspecified'],
        330 => ['code' => 'FA27.Z',  'display' => 'Rheumatism, unspecified'],
        340 => ['code' => '1A60.Z',  'display' => 'Sexually transmitted infection, unspecified'],
        342 => ['code' => '1F20',    'display' => 'Malaria in pregnancy'],
        383 => ['code' => 'GC40',    'display' => 'Urinary incontinence'],
        384 => ['code' => 'GC00.Z',  'display' => 'Urinary tract infection, site not specified'],
        429 => ['code' => 'NA0Z',    'display' => 'Injury, unspecified'],
        434 => ['code' => '1B40',    'display' => 'Acute rheumatic fever'],
        521 => ['code' => 'JB00.1',  'display' => 'Incomplete abortion'],
    ];

    private const INVALID_DB_CODES = ['NUM-00', 'NUM-0', ''];

    /**
     * @return array{code: string, display: string, system: string}|null
     */
    public static function map(int $diagId, string $englishDisplay = ''): ?array
    {
        $entry = self::MAP[$diagId] ?? null;
        if ($entry === null) {
            return null;
        }

        $display = trim($englishDisplay) !== '' ? trim($englishDisplay) : $entry['display'];

        return [
            'system'  => 'https://icd.who.int',
            'code'    => $entry['code'],
            'display' => $display,
        ];
    }

    public static function isInvalidDbCode(?string $code): bool
    {
        $code = trim((string) $code);

        return $code === '' || in_array(strtoupper($code), self::INVALID_DB_CODES, true);
    }

    public static function isValidIcd11Code(string $code): bool
    {
        return (bool) preg_match('/^[0-9A-Z][0-9A-Z.\-]{1,12}$/i', trim($code));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function supportedMappings(): array
    {
        $list = [];
        foreach (self::MAP as $diagId => $entry) {
            $list[] = array_merge(['diag_id' => $diagId], $entry);
        }

        return $list;
    }
}
