<?php

/**
 * @deprecated Phase 2 — use UploadPatientController instead.
 *
 * This class is no longer used by rhie-local batches. It remains only so legacy
 * includes do not fatal; new code must use UploadPatientController.
 */
final class ClientRegistryController
{
    public function __construct($model = null, $config = null)
    {
        trigger_error(
            'ClientRegistryController is deprecated. Use UploadPatientController.',
            E_USER_DEPRECATED
        );
    }

    public function processClient($clientID): void
    {
        throw new RuntimeException(
            'ClientRegistryController was removed in Phase 2. Use UploadPatientController via client_registry_batch.php.'
        );
    }
}
