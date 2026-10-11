<?php

/**
 * Maps Medisoft products.prod_id to SNOMED CT codes per swagger MedicationRequest schema.
 *
 * products.code uses Rwanda NPC codes — SNOMED mapping is curated by prod_id.
 */
final class RhieMedicationSnomedMapper
{
    /** @var array<int, array{code: string, display: string, route: string, route_display: string, admin: bool}> */
    private const MAP = [
        1   => ['code' => '387517004', 'display' => 'Paracetamol', 'route' => '26643006', 'route_display' => 'Oral route', 'admin' => false],
        2   => ['code' => '372910001', 'display' => 'Chlorpheniramine', 'route' => '26643006', 'route_display' => 'Oral route', 'admin' => false],
        5   => ['code' => '372840008', 'display' => 'Metronidazole', 'route' => '26643006', 'route_display' => 'Oral route', 'admin' => false],
        6   => ['code' => '372756006', 'display' => 'Amoxicillin', 'route' => '26643006', 'route_display' => 'Oral route', 'admin' => false],
        7   => ['code' => '387207008', 'display' => 'Ibuprofen', 'route' => '26643006', 'route_display' => 'Oral route', 'admin' => false],
        12  => ['code' => '764146007', 'display' => 'Phenoxymethylpenicillin', 'route' => '26643006', 'route_display' => 'Oral route', 'admin' => false],
        15  => ['code' => '372840001', 'display' => 'Ciprofloxacin', 'route' => '26643006', 'route_display' => 'Oral route', 'admin' => false],
        18  => ['code' => '412350002', 'display' => 'Vitamin B complex', 'route' => '26643006', 'route_display' => 'Oral route', 'admin' => false],
        21  => ['code' => '386373001', 'display' => 'Oral rehydration salts', 'route' => '26643006', 'route_display' => 'Oral route', 'admin' => false],
        23  => ['code' => '412350002', 'display' => 'Multivitamin', 'route' => '26643006', 'route_display' => 'Oral route', 'admin' => false],
        29  => ['code' => '418775005', 'display' => 'Zinc sulfate', 'route' => '26643006', 'route_display' => 'Oral route', 'admin' => false],
        32  => ['code' => '121033004', 'display' => 'Water for injection', 'route' => '47625008', 'route_display' => 'Intravenous route', 'admin' => true],
        38  => ['code' => '313002', 'display' => 'Sodium chloride solution', 'route' => '47625008', 'route_display' => 'Intravenous route', 'admin' => false],
        39  => ['code' => '703400016', 'display' => 'Diclofenac', 'route' => '78421000', 'route_display' => 'Intramuscular route', 'admin' => true],
        51  => ['code' => '387517004', 'display' => 'Paracetamol', 'route' => '26643006', 'route_display' => 'Oral route', 'admin' => false],
        61  => ['code' => '386864001', 'display' => 'Amlodipine', 'route' => '26643006', 'route_display' => 'Oral route', 'admin' => false],
        83  => ['code' => '276580001', 'display' => 'Ampicillin', 'route' => '47625008', 'route_display' => 'Intravenous route', 'admin' => true],
        97  => ['code' => '67079006', 'display' => 'Glucose', 'route' => '47625008', 'route_display' => 'Intravenous route', 'admin' => false],
        116 => ['code' => '387468003', 'display' => 'Gentamicin', 'route' => '47625008', 'route_display' => 'Intravenous route', 'admin' => true],
        125 => ['code' => '387517004', 'display' => 'Paracetamol', 'route' => '26643006', 'route_display' => 'Oral route', 'admin' => false],
    ];

    private const METHOD_ORAL = ['code' => '738995006', 'display' => 'Swallow'];
    private const METHOD_INJECT = ['code' => '422145002', 'display' => 'Inject'];

    /**
     * @return array{code: string, display: string, system: string, route_code: string, route_display: string, method_code: string, method_display: string, requires_administration: bool}|null
     */
    public static function map(int $prodId, string $productName = ''): ?array
    {
        $entry = self::MAP[$prodId] ?? null;
        if ($entry === null) {
            return null;
        }

        $display = trim($productName) !== '' ? trim($productName) : $entry['display'];
        $method = $entry['admin'] ? self::METHOD_INJECT : self::METHOD_ORAL;

        return [
            'code'                    => $entry['code'],
            'display'                 => $display,
            'system'                  => 'http://snomed.info/sct',
            'route_code'              => $entry['route'],
            'route_display'           => $entry['route_display'],
            'method_code'             => $method['code'],
            'method_display'          => $method['display'],
            'requires_administration' => $entry['admin'],
        ];
    }

    public static function requiresAdministration(int $prodId, string $productName = ''): bool
    {
        $mapped = self::map($prodId, $productName);

        return $mapped !== null && $mapped['requires_administration'];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function supportedMappings(): array
    {
        $list = [];
        foreach (self::MAP as $prodId => $entry) {
            $list[] = array_merge(['prod_id' => $prodId], $entry);
        }

        return $list;
    }
}
