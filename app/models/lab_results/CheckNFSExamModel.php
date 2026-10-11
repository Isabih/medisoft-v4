<?php
// app/models/lab_results/CheckNFSExamModel.php

class CheckNFSExamModel
{
  private $conn;

  public function __construct($db)
  {
    $this->conn = $db;
  }

  // Check exams between 185 and 203
  public function checkExam($client_id, $date)
  {
    $sql = "SELECT lr.exam_id, lr.pos_neg_result, lr.date, lr.comment, a.act
                FROM lab_results lr
                JOIN acts a ON lr.exam_id = a.act_id
                WHERE client_id = :client_id
                  AND exam_id BETWEEN 500 AND 524
                  AND lr.date = :date";

    $stmt = $this->conn->prepare($sql);
    $stmt->bindParam(":client_id", $client_id);
    $stmt->bindParam(":date", $date);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
}
