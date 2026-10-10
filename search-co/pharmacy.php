<?php
require_once("dbcontroller.php");
$db_handle = new DBController();
if(!empty($_POST["keyword"])) {
$query ="SELECT * FROM products WHERE description like '%" . $_POST["keyword"] . "%'  ORDER BY description LIMIT 0,10";
$result = $db_handle->runQuery($query);
if(!empty($result)) {
?>
<ul class="list-group" id="country-list">
<?php
foreach($result as $country) {
?>


<li class="list-group-item list-group-item-action" onClick="selectCountry('<?php echo $country["description"]; ?>');"><?php echo $country["description"].'</strong>'; ?></li>
<?php } ?>
</ul>
<?php } } ?>