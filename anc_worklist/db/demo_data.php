<?php
/**
 * ANC — demo register generator (PHP port of the original assets/js/data.js).
 *
 * Returns the reference data and a full register in the same structure the API
 * emits, ready for db/seed.php to write into MySQL.
 *
 * Two populations, exactly as in the prototype:
 *   1. 25 hand-written women — today's clinic queue, women in care, and seven
 *      deliberately dirty records that exercise every data-quality rule.
 *   2. A generated cohort giving 1-3 expected deliveries per day for the next
 *      90 days, so the delivery timeline and the dashboard look realistic.
 *
 * All dates are relative to the day the seeder runs. Re-run the seeder to move
 * the demo window forward.
 *
 * The generators use seeded linear-congruential PRNGs with the same constants
 * and the same call order as the JavaScript original, so the output matches the
 * prototype run for run.
 */

declare(strict_types=1);

/** Deterministic PRNG — identical to the JS `(s * 1664525 + 1013904223) % 2^32`. */
final class DemoRandom
{
    private int $state;

    public function __construct(int $seed)
    {
        $this->state = $seed;
    }

    /** @return float in [0, 1) */
    public function next(): float
    {
        $this->state = ($this->state * 1664525 + 1013904223) % 4294967296;

        return $this->state / 4294967296;
    }

    /** @param array<int,mixed> $items */
    public function pick(array $items): mixed
    {
        return $items[(int) floor($this->next() * count($items))];
    }
}

/** Small date helpers, mirroring D() / F() / W() in data.js. */
final class DemoDates
{
    private \DateTimeImmutable $today;

    public function __construct(?\DateTimeImmutable $today = null)
    {
        $this->today = $today ?? new \DateTimeImmutable('today');
    }

    public function today(): string
    {
        return $this->today->format('Y-m-d');
    }

    /** n days ago */
    public function ago(int $n): string
    {
        return $this->today->modify(sprintf('%+d days', -$n))->format('Y-m-d');
    }

    /** n days ahead */
    public function ahead(int $n): string
    {
        return $this->today->modify(sprintf('%+d days', $n))->format('Y-m-d');
    }

    /** w weeks (and d days) ago */
    public function weeksAgo(int $w, int $d = 0): string
    {
        return $this->ago($w * 7 + $d);
    }

    /** Shift an ISO date by a number of days. */
    public function shift(string $iso, int $days): string
    {
        return (new \DateTimeImmutable($iso))->modify(sprintf('%+d days', $days))->format('Y-m-d');
    }

    /** Whole weeks of gestation as of today, or null when not computable. */
    public function gestationWeeks(?string $lmp, ?string $edd): ?int
    {
        if ($lmp === null && $edd !== null) {
            $lmp = $this->shift($edd, -280);
        }
        if ($lmp === null) {
            return null;
        }
        $days = (int) (new \DateTimeImmutable($lmp))->diff($this->today)->format('%r%a');

        return $days < 0 ? null : intdiv($days, 7);
    }
}

/**
 * Build the whole demo dataset.
 *
 * @return array{facility:array<string,string>,providers:array<int,array<string,string>>,users:array<int,array<string,string>>,patients:array<int,array<string,mixed>>}
 */
