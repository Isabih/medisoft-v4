<?php
// app/controllers/plaintes/PlaintesController.php

class PlainteController {

    private $model;

    public function __construct($model) {
        $this->model = $model;
    }

    public function fetch($q) {
        return $this->model->fetchPlaintes(strtolower($q));
    }

    public function insert($client_id, $service, $comment, $user_id) {
        $vital_id = 9;
        $date = date("Y-m-d");

        $plainte_id = $this->model->createPlaintesIfNotExists($comment);
        $ok = $this->model->insertVitalSign($client_id, $date, $vital_id, $service, $plainte_id, $user_id);

        return ["status" => $ok ? "success" : "error"];
    }

    public function delete($client_id, $service, $comment) {
        $vital_id = 9;
        $date = date("Y-m-d");

        $plainte_id = $this->model->createPlaintesIfNotExists($comment);
        $ok = $this->model->deleteVitalSign($client_id, $date, $vital_id, $service, $plainte_id);

        return ["status" => $ok ? "success" : "error"];
    }

    public function getInitial($client_id) {
        $vital_id = 9;
        $date = date("Y-m-d");
        return $this->model->getInitial($client_id, $date, $vital_id);
    }
}
