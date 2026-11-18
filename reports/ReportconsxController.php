<?php
require_once __DIR__ . '/../app/models/reports/ReportconsxModel.php';

class ReportconsxController
{
    private $model;

    public function __construct()
    {
        $this->model = new ReportconsxModel();
    }

    public function getUsers()
    {
        return $this->model->fetchUsers();
    }

    public function getReport($data)
    {
        $user = $data['user'] ?? '';
        $p1   = $data['p1'] ?? '';
        $p2   = $data['p2'] ?? '';

        if (!$user || !$p1 || !$p2) {
            return [
                "status" => "error",
                "message" => "Missing parameters"
            ];
        }

        return $this->model->fetchReport($user, $p1, $p2);
    }
}