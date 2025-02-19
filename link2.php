<?php
error_reporting(1 | 0);
require_once 'vendor/autoload.php';
define("DB_HOST", "127.0.0.1"); // set database host 
define("DB_USER", "root"); // set database user
define("DB_PASS", "raymond1"); // set database password
define("DB_NAME", "gihogwenew"); // set database name
$link = mysqli_connect(DB_HOST, DB_USER, DB_PASS) or die("Couldn't make connection.");
$db = mysqli_select_db($link, DB_NAME) or die("Couldn't select database");
date_default_timezone_set('Africa/Kigali');

class DBController
{
	private $host = "127.0.0.1";
	private $user = "root";
	private $password = "raymond1";
	private $database = "gihogwenew";
	private $conn;

	function __construct()
	{
		$this->conn = $this->connectDB();
	}

	function connectDB()
	{
		$conn = mysqli_connect($this->host, $this->user, $this->password, $this->database);
		return $conn;
	}

	function runQuery($query)
	{
		$result = mysqli_query($this->conn, $query);
		while ($row = mysqli_fetch_assoc($result)) {
			$resultset[] = $row;
		}
		if (!empty($resultset))
			return $resultset;
	}

	function numRows($query)
	{
		$result = mysqli_query($this->conn, $query);
		$rowcount = mysqli_num_rows($result);
		return $rowcount;
	}
}
?>
