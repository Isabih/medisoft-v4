<?php

require_once __DIR__ . '/RhieEnv.php';

/**
 * Controls whether FULL_E_TRANSFER upload requires a same-day VISIT_ENCOUNTER on HIE.
 *
 * Defaults live in rhie-local/config/full_transfer.php and project-root .env
 * (Medisoft repo — not /etc/rhie/rhie.env).
 */
final class RhieTransferUploadPolicy
{
    private static ?bool $requireVisit = null;
    private static ?bool $includePartOf = null;

    /** @return array<string, mixed> */
    private static function config(): array
    {
        static $cfg = null;
        if ($cfg === null) {
            RhieEnv::load();
            $cfg = require dirname(__DIR__) . '/config/full_transfer.php';
        }

        return $cfg;
    }

    /** When false: upload after patient registry only (skip visit batch gate). */
    public static function requireVisitForUpload(): bool
    {
        if (self::$requireVisit === null) {
            RhieEnv::load();
            $raw = getenv('RHIE_TRANSFER_REQUIRE_VISIT');
            if ($raw !== false && $raw !== '') {
                self::$requireVisit = filter_var($raw, FILTER_VALIDATE_BOOLEAN);
            } else {
                self::$requireVisit = (bool) (self::config()['require_visit_for_upload'] ?? true);
            }
        }

        return self::$requireVisit;
    }

    /** When false: omit partOf from FHIR payload. Default true — same MoH form as Preview. */
    public static function includePartOfInPayload(): bool
    {
        if (self::$includePartOf === null) {
            RhieEnv::load();
            $raw = getenv('RHIE_TRANSFER_INCLUDE_PARTOF');
            if ($raw !== false && $raw !== '') {
                self::$includePartOf = filter_var($raw, FILTER_VALIDATE_BOOLEAN);
            } else {
                self::$includePartOf = (bool) (self::config()['include_partof_in_payload'] ?? true);
            }
        }

        return self::$includePartOf;
    }

    public static function modeLabel(): string
    {
        if (!self::requireVisitForUpload()) {
            return self::includePartOfInPayload()
                ? 'independent (patient → transfer; full MoH payload incl. partOf)'
                : 'independent (no visit gate; partOf omitted)';
        }

        return 'visit-first (patient → visit → transfer)';
    }

    /**
     * Transfer-first mode: the FULL_E_TRANSFER is sent as soon as its own data
     * is complete, without waiting for the patient Client Registry upload.
     * The patient is registered right after the transfer and marked uploaded
     * (upid_patients.status = 2) only on registry confirmation.
     * Env RHIE_TRANSFER_SEND_BEFORE_REGISTRY overrides (default true).
     */
    public static function sendBeforeClientRegistry(): bool
    {
        $raw = getenv('RHIE_TRANSFER_SEND_BEFORE_REGISTRY');
        if ($raw !== false && $raw !== '') {
            return filter_var($raw, FILTER_VALIDATE_BOOLEAN);
        }

        return (bool) (self::config()['send_before_client_registry'] ?? true);
    }

    /** Register the patient on HIE immediately after a successful transfer. */
    public static function registerPatientAfterTransfer(): bool
    {
        if (!self::sendBeforeClientRegistry()) {
            return false;
        }
        $raw = getenv('RHIE_TRANSFER_REGISTER_PATIENT_AFTER');
        if ($raw !== false && $raw !== '') {
            return filter_var($raw, FILTER_VALIDATE_BOOLEAN);
        }

        return (bool) (self::config()['register_patient_after_transfer'] ?? true);
    }

    /** @internal CLI/tests — re-read env after putenv() */
    public static function resetCache(): void
    {
        self::$requireVisit = null;
        self::$includePartOf = null;
    }
}
