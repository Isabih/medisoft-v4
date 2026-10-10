<?php

require_once __DIR__ . '/../config/date_helper.php';

/**
 * Formats referral row data into a human-readable clinical summary string.
 */
final class RhieReferralSummaryFormatter
{
    /**
     * @param array<string, mixed> $row
     */
    public static function toValueString(array $row): string
    {
        $lines = [];

        // Prefer resolved business labels over raw numeric IDs
        $reason = trim((string) ($row['referral_reason'] ?? ''));
        if ($reason !== '' && !ctype_digit($reason)) {
            self::appendLine($lines, 'Referral Reason', $reason);
        }

        $referralType = trim((string) (
            $row['referral_type_display']
            ?? $row['transfer_type_display']
            ?? ''
        ));
        if ($referralType === '' || ctype_digit($referralType)) {
            $referralType = self::labelReferralType($row['referral_type'] ?? null);
        }
        self::appendLine($lines, 'Referral Type', $referralType !== '' ? $referralType : null);

        $serviceType = trim((string) (
            $row['care_setting_display']
            ?? $row['service_name']
            ?? ''
        ));
        if ($serviceType === '' || ctype_digit($serviceType)) {
            $serviceType = self::labelServiceType($row['service_type'] ?? null);
        }
        self::appendLine($lines, 'Service Type', $serviceType !== '' ? $serviceType : null);

        $insurance = trim((string) ($row['insurance_name'] ?? $row['insurance'] ?? ''));
        if ($insurance === '' || ctype_digit($insurance)) {
            $insurance = '';
        }
        self::appendLine($lines, 'Insurance', $insurance !== '' ? $insurance : null);

        self::appendLine($lines, 'Destination Hospital', $row['destination_hospital'] ?? null);
        self::appendLine($lines, 'Destination Location', $row['destination_location_fosaid'] ?? null);
        self::appendLine($lines, 'Origin Facility', $row['origin_facility_name'] ?? null);
        self::appendLine($lines, 'Origin Location', $row['origin_location_fosaid'] ?? null);
        self::appendLine($lines, 'Referral Date', self::formatTimestamp($row['referral_date'] ?? null));
        self::appendLine($lines, 'Ambulance Call Time', self::formatTimestamp($row['ambulance_call_time'] ?? null));
        self::appendLine($lines, 'Departure Time', self::formatTimestamp($row['departure_time'] ?? null));
        self::appendLine($lines, 'Receiving Clinician', self::formatClinician($row));
        self::appendLine($lines, 'Referring Caregiver', $row['caregiver_name'] ?? null);
        self::appendLine($lines, 'Caregiver Contact', $row['caregiver_contact'] ?? null);
        self::appendLine(
            $lines,
            'Transport',
            self::inferTransport($row['transfer_type_display'] ?? $row['referral_type_display'] ?? $row['referral_type'] ?? null)
        );

        return implode("\n", $lines);
    }

    /**
     * @param list<string> $lines
     */
    private static function appendLine(array &$lines, string $label, ?string $value): void
    {
        $value = trim((string) ($value ?? ''));
        if ($value === '') {
            return;
        }

        $lines[] = $label . ': ' . $value;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function formatClinician(array $row): ?string
    {
        $title = trim((string) (
            $row['receiving_clinician_title_label']
            ?? ''
        ));
        if ($title === '' || ctype_digit($title)) {
            $title = self::labelClinicianTitle($row['receiving_clinician_title'] ?? null);
        }

        $parts = array_filter([
            $title,
            trim((string) ($row['receiving_clinician_name'] ?? '')),
            trim((string) ($row['receiving_clinician_contact'] ?? '')),
        ]);

        return $parts === [] ? null : implode(' — ', $parts);
    }

    private static function labelReferralType(mixed $raw): string
    {
        return match ((string) $raw) {
            '1', 'emergency' => 'Emergency',
            '2', 'routine', 'non-emergency' => 'Non-Emergency',
            '3', 'follow-up', 'follow_up' => 'Follow-Up',
            default => (!ctype_digit(trim((string) $raw)) ? trim((string) $raw) : ''),
        };
    }

    private static function labelServiceType(mixed $raw): string
    {
        return match ((string) $raw) {
            '1', 'inpatient' => 'Inpatient',
            '2', 'outpatient' => 'Outpatient',
            '3', 'emergency' => 'Emergency',
            default => (!ctype_digit(trim((string) $raw)) ? trim((string) $raw) : ''),
        };
    }

    private static function labelClinicianTitle(mixed $raw): string
    {
        return match ((string) $raw) {
            '1' => 'Doctor',
            '2' => 'Nurse',
            '3' => 'Paramedic',
            '4' => 'Other',
            default => (!ctype_digit(trim((string) $raw)) ? trim((string) $raw) : ''),
        };
    }

    private static function formatTimestamp(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return rhieFormatDateTime($value) ?? trim($value);
    }

    private static function inferTransport(?string $referralType): ?string
    {
        $type = strtolower(trim((string) ($referralType ?? '')));
        if ($type === '') {
            return null;
        }

        if (str_contains($type, 'emerg')) {
            return 'Ambulance (inferred from referral type)';
        }

        return 'Facility transport / referral type: ' . $referralType;
    }
}
