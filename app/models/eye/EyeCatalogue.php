<?php
/**
 * care/config/eye-catalogue.json, read once. Codes are validated here; labels are never stored.
 */
final class EyeCatalogue
{
    private static ?array $all = null;

    public static function all(): array
    {
        if (self::$all === null) {
            $path = dirname(__DIR__, 3) . '/care/config/eye-catalogue.json';
            $json = json_decode((string) file_get_contents($path), true);
            if (!is_array($json) || empty($json['symptom_groups']) || empty($json['assessment_items'])) {
                throw new RuntimeException('The eye catalogue could not be read');
            }
            self::$all = $json;
        }
        return self::$all;
    }

    public static function serviceId(): int
    {
        return (int) self::all()['service_id'];
    }

    public static function otherCode(): int
    {
        return (int) self::all()['other_symptom_code'];
    }

    public static function defaultContext(): int
    {
        return (int) self::all()['default_context'];
    }

    /** @return array<int,array> */
    public static function symptoms(): array
    {
        $out = [];
        foreach (self::all()['symptom_groups'] as $g) {
            foreach ($g['symptoms'] as $s) $out[(int) $s['code']] = $s;
        }
        return $out;
    }

    public static function symptom(int $code): ?array
    {
        return self::symptoms()[$code] ?? null;
    }

    public static function isSymptom(int $code): bool
    {
        return isset(self::symptoms()[$code]);
    }

    public static function eye(int $code): ?array
    {
        foreach (self::all()['eyes'] as $e) if ((int) $e['code'] === $code) return $e;
        return null;
    }

    public static function context(int $code): ?array
    {
        foreach (self::all()['contexts'] as $e) if ((int) $e['code'] === $code) return $e;
        return null;
    }

    public static function treatment(int $code): ?array
    {
        foreach (self::all()['treatment_types'] as $e) if ((int) $e['code'] === $code) return $e;
        return null;
    }

    public static function item(int $no): ?array
    {
        foreach (self::all()['assessment_items'] as $it) if ((int) $it['no'] === $no) return $it;
        return null;
    }

    public static function bothEyes(int $no): bool
    {
        $it = self::item($no);
        return $it ? !empty($it['both_eyes']) : false;
    }

    /** Answer codes legal for one assessment item. */
    public static function answerCodes(int $no): array
    {
        $it = self::item($no);
        if (!$it) return [];
        if (($it['kind'] ?? '') === 'yes_no') return array_map(fn($o) => (int) $o['code'], self::all()['yes_no']);
        return array_map(fn($o) => (int) $o['code'], $it['options'] ?? []);
    }

    public static function answerLabel(int $no, int $code): ?string
    {
        $it = self::item($no);
        if (!$it) return null;
        $opts = ($it['kind'] ?? '') === 'yes_no' ? self::all()['yes_no'] : ($it['options'] ?? []);
        foreach ($opts as $o) if ((int) $o['code'] === $code) return (string) $o['label'];
        return null;
    }

    public static function answerShort(int $no, int $code): ?string
    {
        $it = self::item($no);
        if (!$it || ($it['kind'] ?? '') === 'yes_no') return self::answerLabel($no, $code);
        foreach ($it['options'] as $o) if ((int) $o['code'] === $code) return (string) ($o['short'] ?? $o['label']);
        return null;
    }

    /**
     * Worst assessed distance code (item 8). Code 1 is "Cannot see 6/60".
     * An eye with no code is ignored. Returns null when neither eye was assessed.
     */
    public static function worstDistance(?int $right, ?int $left): ?int
    {
        $ok = self::answerCodes((int) self::all()['distance_item']);
        $vals = [];
        foreach ([$right, $left] as $c) if ($c !== null && in_array($c, $ok, true)) $vals[] = $c;
        return $vals ? min($vals) : null;
    }
}
