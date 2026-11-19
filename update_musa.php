<div class="d-flex d-none d-md-none d-sm-none d-lg-block"
	style="width:231px;height:24px;position:absolute;background-color:#F00;border-radius:10px 10px 0px 0px;left:435px;top:57px;color:#FFF;">
	&nbsp;&nbsp;<b>MUTUELLE DE SANTE</b></div>
<div class="clearfix"></div>
<div class="d-flex d-none d-md-none d-sm-block d-lg-none"
	style="width:180px;height:24px;position:absolute;background-color:#F00;border-radius:10px 10px 0px 0px;left:360px;top:57px;z-index:1;color:#FFF;">
	&nbsp;&nbsp;<b>MUTUELLE DE SANTE</b></div>
<div class="clearfix"></div>
<div id="overv" class="d-flex">
	<div class="d-flex d-none d-md-block d-sm-none d-lg-none"
		style="width: 231px; height: 24px; position: absolute; background-color: #F00; border-radius: 10px 10px 0px 0px; left: 490px; top: 57px;color:#FFF;">
		&nbsp;&nbsp;<b>MUTUELLE DE SANTE</b></div>
	<div class="clearfix"></div>
	<img src="img/warn.png" width="40" height="34" />
	<h3>
		<font color="#000">&nbsp;Update Patient Form</font>
	</h3>
	<h5></h5>
