<?php
// app/controllers/plaintes/PlaintesController.php

class PlainteController
{

    private $model;

    public function __construct($model)
    {
        $this->model = $model;
    }

    // fetch autocomplete
    public function fetch($q)
    {
        return $this->model->fetchPlaintes(strtolower($q));
    }

    // insert plainte + vital sign
    public function insert($client_id, $service, $comment, $date, $user_id)
    {

        // VALIDATE USER INPUT
        if ($comment === null || trim($comment) === "") {
            return ["status" => "error", "message" => "Comment (plainte) cannot be empty"];
        }

        $vital_id = 9;

        try {
            // 1️⃣ ensure plainte exists
            $plainte_id = $this->model->createPlaintesIfNotExists($comment);

            // 2️⃣ insert into vital_sign table
            $ok = $this->model->insertVitalSign(
                $client_id,
                $date,
                $vital_id,
                $service,
                $plainte_id,
                $user_id
            );

            return ["status" => $ok ? "success" : "error"];
        } catch (Exception $e) {
            return ["status" => "error", "message" => $e->getMessage()];
        }
    }

    // delete plainte
    public function delete($client_id, $service, $date, $comment)
    {

        if ($comment === null || trim($comment) === "") {
            return ["status" => "error", "message" => "Comment (plainte) cannot be empty"];
        }

        $vital_id = 9;

        try {
            // get plainte ID (must exist)
            $plainte_id = $this->model->createPlaintesIfNotExists($comment);

            $ok = $this->model->deleteVitalSign(
                $client_id,
                $date,
                $vital_id,
                $service,
                $plainte_id
            );

            return ["status" => $ok ? "success" : "error"];
        } catch (Exception $e) {
            return ["status" => "error", "message" => $e->getMessage()];
        }
    }

    // get initial plaintes
    public function getInitial($client_id, $date)
    {
        $vital_id = 9;

        // returns array of strings
        $list = $this->model->getInitial($client_id, $date, $vital_id);

        if (!is_array($list)) return [];

        // convert into TomSelect format
        return array_map(function ($item) {
            return ["plainte" => $item];
        }, $list);
    }
}
