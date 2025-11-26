<?php
// app/api/plaintes/plaintes_api.php

error_reporting(E_ALL);
ini_set('display_errors', 1);
header("Content-Type: application/json");

require_once __DIR__ . "/../../../link2.php";
require_once __DIR__ . "/../../models/plaintes/PlainteModel.php";
require_once __DIR__ . "/../../controllers/plaintes/PlaintesController.php";

$db = (new Database())->connect();
$model = new PlainteModel($db);
$controller = new PlainteController($model);

$mode = $_REQUEST["mode"] ?? null;

switch ($mode) {

  case "fetch":
    echo json_encode($controller->fetch($_GET["q"] ?? ""));
    break;

  case "insert":
    echo json_encode($controller->insert(
      $_POST["client_id"],
      $_POST["service"],
      $_POST["comment"],
      $_POST["user_id"]
    ));
    break;

  case "delete":
    echo json_encode($controller->delete(
      $_POST["client_id"],
      $_POST["service"],
      $_POST["comment"]
    ));
    break;

  case "initial":
    echo json_encode($controller->getInitial($_GET["client_id"]));
    break;

  default:
    echo json_encode(["error" => "Invalid mode"]);
}