</div>
<div class="ml-1 musadiv_musax">
	<center><br />
		<form method="POST" class="form-horizontal" role="form" action="">
			<table class="text-dark">
				<tr>
					<td width="255" align="right"></td>
					<td style="text-align:center;">
						<span class="badge badge-danger">
							<strong style="font-size:20px;">Code: <?php echo $_GET['client_id2'] ?></strong>
						</span><br>&nbsp;
					</td>
				</tr>
				<tr bgcolor="">
					<td align="right">Location</td>
					<td style="padding-right:100px;">
						<select style="font-size:13px;" class="form-control form-control-sm" name="department_aff">
							<option value="<?= $rowkk['department_aff'] ?>"><?= $rowkk['department_aff'] ?></option>
							<option></option>
							<option value="Z">Zone</option>
							<option value="HZ">Hors Zone</option>
							<option value="HD">Hors District</option>
						</select>
					</td>
				</tr>
				<!-- MUSA district  -->
				<?php
				// function districtp($link, $district, $district_id, $name){ 
				?>
					<tr>
						<td align="right">District(Patient)</td>
						<td style="padding-right:100px;">
							<?php
								$products = "SELECT district_id, district FROM districts_client";
								echo '<select style="font-size:13px;" class="form-control form-control-sm" name="district" onchange="wipe(this.value)" required>';
								echo '<option value="'.$distid.'">' . $districtid . '</option>';
								$retval = mysqli_query($link, $products);
								if (!$retval) {	die('Could not get data: ' . mysqli_error($link));	}
								while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
									echo '<option  value="' . $row['district'] . '">' . $row['district'] . '</option>';
								}
								echo '</select>';
							?>
						</td>
					</tr>
				<?php
				//  }	districtp($link, $distid, $districtt, "district");
				?>
				<tr>
					<td align="right">Sector(Patient)</td>
					<td style="padding-right:100px;">
						<div id="pollz"></div>
						<?php
							$products = "SELECT sector,sector_id FROM sectors_client WHERE district_id='$districtt'";
							echo '<select style="font-size:13px;" class="form-control form-control-sm" name="sector" id="update_sector" required>';
							echo '<option  value="'.$sectid.'">'.$sect.'</option>';
							$retval = mysqli_query($link, $products);
							if (!$retval) {die('Could not get data: ' . mysqli_error($link));}
							while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
								echo '<option  value="' . $row['sector_id'] . '">' . $row['sector'] . '</option>';
							}
							echo '<option  value="">-----------------</option>';
							echo '</select>';
						?>
					</td>
				</tr>
				<tr>
					<td align="right" style="padding-right:10px;">Cell</td>
					<td style="padding-right:100px;">
						<!-- <div id="pollza"></div> -->
						<?php
							$products = "SELECT cell,cell_id FROM cells_client";
							echo '<select style="font-size:13px;" class="form-control form-control-sm" name="cell" id="update_cell" required>';
							echo '<option  value="'.$cellidd.'">'.$cell.'</option>';	
							$retval = mysqli_query($link, $products);
							if (!$retval) {die('Could not get data: ' . mysqli_error($link));}
							while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {								
								echo '<option  value="'.$row['cell_id'].'">'.$row['cell'].'</option>';								
							}
							echo '<option  value="">-----------------</option>';
							echo '</select>';
						?>     
					</td>
				</tr>
				<tr>
					<td align="right" style="padding-right:10px;">Village</td>
					<td style="padding-right:100px;">
						<div id="pollzad"></div>
						<?php
							$products1 = "SELECT village,village_id FROM villages";
							echo '<select style="font-size:13px;" class="form-control form-control-sm" name="village" id="update_village" required>';
							echo '<option  value="'.$villid.'">'.$village.'</option>';
							$retval1 = mysqli_query($link, $products1);
							if (!$retval1) {die('Could not get data: ' . mysqli_error($link));}
							while ($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
							echo '<option  value="'.$row1['village_id'].'">'.$row1['village'].'</option>';
							}
							echo '<option  value="">-----------------</option>';
							echo '</select>';
						?>
					</td>
				</tr>
				<tr>
					<td align="right"><strong>NOM DU CHEF DE MENAGE</strong></td>
					<td style="padding-right:100px;"><input style="font-size:13px;" class="form-control form-control-sm"
							type="text" size="50" value="<?= $rowkk['chef'] ?>" name="chef" required /></td>
				</tr>
				<tr>
					<td align="right">ID number/ Application Number(if no ID)</td>
					<td style="padding-right:100px;"><input style="font-size:13px;" class="form-control form-control-sm"
							autocomplete="off" value="<?= $rowkk['insurance_code'] ?>" type="text" size="50"
							name="insurance_code" onKeyup="getVote2(this.value)" required /></td>
				</tr>
				<tr>
					<td align="right">
						<strong>BENEFICIARY NAME</strong>
					</td>
					<td style="padding-right:100px;">
						<input style="font-size:13px;" class="form-control form-control-sm" type="text" size="50"
							placeholder="" name="beneficiary" value="<?= $rowkk['beneficiary'] ?>">
					</td>
				</tr>
				<tr>
					<td align="right">ID number if exists</td>
					<td style="padding-right:100px;" id="poll4">
						<input style="font-size:13px;" class="form-control form-control-sm" autocomplete="off"
							type="text" size="50" value="<?= $rowkk['famille'] ?>" name="famille" />
					</td>
				</tr>
				<tr>
					<td align="right">Telephone</td>
					<td style="padding-right:100px;">
						<input style="font-size:13px;" class="form-control form-control-sm" autocomplete="off"
							type="text" size="50" value="<?= $rowkk['police'] ?>" name="police" />
					</td>
				</tr>
				<tr>
					<td align="right">Category</td>
					<td style="padding-right:100px;">
						<select class="form-control form-control-sm" style="font-size:16px;" name="categorie" required>
							<option value="<?= $rowkk['categorie'] ?>"><?= $rowkk['categorie'] ?></option>
							<option value=""></option>
							<option value="3">3</option>
							<option value="1">1</option>
							<option value="2">2</option>
							<option value="4">4</option>
							<option value="5">5</option>
							<option value="6">6</option>
						</select>
					</td>
				</tr>
				<tr>
					<td align="right">Age</td>
					<td style="padding-right:100px;">
						<input style="font-size:13px;" class="form-control form-control-sm" autocomplete="off"
							type="date" size="50" value="<?= $rowkk['age'] ?>" name="age" />
					</td>
					</td>
				</tr>
				<tr>
					<td align="right">Sex</td>
					<td style="padding-right:100px;">
						<select style="font-size:13px;" class="form-control form-control-sm" name="sex">
							<option value="<?= $rowkk['sex'] ?>"><?= $rowkk['sex'] ?></option>
							<option value=""></option>
							<option value="F">Female</option>
							<option value="M">Male</option>
						</select>
					</td>
				</tr>
				<td align="right">Prisoner</td>
				<td style="padding-right:100px;">
					<select style="font-size:13px;" class="form-control form-control-sm" name="prisoner">
						<option value="<?= $rowkk['prisoner'] ?>"><?= $rowkk['prisoner'] ?></option>
						<option value=""></option>
						<option value="Non">Non</option>
						<option value="Oui">Oui</option>
					</select>
				</td>
				<tr class="mb-2">
					<td align="right">Disability</td>
					<td style="padding-right:100px;">
						<input style="font-size:13px;" class="form-control form-control-sm" autocomplete="off"
							type="text" size="50" value="<?= $rowkk['disability'] ?>" name="disability" />
					</td>
				</tr>
				<tr style="background-color: none;">
					<td>&nbsp;</td>
					<td></td>
				</tr>
				<tr>
					<td>&nbsp;</td>
					<td></td>
				</tr>
				<tr>
					<td></td>
					<td>
						<input type="hidden" name="insurance" value="MUSA" />
						<button class="btn btn-primary mb-3" name="update_client"><span>Update</span></button>
					</td>
				</tr>
			</table>
		</form>
	</center>
</div>