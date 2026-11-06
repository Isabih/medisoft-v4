<?php
/** Creates kinyinya_25_ipdtest and empty host tables. Does not copy kinyinya_25 and does not migrate it. */
require __DIR__ . '/_bootstrap.php';
[$c, $name] = ipd_config();
if (!preg_match('/^[A-Za-z0-9_]+_ipdtest$/', $name)) { fwrite(STDERR, "refusing to create '$name'\n"); exit(2); }
$server = ipd_server_pdo();
$server->exec("DROP DATABASE IF EXISTS `$name`");
$server->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$db = ipd_pdo();
$tables = [
    "CREATE TABLE patients (patient_id INT PRIMARY KEY, family_name VARCHAR(80), given_name VARCHAR(80), sex INT, age VARCHAR(20), insurance_id INT NULL)",
    "CREATE TABLE insurance_patients (id INT PRIMARY KEY, insu_id INT)",
    "CREATE TABLE insurances (id INT PRIMARY KEY, insurance VARCHAR(80))",
    "CREATE TABLE services (id INT PRIMARY KEY, service VARCHAR(80))",
    "CREATE TABLE users (id INT PRIMARY KEY, fullname VARCHAR(80), post VARCHAR(40), username VARCHAR(40), password VARCHAR(40))",
    "CREATE TABLE acts (act_id INT PRIMARY KEY, type VARCHAR(20), act VARCHAR(200), ta FLOAT, tb FLOAT, tc FLOAT, td FLOAT, te FLOAT)",
    "CREATE TABLE products (prod_id INT PRIMARY KEY, description VARCHAR(200))",
    "CREATE TABLE orders (
        order_id INT AUTO_INCREMENT PRIMARY KEY, client_id VARCHAR(20), item VARCHAR(100), type VARCHAR(30),
        quantity INT DEFAULT 1, unityp FLOAT DEFAULT 0, service INT DEFAULT 0, period VARCHAR(20) NULL,
        time DATETIME NULL, date DATE NULL, status VARCHAR(20) NULL, insured INT DEFAULT 1,
        user VARCHAR(50) NULL, cache INT DEFAULT 0, deleted INT DEFAULT 0
    )",
    "CREATE TABLE hospitals (
        id_hosp INT AUTO_INCREMENT PRIMARY KEY, entry_date DATE, exit_date DATE, order_id INT,
        client_id INT, date DATE, user INT, deleted INT DEFAULT 0
    )",
    "CREATE TABLE posologies (
        id INT AUTO_INCREMENT PRIMARY KEY, order_id INT, client_id VARCHAR(20), prod_id INT,
        item VARCHAR(100), posologie VARCHAR(30), duration VARCHAR(30), date DATE, deleted INT DEFAULT 0
    )",
    "CREATE TABLE vital_sign (
        vital_sign_id INT AUTO_INCREMENT PRIMARY KEY, patient_id INT, vital_id INT, value DOUBLE,
        created_at DATETIME, date DATE, service INT, user_id INT
    )",
    "CREATE TABLE progress_note (
        id INT AUTO_INCREMENT PRIMARY KEY, patient_id INT, practitioner INT, consultation VARCHAR(100),
        date_time DATETIME, subjective TEXT, objective TEXT, assessment TEXT, plan TEXT, user_id INT, created_at DATETIME
    )",
    "CREATE TABLE receipts (receipt_id INT AUTO_INCREMENT PRIMARY KEY, client_id INT, order_id INT, receipt_date DATE, active INT, deleted INT)",
    "CREATE TABLE diag_client (id INT AUTO_INCREMENT PRIMARY KEY, client_id INT, diag_id INT, date DATE, deleted INT DEFAULT 0)",
    "CREATE TABLE diags (id INT PRIMARY KEY, english VARCHAR(200), french VARCHAR(200))",
    "CREATE TABLE clientts (client_id INT, service_id INT, date DATE, deleted INT DEFAULT 0)",
];
foreach ($tables as $sql) $db->exec($sql);
echo "created $name with empty host tables\n";
