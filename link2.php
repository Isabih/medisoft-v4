<?php
// link2.php

// error_reporting(E_ALL);

date_default_timezone_set('Africa/Kigali');

/*
|--------------------------------------------------------------------------
| CONFIG FILE
|--------------------------------------------------------------------------
*/

$configFile = __DIR__ . '/config/database_config.php';

if (!file_exists($configFile)) {
    die("Database config file not found.");
}

/*
|--------------------------------------------------------------------------
| LOAD CONFIG
|--------------------------------------------------------------------------
*/

$config = include $configFile;

if (!is_array($config)) {
    die("Invalid database config format.");
}

/*
|--------------------------------------------------------------------------
| VALIDATE CONFIG VALUES
|--------------------------------------------------------------------------
*/

$host = $config['host'] ?? '';
$user = $config['username'] ?? '';
$pass = $config['password'] ?? '';
$currentDatabase = $config['current_database'] ?? '';

if (empty($host)) {
    die("Database host is empty.");
}

if (empty($user)) {
    die("Database username is empty.");
}

if (empty($currentDatabase)) {
    die("Current database is empty.");
}

/*
|--------------------------------------------------------------------------
| DEFINE CONSTANTS
|--------------------------------------------------------------------------
*/

define("DB_HOST", $host);
define("DB_USER", $user);
define("DB_PASS", $pass);
define("DB_NAME", $currentDatabase);

/*
|--------------------------------------------------------------------------
| MYSQLI CONNECTION
|--------------------------------------------------------------------------
*/

$link = mysqli_connect(DB_HOST, DB_USER, DB_PASS);

if (!$link) {
    die("Connection failed: " . mysqli_connect_error());
}

/*
|--------------------------------------------------------------------------
| CHECK DATABASE EXISTS
|--------------------------------------------------------------------------
*/

$checkDatabase = mysqli_query(
    $link,
    "SHOW DATABASES LIKE '" . DB_NAME . "'"
);

if (!$checkDatabase || mysqli_num_rows($checkDatabase) == 0) {

    die(
        "Database '" . DB_NAME . "' does not exist."
    );
}

/*
|--------------------------------------------------------------------------
| SELECT DATABASE
|--------------------------------------------------------------------------
*/

$db = mysqli_select_db($link, DB_NAME);

if (!$db) {

    die(
        "Unable to select database '" .
            DB_NAME .
            "' : " .
            mysqli_error($link)
    );
}

/*
|--------------------------------------------------------------------------
| DBController CLASS
|--------------------------------------------------------------------------
*/

class DBController
{
    private $host;
    private $user;
    private $password;
    private $database;
    private $conn;

    public function __construct()
    {
        $this->host = DB_HOST;
        $this->user = DB_USER;
        $this->password = DB_PASS;
        $this->database = DB_NAME;

        $this->conn = $this->connectDB();
    }

    public function connectDB()
    {
        $conn = mysqli_connect(
            $this->host,
            $this->user,
            $this->password,
            $this->database
        );

        if (!$conn) {
            die(
                "DBController Connection Failed: " .
                    mysqli_connect_error()
            );
        }

        return $conn;
    }

    public function runQuery($query)
    {
        $result = mysqli_query($this->conn, $query);

        $resultset = [];

        if ($result) {

            while ($row = mysqli_fetch_assoc($result)) {
                $resultset[] = $row;
            }
        }

        return !empty($resultset)
            ? $resultset
            : [];
    }

    public function numRows($query)
    {
        $result = mysqli_query($this->conn, $query);

        return $result
            ? mysqli_num_rows($result)
            : 0;
    }

    public function getConnection()
    {
        return $this->conn;
    }
}

/*
|--------------------------------------------------------------------------
| Databasee CLASS (PDO)
|--------------------------------------------------------------------------
*/

class Databasee
{
    private $host;
    private $db_name;
    private $username;
    private $password;

    public $link;

    public function __construct()
    {
        $this->host = DB_HOST;
        $this->db_name = DB_NAME;
        $this->username = DB_USER;
        $this->password = DB_PASS;
    }

    public function getConnection()
    {
        $this->link = null;

        try {

            $this->link = new PDO(
                "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4",
                $this->username,
                $this->password
            );

            $this->link->setAttribute(
                PDO::ATTR_EMULATE_PREPARES,
                false
            );

            $this->link->setAttribute(
                PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,
                true
            );

            $this->link->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

        } catch (PDOException $exception) {

            die(
                "Databasee Connection Error: " .
                    $exception->getMessage()
            );
        }

        return $this->link;
    }
}

/*
|--------------------------------------------------------------------------
| DBConnection CLASS
|--------------------------------------------------------------------------
*/

class DBConnection
{
    private static $conn = null;

    public static function connect()
    {
        if (self::$conn === null) {

            self::$conn = new mysqli(
                DB_HOST,
                DB_USER,
                DB_PASS,
                DB_NAME
            );

            if (self::$conn->connect_error) {

                die(
                    "Connection failed: " .
                        self::$conn->connect_error
                );
            }
        }

        return self::$conn;
    }
}

/*
|--------------------------------------------------------------------------
| Database CLASS
|--------------------------------------------------------------------------
*/

class Database
{
    private $host;
    private $db_name;
    private $username;
    private $password;

    public $conn;

    public function __construct()
    {
        $this->host = DB_HOST;
        $this->db_name = DB_NAME;
        $this->username = DB_USER;
        $this->password = DB_PASS;
    }

    public function connect()
    {
        $this->conn = null;

        try {

            $this->conn = new PDO(
                "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4",
                $this->username,
                $this->password
            );

            $this->conn->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            $this->conn->setAttribute(
                PDO::ATTR_DEFAULT_FETCH_MODE,
                PDO::FETCH_ASSOC
            );

        } catch (PDOException $e) {

            die(
                "Connection Error: " .
                    $e->getMessage()
            );
        }

        return $this->conn;
    }
}

/*
|--------------------------------------------------------------------------
| OnlineDatabase CLASS
|--------------------------------------------------------------------------
*/

class OnlineDatabase
{
    private $host = "104.251.216.154";
    private $db_name = "rhie_medisoft_db";
    private $username = "root";
    private $password = "raymond1";

    public function connect(): PDO
    {
        try {

            $conn = new PDO(
                "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]
            );

            return $conn;

        } catch (PDOException $e) {

            die(
                "Online DB Connection Error: " .
                    $e->getMessage()
            );
        }
    }
}