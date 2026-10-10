<?php
// link.php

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
| PDO CONNECTION
|--------------------------------------------------------------------------
*/

try {

  $dbh = new PDO(
    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
    DB_USER,
    DB_PASS,
    [
      PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
    ]
  );

  $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {

  die("PDO Connection Failed: " . $e->getMessage());
}

/*
|--------------------------------------------------------------------------
| MYSQLI CONNECTION
|--------------------------------------------------------------------------
*/

$link = mysqli_connect(DB_HOST, DB_USER, DB_PASS);

if (!$link) {
  die("Couldn't make connection: " . mysqli_connect_error());
}

$db = mysqli_select_db($link, DB_NAME);

if (!$db) {
  die("Couldn't select database: " . mysqli_error($link));
}
