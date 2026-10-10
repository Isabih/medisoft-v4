<?php
require_once "consult_class.php";

class Acts extends Database
{
  public function __construct()
  {
    parent::__construct("acts");
  }

  // Search acts by type 'labo'
  public function searchActs($query,$type)
  {
    $searchQuery = "%$query%";
    $sql = "SELECT act_id, act, code, category, type, ta FROM acts WHERE act LIKE ? AND type = ? LIMIT 10";
    $stmt = $this->conn->prepare($sql);
    $stmt->bind_param("ss", $searchQuery,$type);
    $stmt->execute();
    $result = $stmt->get_result();

    $data = [];
    while ($row = $result->fetch_assoc()) {
      $data[] = $row;
    }

    return json_encode($data);
  }
}

// Handle AJAX request
if (isset($_GET["query"])) {
  $acts = new Acts();
  echo $acts->searchActs($_GET["query"],$_GET["type"]);
}
