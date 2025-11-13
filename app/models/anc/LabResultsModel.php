<?php
require_once __DIR__ . '/../../../link2.php';

class LabResultsModel
{
  private $conn;

  public function __construct()
  {
    $database = new Database();
    $this->conn = $database->connect();
  }

  public function getLabResults($client_id, $date)
  {
    try {
      $query = "SELECT 
      lr.client_id,
      lr.exam_id,
      lr.pos_neg_result,
      lr.service,
      lr.exam,
      lr.comment,
      lr.date,
      lr.time,
      lr.lab_tech,
      lr.done,
      CASE 
          WHEN o.item = lr.exam_id THEN 1
          ELSE 0
      END AS service_check
      FROM lab_results lr
      LEFT JOIN orders o 
          ON lr.client_id = o.client_id 
          AND lr.date = o.date
      WHERE lr.client_id = :client_id
      AND lr.date = :date
      GROUP BY lr.test_id
      ORDER BY lr.time DESC
      ";

      $stmt = $this->conn->prepare($query);
      $stmt->bindParam(':client_id', $client_id);
      $stmt->bindParam(':date', $date);
      $stmt->execute();

      $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
      return $results;
    } catch (PDOException $e) {
      return ["error" => $e->getMessage()];
    }
  }
}
