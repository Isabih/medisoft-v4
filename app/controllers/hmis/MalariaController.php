<?php
require_once __DIR__ . '/BaseController.php';

class MalariaController extends BaseController
{
    public function get($month = null)
    {
        // Malaria-related diagnosis IDs from your HMIS mapping
        // 16  = All fever cases received
        // 343 = Simple Malaria not in pregnancy
        // 342 = Simple Malaria in pregnancy
        // 341 = Simple Malaria in post-partum
        // 344,345,346 = Simple Malaria with minor digestive symptoms (various contexts)
        $ids = ["16","343","342","341","344","345","346"];

        $payload = ['malaria' => []];

        foreach ($ids as $id) {
            // Re-use the age/sex breakdown helper from HmisModel
            $breakdown = $this->model->getDiagAgeSexBreakdown($id, $month);

            // Age-band totals (both sexes combined)
            $u5 = $breakdown['u5_m'] + $breakdown['u5_f'];   // Under 5
            $o5 = $breakdown['o5_m'] + $breakdown['o5_f'];   // 5 years and above
            $total = $u5 + $o5;

            $payload['malaria'][(string)$id] = [
                'value'       => $total,                           // overall total (kept for compatibility)
                'description' => $this->model->getDescription($id),

                // age band totals used by the component
                'u5'          => $u5,
                'o5'          => $o5,

                // keep sex splits in case they’re needed later (e.g. for detailed summaries)
                'u5_m'        => $breakdown['u5_m'],
                'u5_f'        => $breakdown['u5_f'],
                'o5_m'        => $breakdown['o5_m'],
                'o5_f'        => $breakdown['o5_f'],
            ];
        }

        return $payload;
    }
}
