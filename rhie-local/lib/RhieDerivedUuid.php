<?php

/**
 * Deterministic child UUIDs for paired medication resources (request → administration).
 */
final class RhieDerivedUuid
{
    public static function administrationId(string $requestEncountId): string
    {
        $hash = md5('medication-admin:' . strtolower(trim($requestEncountId)));

        return sprintf(
            '%08s-%04s-4%03s-%04s-%012s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 12, 3),
            substr($hash, 16, 4),
            substr($hash, 20, 12)
        );
    }
}
