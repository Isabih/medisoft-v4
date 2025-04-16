<?php
class ClientRegistryModel
{
  private $conn;

  public function __construct($db)
  {
    $this->conn = $db;
  }

  public function getUpidsByClient($clientID)
  {
    $sql = "SELECT DISTINCT u.upid FROM upid_patients u 
                WHERE u.status IN (0, 1, 3) AND u.client_id = :clientID 
                ORDER BY u.upid ASC";
    $stmt = $this->conn->prepare($sql);
    $stmt->bindParam(':clientID', $clientID, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
  }

  public function getClientDataByUpid($upid)
  {
    $stmt = $this->conn->prepare("CALL GetClientUpidDataByUpid(:upid)");
    $stmt->bindParam(':upid', $upid, PDO::PARAM_STR);
    $stmt->execute();
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();
    return $data;
  }

  public function updateUpidStatus($upid, $status)
  {
    $stmt = $this->conn->prepare("UPDATE upids SET status = :status WHERE upid = :upid");
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':upid', $upid);
    $stmt->execute();
  }
}
