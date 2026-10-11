<?php
// app/controllers/cashier/CashierdebtsReportController.php


final class CashierdebtsReportController
{
    public function __construct(private CashierdebtsReportModel $model) {}

    public function list(): array
    {
        $rows = $this->model->fetchOpenDebts();
        return ["ok" => true, "data" => $rows];
    }

    public function pay(array $post, array $session): array
    {
        // if (empty($session["valid_user"])) {
        //     return ["ok" => false, "error" => "Unauthorized"];
        // }

        $detteId   = (int)($post["dette_id"] ?? 0);
        $clientId  = (int)($post["client_id"] ?? 0);
        $clientName = trim((string)($post["cname"] ?? ""));
        $reste     = (float)($post["reste"] ?? 0);
        $paid      = (float)($post["paid"] ?? 0);
        $payAmount = (float)($post["pay"] ?? 0);

        if ($detteId <= 0 || $clientId <= 0 || $clientName === "") {
            return ["ok" => false, "error" => "Missing required fields"];
        }

        $userName = (string)($session["name"] ?? "unknown");

        return $this->model->payDebt(
            $detteId,
            $clientId,
            $clientName,
            $reste,
            $paid,
            $payAmount,
            $userName
        );
    }

    public function productDelete(array $post, array $session): array
    {
        if (empty($session["valid_user"])) {
            return ["ok" => false, "error" => "Unauthorized"];
        }

        $prodId = (int)($post["mid"] ?? 0);
        if ($prodId <= 0) return ["ok" => false, "error" => "Invalid prod id"];

        $prdId = (int)($post["prd_id"] ?? 0);
        if ($prdId <= 0) return ["ok" => false, "error" => "Invalid product id"];

        $ok = $this->model->deleteProduct($prdId);
        return ["ok" => $ok, "message" => $ok ? "Deleted" : "Delete failed"];
    }

    public function productCreate(array $post, array $session): array
    {
        if (empty($session["valid_user"])) {
            return ["ok" => false, "error" => "Unauthorized"];
        }

        $item   = trim((string)($post["item"] ?? ""));
        $type   = trim((string)($post["type"] ?? ""));
        $insured = (int)($post["insured"] ?? 0);
        $unitp  = (float)($post["unityp"] ?? 0);

        if ($item === "" || $type === "" || $unitp <= 0) {
            return ["ok" => false, "error" => "Invalid product fields"];
        }

        $ok = $this->model->createProduct($item, $type, $unitp, $insured);
        return ["ok" => $ok, "message" => $ok ? "Created" : "Create failed"];
    }
}