<?php
// app/controllers/hmis/PriorityDiseasesController.php
require_once __DIR__ . '/BaseController.php';

class PriorityDiseasesController extends BaseController
{
    public function get($month = null)
    {
        // Use the same list as outpatient priority diseases for explicit mapping
        $ids = [
            "101","218","348","394","54","12","10","202","178","275","332","374","6","30","391","103","401","49","293","335","186","189"
        ];

        return $this->buildSectionPayload('priority_diseases', $ids, $month);
    }
}
