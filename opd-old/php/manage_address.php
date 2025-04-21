<?php

// Assuming $link is your mysqli connection

function getSectorForClient($code, $link) {
    $query = "SELECT sector.section  FROM sector JOIN clients ON sector.sector_code = clients.sector
              WHERE clients.client_id = 456";

    $stmt = mysqli_prepare($link, $query);
    mysqli_stmt_bind_param($stmt, "i", $code); // Assuming client_id is a string
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        $sector = $row['section'];
    } else {
        $sector = 'nope'; // Handle if no results found
    }

    mysqli_stmt_close($stmt);

    return $sector;
}

// Example usage:
$client_id = "your_client_id_here";
$sector = getSectorForClient($client_id, $link);
echo "Sector for client $client_id: $sector";

?>
