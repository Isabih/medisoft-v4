<?php
// app/controllers/hmis/OutpatientController.php
// Section II: Outpatient Consultation indicators
require_once __DIR__ . '/BaseController.php';

class OutpatientController extends BaseController
{
    /**
     * Build the outpatient payload using the original HMIS IDs found in the template.
     * Note: Many outpatient IDs are diagnosis codes; we include the most referenced ones.
     */
    public function get($month = null)
    {
        // IDs used by outpatient section (New cases / Old cases and totals can be computed using diag ids or orders)
        $ids = [
            // Example priority diagnoses used in outpatient summary (these were used in seven_td_diag)
            "101","218","348","394","54","12","10","202","178","275","332","374","6","30","391","103","401","49","293","335","186","189"
        ];

        $payload = $this->buildSectionPayload('outpatient', $ids, $month);

        // Add summary placeholders that did not map to explicit IDs (return 0)
        $payload['outpatient']['new_cases_total'] = ['value' => 0, 'description' => 'New cases total (not mapped)'];
        $payload['outpatient']['old_cases_total'] = ['value' => 0, 'description' => 'Old cases total (not mapped)'];

        return $payload;
    }
}
