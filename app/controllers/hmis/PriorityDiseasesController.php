<?php
require_once __DIR__ . '/BaseController.php';

class PriorityDiseasesController extends BaseController
{
    public function get($month = null)
    {
        // Same list of HMIS IDs used in the section
        $ids = [
            "101",
            "218",
            "348",
            "394",
            "54",
            "12",
            "10",
            "202",
            "178",
            "275",
            "332",
            "374",
            "6",
            "30",
            "391",
            "103",
            "401",
            "49",
            "293",
            "335",
            "186",
            "189"
        ];

        $payload = ['priority_diseases' => []];

        foreach ($ids as $id) {
            // Age/sex breakdown from the model
            $breakdown = $this->model->getDiagAgeSexBreakdown($id, $month);

            $total =
                $breakdown['u5_m'] +
                $breakdown['u5_f'] +
                $breakdown['o5_m'] +
                $breakdown['o5_f'];

            $payload['priority_diseases'][(string)$id] = [
                'value'       => $total,                                  // preserves old semantics
                'description' => $this->model->getDescription($id),
                'u5_m'        => $breakdown['u5_m'],
                'u5_f'        => $breakdown['u5_f'],
                'o5_m'        => $breakdown['o5_m'],
                'o5_f'        => $breakdown['o5_f'],
            ];
        }

        return $payload;
    }
}
