<?php

/**
 * Fixed Receiving service values for FULL_E_TRANSFER / referral forms.
 */
final class RhieReceivingServices
{
    /** @return list<string> */
    public static function all(): array
    {
        return [
            'Emergency',
            'OPD',
            'NCDs',
            'Pediatric',
            'Maternity',
            'OPD pediatric',
            'OPD maternity',
            'Ophthalmology',
            'Dentistry',
            'Mental health',
            'Neonatologies',
        ];
    }

    public static function isAllowed(?string $value): bool
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        return in_array($value, self::all(), true);
    }

    /**
     * Empty → null. Known value → as-is. Unknown → null (reject free text).
     */
    public static function normalize(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (!in_array($value, self::all(), true)) {
            return null;
        }

        return mb_substr($value, 0, 120);
    }

    /**
     * HTML <option> list for forms. $selected may be a legacy custom value (kept once).
     */
    public static function optionsHtml(?string $selected = null): string
    {
        $selected = trim((string) $selected);
        $html = '<option value="">Select</option>';
        $found = false;
        foreach (self::all() as $label) {
            $isSel = ($selected !== '' && $selected === $label);
            if ($isSel) {
                $found = true;
            }
            $html .= '<option value="' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '"'
                . ($isSel ? ' selected' : '')
                . '>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</option>';
        }
        if ($selected !== '' && !$found) {
            $html .= '<option value="' . htmlspecialchars($selected, ENT_QUOTES, 'UTF-8') . '" selected>'
                . htmlspecialchars($selected . ' (current)', ENT_QUOTES, 'UTF-8')
                . '</option>';
        }

        return $html;
    }
}
