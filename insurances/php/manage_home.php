<?php
function insuranceForm($btname, $action, $upid, $documentType, $documentNumber, $name, $sex, $dob, $place)
{
?>
	<form method="POST" action="<?= $action ?>" id="insuranceForm" class="m-1" target="_parent">
		<input class="form-control m-1" type="hidden" name="insuranceOption" id="insuranceDropdown" value="<?= $action ?>">
		<input class="form-control m-1" type="hidden" name="upid_rhie" value="<?= $upid ?>">
		<?php // if ($documentType == 'TEMPID'): 
		?>
		<!-- <input class="form-control m-1" type="text" name="name_rhie" value="" placeholder="BENEFICIARY NAME" required>
				<select class="form-control m-1" name="sex_rhie" id="sex_rhie" required>
					<option value="">-- Select Sex --</option>
					<option value="M">Male</option>
					<option value="F">Female</option>
				</select>
				<input class="form-control m-1" type="date" name="dob_rhie" value="" placeholder="Date of birth" required>
				<input class="form-control m-1" type="hidden" name="code" value="<?= $_POST['code'] ?>"> -->
		<?php //else: 
		?>
		<input class="form-control m-1" type="hidden" name="code" value="<?= $_POST['code'] ?>">
		<input class="form-control m-1" type="hidden" name="date" value="<?= $_POST['date'] ?>">
		<input class="form-control m-1" type="hidden" name="name_rhie" value="<?= $name ?>">
		<input class="form-control m-1" type="hidden" name="sex_rhie" value="<?= $sex ?>">
		<input class="form-control m-1" type="hidden" name="dob_rhie" value="<?= $dob ?>">
		<?php //endif 
		?>
		<input class="form-control m-1" type="hidden" name="id_rhie" value="<?= $documentNumber ?>">
		<input class="form-control m-1" type="hidden" name="doc_type_rhie" value="<?= $documentType ?>">
		<input class="form-control m-1" type="hidden" name="place_rhie" value="<?= $place ?>">
		<button type="submit" class="btn btn-primary"><?= $btname ?></button>
	</form>
<?php
}
?>

<?php
function find_existing()
{


?>


<?php
}
?>

<?php

?>