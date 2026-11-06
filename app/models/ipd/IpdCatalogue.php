<?php
/** Codes for the inpatient module. care/config/ipd-catalogue.json is the only copy. */
final class IpdCatalogue
{
    private static ?array $all = null;

    public static function all(): array
    {
        if (self::$all === null) {
            $path = dirname(__DIR__, 3) . '/care/config/ipd-catalogue.json';
            $raw = json_decode((string) file_get_contents($path), true);
            if (!is_array($raw)) throw new RuntimeException('ipd catalogue could not be read');
            self::$all = $raw;
        }
        return self::$all;
    }

    public static function reset(): void { self::$all = null; }

    public static function has(string $group, $code): bool
    {
        $g = self::all()[$group] ?? null;
        return is_array($g) && array_key_exists((string) $code, $g);
    }
}
