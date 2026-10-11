<?php
// require '../../link_postgres.php';
require '../../link2.php';

$db = new Database();
$conn = $db->connect();

if (isset($_POST['query'])) {
	$query = trim($_POST['query']);
	$sql = "SELECT insurance 
        FROM insurances 
        WHERE insurance LIKE :query 
        ORDER BY insurance
        LIMIT 5";

	$stmt = $conn->prepare($sql);

	$like = "%$query%";
	$stmt->bindParam(':query', $like);

	$stmt->execute();


	$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

	if ($results) {
		foreach ($results as $row) {
			echo '<a href="#" class="list-group-item list-group-item-action suggestion-item">'
				. htmlspecialchars($row['insurance']) .
				'</a>';
		}
	} else {
		echo '<div class="list-group-item text-muted">No matches, will be added as new</div>';
	}
}