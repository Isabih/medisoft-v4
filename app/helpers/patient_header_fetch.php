<?php
/* app/helpers/patient_header_fetch.php - patient data for the banner on top of the care pages (each module's sections/patient.php).
   Same queries and same result as app/api/all_patients.php?code= / ?anc_code=, but run in the page itself instead of
   through an HTTP call to our own server. */
require_once dirname(__DIR__, 2) . '/config/ms_pdo.php';
if (!class_exists('Client', false)) {
    require_once dirname(__DIR__) . '/controllers/ClientController.php';
}

if (!function_exists('medisoft_patient_header_data')) {
    /**
     * @param int|string $code patient id
     * @param string     $by   'code' (any service) or 'anc_code' (ANC: adds the partner)
     * @return array|null the patient, ['error' => 'Client not found'], or null when the database could not be read (logged)
     */
    function medisoft_patient_header_data($code, string $by = 'code'): ?array
    {
        try {
            $pdo = ms_shared_pdo();
            if (!$pdo) {
                error_log('[patient header] no database connection');
                return null;
            }
            $client = new Client($pdo);
            $row = $by === 'anc_code' ? $client->readByIdANC((int) $code) : $client->readById((int) $code);
            return $row ?: ['error' => 'Client not found'];
        } catch (Throwable $e) {
            error_log('[patient header] ' . $e->getMessage());
            return null;
        }
    }
}
