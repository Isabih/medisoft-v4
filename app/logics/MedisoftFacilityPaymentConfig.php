<?php

declare(strict_types=1);

final class MedisoftFacilityPaymentConfig
{
    public static function load(): array
    {
        require_once __DIR__ . '/../../link2.php';

        $pdo = (new Database())->connect();

        $stmt = $pdo->query(
            'SELECT fosaid FROM address LIMIT 2'
        );

        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (count($rows) !== 1) {
            throw new RuntimeException(
                'Medisoft facility identity is not configured correctly.'
            );
        }

        $rawFosa = trim((string) $rows[0]);

        if (!preg_match('/^[0-9]{1,20}$/', $rawFosa)) {
            throw new RuntimeException(
                'Invalid Medisoft facility FOSA ID.'
            );
        }

        $normalized = ltrim($rawFosa, '0');

        $fosaId = str_pad(
            $normalized === '' ? '0' : $normalized,
            4,
            '0',
            STR_PAD_LEFT
        );

        if ($fosaId === '') {
            throw new RuntimeException(
                'Medisoft facility FOSA ID is missing.'
            );
        }

        $authFile = __DIR__ .
            '/../config/private/health-center-auth.php';

        $auth = is_file($authFile)
            ? require $authFile
            : [];

        if (!is_array($auth)) {
            throw new RuntimeException(
                'Invalid Medisoft facility authorization.'
            );
        }

        return [
            'CENTRAL_API_URL' =>
                'https://irembopay.asyncafrica.com/api',
            'HEALTH_CENTER_CODE' =>
                trim((string) ($auth['code'] ?? '')),
            'HEALTH_CENTER_FOSA_ID' => $fosaId,
            'HEALTH_CENTER_SYNC_TOKEN' =>
                trim((string) ($auth['sync_token'] ?? '')),
        ];
    }
}
