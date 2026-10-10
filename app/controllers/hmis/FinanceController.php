<?php

require_once __DIR__ . '/BaseController.php';

class FinanceController extends BaseController
{
    public function get($month = null)
    {
        $ids = ["476","477","478","479","480","481","482","483","484","485","486","487","488","489","490"];
        return $this->buildSectionPayload('finance', $ids, $month);
    }
}
