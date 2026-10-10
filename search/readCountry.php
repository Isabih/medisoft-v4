<?php
require_once("dbcontroller.php");
$db_handle = new DBController();
if(!empty($_POST["keyword"])) {
$query ="SELECT * FROM labo WHERE act like '%" . $_POST["keyword"] . "%' ORDER BY act LIMIT 0,10";
$result = $db_handle->runQuery($query);
if(!empty($result)) {
?>
<ul class="list-group" id="country-list">
<?php
foreach($result as $country) {
?>
<li class="list-group-item list-group-item-action" onClick="selectCountry('<?php echo $country["act"]; ?>');"><?php echo $country["act"]; ?></li>
<?php } ?>
</ul>
<?php } } ?>