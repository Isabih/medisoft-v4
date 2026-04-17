<?php
require_once("dbcontroller.php");
$db_handle = new DBController();

$type = $_REQUEST["type"];
$service = $_REQUEST["service"];
$id = $_REQUEST["code"];
$insu = $_REQUEST["insu"];
$date = $_REQUEST["date"];

if(!empty($_REQUEST["keyword"])) {
    $query ="SELECT * FROM acts WHERE act like '%" . $_REQUEST["keyword"] . "%' AND type='laboratoire' ORDER BY act ";
    $result = $db_handle->runQuery($query);
    if(!empty($result)) {
    ?>
<ul class="list-group" id="country-list">
<?php
foreach($result as $country) {
?>

<li class="list-group-item list-group-item-action" onClick="selectLaboratoryAct('<?= $country["act"]; ?>','<?= $country["act_id"]; ?>','<?= $type; ?>','<?= $id; ?>','<?= $insu; ?>','<?= $date; ?>','<?= $service; ?>');"><?= $country["act"]; ?></li>
<?php } }}?>
</ul>



