<?php

/**
 * Blocks legacy RHIE code paths from writing to derived encounter tables.
 *
 * Authoritative pipeline: rhie-local/batches/master_batch.php
 * Override (emergency only): set environment RHIE_ALLOW_LEGACY_WRITERS=1
 */
final class RhiePipelineGuard
{
    public static function assertLegacyWriteAllowed(string $caller): void
    {
        if (self::legacyWritesAllowed()) {
            trigger_error(
                "DEPRECATED RHIE write from {$caller}. Use rhie-local/batches/ instead.",
                E_USER_WARNING
            );
            return;
        }

        throw new RuntimeException(
            "RHIE derived-table writes are disabled for legacy path [{$caller}]. "
            . 'Use rhie-local/batches/generate_encounters_batch.php. '
            . 'Set RHIE_ALLOW_LEGACY_WRITERS=1 only for emergency rollback testing.'
        );
    }

    public static function legacyWritesAllowed(): bool
    {
        $flag = getenv('RHIE_ALLOW_LEGACY_WRITERS');
        return $flag === '1' || $flag === 'true';
    }

    /**
     * Terminate deprecated batch entry points with a clear message.
     */
    public static function abortDeprecatedBatch(string $legacyPath, string $replacementPath): never
    {
        fwrite(STDERR, PHP_EOL);
        fwrite(STDERR, "❌ DEPRECATED: {$legacyPath}" . PHP_EOL);
        fwrite(STDERR, "   Use authoritative pipeline: {$replacementPath}" . PHP_EOL);
        fwrite(STDERR, '   Legacy batches are disabled. Set RHIE_ALLOW_LEGACY_WRITERS=1 to override.' . PHP_EOL);
        exit(1);
    }
}
