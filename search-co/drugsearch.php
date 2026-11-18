<?php
require_once("dbcontroller.php");
$db_handle = new DBController();
if(!empty($_POST["keyword"])) {
	
$query ="SELECT * FROM products WHERE description like '" . $_POST["keyword"] . "%' ORDER BY description";
$result = $db_handle->runQuery($query);
if(!empty($result)) {
?>
<ul class="list-group border border-info rounded" style="list-style-type: none;" id="country-list">
<?php
foreach($result as $country) {
?>

<li class="list-group-item-sm list-group-item-action border border-secondary" onClick="selectCountry('<?= $country["description"]; ?>',<?= $country["qtty"]; ?>);"><?= $country["description"]; ?></li>
<?php } ?>
</ul>
<?php } } ?>