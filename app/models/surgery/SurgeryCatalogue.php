<?php
/** care/config/sg-catalogue.json: the one definition of the surgical record's codes and checklist items. */
final class SurgeryCatalogue
{
    private static ?array $cat = null;

    public static function all(): array
    {
        if (self::$cat === null) {
            $c = json_decode((string) @file_get_contents(__DIR__ . '/../../../care/config/sg-catalogue.json'), true);
            if (!is_array($c) || empty($c['checklist'])) throw new RuntimeException('care/config/sg-catalogue.json is missing or invalid');
            self::$cat = $c;
        }
        return self::$cat;
    }

    public static function has(string $list, $code): bool
    {
        $c = self::all();
        return is_scalar($code) && isset($c[$list]) && is_array($c[$list]) && array_key_exists((string) $code, $c[$list]);
    }

    /** Checklist items keyed by code: ['phase' => …, 'label' => …, 'na' => bool, 'must_yes' => bool]. */
    public static function checklistItems(): array
    {
        $out = [];
        foreach (self::all()['checklist'] as $phase) {
            foreach ($phase['items'] as $it) $out[$it['code']] = ['phase' => $phase['phase']] + $it;
        }
        return $out;
    }
}
