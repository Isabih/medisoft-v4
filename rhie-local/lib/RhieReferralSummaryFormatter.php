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

        self::appendLine($lines, 'Referral Reason', $row['referral_reason'] ?? null);
        self::appendLine($lines, 'Referral Type', $row['referral_type'] ?? null);
        self::appendLine($lines, 'Service Type', $row['service_type'] ?? null);
        self::appendLine($lines, 'Insurance', $row['insurance_type'] ?? null);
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
        self::appendLine($lines, 'Transport', self::inferTransport($row['referral_type'] ?? null));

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
        $parts = array_filter([
            trim((string) ($row['receiving_clinician_title'] ?? '')),
            trim((string) ($row['receiving_clinician_name'] ?? '')),
            trim((string) ($row['receiving_clinician_contact'] ?? '')),
        ]);

        return $parts === [] ? null : implode(' — ', $parts);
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
