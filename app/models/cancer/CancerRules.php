<?php
/**
 * Cancer Screening catalogue + soft validation helpers (MoH / eBuzima form specs).
 * Soft: missing required * fields return warnings; they do not block save in MVP.
 */
final class CancerRules
{
    public const PROGRAMMES = ['cervical', 'breast', 'both'];
    public const ENTRY_MODES = ['voluntary', 'referred_hp', 'referred_hf', 'followup'];
    public const SERVICE_UNITS = ['hiv', 'opd', 'fp', 'vaccination', 'anc', 'wced', 'community', 'other'];
    public const SCREENING_METHODS = ['via', 'hpv', 'hybrid'];
    public const VIA_RESULTS = [
        'via_plus',
        'via_plus_thermal',
        'via_plus_leep',
        'via_minus',
        'suspected_cancer',
        'indeterminate',
    ];
    public const FOLLOWUP_REASONS = ['triage', 'post_treatment', 'hpv_plus_2y'];
    public const CERVICAL_DISPOSITIONS = [
        'discharged',
        'rescreen_1y',
        'followup_this',
        'followup_other',
        'transfer_in',
        'referred',
    ];
    public const BREAST_DISPOSITIONS = [
        'discharged',
        'followup_this',
        'followup_other',
        'internal_transfer',
        'referred',
    ];
    public const HPV_RESULTS = ['positive', 'negative', 'failed'];
    public const HPV_GENOTYPES = [
        '16', '18', '31', '33', '35', '39', '45', '51', '52', '53', '56', '58', '59', '66', '68', '73', '82', 'other_hr',
    ];
    public const BIRADS = ['0', '1', '2', '3', '4', '5', '6'];

    public static function validDate($d): bool
    {
        if (!is_string($d) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
            return false;
        }
        [$y, $m, $dd] = array_map('intval', explode('-', $d));

        return checkdate($m, $dd, $y) && $y > 1970;
    }

    public static function inList($value, array $allowed): bool
    {
        return is_string($value) && in_array($value, $allowed, true);
    }

    /** Soft required checks for cervical encounter payload. */
    public static function cervicalWarnings(array $p): array
    {
        $w = [];
        if (empty($p['service_unit'])) {
            $w[] = 'Service/unit is required';
        }
        if (!isset($p['past_screened']) || $p['past_screened'] === '') {
            $w[] = 'Past cervical screening is required';
        }
        if (empty($p['hiv_status'])) {
            $w[] = 'HIV status is required';
        }
        if (empty($p['screening_method'])) {
            $w[] = 'Screening type is required';
        }
        if (($p['past_screened'] ?? '') === 'yes') {
            if (empty($p['past_method'])) {
                $w[] = 'Past screening method is required when previously screened';
            }
        }
        if (($p['entry_mode'] ?? '') === 'followup' && empty($p['followup_reason'])) {
            $w[] = 'Follow-up reason is required when entry mode is Follow-up';
        }
        $disp = (string) ($p['disposition'] ?? '');
        if ($disp !== '' && !in_array($disp, ['discharged', 'internal_transfer'], true) && empty($p['next_appointment'])) {
            // next appointment often required except discharged / internal transfer
        }

        return $w;
    }

    /** Soft required checks for breast CBE payload. */
    public static function breastWarnings(array $p): array
    {
        $w = [];
        if (empty($p['service_unit'])) {
            $w[] = 'Service/unit is required';
        }
        if (empty($p['hiv_status'])) {
            $w[] = 'HIV status is required';
        }
        if (empty($p['exam_reason'])) {
            $w[] = 'Reason for breast exam is required';
        }
        if (empty($p['cbe_finding'])) {
            $w[] = 'Clinical breast examination finding is required';
        }
        if (empty($p['clinical_diagnosis'])) {
            $w[] = 'Clinical diagnosis is required';
        }
        if (empty($p['disposition'])) {
            $w[] = 'Breast disposition is required';
        }
        if (($p['entry_mode'] ?? '') === 'followup' && empty($p['followup_reason'])) {
            $w[] = 'Breast follow-up reason is required when entry mode is Follow-up';
        }
        if (($p['entry_mode'] ?? '') === 'referred_hf' && empty($p['referral_in_reason'])) {
            $w[] = 'Breast reason for referral in is required';
        }

        return $w;
    }

    public static function encodeJson($data): ?string
    {
        if ($data === null) {
            return null;
        }
        if (is_string($data)) {
            $trim = trim($data);
            if ($trim === '') {
                return null;
            }
            json_decode($trim);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $trim;
            }
            throw new InvalidArgumentException('payload_json must be valid JSON');
        }
        if (!is_array($data)) {
            throw new InvalidArgumentException('payload must be an object');
        }

        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    public static function decodeJson(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }
        $d = json_decode($raw, true);

        return is_array($d) ? $d : [];
    }
}
