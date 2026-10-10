<?php
require_once("dbcontroller.php");
$db_handle = new DBController();
if(!empty($_POST["keyword"])) {
	
$query ="SELECT * FROM plaint WHERE plaint like '%" . $_POST["keyword"] . "%' AND type='plaint' ORDER BY plaint LIMIT 0,10";
$result = $db_handle->runQuery($query);
if(!empty($result)) {
?>
<ul class="list-group" id="country-list">
<?php
foreach($result as $country) {
?>

<li class="list-group-item list-group-item-action" onClick="selectCountry('<?= $country["plaint"]; ?>');"><?= $country["plaint"]; ?></li>

<?php } ?>
</ul>
<?php } } ?>