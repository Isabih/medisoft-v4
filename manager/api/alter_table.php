<?php
include '../../link2.php';
$pdo = (new Database())->connect();

try {
    $pdo->exec("ALTER TABLE anc_followup ADD COLUMN rendezvous_status VARCHAR(20) DEFAULT 'Pending'");
    echo "Added rendezvous_status\n";
} catch (PDOException $e) {
    echo "rendezvous_status already exists or error: " . $e->getMessage() . "\n";
}

try {
    $pdo->exec("ALTER TABLE anc_followup ADD COLUMN call_feedback TEXT");
    echo "Added call_feedback\n";
} catch (PDOException $e) {
    echo "call_feedback error: " . $e->getMessage() . "\n";
}

try {
    $pdo->exec("ALTER TABLE anc_followup ADD COLUMN chw_tracing TEXT");
    echo "Added chw_tracing\n";
} catch (PDOException $e) {
    echo "chw_tracing error: " . $e->getMessage() . "\n";
}

try {
    $pdo->exec("ALTER TABLE anc_followup ADD COLUMN rescheduled_date DATE");
    echo "Added rescheduled_date\n";
} catch (PDOException $e) {
    echo "rescheduled_date error: " . $e->getMessage() . "\n";
}
