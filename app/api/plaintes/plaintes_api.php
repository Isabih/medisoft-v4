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
      $_POST["client_id"] ?? null,
      $_POST["service"] ?? null,
      $_POST["comment"] ?? null,
      $_POST["date"] ?? null,
      $_POST["user_id"] ?? null
    ));
    break;

  case "delete":
    echo json_encode($controller->delete(
      $_POST["client_id"] ?? null,
      $_POST["service"] ?? null,
      $_POST["date"] ?? null,
      $_POST["comment"] ?? null
    ));
    break;

  case "initial":
    echo json_encode($controller->getInitial(
      $_GET["client_id"] ?? null,
      $_GET["date"] ?? null
    ));
    break;

  default:
    echo json_encode(["error" => "Invalid mode"]);
}
