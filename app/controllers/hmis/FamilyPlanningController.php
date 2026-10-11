<?php

require_once __DIR__ . '/BaseController.php';

class FamilyPlanningController extends BaseController
{
    public function get($month = null)
    {
        $ids = ["405","406","407","408","409","410","411","412","413","414","415","416","417","418"];
        return $this->buildSectionPayload('family_planning', $ids, $month);
    }
}
