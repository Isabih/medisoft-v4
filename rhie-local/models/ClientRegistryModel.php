<?php

/**
 * @deprecated Phase 2 — use GetPatientModel + PatientRegistryModel instead.
 */
class ClientRegistryModel
{
    public function __construct(PDO $db)
    {
        trigger_error(
            'ClientRegistryModel is deprecated. Use GetPatientModel and PatientRegistryModel.',
            E_USER_DEPRECATED
        );
    }
}
