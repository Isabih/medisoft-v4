<?php

class ReceiptController
{
    private $model;

    public function __construct($db)
    {
        $this->model = new ReceiptModel($db);
    }

    public function listByDate($date, $page)
    {
        $page = max(1, (int)$page);
        $limit = 50;

        $data = $this->model->getReceiptsByDate($date, $limit, $page);
        $total = $this->model->countReceiptsByDate($date);

        return [
            "data" => $data,
            "total" => $total,
            "page" => $page,
            "limit" => $limit
        ];
    }


    public function findReceipt($receipt)
    {
        $header = $this->model->getReceiptHeader($receipt);

        if (!$header) {
            return ["error" => "Receipt not found"];
        }

        $items = $this->model->getReceiptItems($receipt);

        return [
            "header" => $header,
            "items" => $items
        ];
    }
    // This method is used by the getClientInfo API to fetch client information based on client_id for pre-filling the debt registration form
    public function getClientInfo($client_id)
    {
        return $this->model->getClientInfo($client_id);
    }
    // This method is used by the registerDebt API to save debt information when a client cannot pay immediately
    public function registerDebt($data)
    {
        return $this->model->registerDebt($data);
    }
    // This method is used by the receipt_print_api.php to get all data needed for printing a receipt
    public function getReceiptForPrint($receipt)
    {
        return $this->model->getReceiptForPrint($receipt);
    }
    // cancel receipt by setting active to 0
    public function cancelReceipt($receipt, $reason)
    {
        if (!$receipt || !$reason) {
            return [
                "success" => false,
                "message" => "Receipt or reason missing"
            ];
        }

        try {

            $result = $this->model->cancelReceipt($receipt, $reason);

            return [
                "success" => true,
                "message" => "Receipt cancelled successfully",
                "data" => $result
            ];
        } catch (Exception $e) {

            return [
                "success" => false,
                "message" => $e->getMessage()
            ];
        }
    }
    // method for fetching patients with debts for the "Received Clients" report
    public function getPatientsWithDebts()
    {
        $data = $this->model->getPatientsWithDebts();

        return [
            "success" => true,
            "data" => $data
        ];
    }
    // method for paying a debt from the "Received Clients" report
    public function payDebt($data)
    {
        session_start();

        $user = $_SESSION['name'] ?? 'system';

        return $this->model->payDebt($data, $user);
    }
}
