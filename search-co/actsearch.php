<?php
require_once("dbcontroller.php");
$db_handle = new DBController();
if(!empty($_POST["keyword"])) {
	
$query ="SELECT * FROM acts WHERE type NOT IN ('consultation', 'laboratoire', 'hospitalisation') AND act like '%" . $_POST["keyword"] . "%' ORDER BY act ";
$result = $db_handle->runQuery($query);
if(!empty($result)) {
?>
<ul class="list-group border border-info rounded" id="country-list">
<?php
foreach($result as $country) {
?>

<li class="list-group-item-sm list-group-item-action border border-secondary" onClick="selectCountry('<?= $country["act"]; ?>',);"><?= $country["act"]; ?></li>
<?php } ?>
</ul>
<?php } } ?>