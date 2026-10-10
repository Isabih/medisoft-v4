<?php
require_once("dbcontroller.php");
$db_handle = new DBController();
if(!empty($_POST["keyword"])) {
	
    $query ="SELECT * FROM acts WHERE act like '%" . $_REQUEST["keyword"] . "%' AND type='laboratoire' ORDER BY act ";
    $result = $db_handle->runQuery($query);
    if(!empty($result)) {
    ?>
<ul class="list-group" id="country-list">
<?php
foreach($result as $country) {
?>

<li class="list-group-item list-group-item-action" onClick="selectCountrylab('<?= $country["act"]; ?>','<?= $id; ?>','<?= $insu; ?>','<?= $date; ?>','<?= $service; ?>');"><?= $country["act"]; ?></li>
<?php } }}?>
</ul>



