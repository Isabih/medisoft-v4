<?php
/** care/config/mh-catalogue.json, shared by the models (validation) and the page (labels). */
final class MentalCatalogue
{
    private static ?array $data = null;

    public static function all(): array
    {
        if (self::$data === null) {
            $path = dirname(__DIR__, 3) . '/care/config/mh-catalogue.json';
            $json = json_decode((string) file_get_contents($path), true);
            if (!is_array($json)) throw new RuntimeException('mh-catalogue.json could not be read');
            self::$data = $json;
        }
        return self::$data;
    }

    public static function codes(string $list): array
    {
        $rows = self::all()[$list] ?? null;
        if (!is_array($rows)) throw new InvalidArgumentException("Unknown catalogue list '$list'");
        return array_map('strval', array_keys($rows));
    }

    public static function has(string $list, $code): bool
    {
        return in_array((string) $code, self::codes($list), true);
    }

    /** @return array<string,array> item_code => item */
    public static function mse(): array
    {
        $out = [];
        foreach (self::all()['mse'] as $item) $out[$item['code']] = $item;
        return $out;
    }

    public static function mseResponseOk(string $item, string $response): bool
    {
        $mse = self::mse();
        if (!isset($mse[$item])) return false;
        foreach ($mse[$item]['options'] as $o) if ($o['code'] === $response) return true;
        return false;
    }
}
