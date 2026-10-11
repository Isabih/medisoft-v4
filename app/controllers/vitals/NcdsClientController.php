<?php
// app/controllers/vitals/NcdsClientController.php

require_once __DIR__ . '/../../models/vitals/NcdsClientModel.php';

class ClientController
{
    private ClientModel $model;

    public function __construct(PDO $pdo)
    {
        $this->model = new ClientModel($pdo);
    }

    /**
     * Return today's service 10 clients as JSON
     */
    public function fetchTodayClients(): void
    {
        try {
            $data = $this->model->getTodayService10Clients();

            echo json_encode([
                'status' => true,
                'count'  => count($data),
                'data'   => $data
            ]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'status'  => false,
                'message' => 'Server error',
                'error'   => $e->getMessage()
            ]);
        }
    }

    /**
     * Search clients by code or name across all dates and services
     */
    public function searchClients(string $term): void
    {
        try {
            $data = $this->model->searchClientsAnyDate($term);

            echo json_encode([
                'status' => true,
                'count'  => count($data),
                'data'   => $data
            ]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'status'  => false,
                'message' => 'Server error',
                'error'   => $e->getMessage()
            ]);
        }
    }

    public function fetchTodayClientsByService($service_id): void
    {
        try {
            $data = $this->model->getTodayServiceClients($service_id);

            echo json_encode([
                'status' => true,
                'count'  => count($data),
                'data'   => $data
            ]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'status'  => false,
                'message' => 'Server error',
                'error'   => $e->getMessage()
            ]);
        }
    }
}
