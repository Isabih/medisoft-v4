<?php
// app/models/reports/LabReportModel.php

class LabReportModel {

    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }


    // GET REPORT DATA
    public function getReport(
        $exam_id,
        $date_from,
        $date_to
    ) {

        $sql = "
            SELECT 
                lr.*,
                p.beneficiary,
                p.sex,
                p.age
            FROM lab_results lr
            JOIN patients p 
                ON p.patient_id = lr.client_id
            WHERE lr.exam_id = :exam_id
            AND lr.date BETWEEN :date_from AND :date_to
            ORDER BY lr.date ASC
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->bindParam(':exam_id', $exam_id);
        $stmt->bindParam(':date_from', $date_from);
        $stmt->bindParam(':date_to', $date_to);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // GET ADDRESS
    public function getAddress() {

        $sql = "SELECT * FROM address LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


    // GET TEST NAME
    public function getTestName($exam_id) {

        $sql = "
            SELECT act 
            FROM acts 
            WHERE act_id = :exam_id
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->bindParam(':exam_id', $exam_id);

        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    //load exams list
    public function getExams() {

        $sql = "
           SELECT DISTINCT act, act_id 
            FROM acts, lab_results 
            WHERE acts.act_id = lab_results.exam_id 
            AND acts.type='laboratoire' 
            ORDER BY act ASC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}