<?php
require_once __DIR__ . '/BaseController.php';

class VaccinationController extends BaseController
{
    public function get($month = null)
    {
        $ids = ["387","388","389","390","391","392","393","394","395","396","397","398","399","400","401","402","403","404"];
        return $this->buildSectionPayload('vaccination', $ids, $month);
    }
}
