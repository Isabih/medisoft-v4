<?php

/**
 * Parses Medisoft posologie strings into FHIR dosage timing fields.
 */
final class RhiePosologyParser
{
    /**
     * @return array{text: string, frequency: int, period: int, period_unit: string, dose_value: float|null, dose_unit: string}
     */
    public static function parse(string $posologie, int $quantity, int $durationDays, string $productName = ''): array
    {
        $raw = trim($posologie);
        $text = $raw !== '' ? $raw : 'As directed';
        $frequency = 1;
        $period = 1;
        $periodUnit = 'd';
        $doseValue = $quantity > 0 ? (float) $quantity : null;
        $doseUnit = self::inferDoseUnit($productName);

        if (preg_match('/^du$/i', $raw)) {
            return [
                'text'        => 'Dose unique',
                'frequency'   => 1,
                'period'      => 1,
                'period_unit' => 'd',
                'dose_value'  => $doseValue ?? 1.0,
                'dose_unit'   => $doseUnit,
            ];
        }

        if (preg_match('/(\d+)\s*[x*×]\s*(\d+)/i', $raw, $m)) {
            $frequency = max(1, (int) $m[1]);
            $doseValue = (float) $m[2];
        } elseif (preg_match('/(\d+)\s*[x*×]\s*(\d+)\s*\/\s*J/i', $raw, $m)) {
            $frequency = max(1, (int) $m[1]);
            $doseValue = (float) $m[2];
        } elseif (preg_match('/(\d+)\s*[x*×]\s*(\d+)/i', str_replace('/', ' ', $raw), $m)) {
            $frequency = max(1, (int) $m[1]);
            $doseValue = (float) $m[2];
        }

        if ($durationDays > 0) {
            $text = trim($text . ' for ' . $durationDays . ' days');
        }

        return [
            'text'        => $text,
            'frequency'   => $frequency,
            'period'      => $period,
            'period_unit' => $periodUnit,
            'dose_value'  => $doseValue,
            'dose_unit'   => $doseUnit,
        ];
    }

    public static function isValidPosologie(?string $posologie): bool
    {
        return trim((string) $posologie) !== '';
    }

    private static function inferDoseUnit(string $productName): string
    {
        $name = strtolower($productName);
        if (str_contains($name, 'tablet') || str_contains($name, 'capsule')) {
            return '{tablet}';
        }
        if (str_contains($name, 'sachet')) {
            return '{sachet}';
        }
        if (str_contains($name, 'suppository')) {
            return '{suppository}';
        }
        if (str_contains($name, 'ml') || str_contains($name, 'infusion') || str_contains($name, 'injection')) {
            return 'mL';
        }
        if (str_contains($name, 'syrup')) {
            return 'mL';
        }

        return '{unit}';
    }
}
