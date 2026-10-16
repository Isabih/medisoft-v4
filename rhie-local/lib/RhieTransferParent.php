<?php

require_once __DIR__ . '/RhieStatus.php';

/**
 * Parent transfer gate for clinical RHIE uploads.
 *
 * Prefer FULL_E_TRANSFER (current pipeline); accept legacy E_TRANSFER when present.
 * Always requires rhie_status = UPLOADED.
 */
final class RhieTransferParent
{
    /**
     * INNER JOIN subquery: one uploaded transfer row per client/day
     * (FULL_E_TRANSFER preferred over E_TRANSFER).
     *
     * Exposes: client_id, date, encount_id, rhie_status, type
     */
    public static function joinUploaded(
        string $clientColumn,
        string $dateColumn,
        string $alias = 'te'
    ): string {
        $uploaded = RhieStatus::UPLOADED;

        return "INNER JOIN (
                    SELECT
                        t.client_id,
                        t.date,
                        SUBSTRING_INDEX(
                            GROUP_CONCAT(
                                t.encount_id
                                ORDER BY CASE WHEN t.type = 'FULL_E_TRANSFER' THEN 0 ELSE 1 END,
                                         t.rhie_uploaded_at DESC
                                SEPARATOR ','
                            ),
                            ',',
                            1
                        ) AS encount_id,
                        {$uploaded} AS rhie_status,
                        SUBSTRING_INDEX(
                            GROUP_CONCAT(
                                t.type
                                ORDER BY CASE WHEN t.type = 'FULL_E_TRANSFER' THEN 0 ELSE 1 END
                                SEPARATOR ','
                            ),
                            ',',
                            1
                        ) AS type
                    FROM encounter_main t
                    WHERE t.type IN ('FULL_E_TRANSFER', 'E_TRANSFER')
                      AND t.rhie_status = {$uploaded}
                    GROUP BY t.client_id, t.date
                ) {$alias}
                    ON {$alias}.client_id = {$clientColumn}
                   AND {$alias}.date = {$dateColumn}";
    }

    /**
     * EXISTS: client/day has an uploaded FULL_E_TRANSFER or E_TRANSFER.
     */
    public static function existsUploaded(string $clientColumn, string $dateColumn): string
    {
        $uploaded = RhieStatus::UPLOADED;

        return "EXISTS (
            SELECT 1 FROM encounter_main _te
            WHERE _te.client_id = {$clientColumn}
              AND _te.date = {$dateColumn}
              AND _te.type IN ('FULL_E_TRANSFER', 'E_TRANSFER')
              AND _te.rhie_status = {$uploaded}
        )";
    }

    /**
     * Types accepted as parent transfer for clinical resources.
     *
     * @return list<string>
     */
    public static function acceptedTypes(): array
    {
        return ['FULL_E_TRANSFER', 'E_TRANSFER'];
    }
}
