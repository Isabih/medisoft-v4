<?php
/**
 * Eye-care (service 3): the pure rules. No DB, no output, no session.
 * Everything clinical comes from eye/config/eye-catalogue.json, which the screens read too
 * (api/catalogue.php), so PHP validation and the screen cannot drift apart.
 * Nothing here derives a referral or a "normal" from an answer (D1): it only validates codes.
 */
final class EyeRules
{
    private static $cat = null;

    public static function catalogue(): array
    {
        if (self::$cat === null) {
            $raw = @file_get_contents(dirname(__DIR__) . '/config/eye-catalogue.json');
            if ($raw === false) throw new RuntimeException('eye-catalogue.json not found');
            $c = json_decode($raw, true);
            if (!is_array($c) || empty($c['symptom_groups']) || empty($c['assessment_items']) || empty($c['contexts'])) {
                throw new RuntimeException('eye-catalogue.json is malformed');
            }
            self::$cat = $c;
        }
        return self::$cat;
    }

    /** @return int[] every leaf symptom code */
    public static function symptomCodes(): array
    {
        $out = [];
        foreach (self::catalogue()['symptom_groups'] as $g) foreach ($g['symptoms'] as $s) $out[] = (int) $s['code'];
        return $out;
    }

    public static function otherSymptomCode(): int
    {
        return (int) self::catalogue()['other_symptom_code'];
    }

    public static function isSymptom($c): bool
    {
        return self::isInt($c) && in_array((int) $c, self::symptomCodes(), true);
    }

    /** @return int[] */
    public static function codes(string $list): array
    {
        $key = ['context' => 'contexts', 'eye' => 'eyes', 'treatment' => 'treatment_types'][$list] ?? null;
        if (!$key) throw new InvalidArgumentException("Unknown list '$list'");
        return array_map(fn($r) => (int) $r['code'], self::catalogue()[$key]);
    }

    public static function isCode(string $list, $c): bool
    {
        return self::isInt($c) && in_array((int) $c, self::codes($list), true);
    }

    public static function item(int $no): ?array
    {
        foreach (self::catalogue()['assessment_items'] as $it) if ((int) $it['no'] === $no) return $it;
        return null;
    }

    /** Answer codes allowed for an assessment item (yes_no items: 1, 2). */
    public static function itemCodes(int $no): array
    {
        $it = self::item($no);
        if (!$it) return [];
        $src = $it['kind'] === 'yes_no' ? self::catalogue()['yes_no'] : $it['options'];
        return array_map(fn($r) => (int) $r['code'], $src);
    }

    public static function isItemCode(int $no, $c): bool
    {
        return self::isInt($c) && in_array((int) $c, self::itemCodes($no), true);
    }

    /** Items answered once and written to both eyes (3, 4). */
    public static function isBothEyesItem(int $no): bool
    {
        $it = self::item($no);
        return $it && !empty($it['both_eyes']);
    }

    /** The worst of the distance-vision answers given (lowest code = poorest), or null when none. */
    public static function worstDistance(?int $right, ?int $left): ?int
    {
        $v = array_filter([$right, $left], fn($x) => $x !== null);
        return $v ? min($v) : null;
    }

    public static function distanceLabel(?int $code): ?string
    {
        if ($code === null) return null;
        foreach (self::item((int) self::catalogue()['distance_item'])['options'] as $o) if ((int) $o['code'] === $code) return $o['short'];
        return null;
    }

    private static function isInt($v): bool
    {
        return is_int($v) || (is_string($v) && ctype_digit($v));
    }

    /** @return string[] the appointment types a booking may carry */
    public static function appointmentTypes(): array
    {
        $t = self::catalogue()['appointment_types'] ?? ['Follow-up'];
        return array_values(array_map('strval', $t));
    }

    public static function defaultAppointmentType(): string
    {
        return (string) (self::catalogue()['default_appointment_type'] ?? self::appointmentTypes()[0]);
    }

    public static function isAppointmentType($t): bool
    {
        return is_string($t) && in_array($t, self::appointmentTypes(), true);
    }
}
