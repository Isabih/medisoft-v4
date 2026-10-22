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

        $fosaId = str_pad((string) (int) preg_replace('/\D/', '', (string) $rows[0]), 4, '0', STR_PAD_LEFT);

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
