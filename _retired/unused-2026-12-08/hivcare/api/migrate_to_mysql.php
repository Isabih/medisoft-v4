<?php
require_once __DIR__ . '/common.php';

$pdo = hiv_pdo();

if (!$pdo) {
    die("Database connection failed.");
}

// 1. Create tables
$pdo->exec("DROP TABLE IF EXISTS hiv_clients, hiv_events;");

$pdo->exec("
CREATE TABLE IF NOT EXISTS hiv_clients (
    client_id VARCHAR(100) PRIMARY KEY,
    patient_id VARCHAR(100),
    national_id VARCHAR(100),
    name VARCHAR(255),
    phone VARCHAR(255),
    gender VARCHAR(50),
    dob DATE,
    status VARCHAR(100),
    enrollment_date DATE,
    next_appointment_date DATE,
    last_viral_load_date DATE,
    dsdm_group VARCHAR(100),
    regimen_line VARCHAR(100),
    medications TEXT,
    data LONGTEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

$pdo->exec("
CREATE TABLE IF NOT EXISTS hiv_events (
    id VARCHAR(100) PRIMARY KEY,
    client_id VARCHAR(100),
    type VARCHAR(100),
    record_date DATE,
    status VARCHAR(100),
    data LONGTEXT,
    INDEX (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

echo "Tables created successfully.<br>";
