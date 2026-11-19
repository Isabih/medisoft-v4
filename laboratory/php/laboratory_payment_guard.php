<?php

/**
 * Return the current laboratory payment state for a patient/date.
 *
 * Rule:
 * 1) Only PRIVE/PRIVATE patients are subject to the lock.
 * 2) A payable laboratory order is paid only when it has a valid receipt.
 * 3) The check is performed per order_id so unrelated receipts cannot unlock results.
 */
if (!function_exists('getLaboratoryPaymentState')) {
    function getLaboratoryPaymentState(mysqli $link, int $patientCode, string $date): array
    {
        $patientCode = (int) $patientCode;
        $safeDate = mysqli_real_escape_string($link, $date);

        $state = [
            'private' => false,
            'locked' => false,
            'insurance' => '',
            'unpaid_orders' => 0,
            'patient_id' => $patientCode,
            'client_id' => $patientCode,
            'error' => null,
        ];

        if ($patientCode <= 0 || $safeDate === '') {
            return $state;
        }

        // Load the complete patient row because legacy installations differ:
        // some expose insurance directly on patients, others use insurance_id.
        $patientQuery = mysqli_query($link, "
            SELECT p.*
            FROM patients p
            WHERE p.patient_id = $patientCode
               OR p.client_id = $patientCode
            LIMIT 1
        ");

        if (!$patientQuery) {
            $state['error'] = 'Patient lookup failed: ' . mysqli_error($link);
            error_log('Laboratory payment guard: ' . $state['error']);
            return $state;
        }

        $patient = mysqli_fetch_assoc($patientQuery);
        if (!$patient) {
            $state['error'] = 'Patient not found';
            return $state;
        }

        $state['patient_id'] = isset($patient['patient_id']) ? (int) $patient['patient_id'] : $patientCode;
        $state['client_id'] = isset($patient['client_id']) ? (int) $patient['client_id'] : $patientCode;

        $insurance = strtoupper(trim((string) ($patient['insurance'] ?? '')));

        // Fallback to normalized insurance tables when patients.insurance is empty.
        if ($insurance === '' && isset($patient['insurance_id'])) {
            $insuranceId = (int) $patient['insurance_id'];
            $insuranceQuery = mysqli_query($link, "
                SELECT UPPER(TRIM(COALESCE(i.insurance, ''))) AS insurance_name
                FROM insurance_patients ip
                LEFT JOIN insurances i ON ip.insu_id = i.id
                WHERE ip.id = $insuranceId
                LIMIT 1
            ");

            if ($insuranceQuery && ($insuranceRow = mysqli_fetch_assoc($insuranceQuery))) {
                $insurance = strtoupper(trim((string) ($insuranceRow['insurance_name'] ?? '')));
            }
        }

        $state['insurance'] = $insurance;
        $state['private'] = in_array($insurance, ['PRIVE', 'PRIVATE'], true);

        if (!$state['private']) {
            return $state;
        }

        $patientId = (int) $state['patient_id'];
        $clientId = (int) $state['client_id'];

        // A private laboratory order remains unpaid until that exact order_id
        // has a valid, active, non-deleted receipt.
        $unpaidQuery = mysqli_query($link, "
            SELECT COUNT(DISTINCT o.order_id) AS unpaid_count
            FROM orders o
            LEFT JOIN receipts r
              ON r.order_id = o.order_id
             AND r.client_id = o.client_id
             AND COALESCE(r.active, 1) = 1
             AND COALESCE(r.deleted, 0) = 0
            WHERE (o.client_id = $patientCode
                OR o.client_id = $patientId
                OR o.client_id = $clientId)
              AND o.date = '$safeDate'
              AND o.type = 'laboratoire'
              AND o.item NOT IN (288)
              AND COALESCE(o.unityp, 0) > 0
              AND COALESCE(o.deleted, 0) = 0
              AND r.order_id IS NULL
        ");

        if (!$unpaidQuery) {
            // Fail closed for private patients: a DB error must not expose result entry.
            $state['locked'] = true;
            $state['error'] = 'Payment lookup failed: ' . mysqli_error($link);
            error_log('Laboratory payment guard: ' . $state['error']);
            return $state;
        }

        $unpaidRow = mysqli_fetch_assoc($unpaidQuery);
        $state['unpaid_orders'] = (int) ($unpaidRow['unpaid_count'] ?? 0);
        $state['locked'] = $state['unpaid_orders'] > 0;

        return $state;
    }
}
