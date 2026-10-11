<?php

class ReportController
{
    private $model;

    public function __construct($model)
    {
        $this->model = $model;
    }

    public function handle($input)
    {
        $action = $input['action'] ?? '';

        try {

            switch ($action) {

                // ===============================
                // FACILITY
                // ===============================
                case 'facility':
                    return [
                        'ok' => true,
                        'data' => $this->model->getFacility()
                    ];

                    // ===============================
                    // YEARS (optional - legacy)
                    // ===============================
                case 'years':
                    return [
                        'ok' => true,
                        'data' => $this->model->getYears()
                    ];

                    // ===============================
                    // MONTHS (optional - legacy)
                    // ===============================
                case 'months':
                    return [
                        'ok' => true,
                        'data' => $this->model->getMonths($input['year'] ?? '')
                    ];

                    // ===============================
                    // MAIN REPORT (DATE RANGE BASED)
                    // ===============================
                case 'data':

                    $start = $input['start'] ?? '';
                    $end   = $input['end'] ?? '';

                    // ✅ Validate inputs
                    if (empty($start) || empty($end)) {
                        return [
                            'ok' => false,
                            'message' => 'Start and End dates are required',
                            'data' => null
                        ];
                    }

                    // ✅ Optional: validate format
                    if (!$this->isValidDate($start) || !$this->isValidDate($end)) {
                        return [
                            'ok' => false,
                            'message' => 'Invalid date format',
                            'data' => null
                        ];
                    }

                    // ===============================
                    // GET DATA
                    // ===============================
                    $ancData = $this->model->getAncReportData($start, $end);
                    $matData = $this->model->getMaternityReportData($start, $end);

                    return [
                        'ok' => true,
                        'data' => [
                            'anc' => $ancData,
                            'mat' => $matData,
                            'period' => [
                                'start' => $start,
                                'end'   => $end
                            ]
                        ]
                    ];

                    // ===============================
                    // DEFAULT
                    // ===============================
                default:
                    return [
                        'ok' => false,
                        'message' => 'Invalid action',
                        'data' => null
                    ];
            }
        } catch (Throwable $e) {

            return [
                'ok' => false,
                'message' => 'Server error: ' . $e->getMessage(),
                'data' => null
            ];
        }
    }

    // ===============================
    // HELPER: VALIDATE DATE
    // ===============================
    private function isValidDate($date)
    {
        return (bool)strtotime($date);
    }
}
