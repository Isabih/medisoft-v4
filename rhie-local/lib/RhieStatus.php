<?php

/**
 * Canonical RHIE tracking status codes used across source and derived tables.
 */
final class RhieStatus
{
    public const LEGACY  = 0;
    public const UPLOADED = 1;
    public const PENDING  = 2;
    public const ERROR    = 3;

    /** upid_patients.status */
    public const UPID_PENDING  = 0;
    public const UPID_RETRY    = 1;
    public const UPID_UPLOADED = 2;
    public const UPID_ERROR    = 3;

    public static function isUploadSuccess(int $httpStatus): bool
    {
        return in_array($httpStatus, [200, 201], true);
    }
}
