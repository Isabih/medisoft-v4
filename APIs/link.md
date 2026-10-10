## these are link if you may face issue with connection

<!--
===========================link ============================
-->

<?php



define("DB_HOST", "127.0.0.1"); // set database host 
define("DB_USER", "root"); // set database user
define("DB_PASS", "raymond1"); // set database password
define("DB_NAME", "gihogwe"); // set database name


$dbh = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS, array(PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES 'utf8'"));

$link = mysqli_connect(DB_HOST, DB_USER, DB_PASS) or die("Couldn't make connection." . mysqli_connect_error());
$db = mysqli_select_db($link, DB_NAME) or die("Couldn't select database" . mysqli_error($link));
date_default_timezone_set('Africa/Kigali');

class DBConnection
{
  private static $conn = null;

  public static function connect()
  {
    if (self::$conn === null) {
      self::$conn = new mysqli("localhost", "root", "raymond1", "gihogwe");

      if (self::$conn->connect_error) {
        die("Connection failed: " . self::$conn->connect_error);
      }
    }
    return self::$conn;
  }
}

class Databasee {
  private $host = "localhost"; // Change if necessary
  private $db_name = "gihogwe"; // Set your database name
  private $username = "root"; // Set your DB username
  private $password = "raymond1"; // Set your DB password
  public $link;

  public function getConnection() {
      $this->link = null;
      try {
          $this->link = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
          $this->link->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
          $this->link->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,true);
          $this->link->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
      } catch (PDOException $exception) {
          echo "Connection error: " . $exception->getMessage();
      }
      return $this->link;
  }
}


<!-- =============================link1=============================== -->

<?php
$con = mysqli_connect('127.0.0.1', 'root', 'raymond1')
    or die('Unable to connect to the Database' . mysqli_error($link));
mysqli_select_db($con, 'gihogwe')
    or die('Unable to select database' . mysqli_error($link));
date_default_timezone_set('Africa/Kigali');
?>

<!-- ================================= link2 =================== =======-->

<?php
error_reporting(1 | 0);
require_once  __DIR__ . '/vendor/autoload.php';
define("DB_HOST", "127.0.0.1"); // set database host 
define("DB_USER", "root"); // set database user
define("DB_PASS", "raymond1"); // set database password
define("DB_NAME", "gihogwe"); // set database name
$link = mysqli_connect(DB_HOST, DB_USER, DB_PASS) or die("Couldn't make connection.");
$db = mysqli_select_db($link, DB_NAME) or die("Couldn't select database");
date_default_timezone_set('Africa/Kigali');

class DBController
{
	private $host = "127.0.0.1";
	private $user = "root";
	private $password = "raymond1";
	private $database = "gihogwe";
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
