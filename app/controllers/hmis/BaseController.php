<?php
// app/controllers/hmis/BaseController.php
// Base controller with helper to build structured output using HmisModel.

require_once __DIR__ . '/../../models/hmis/HmisModel.php';

class BaseController
{
    protected $model;

    public function __construct()
    {
        $this->model = new HmisModel();
    }

    /**
     * Build section JSON payload with given list of IDs.
     * Returns array: [ sectionName => [ id => [ 'value'=>int, 'description'=>string ] ] ]
     *
     * @param string $sectionKey
     * @param array $ids
     * @param string|null $month
     * @return array
     */
    protected function buildSectionPayload($sectionKey, array $ids, $month = null)
    {
        $payload = [];
        $values = $this->model->getIndicators($ids, $month);

        foreach ($ids as $id) {
            $payload[$sectionKey][(string)$id] = [
                'value' => isset($values[(string)$id]) ? (int)$values[(string)$id] : 0,
                'description' => $this->model->getDescription($id)
            ];
        }

        return $payload;
    }
}
