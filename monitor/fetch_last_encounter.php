<?php

include __DIR__ . '/../link.php';

$query = "
    SELECT type,client_id, item_id, date, rhie_uploaded_at 
    FROM encounters 
    WHERE rhie_status = 1 
    ORDER BY rhie_uploaded_at DESC 
    LIMIT 1";

$stmt = $dbh->prepare($query);
$stmt->execute();
$lastEncounter = $stmt->fetch(PDO::FETCH_ASSOC);

if ($lastEncounter) {
    echo json_encode($lastEncounter);
} else {
    echo json_encode(["error" => "No uploaded encounters found."]);
}
