<?php
// link1.php

// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

date_default_timezone_set('Africa/Kigali');

/*
|--------------------------------------------------------------------------
| LOAD CONFIG
|--------------------------------------------------------------------------
*/

$configFile = __DIR__ . '/config/database_config.php';

if (!file_exists($configFile)) {
    die("Database config file not found.");
}

$config = include $configFile;

/*
|--------------------------------------------------------------------------
| VALIDATE CONFIG
|--------------------------------------------------------------------------
*/

$currentDatabase = $config['current_database'] ?? '';

if (empty($currentDatabase)) {
    die("Current database is empty.");
}

/*
|--------------------------------------------------------------------------
| DEFINE CONSTANTS
|--------------------------------------------------------------------------
*/

define("DB_HOST", $config['host']);
define("DB_USER", $config['username']);
define("DB_PASS", $config['password']);
define("DB_NAME", $currentDatabase);

/*
|--------------------------------------------------------------------------
| MYSQLI CONNECTION
|--------------------------------------------------------------------------
*/

$con = mysqli_connect(
    DB_HOST,
    DB_USER,
    DB_PASS
);

if (!$con) {
    die('Unable to connect to the Database: ' . mysqli_connect_error());
}

$selectDb = mysqli_select_db($con, DB_NAME);

if (!$selectDb) {
    die('Unable to select database: ' . mysqli_error($con));
}