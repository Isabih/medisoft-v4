<?php

require_once __DIR__ . '/BaseController.php';

class LaboratoryController extends BaseController
{
    public function get($month = null)
    {
        $ids = ["420","421","422","423","424","425","426","434","435","436","437","438","439","465","466","467","468","469","470","471","472","473","474"];
        return $this->buildSectionPayload('laboratory', $ids, $month);
    }
}