function anc_demo_dataset(?\DateTimeImmutable $today = null): array
{
    $dt = new DemoDates($today);

    // Single-facility deployment. REMERA / KACYIRU were separate sites in an
    // earlier version and are kept as aliases so historical records stay valid.
    $KINYINYA = 'Kinyinya Health Center';

    $P_UWERA    = ['name' => 'Uwera Immaculée',        'cadre' => 'Midwife'];
    $P_HABIMANA = ['name' => 'Habimana Jean-Claude',   'cadre' => 'Nurse A1'];
    $P_MUKUNZI  = ['name' => 'Mukunzi Aline',          'cadre' => 'Midwife'];
    $P_KAYITESI = ['name' => 'Kayitesi Bella',         'cadre' => 'Nurse A0'];

    $loc = static function (string $sector, ?string $cell, ?string $village, array $extra = []) : array {
        return [
            'province' => 'Kigali City',
            'district' => 'Gasabo',
            'sector'   => $sector,
            'cell'     => $cell,
            'village'  => $village,
            'raw'      => $extra['raw'] ?? sprintf('%s, %s, %s', $village, $cell, $sector),
            'cleaned'  => $extra['cleaned'] ?? true,
        ];
    };

    $visitDefaults = [
        'date' => null, 'contactNo' => 1, 'status' => 'booked',
        'weightKg' => null, 'muacCm' => null, 'sbp' => null, 'dbp' => null,
        'hb' => null, 'glucose' => null,
        'proteinuria' => false, 'dangerSigns' => [], 'partnerPresent' => false,
        'nextVisit' => null, 'provider' => $P_UWERA, 'facility' => $KINYINYA,
    ];
    $vis = static fn (array $o): array => array_merge($visitDefaults, $o);

    $hb  = static fn (float $v, string $unit = 'g/dL'): array => ['value' => $v, 'unit' => $unit];
    $glu = static fn (float $v, string $unit, string $type = 'fasting'): array =>
        ['value' => $v, 'unit' => $unit, 'type' => $type];

    /* =====================================================================
     *  1. Hand-written register
     * ================================================================== */

    $patients = [
        /* ---------------- today's queue ---------------- */
        [
            'id' => 'ANC-2026-0142', 'name' => 'Mukamana Claudine', 'dob' => '1994-03-12',
            'phone' => '0788 431 220', 'nid' => '1199470012345021', 'insurance' => 'Mutuelle (CBHI)',
            'facility' => $KINYINYA, 'location' => $loc('Kinyinya', 'Murama', 'Gasharu'),
            'pregnancy' => ['gravida' => 2, 'para' => 1, 'lmp' => $dt->weeksAgo(32), 'edd' => null,
                            'registrationDate' => $dt->weeksAgo(26)],
            'visits' => [
                $vis(['date' => $dt->weeksAgo(20), 'contactNo' => 2, 'status' => 'completed', 'weightKg' => 61,
                      'muacCm' => 25.0, 'sbp' => 128, 'dbp' => 84, 'hb' => $hb(11.9), 'nextVisit' => $dt->weeksAgo(12)]),
                $vis(['date' => $dt->weeksAgo(12), 'contactNo' => 3, 'status' => 'completed', 'weightKg' => 64,
                      'muacCm' => 25.2, 'sbp' => 142, 'dbp' => 92, 'nextVisit' => $dt->weeksAgo(4)]),
                $vis(['date' => $dt->ago(0), 'contactNo' => 5, 'status' => 'arrived', 'weightKg' => 67,
                      'muacCm' => 25.4, 'sbp' => 165, 'dbp' => 112, 'hb' => $hb(11.4), 'nextVisit' => $dt->ahead(14)]),
            ],
        ],
        [
            'id' => 'ANC-2026-0186', 'name' => 'Uwase Diane', 'dob' => '1999-11-02',
            'phone' => '0722 918 004', 'nid' => '1199970098711014', 'insurance' => 'RSSB',
            'facility' => $KINYINYA, 'location' => $loc('Kinyinya', 'Kagugu', 'Nyagatovu'),
            'pregnancy' => ['gravida' => 1, 'para' => 0, 'lmp' => $dt->weeksAgo(30), 'edd' => null,
                            'registrationDate' => $dt->weeksAgo(22)],
            'visits' => [
                $vis(['date' => $dt->weeksAgo(10), 'contactNo' => 2, 'status' => 'completed', 'weightKg' => 58,
                      'muacCm' => 24.1, 'sbp' => 132, 'dbp' => 86, 'hb' => $hb(11.2),
                      'nextVisit' => $dt->weeksAgo(4), 'provider' => $P_MUKUNZI]),
                $vis(['date' => $dt->ago(0), 'contactNo' => 4, 'status' => 'in_lab', 'weightKg' => 62,
                      'muacCm' => 24.0, 'sbp' => 148, 'dbp' => 96, 'proteinuria' => true,
                      'nextVisit' => $dt->ahead(7), 'provider' => $P_MUKUNZI]),
            ],
        ],
        [
            'id' => 'ANC-2026-0201', 'name' => 'Ingabire Josiane', 'dob' => '1991-07-25',
            'phone' => '0788 550 913', 'nid' => '1199170045002233', 'insurance' => 'Mutuelle (CBHI)',
            'facility' => $KINYINYA, 'location' => $loc('Kinyinya', 'Gacuriro', 'Umucyo'),
            'pregnancy' => ['gravida' => 3, 'para' => 2, 'lmp' => $dt->weeksAgo(24), 'edd' => null,
                            'registrationDate' => $dt->weeksAgo(15)],
            'visits' => [
                $vis(['date' => $dt->weeksAgo(8), 'contactNo' => 2, 'status' => 'completed', 'weightKg' => 55,
                      'muacCm' => 22.9, 'sbp' => 118, 'dbp' => 76, 'hb' => $hb(9.4),
                      'nextVisit' => $dt->weeksAgo(2), 'provider' => $P_HABIMANA]),
                $vis(['date' => $dt->ago(0), 'contactNo' => 3, 'status' => 'results', 'weightKg' => 55.5,
                      'muacCm' => 22.7, 'sbp' => 121, 'dbp' => 78, 'hb' => $hb(6.5),
                      'dangerSigns' => ['Pallor', 'Fatigue'], 'nextVisit' => $dt->ahead(7),
                      'provider' => $P_HABIMANA]),
            ],
        ],
        [
            'id' => 'ANC-2026-0215', 'name' => 'Umutoni Grace', 'dob' => '1996-01-30',
            'phone' => '0733 402 178', 'nid' => '1199670033120078', 'insurance' => 'Mutuelle (CBHI)',
            'facility' => $KINYINYA, 'location' => $loc('Remera', 'Nyabisindu', 'Amahoro'),
            'pregnancy' => ['gravida' => 2, 'para' => 0, 'lmp' => $dt->weeksAgo(26), 'edd' => null,
                            'registrationDate' => $dt->weeksAgo(18)],
            'visits' => [
                // Hb recorded in g/L — the engine normalises it and flags the conversion.
                $vis(['date' => $dt->ago(0), 'contactNo' => 3, 'status' => 'arrived', 'weightKg' => 66,
                      'muacCm' => 26.1, 'sbp' => 117, 'dbp' => 74, 'hb' => $hb(108, 'g/L'),
                      'nextVisit' => $dt->ahead(28), 'provider' => $P_KAYITESI]),
            ],
        ],
        [
            'id' => 'ANC-2026-0231', 'name' => 'Mukandayisenga Beatha', 'dob' => '1989-05-17',
            'phone' => '0788 209 445', 'nid' => '1198970012098871', 'insurance' => 'Private',
            'facility' => $KINYINYA, 'location' => $loc('Kinyinya', 'Murama', 'Kabuye'),
            'pregnancy' => ['gravida' => 4, 'para' => 3, 'lmp' => $dt->weeksAgo(12), 'edd' => null,
                            'registrationDate' => $dt->ago(2)],
            'visits' => [
                $vis(['date' => $dt->ago(0), 'contactNo' => 1, 'status' => 'booked', 'weightKg' => 70,
                      'muacCm' => 27.3, 'sbp' => 124, 'dbp' => 80, 'glucose' => $glu(5.8, 'mmol/L'),
                      'nextVisit' => $dt->ahead(28)]),
            ],
        ],
        [
            'id' => 'ANC-2026-0119', 'name' => 'Niyonsaba Chantal', 'dob' => '1997-09-08',
            'phone' => '0722 664 380', 'nid' => '1199770056430092', 'insurance' => 'Mutuelle (CBHI)',
            'facility' => $KINYINYA, 'location' => $loc('Kinyinya', 'Kagugu', 'Urumuri'),
            'pregnancy' => ['gravida' => 2, 'para' => 1, 'lmp' => $dt->weeksAgo(38), 'edd' => null,
                            'registrationDate' => $dt->weeksAgo(30)],
            'visits' => [
                $vis(['date' => $dt->weeksAgo(6), 'contactNo' => 5, 'status' => 'completed', 'weightKg' => 57,
                      'muacCm' => 21.2, 'sbp' => 119, 'dbp' => 77, 'hb' => $hb(10.4),
                      'nextVisit' => $dt->ago(0), 'provider' => $P_MUKUNZI]),
                $vis(['date' => $dt->ago(0), 'contactNo' => 6, 'status' => 'booked', 'weightKg' => 57.6,
                      'muacCm' => 20.5, 'sbp' => 122, 'dbp' => 80, 'nextVisit' => $dt->ahead(7),
                      'provider' => $P_MUKUNZI]),
            ],
        ],
        [
            'id' => 'ANC-2026-0240', 'name' => 'Mukeshimana Alice', 'dob' => '2002-12-19',
            'phone' => '0788 771 350', 'nid' => '1200270091200455', 'insurance' => 'Mutuelle (CBHI)',
            'facility' => $KINYINYA, 'location' => $loc('Kinyinya', 'Gacuriro', 'Ubumwe'),
            'pregnancy' => ['gravida' => 1, 'para' => 0, 'lmp' => $dt->weeksAgo(9), 'edd' => null,
                            'registrationDate' => $dt->ago(1)],
            'visits' => [
                $vis(['date' => $dt->ago(0), 'contactNo' => 1, 'status' => 'completed', 'weightKg' => 54,
                      'muacCm' => 24.8, 'sbp' => 108, 'dbp' => 70, 'hb' => $hb(12.6),
                      'glucose' => $glu(84, 'mg/dL'), 'nextVisit' => $dt->ahead(28)]),
            ],
        ],
        [
            'id' => 'ANC-2026-0177', 'name' => 'Uwimana Solange', 'dob' => '1992-04-04',
            'phone' => '0733 118 926', 'nid' => '1199270071010102', 'insurance' => 'RSSB',
            'facility' => $KINYINYA, 'location' => $loc('Remera', 'Rukiri I', 'Ruturusu'),
            'pregnancy' => ['gravida' => 3, 'para' => 1, 'lmp' => $dt->weeksAgo(20), 'edd' => null,
                            'registrationDate' => $dt->weeksAgo(13)],
            'visits' => [
                $vis(['date' => $dt->weeksAgo(7), 'contactNo' => 2, 'status' => 'completed', 'weightKg' => 72,
                      'muacCm' => 27.9, 'sbp' => 126, 'dbp' => 82, 'glucose' => $glu(96, 'mg/dL'),
                      'nextVisit' => $dt->ago(0), 'provider' => $P_KAYITESI]),
                $vis(['date' => $dt->ago(0), 'contactNo' => 3, 'status' => 'arrived', 'weightKg' => 74,
                      'muacCm' => 28.0, 'sbp' => 130, 'dbp' => 84, 'glucose' => $glu(132, 'mg/dL'),
                      'nextVisit' => $dt->ahead(14), 'provider' => $P_KAYITESI]),
            ],
        ],
        [
            'id' => 'ANC-2026-0098', 'name' => 'Nyirahabimana Espérance', 'dob' => '1987-08-21',
            'phone' => '0788 335 062', 'nid' => '1198770023340987', 'insurance' => 'Mutuelle (CBHI)',
            'facility' => $KINYINYA, 'location' => $loc('Kinyinya', 'Murama', 'Gasharu'),
            'pregnancy' => ['gravida' => 5, 'para' => 4, 'lmp' => $dt->weeksAgo(33), 'edd' => null,
                            'registrationDate' => $dt->weeksAgo(25)],
            'visits' => [
                $vis(['date' => $dt->ago(0), 'contactNo' => 5, 'status' => 'booked', 'weightKg' => 59,
                      'muacCm' => 22.4, 'sbp' => 125, 'dbp' => 81, 'hb' => $hb(10.8),
                      'nextVisit' => $dt->ahead(14), 'provider' => $P_HABIMANA]),
            ],
        ],
        [
            'id' => 'ANC-2026-0255', 'name' => 'Mukarugwiza Devota', 'dob' => '1995-06-11',
            'phone' => '0722 447 291', 'nid' => '1199570034550340', 'insurance' => 'Mutuelle (CBHI)',
            'facility' => $KINYINYA, 'location' => $loc('Kacyiru', 'Kamatamu', 'Kangondo'),
            'pregnancy' => ['gravida' => 2, 'para' => 1, 'lmp' => $dt->weeksAgo(16), 'edd' => null,
                            'registrationDate' => $dt->weeksAgo(8)],
            'visits' => [
                $vis(['date' => $dt->ago(0), 'contactNo' => 2, 'status' => 'in_lab', 'weightKg' => 63,
                      'muacCm' => 25.6, 'sbp' => 114, 'dbp' => 72, 'provider' => $P_MUKUNZI,
                      'nextVisit' => $dt->ahead(28)]),
            ],
        ],

        /* ---------------- in care, not today ---------------- */
        [
            'id' => 'ANC-2026-0161', 'name' => 'Ikirezi Sandrine', 'dob' => '1998-02-14',
            'phone' => '0788 902 210', 'nid' => '1199870065008812', 'insurance' => 'RSSB',
            'facility' => $KINYINYA, 'location' => $loc('Kinyinya', 'Kagugu', 'Nyagatovu'),
            'pregnancy' => ['gravida' => 1, 'para' => 0, 'lmp' => $dt->weeksAgo(22), 'edd' => null,
                            'registrationDate' => $dt->weeksAgo(14)],
            // two visits in the SAME month -> HMIS dedup demo (counts once)
            'visits' => [
                $vis(['date' => $dt->ago(9), 'contactNo' => 3, 'status' => 'completed', 'weightKg' => 60,
                      'muacCm' => 24.9, 'sbp' => 110, 'dbp' => 70, 'hb' => $hb(11.6), 'nextVisit' => $dt->ahead(20)]),
                $vis(['date' => $dt->ago(3), 'contactNo' => 4, 'status' => 'completed', 'weightKg' => 60.4,
                      'muacCm' => 24.9, 'sbp' => 112, 'dbp' => 71, 'nextVisit' => $dt->ahead(25)]),
            ],
        ],
        [
            'id' => 'ANC-2026-0133', 'name' => 'Uwera Peace', 'dob' => '1993-10-29',
            'phone' => '0733 587 114', 'nid' => '1199370044120963', 'insurance' => 'Mutuelle (CBHI)',
            'facility' => $KINYINYA, 'location' => $loc('Remera', 'Nyarutarama', 'Kibiraro'),
            'pregnancy' => ['gravida' => 2, 'para' => 1, 'lmp' => $dt->weeksAgo(28), 'edd' => null,
                            'registrationDate' => $dt->weeksAgo(20)],
            'visits' => [
                $vis(['date' => $dt->ago(41), 'contactNo' => 2, 'status' => 'completed', 'weightKg' => 65,
                      'muacCm' => 26.0, 'sbp' => 121, 'dbp' => 78, 'hb' => $hb(10.2),
                      'nextVisit' => $dt->ago(11), 'provider' => $P_KAYITESI]),
                $vis(['date' => $dt->ago(11), 'contactNo' => 3, 'status' => 'completed', 'weightKg' => 66,
                      'muacCm' => 26.2, 'sbp' => 124, 'dbp' => 80, 'nextVisit' => $dt->ahead(17),
                      'provider' => $P_KAYITESI]),
            ],
        ],
        [
            'id' => 'ANC-2026-0104', 'name' => 'Mutesi Angélique', 'dob' => '2000-03-03',
            'phone' => '0788 226 733', 'nid' => '1200070012230046', 'insurance' => 'Mutuelle (CBHI)',
            'facility' => $KINYINYA, 'location' => $loc('Kinyinya', 'Gacuriro', 'Umucyo'),
            'pregnancy' => ['gravida' => 1, 'para' => 0, 'lmp' => $dt->weeksAgo(11, 3), 'edd' => null,
                            'registrationDate' => $dt->ago(38)],
            'visits' => [
                $vis(['date' => $dt->ago(38), 'contactNo' => 1, 'status' => 'completed', 'weightKg' => 52,
                      'muacCm' => 23.4, 'sbp' => 106, 'dbp' => 68, 'hb' => $hb(11.8),
                      'glucose' => $glu(88, 'mg/dL'), 'nextVisit' => $dt->ahead(4)]),
            ],
        ],
        [
            'id' => 'ANC-2026-0088', 'name' => 'Kamikazi Joyeuse', 'dob' => '1990-12-01',
            'phone' => '0722 309 858', 'nid' => '1199070089001127', 'insurance' => 'RSSB',
            'facility' => $KINYINYA, 'location' => $loc('Kacyiru', 'Kibaza', 'Juru'),
            'pregnancy' => ['gravida' => 3, 'para' => 2, 'lmp' => $dt->weeksAgo(19), 'edd' => null,
                            'registrationDate' => $dt->ago(72)],
            'visits' => [
                $vis(['date' => $dt->ago(72), 'contactNo' => 1, 'status' => 'completed', 'weightKg' => 68,
                      'muacCm' => 26.7, 'sbp' => 137, 'dbp' => 88, 'hb' => $hb(12.1),
                      'nextVisit' => $dt->ago(37), 'provider' => $P_MUKUNZI]),
                $vis(['date' => $dt->ago(37), 'contactNo' => 2, 'status' => 'completed', 'weightKg' => 69,
                      'muacCm' => 26.8, 'sbp' => 143, 'dbp' => 91, 'nextVisit' => $dt->ago(6),
                      'provider' => $P_MUKUNZI]),
                $vis(['date' => $dt->ago(6), 'contactNo' => 3, 'status' => 'completed', 'weightKg' => 70,
                      'muacCm' => 26.8, 'sbp' => 146, 'dbp' => 94, 'nextVisit' => $dt->ahead(22),
                      'provider' => $P_MUKUNZI]),
            ],
        ],
        [
            'id' => 'ANC-2026-0079', 'name' => 'Ishimwe Clarisse', 'dob' => '1999-07-07',
            'phone' => '0788 664 209', 'nid' => '1199970023410058', 'insurance' => 'Mutuelle (CBHI)',
            'facility' => $KINYINYA, 'location' => $loc('Kinyinya', 'Murama', 'Kabuye'),
            'pregnancy' => ['gravida' => 2, 'para' => 1, 'lmp' => $dt->weeksAgo(35), 'edd' => null,
                            'registrationDate' => $dt->ago(80)],
            'visits' => [
                $vis(['date' => $dt->ago(80), 'contactNo' => 3, 'status' => 'completed', 'weightKg' => 61,
                      'muacCm' => 24.2, 'sbp' => 115, 'dbp' => 74, 'hb' => $hb(9.1), 'nextVisit' => $dt->ago(45)]),
                $vis(['date' => $dt->ago(45), 'contactNo' => 4, 'status' => 'completed', 'weightKg' => 62,
                      'muacCm' => 24.3, 'sbp' => 118, 'dbp' => 76, 'hb' => $hb(9.8), 'nextVisit' => $dt->ago(13)]),
                $vis(['date' => $dt->ago(13), 'contactNo' => 5, 'status' => 'completed', 'weightKg' => 63,
                      'muacCm' => 24.3, 'sbp' => 120, 'dbp' => 78, 'hb' => $hb(10.6), 'nextVisit' => $dt->ahead(15)]),
            ],
        ],
        [
            'id' => 'ANC-2026-0250', 'name' => 'Abatoni Laetitia', 'dob' => '2003-05-25',
            'phone' => '0733 921 480', 'nid' => '1200370078120031', 'insurance' => 'Mutuelle (CBHI)',
            'facility' => $KINYINYA, 'location' => $loc('Remera', 'Rukiri II', 'Isangano'),
            'pregnancy' => ['gravida' => 1, 'para' => 0, 'lmp' => $dt->weeksAgo(7, 2), 'edd' => null,
                            'registrationDate' => $dt->ago(5)],
            'visits' => [
                $vis(['date' => $dt->ago(5), 'contactNo' => 1, 'status' => 'completed', 'weightKg' => 50,
                      'muacCm' => 23.1, 'sbp' => 102, 'dbp' => 66, 'hb' => $hb(12.9),
                      'glucose' => $glu(4.6, 'mmol/L'), 'nextVisit' => $dt->ahead(23),
                      'provider' => $P_KAYITESI]),
            ],
        ],
        [
            'id' => 'ANC-2026-0071', 'name' => 'Dusabe Marie-Louise', 'dob' => '1988-11-16',
            'phone' => '0788 470 553', 'nid' => '1198870034890064', 'insurance' => 'Mutuelle (CBHI)',
            'facility' => $KINYINYA, 'location' => $loc('Kinyinya', 'Kagugu', 'Urumuri'),
            'pregnancy' => ['gravida' => 4, 'para' => 2, 'lmp' => $dt->weeksAgo(29), 'edd' => null,
                            'registrationDate' => $dt->ago(75)],
            'visits' => [
                $vis(['date' => $dt->ago(75), 'contactNo' => 2, 'status' => 'completed', 'weightKg' => 71,
                      'muacCm' => 27.0, 'sbp' => 128, 'dbp' => 85, 'hb' => $hb(11.0),
                      'nextVisit' => $dt->ago(40), 'provider' => $P_HABIMANA]),
                $vis(['date' => $dt->ago(40), 'contactNo' => 3, 'status' => 'completed', 'weightKg' => 73,
                      'muacCm' => 27.1, 'sbp' => 152, 'dbp' => 98, 'nextVisit' => $dt->ago(8),
                      'provider' => $P_HABIMANA]),
                $vis(['date' => $dt->ago(8), 'contactNo' => 4, 'status' => 'completed', 'weightKg' => 74,
                      'muacCm' => 27.1, 'sbp' => 157, 'dbp' => 102, 'proteinuria' => true,
                      'nextVisit' => $dt->ahead(6), 'provider' => $P_HABIMANA]),
            ],
        ],
        [
            'id' => 'ANC-2026-0222', 'name' => 'Giramata Ornella', 'dob' => '2001-01-09',
            'phone' => '0722 785 001', 'nid' => '1200170011290075', 'insurance' => 'RSSB',
            'facility' => $KINYINYA, 'location' => $loc('Kacyiru', 'Kamatamu', 'Gasabo'),
            'pregnancy' => ['gravida' => 1, 'para' => 0, 'lmp' => $dt->weeksAgo(13, 1), 'edd' => null,
                            'registrationDate' => $dt->ago(34)],
            'visits' => [
                $vis(['date' => $dt->ago(34), 'contactNo' => 1, 'status' => 'completed', 'weightKg' => 56,
                      'muacCm' => 24.4, 'sbp' => 111, 'dbp' => 73, 'hb' => $hb(12.2),
                      'nextVisit' => $dt->ahead(9), 'provider' => $P_MUKUNZI]),
            ],
        ],

        /* ---------------- deliberately dirty records ---------------- */
        [ // DQ-01: no LMP, no EDD -> gestational age not computable
            'id' => 'ANC-2026-0260', 'name' => 'Mukanoheri Jeannette', 'dob' => '1994-09-13',
            'phone' => '0788 132 674', 'nid' => '1199470056011209', 'insurance' => 'Mutuelle (CBHI)',
            'facility' => $KINYINYA, 'location' => $loc('Kinyinya', 'Gacuriro', 'Ubumwe'),
            'pregnancy' => ['gravida' => 2, 'para' => 1, 'lmp' => null, 'edd' => null,
                            'registrationDate' => $dt->ago(15)],
            'visits' => [
                $vis(['date' => $dt->ago(15), 'contactNo' => 1, 'status' => 'completed', 'weightKg' => 62,
                      'muacCm' => 25.1, 'sbp' => 116, 'dbp' => 75, 'hb' => $hb(11.5), 'nextVisit' => $dt->ahead(13)]),
            ],
        ],
        [ // DQ-02: LMP in the future
            'id' => 'ANC-2026-0263', 'name' => 'Akaliza Ruth', 'dob' => '1997-02-23',
            'phone' => '0733 660 918', 'nid' => '1199770090230017', 'insurance' => 'Private',
            'facility' => $KINYINYA, 'location' => $loc('Remera', 'Nyabisindu', 'Amahoro'),
            'pregnancy' => ['gravida' => 1, 'para' => 0, 'lmp' => $dt->ahead(10), 'edd' => null,
                            'registrationDate' => $dt->ago(4)],
            'visits' => [
                $vis(['date' => $dt->ago(4), 'contactNo' => 1, 'status' => 'completed', 'weightKg' => 57,
                      'muacCm' => 24.6, 'sbp' => 109, 'dbp' => 71, 'provider' => $P_KAYITESI,
                      'nextVisit' => $dt->ahead(24)]),
            ],
        ],
        [ // DQ-03: gestational age > 43w (stale record) + DQ-07: impossible BP
            'id' => 'ANC-2026-0012', 'name' => 'Nyiramana Godelive', 'dob' => '1986-06-06',
            'phone' => '0788 512 300', 'nid' => '1198670012098823', 'insurance' => 'Mutuelle (CBHI)',
            'facility' => $KINYINYA, 'location' => $loc('Kinyinya', 'Murama', 'Gasharu'),
            'pregnancy' => ['gravida' => 6, 'para' => 5, 'lmp' => $dt->weeksAgo(46), 'edd' => null,
                            'registrationDate' => $dt->weeksAgo(38)],
            'visits' => [
                $vis(['date' => $dt->ago(64), 'contactNo' => 6, 'status' => 'completed', 'weightKg' => 66,
                      'muacCm' => 25.9, 'sbp' => 300, 'dbp' => 85, 'hb' => $hb(11.1),
                      'nextVisit' => $dt->ago(30), 'provider' => $P_HABIMANA]),
            ],
        ],
        [ // DQ-04: EDD inconsistent with LMP
            'id' => 'ANC-2026-0267', 'name' => 'Uwamahoro Joséphine', 'dob' => '1992-08-30',
            'phone' => '0722 941 552', 'nid' => '1199270067340091', 'insurance' => 'Mutuelle (CBHI)',
            'facility' => $KINYINYA, 'location' => $loc('Kacyiru', 'Kibaza', 'Juru'),
            'pregnancy' => ['gravida' => 3, 'para' => 2, 'lmp' => $dt->weeksAgo(18), 'edd' => $dt->ahead(200),
                            'registrationDate' => $dt->ago(20)],
            'visits' => [
                $vis(['date' => $dt->ago(20), 'contactNo' => 1, 'status' => 'completed', 'weightKg' => 64,
                      'muacCm' => 25.3, 'sbp' => 119, 'dbp' => 77, 'provider' => $P_MUKUNZI,
                      'nextVisit' => $dt->ahead(8)]),
            ],
        ],
        [ // DQ-05 implausible Hb + DQ-08 implausible MUAC + DQ-11 no provider
            'id' => 'ANC-2026-0271', 'name' => 'Mukashema Florence', 'dob' => '1995-04-18',
            'phone' => '0788 083 419', 'nid' => '1199570023890036', 'insurance' => 'Mutuelle (CBHI)',
            'facility' => $KINYINYA, 'location' => $loc('Remera', 'Rukiri I', 'Ruturusu'),
            'pregnancy' => ['gravida' => 2, 'para' => 1, 'lmp' => $dt->weeksAgo(21), 'edd' => null,
                            'registrationDate' => $dt->ago(30)],
            'visits' => [
                $vis(['date' => $dt->ago(30), 'contactNo' => 1, 'status' => 'completed', 'weightKg' => 60,
                      'muacCm' => 52, 'sbp' => 120, 'dbp' => 78, 'hb' => $hb(2.1),
                      'provider' => null, 'nextVisit' => $dt->ahead(1)]),
            ],
        ],
        [ // DQ-09 visit before registration + DQ-10 uncleaned location
            'id' => 'ANC-2026-0274', 'name' => 'Nikuze Vestine', 'dob' => '1998-10-05',
            'phone' => '0733 274 860', 'nid' => '1199870045670023', 'insurance' => 'Mutuelle (CBHI)',
            'facility' => $KINYINYA,
            'location' => [
                'province' => 'Kigali City', 'district' => 'Gasabo', 'sector' => 'Kinyinya',
                'cell' => null, 'village' => null,
                'raw' => 'kwa nyirabukara hafi ya market', 'cleaned' => false,
            ],
            'pregnancy' => ['gravida' => 1, 'para' => 0, 'lmp' => $dt->weeksAgo(15), 'edd' => null,
                            'registrationDate' => $dt->ago(10)],
            'visits' => [
                $vis(['date' => $dt->ago(18), 'contactNo' => 1, 'status' => 'completed', 'weightKg' => 58,
                      'muacCm' => 24.0, 'sbp' => 113, 'dbp' => 74, 'hb' => $hb(12.0), 'nextVisit' => $dt->ahead(10)]),
            ],
        ],
        [ // DQ-12: duplicate of ANC-2026-0201 (same name + DOB, different ANC ID)
            'id' => 'ANC-2026-0299', 'name' => 'Ingabire Josiane', 'dob' => '1991-07-25',
            'phone' => '0788 550 913', 'nid' => '1199170045002233', 'insurance' => 'Mutuelle (CBHI)',
            'facility' => $KINYINYA, 'location' => $loc('Remera', 'Nyarutarama', 'Kibiraro'),
            'pregnancy' => ['gravida' => 3, 'para' => 2, 'lmp' => $dt->weeksAgo(24, 2), 'edd' => null,
                            'registrationDate' => $dt->ago(12)],
            'visits' => [
                $vis(['date' => $dt->ago(12), 'contactNo' => 1, 'status' => 'completed', 'weightKg' => 55,
                      'muacCm' => 22.8, 'sbp' => 119, 'dbp' => 76, 'provider' => $P_KAYITESI,
                      'nextVisit' => $dt->ahead(16)]),
            ],
        ],
    ];

    /* =====================================================================
     *  2. Generated delivery cohort — 1-3 expected deliveries per day, 90 days
     * ================================================================== */

    $rnd = new DemoRandom(20260713);

    $firsts = ['Uwineza', 'Mukamana', 'Ingabire', 'Uwase', 'Mukandori', 'Nyiraneza', 'Umuhoza', 'Mukagatare',
               'Uwera', 'Niyigena', 'Mukashyaka', 'Uwamariya', 'Nyirahabineza', 'Mukantwari', 'Ishimwe',
               'Umutesi', 'Uwizeye', 'Mukarurangwa', 'Niyonagira', 'Uwitonze', 'Mukamugema', 'Nyiransabimana',
               'Umulisa', 'Mukarutesi', 'Uwamahirwe', 'Nikuzwe', 'Mukarukundo', 'Uwihanganye', 'Nyirabagenzi',
               'Mutuyimana'];
    $seconds = ['Claudette', 'Dorcas', 'Josée', 'Gaudence', 'Berthilde', 'Christine', 'Anitha', 'Seraphine',
                'Delphine', 'Sarah', 'Pascasie', 'Ange', 'Joy', 'Callixte', 'Liliane', 'Odette', 'Vanessa',
                'Faustine', 'Rebecca', 'Jacqueline', 'Innocente', 'Adeline', 'Belyse', 'Esther', 'Olive',
                'Divine', 'Sifa', 'Gloria', 'Honorine', 'Providence'];
    $facs  = [$KINYINYA];
    $provs = [$P_UWERA, $P_HABIMANA, $P_MUKUNZI, $P_KAYITESI];
    $locPool = [
        ['Kinyinya', 'Murama', 'Gasharu'], ['Kinyinya', 'Kagugu', 'Nyagatovu'], ['Kinyinya', 'Gacuriro', 'Umucyo'],
        ['Remera', 'Nyabisindu', 'Amahoro'], ['Remera', 'Rukiri I', 'Ruturusu'], ['Remera', 'Nyarutarama', 'Kibiraro'],
        ['Kacyiru', 'Kamatamu', 'Kangondo'], ['Kacyiru', 'Kibaza', 'Juru'],
    ];

    $seq = 300;
    for ($k = 0; $k <= 90; $k++) {                       // k = days until EDD
        $nDel = 1 + (int) floor($rnd->next() * 3);       // 1-3 expected deliveries that day
        for ($j = 0; $j < $nDel; $j++) {
            $i = $seq - 300;
            $name = $firsts[$i % count($firsts)] . ' '
                  . $seconds[(int) (floor($i / count($firsts)) + $k) % count($seconds)];
            $lmpDaysAgo = 280 - $k;                      // EDD = LMP + 280d = today + k

            $fac  = $facs[(int) floor($rnd->next() * count($facs))];
            $prov = $provs[(int) floor($rnd->next() * count($provs))];
            $lp   = $locPool[(int) floor($rnd->next() * count($locPool))];
            $yob  = 1988 + (int) floor($rnd->next() * 16);
            $dob  = sprintf('%d-%02d-%02d',
                $yob,
                1 + (int) floor($rnd->next() * 12),
                1 + (int) floor($rnd->next() * 28)
            );

            // risk mix: ~78% normal, ~14% moderate, ~8% high
            $roll = $rnd->next();
            $sbp  = 100 + (int) floor($rnd->next() * 30);
            $dbp  = 62 + (int) floor($rnd->next() * 20);
            $hbVal = 10.6 + $rnd->next() * 3;
            $muac  = 23.2 + $rnd->next() * 5;
            $prot  = false;
            if ($roll > 0.92) {
                $pick = $rnd->next();
                if ($pick < 0.34) {
                    $sbp = 160 + (int) floor($rnd->next() * 18);
                    $dbp = 105 + (int) floor($rnd->next() * 12);
                } elseif ($pick < 0.6) {
                    $hbVal = 5.8 + $rnd->next() * 1.1;
                } elseif ($pick < 0.8) {
                    $sbp = 142 + (int) floor($rnd->next() * 12);
                    $dbp = 92 + (int) floor($rnd->next() * 8);
                    $prot = true;
                } else {
                    $muac = 19.4 + $rnd->next() * 1.4;
                }
            } elseif ($roll > 0.78) {
                $pick = $rnd->next();
                if ($pick < 0.4) {
                    $hbVal = 7.4 + $rnd->next() * 2.4;
                } elseif ($pick < 0.7) {
                    $sbp = 141 + (int) floor($rnd->next() * 12);
                    $dbp = 90 + (int) floor($rnd->next() * 8);
                } else {
                    $muac = 21.2 + $rnd->next() * 1.6;
                }
            }

            $vDaysAgo = 2 + (int) floor($rnd->next() * 24);
            $contact  = 4 + (int) floor($rnd->next() * 4);

            // Property order below mirrors the JS object literal so the PRNG
            // sequence stays identical.
            $weightKg = round((54 + $rnd->next() * 22) * 10) / 10;
            $glucose  = $rnd->next() < 0.35
                ? $glu(78 + (int) floor($rnd->next() * 12), 'mg/dL')
                : null;
            $nextVisit = $dt->ahead(3 + (int) floor($rnd->next() * 12));

            $visits = [$vis([
                'date' => $dt->ago($vDaysAgo), 'contactNo' => $contact, 'status' => 'completed',
                'weightKg' => $weightKg, 'muacCm' => round($muac * 10) / 10,
                'sbp' => $sbp, 'dbp' => $dbp, 'hb' => $hb(round($hbVal * 10) / 10),
                'glucose' => $glucose, 'proteinuria' => $prot, 'nextVisit' => $nextVisit,
                'facility' => $fac, 'provider' => $prov,
            ])];

            if ($rnd->next() < 0.5) {
                array_unshift($visits, $vis([
                    'date' => $dt->ago($vDaysAgo + 28 + (int) floor($rnd->next() * 10)),
                    'contactNo' => $contact - 1, 'status' => 'completed',
                    'weightKg' => null, 'muacCm' => round(($muac - 0.2) * 10) / 10,
                    'sbp' => $sbp - 4, 'dbp' => $dbp - 3,
                    'nextVisit' => $dt->ago($vDaysAgo), 'facility' => $fac, 'provider' => $prov,
                ]));
            }

            $g = 1 + (int) floor($rnd->next() * 5);

            $phone = '07' . ($rnd->next() < 0.5 ? '88' : '22') . ' '
                   . (100 + (int) floor($rnd->next() * 900)) . ' '
                   . (100 + (int) floor($rnd->next() * 900));
            $nid       = '1' . $yob . '70' . (10000000 + (int) floor($rnd->next() * 89999999));
            $insurance = $rnd->next() < 0.8 ? 'Mutuelle (CBHI)' : 'RSSB';
            $para      = (int) floor($rnd->next() * $g);
            $screen    = $rnd->next() < 0.85
                ? ['hiv', 'syphilis']
                : ($rnd->next() < 0.5 ? ['hiv'] : []);

            $patients[] = [
                'id'   => 'ANC-2026-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                'name' => $name, 'dob' => $dob, 'phone' => $phone, 'nid' => $nid,
                'insurance' => $insurance, 'facility' => $fac,
                'location'  => $loc($lp[0], $lp[1], $lp[2]),
                'pregnancy' => [
                    'gravida' => $g, 'para' => $para,
                    'lmp' => $dt->ago($lmpDaysAgo), 'edd' => null,
                    'registrationDate' => $dt->ago($lmpDaysAgo - 63),
                    'screen' => $screen,
                ],
                'visits' => $visits,
            ];
            $seq++;
        }
    }

    /* =====================================================================
     *  3. ANC-profile screening for the hand-written women
     *     Missing entries are deliberate — they feed the lab-completion tiles.
     * ================================================================== */

    $screenMap = [
        'ANC-2026-0142' => ['hiv', 'syphilis'], 'ANC-2026-0186' => ['hiv', 'syphilis'],
        'ANC-2026-0201' => ['hiv', 'syphilis'], 'ANC-2026-0215' => ['hiv', 'syphilis'],
        'ANC-2026-0231' => ['hiv'],             'ANC-2026-0119' => ['hiv', 'syphilis'],
        'ANC-2026-0240' => ['hiv', 'syphilis'], 'ANC-2026-0177' => ['hiv', 'syphilis'],
        'ANC-2026-0098' => ['hiv', 'syphilis'], 'ANC-2026-0255' => ['hiv'],
        'ANC-2026-0161' => ['hiv', 'syphilis'], 'ANC-2026-0133' => ['hiv', 'syphilis'],
        'ANC-2026-0104' => ['hiv', 'syphilis'], 'ANC-2026-0088' => ['hiv', 'syphilis'],
        'ANC-2026-0079' => ['hiv', 'syphilis'], 'ANC-2026-0250' => ['hiv', 'syphilis'],
        'ANC-2026-0071' => ['hiv', 'syphilis'], 'ANC-2026-0222' => ['hiv', 'syphilis'],
        'ANC-2026-0260' => [],                  'ANC-2026-0263' => ['hiv'],
        'ANC-2026-0012' => ['hiv', 'syphilis'], 'ANC-2026-0267' => ['hiv'],
        'ANC-2026-0271' => [],                  'ANC-2026-0274' => ['hiv'],
        'ANC-2026-0299' => [],
    ];
    foreach ($patients as &$p) {
        $p['pregnancy']['screen'] = $screenMap[$p['id']] ?? ($p['pregnancy']['screen'] ?? []);
    }
    unset($p);

    /* =====================================================================
     *  4. Partner / emergency contact — deterministic, ~10% not recorded
     * ================================================================== */

    $pFirst = ['Jean', 'Emmanuel', 'Eric', 'Claude', 'Patrick', 'Innocent', 'Theoneste', 'Fidele',
               'Jean-Bosco', 'Olivier', 'Didier', 'Celestin', 'Emile', 'Vincent', 'Pascal', 'Gilbert',
               'Thierry', 'Samuel', 'Aimable', 'Faustin'];
    $pLast  = ['Niyonzima', 'Habimana', 'Nsengimana', 'Uwimana', 'Mugisha', 'Ndayisaba', 'Bizimana',
               'Hakizimana', 'Nkurunziza', 'Munyaneza', 'Rukundo', 'Twagirayezu', 'Nshimiyimana',
               'Karangwa', 'Mutabazi'];
    $prnd = new DemoRandom(987654321);

    foreach ($patients as &$p) {
        if ($prnd->next() < 0.1) {
            $p['partner'] = null;
            continue;
        }
        $p['partner'] = [
            'name'  => $pFirst[(int) floor($prnd->next() * count($pFirst))] . ' '
                     . $pLast[(int) floor($prnd->next() * count($pLast))],
            'phone' => '07' . ($prnd->next() < 0.5 ? '88' : '22') . ' '
                     . (100 + (int) floor($prnd->next() * 900)) . ' '
                     . (100 + (int) floor($prnd->next() * 900)),
        ];
    }
    unset($p);

    /* =====================================================================
     *  5. Dated service records — the raw material of HMIS section XII
     *     Each block below maps to one table in the schema.
     * ================================================================== */

    $srnd = new DemoRandom(20260812);

    foreach ($patients as &$p) {
        $preg = &$p['pregnancy'];

        $vs = $p['visits'];
        usort($vs, static fn (array $a, array $b): int => strcmp((string) $a['date'], (string) $b['date']));

        $first = null;
        foreach ($vs as $v) {
            if ($v['contactNo'] === 1) {
                $first = $v;
                break;
            }
        }
        $first ??= $vs[0];
        $last  = $vs[count($vs) - 1];

        $gaWeeks = $dt->gestationWeeks($preg['lmp'], $preg['edd']);

        /* --- obstetric history --- */
        // NB: && short-circuits in PHP exactly as in JS, so the PRNG is only
        // advanced on the same branches as the original.
        $preg['previousScar'] = $preg['para'] > 0 && $srnd->next() < 0.14;
        $preg['scarReferral'] = ($preg['previousScar'] && $gaWeeks !== null && $gaWeeks >= 28 && $srnd->next() < 0.75)
            ? $last['date'] : null;
        $p['disability'] = $srnd->next() < 0.035;

        /* --- tetanus toxoid (TT / VAT) --- */
        $preg['ttDoses'] = [];
        if ($srnd->next() < 0.88) {
            $preg['ttDoses'][] = ['no' => 1, 'date' => $first['date']];
            $v2 = null;
            foreach ($vs as $v) {
                if ($v['date'] > $first['date']) {
                    $v2 = $v;
                    break;
                }
            }
            if ($v2 !== null && $srnd->next() < 0.72) {
                $preg['ttDoses'][] = ['no' => 2, 'date' => $v2['date']];
                $v3 = null;
                foreach ($vs as $v) {
                    if ($v['date'] > $v2['date']) {
                        $v3 = $v;
                        break;
                    }
                }
                if ($v3 !== null && $srnd->next() < 0.35) {
                    $preg['ttDoses'][] = ['no' => 3, 'date' => $v3['date']];
                }
            }
        }
        // "fully vaccinated" = 2+ doses this pregnancy, dated at the last dose
        $preg['ttComplete'] = count($preg['ttDoses']) >= 2
            ? $preg['ttDoses'][count($preg['ttDoses']) - 1]['date']
            : null;

        /* --- supplements & commodities --- */
        // 90 iron/folic-acid tablets are completed ~3 contacts after the first
        $ifaVisit = $vs[min(2, count($vs) - 1)];
        $preg['ifaFullCourse'] = ($srnd->next() < 0.62 && $ifaVisit) ? $ifaVisit['date'] : null;
        $preg['mmsGiven'] = $srnd->next() < 0.34 ? $first['date'] : null;
        $preg['itnGiven'] = $srnd->next() < 0.71 ? $first['date'] : null;

        /* --- screening & imaging (dated results) --- */
        $scr = $preg['screen'] ?? [];
        $preg['hivTest'] = in_array('hiv', $scr, true)
            ? ['date' => $first['date'], 'positive' => $srnd->next() < 0.021] : null;
        $preg['syphilisTest'] = in_array('syphilis', $scr, true)
            ? ['date' => $first['date'], 'positive' => $srnd->next() < 0.026] : null;
        $preg['ultrasound'] = $srnd->next() < 0.46
            ? ($vs[min(1, count($vs) - 1)] ?? $first)['date'] : null;

        /* --- hepatitis B cascade --- */
        if ($srnd->next() < 0.74) {
            $hbv = ['screenDate' => $first['date'], 'positive' => $srnd->next() < 0.04];
            if ($hbv['positive'] && $srnd->next() < 0.8) {
                $hbv['vlTestDate']   = $dt->shift($first['date'], 7);
                $hbv['vlDetectable'] = $srnd->next() < 0.55;
                if ($hbv['vlDetectable']) {
                    $hbv['eligible'] = $srnd->next() < 0.7;
                    if ($hbv['eligible'] && $srnd->next() < 0.75) {
                        $hbv['treatStartDate'] = $dt->shift($first['date'], 14);
                    }
                }
            }
            $preg['hbv'] = $hbv;
        } else {
            $preg['hbv'] = null;
        }

        /* --- delivery outcome (recorded once the EDD has passed) --- */
        $preg['delivery'] = null;
        if ($gaWeeks !== null && $gaWeeks >= 40 && $srnd->next() < 0.8) {
            $dDate    = $dt->shift($dt->today(), -(int) floor($srnd->next() * 21));
            $positive = !empty($preg['hbv']['positive']);
            $preg['delivery'] = [
                'date'   => $dDate,
                'place'  => $srnd->pick(['Facility', 'Facility', 'Facility', 'Hospital', 'Home']),
                'infant' => [
                    'hbvExposed'       => $positive,
                    'hbvVaccinated24h' => $positive ? $srnd->next() < 0.82 : null,
                ],
            ];
        }

        /* --- partner attendance, recorded per contact --- */
        foreach ($p['visits'] as &$v) {
            $v['partnerPresent'] = $p['partner'] !== null
                && $srnd->next() < ($v['contactNo'] === 1 ? 0.42 : 0.24);
        }
        unset($v);

        unset($preg);
    }
    unset($p);

    return [
        'facility'  => [
            'code' => 'KINYINYA', 'name' => $KINYINYA,
            'province' => 'Kigali City', 'district' => 'Gasabo',
        ],
        'providers' => [$P_UWERA, $P_HABIMANA, $P_MUKUNZI, $P_KAYITESI],
        'users'     => [
            ['username' => 'festus', 'full_name' => 'Festus H.', 'role' => 'ANC Focal Person'],
        ],
        'patients'  => $patients,
    ];
}
