<?php

require_once __DIR__ . '/BaseController.php';

class StaffingController extends BaseController
{
    public function get($month = null)
    {
        $ids = ["495","496","497","498","499","500","501","502","503","504","505","506","507","508","509","510","511","512","513","514"];
        return $this->buildSectionPayload('staffing', $ids, $month);
    }
}
