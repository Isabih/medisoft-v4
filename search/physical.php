<?php
require_once("dbcontroller.php");
$db_handle = new DBController();
if(!empty($_POST["keyword"])) {
	// echo "SELECT * FROM plaint WHERE plaint like '%" . $_POST["keyword"] . "%' AND type='exam' ORDER BY plaint LIMIT 10";
$query ="SELECT * FROM plaint WHERE plaint like '%".$_POST["keyword"]."%' AND type='exam' ORDER BY plaint LIMIT 10";
$result = $db_handle->runQuery($query);
if(!empty($result)) {
    // echo $_POST["keyword"];
?>
<ul class="list-group" id="country-list">
<?php
foreach($result as $country) {
?>

<li class="list-group-item list-group-item-action" onClick="selectCountry('<?php echo $country["plaint"]; ?>');"><?php echo $country["plaint"]; ?></li>

<?php } ?>
</ul>
<?php }else{
    //echo 'Error';
    } } ?>