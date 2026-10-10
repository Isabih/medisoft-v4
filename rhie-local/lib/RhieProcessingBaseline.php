<?php

/**
 * Processing baseline — HC database pull date.
 *
 * All generation and upload batches exclude clinical records before this date.
 * Configure via RHIE_PROCESSING_START_DATE in .env (see config/processing_baseline.php).
 */
final class RhieProcessingBaseline
{
    /** @var array{start_date: string}|null */
    private static ?array $config = null;

    /**
     * @return array{start_date: string}
     */
    public static function config(): array
    {
        if (self::$config === null) {
            self::$config = require dirname(__DIR__) . '/config/processing_baseline.php';
        }

        return self::$config;
    }

    public static function startDate(): string
    {
        return self::config()['start_date'];
    }

    /**
     * SQL AND fragment: date column on or after baseline (inclusive).
     */
    public static function onOrAfter(string $dateColumn): string
    {
        return ' AND ' . $dateColumn . ' >= ' . self::quote(self::startDate());
    }

    /**
     * Patient has at least one visit (clientts) on or after the baseline date.
     */
    public static function patientHasBaselineActivity(string $clientColumn): string
    {
        $d = self::quote(self::startDate());

        return "EXISTS (
            SELECT 1 FROM clientts c
            WHERE c.client_id = {$clientColumn}
              AND c.date >= {$d}
              AND c.deleted = 0
        )";
    }

    /**
     * SQL AND fragment wrapping patientHasBaselineActivity.
     */
    public static function andPatientHasBaselineActivity(string $clientColumn): string
    {
        return ' AND ' . self::patientHasBaselineActivity($clientColumn);
    }

    private static function quote(string $date): string
    {
        return "'" . $date . "'";
    }
}
