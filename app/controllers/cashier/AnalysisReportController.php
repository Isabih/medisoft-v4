<?php

declare(strict_types=1);

final class AnalysisReportController
{
    public function __construct(private AnalysisReportModel $model) {}

    public function handle(array $query): array
    {
        $date = $query['d'] ?? '';

        if (!$date) {
            return [
                'ok' => false,
                'message' => 'Missing parameter d',
                'data' => null
            ];
        }

        $patientId = $query['patient_id'] ?? null;

        /**
         * LIST
         */
        if (!$patientId) {

            $patients = $this->model->fetchPatients($date);

            foreach ($patients as &$p) {

                $pid = (int)$p['patient_id'];

                $calc = $this->model->calculateDue($pid, $date);

                $p['total_to_pay'] = $calc['due'];
                $p['items'] = $calc['items'];
            }

            return [
                'ok' => true,
                'message' => 'Success',
                'data' => [
                    'filters' => ['d' => $date],
                    'patients' => $patients
                ]
            ];
        }

        /**
         * PATIENT DETAILS
         */

        $calc = $this->model->calculateDue((int)$patientId, $date);

        return [
            'ok' => true,
            'message' => 'Success',
            'data' => [
                'filters' => [
                    'd' => $date,
                    'patient_id' => $patientId
                ],
                'total_to_pay' => $calc['due'],
                'insurance_covered' => $calc['covered'],
                'items' => $calc['items'],
            ]
        ];
    }
}
