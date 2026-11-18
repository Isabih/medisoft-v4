<?php

include __DIR__ . '/../link.php';
// List of queries
$queries = [
    "UPDATE upids u JOIN clients c ON u.document_number = c.nida SET u.client_id = c.client_id WHERE u.client_id = 0 AND u.document_number IS NOT NULL AND u.document_number <> '0';",
    "UPDATE upids u JOIN encounters e ON u.upid = e.upid SET u.client_id = e.client_id WHERE u.client_id = 0;",
    "DELETE u1 FROM upids u1 JOIN upids u2 ON u1.upid = u2.upid AND u1.upid_id > u2.upid_id;",
    "UPDATE encounters SET rhie_status = 2 WHERE rhie_status = 4;",
    "DELETE FROM encounters WHERE item_id = 39 AND type NOT IN ('encountervital');",
    "DELETE FROM encounters WHERE type = 'encounter';"
];

// Execute each query
foreach ($queries as $query) {
    if ($link->query($query) === TRUE) {
        echo "Query executed successfully: " . $query . "<br>";
    } else {
        echo "Error executing query: " . $link->error . "<br>";
    }
}

// Close connection
$link->close();
