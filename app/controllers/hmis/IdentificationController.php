<?php
// app/controllers/hmis/IdentificationController.php
// Returns facility metadata (I. Identification)

require_once __DIR__ . '/BaseController.php';

class IdentificationController extends BaseController
{
    public function get($month = null)
    {
        // facility info is not monthly-dependent but we accept month param for consistency
        $info = $this->model->getFacilityInfo();

        // Build response with fixed structure (section name + no numeric indicators)
        return [
            'identification' => [
                'facility' => $info,
                'report_month' => $month ?? '',
                'report_year' => $month ? date('Y', strtotime($month . '-01')) : date('Y')
            ]
        ];
    }
}
