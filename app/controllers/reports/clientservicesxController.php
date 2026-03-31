<?php
require_once __DIR__ . '/../../models/reports/clientservicesxModel.php';

class ClientservicesxController
{
    public function handle($request)
    {
        $service = $request['service'] ?? null;
        $p1 = $request['p1'] ?? null;
        $p2 = $request['p2'] ?? null;
        $insu = $request['insu'] ?? '';

        if (!$service || !$p1 || !$p2) {
            return ["error" => "Missing parameters"];
        }

        $model = new ClientservicesxModel();
        return $model->getFullReport($service, $p1, $p2, $insu);
    }
}