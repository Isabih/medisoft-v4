<?php
// Section II: Outpatient Consultation indicators
require_once __DIR__ . '/BaseController.php';

class OutpatientController extends BaseController
{
    /**
     * Outpatient Consultations:
     * - New cases (NC) indicator = 2, Old cases (AC) indicator = 3 (pcm_old). :contentReference[oaicite:5]{index=5}
     * - <5 years: evaluations + evaluations_yellow + evaluations_red (pcmid) :contentReference[oaicite:6]{index=6} :contentReference[oaicite:7]{index=7} :contentReference[oaicite:8]{index=8}
     * - >=5 years: evaluations_old (indicator_id) :contentReference[oaicite:9]{index=9}
     */
    public function get($month = null)
    {
        $nc = $this->model->getOutpatientNcAgeSexBreakdown($month);
        $ac = $this->model->getOutpatientAcAgeSexBreakdown($month);

        return [
            'outpatient' => [
                'meta' => [
                    'month' => $month,
                    'nc_indicator' => 2,
                    'ac_indicator' => 3,
                    'age_cutoff_days' => 1826, // ~5 years
                ],

                'new_cases' => [
                    'indicator_id' => 2,
                    'description' => 'New cases (NC) / Nouveaux cas',
                    'u5_m' => (int)($nc['u5_m'] ?? 0),
                    'u5_f' => (int)($nc['u5_f'] ?? 0),
                    'o5_m' => (int)($nc['o5_m'] ?? 0),
                    'o5_f' => (int)($nc['o5_f'] ?? 0),
                    'total' => (int)($nc['total'] ?? 0),
                ],

                'old_cases' => [
                    'indicator_id' => 3,
                    'description' => 'Old cases (AC) / Anciens cas',
                    'u5_m' => (int)($ac['u5_m'] ?? 0),
                    'u5_f' => (int)($ac['u5_f'] ?? 0),
                    'o5_m' => (int)($ac['o5_m'] ?? 0),
                    'o5_f' => (int)($ac['o5_f'] ?? 0),
                    'total' => (int)($ac['total'] ?? 0),
                ],

                // convenience totals (optional for UI)
                'new_cases_total' => [
                    'value' => (int)($nc['total'] ?? 0),
                    'description' => 'New cases total',
                ],
                'old_cases_total' => [
                    'value' => (int)($ac['total'] ?? 0),
                    'description' => 'Old cases total',
                ],
            ],
        ];
    }
}
