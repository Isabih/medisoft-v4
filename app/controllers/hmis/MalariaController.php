<?php
// app/controllers/hmis/MalariaController.php
require_once __DIR__ . '/BaseController.php';

class MalariaController extends BaseController
{
    public function get($month = null)
    {
        $ids = ["16","343","342","341","344","345","346"]; // sample malaria-related IDs in template
        return $this->buildSectionPayload('malaria', $ids, $month);
    }
}
