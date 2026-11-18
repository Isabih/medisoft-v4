<?php
require_once("dbcontroller.php");
$db_handle = new DBController();
if(!empty($_POST["keyword"])) {
	
$query ="SELECT * FROM consommables WHERE name_consommable like '%" . $_POST["keyword"] . "%' ORDER BY name_consommable";
$result = $db_handle->runQuery($query);
if(!empty($result)) {
?>
<ul class="list-group border border-info rounded" id="country-list">
<?php
foreach($result as $country) {
?>

<li class="list-group-item-sm list-group-item-action border border-secondary" onClick="selectCountry('<?= $country["name_consommable"]; ?>',);"><?= $country["name_consommable"]; ?></li>
<?php } ?>
</ul>
<?php } } ?>