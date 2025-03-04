<?php
require_once "class.php";

class Acts extends Database
{
  public function __construct()
  {
    parent::__construct("acts");
  }

  // Search acts by type 'labo'
  public function searchActs($query)
  {
    $searchQuery = "%$query%";
    $sql = "SELECT act_id, act, code, category, type, ta FROM acts WHERE act LIKE ? AND type = 'consultation' LIMIT 10";
    $stmt = $this->conn->prepare($sql);
    $stmt->bind_param("s", $searchQuery);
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
  echo $acts->searchActs($_GET["query"]);
}
