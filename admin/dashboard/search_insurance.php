<?php
require '../../link_postgres.php';

$db = new Database();
$conn = $db->connect();

if (isset($_POST['query'])) {
    $query = trim($_POST['query']);
    $sql = "SELECT insurance_name FROM insurance WHERE insurance_name ILIKE :query ORDER BY insurance_name LIMIT 5";
    $stmt = $conn->prepare($sql);
    $like = "%$query%";
    $stmt->bindParam(':query', $like);
    $stmt->execute();

    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($results) {
        foreach ($results as $row) {
            echo '<a href="#" class="list-group-item list-group-item-action suggestion-item">'
                 . htmlspecialchars($row['insurance_name']) .
                 '</a>';
        }
    } else {
        echo '<div class="list-group-item text-muted">No matches, will be added as new</div>';
    }
}
