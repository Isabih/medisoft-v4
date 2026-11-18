<?php
require_once("dbcontroller.php");
$db_handle = new DBController();
if(!empty($_REQUEST["type"])) {
$type=$_REQUEST['type'];
$query ="SELECT id,diag_type FROM diag_type WHERE type='$type'";
$result = $db_handle->runQuery($query);
if(!empty($result)) {
    echo '<option  value=""></option>';
foreach($result as $country) {
    echo '<option  value="' . $country['id'] . '" size="3">#'.$country['id'].'&nbsp;' . $country['diag_type'] . '</option>';
 } } } 
 ?>