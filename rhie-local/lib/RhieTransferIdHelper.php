<?php

/**
 * Business transfer id + QR payload for RHIE transfer-details.
 */
final class RhieTransferIdHelper
{
    public static function buildTransferId(int $referralId, string $referralDate): string
    {
        $year = date('Y', strtotime($referralDate) ?: time());

        return sprintf('TRF-%s-%06d', $year, $referralId);
    }

    public static function buildQrCode(string $transferId, string $upid): string
    {
        return 'TRF:' . $transferId . '|PATIENT:' . $upid;
    }

    public static function normalizePhone(?string $phone): string
    {
        $raw = trim((string) ($phone ?? ''));
        if ($raw === '') {
            return '';
        }
        if (str_starts_with($raw, '+')) {
            return $raw;
        }
        if (preg_match('/^07\d{8}$/', $raw)) {
            return '+250' . substr($raw, 1);
        }

        return $raw;
    }
}
