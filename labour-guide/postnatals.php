<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Document</title>
</head>
<style>
	table {
		width: 100%;
		border-collapse: collapse;
		margin-top: 15px;
	}

	th,
	td {
		border: 1px solid #ccc;
		padding: 8px;
		text-align: left;
	}

	th {
		background-color: #f7f7f7;
	}

	.add-row-btn {
		margin-top: 10px;
		background-color: #007bff;
		color: white;
		border: none;
		padding: 6px 12px;
		cursor: pointer;
		border-radius: 4px;
	}

	.add-row-btn:hover {
		background-color: #0056b3;
	}
</style>

<body>
	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Mother's Exams</span>
		</div>
		<div class="card-body">
			<table id="Table6">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>

					</tr>
				</thead>
				<tbody>
					<?php function mother_exam($complaint)
					{ ?>
						<tr>
							<td><input type="number" class="form-control"></td>
							<td><input type="text" class="form-control" value="<?= $complaint ?>"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
						</tr>
					<?php }
					mother_exam('Conslttation Date');

					?>
				</tbody>
			</table>

		</div>
	</div>


	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Vital sign</span>
		</div>
		<div class="card-body">
			<table id="Table7">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
						<th>comments</th>

					</tr>
				</thead>
				<tbody>
					<?php function vital_sign($complaint)
					{ ?>
						<tr>
							<td><input type="number" class="form-control"></td>
							<td><input type="text" class="form-control" value="<?= $complaint ?>"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
						</tr>
					<?php }
					vital_sign('Weight');
					vital_sign('Pulse');
					vital_sign('Blood Pressure');
					vital_sign('Temperature');
					?>
				</tbody>
			</table>

		</div>
	</div>


	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>General state</span>
		</div>
		<div class="card-body">
			<table id="Table8">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
						<th>comments</th>

					</tr>
				</thead>
				<tbody>
					<?php function general_state($complaint)
					{ ?>
						<tr>
							<td><input type="number" class="form-control"></td>
							<td><input type="text" class="form-control" value="<?= $complaint ?>"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
						</tr>
					<?php }
					general_state('Psychological state');
					general_state('The breasts/lactation');
					general_state('condition of the lower limbs');
					general_state('position at the breast');
					general_state('coloration of the conjunctiva');
					?>
				</tbody>
			</table>

		</div>
	</div>



	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Abdominal exam</span>
		</div>
		<div class="card-body">
			<table id="Table9">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
						<th>comments</th>

					</tr>
				</thead>
				<tbody>
					<?php function abdominal_exam($complaint)
					{ ?>
						<tr>
							<td><input type="number" class="form-control"></td>
							<td><input type="text" class="form-control" value="<?= $complaint ?>"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
						</tr>
					<?php }
					abdominal_exam('uterus');
					abdominal_exam('Abdominal wall');
					abdominal_exam('Organomegaly');

					?>
				</tbody>
			</table>

		</div>
	</div>

	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Genital Exam and Danger signs</span>
		</div>
		<div class="card-body">
			<table id="Table10">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
						<th>comments</th>

					</tr>
				</thead>
				<tbody>
					<?php function genital_exam($complaint)
					{ ?>
						<tr>
							<td><input type="number" class="form-control"></td>
							<td><input type="text" class="form-control" value="<?= $complaint ?>"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
						</tr>
					<?php }
					genital_exam('Lochia');
					genital_exam('search for genital prolapse');
					genital_exam('presence of danger signs');
					genital_exam('urinary incontinence');
					genital_exam('perineal scar');


					?>
				</tbody>
				</tbody>
			</table>

		</div>
	</div>

	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>screening</span>
		</div>
		<div class="card-body">
			<table id="Table11">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
						<th>comments</th>

					</tr>
				</thead>
				<tbody>
					<?php function screening($complaint)
					{ ?>
						<tr>
							<td><input type="number" class="form-control"></td>
							<td><input type="text" class="form-control" value="<?= $complaint ?>"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
						</tr>
					<?php }
					screening('Anemia (Hb value)');
					screening('MUAC');
					screening('Iron /folic acid supplementation');



					?>
				</tbody>
			</table>

		</div>
	</div>


	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Counselling</span>
		</div>
		<div class="card-body">
			<table id="Table11">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
						<th>comments</th>

					</tr>
				</thead>
				<tbody>
					<?php function counselling($complaint)
					{ ?>
						<tr>
							<td><input type="number" class="form-control"></td>
							<td><input type="text" class="form-control" value="<?= $complaint ?>"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
						</tr>
					<?php }
					counselling('Respected exclusive breastfeeding');
					counselling('The mother received one of the methods of PFPP**');
					counselling('Danger signs (Mother and newborn)');
					counselling('Hygiene and care of the newborn');
					counselling('Nutrition and breastfeeding evaluation');
					counselling('sexuality and family planning');



					?>
				</tbody>
			</table>

		</div>
	</div>

	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>Newborn Exams</span>
		</div>
		<h6>Vital Signs</h6>

		<div class="card-body">
			<table id="Table11">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
						<th>comments</th>

					</tr>
				</thead>
				<tbody>
					<?php function newborn_exams($complaint)
					{ ?>
						<tr>
							<td><input type="number" class="form-control"></td>
							<td><input type="text" class="form-control" value="<?= $complaint ?>"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
						</tr>
					<?php }
					newborn_exams('weight');
					newborn_exams('Temperature');
					newborn_exams('Head circumference');
					newborn_exams('Height');




					?>
				</tbody>
			</table>

		</div>
	</div>
	<div class="card mb-4">
		<div class="card-header d-flex align-items-center justify-content-between">
			<span>General examination to look for signs of danger</span>
		</div>
		<div class="card-body">
			<table id="Table11">
				<thead>
					<tr>
						<th>No.</th>
						<th>Complaint</th>
						<th>CPoN 1</th>
						<th>CPoN 2</th>
						<th>CPoN 3</th>
						<th>CPoN 4</th>
						<th>comments</th>

					</tr>
				</thead>
				<tbody>
					<?php function general_exams($complaint)
					{ ?>
						<tr>
							<td><input type="number" class="form-control"></td>
							<td><input type="text" class="form-control" value="<?= $complaint ?>"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
							<td><input type="text" class="form-control"></td>
						</tr>
					<?php }
					general_exams('Umbilical cord');
					general_exams('Fontanelle');
					general_exams('Abdomen (Distension,..)');
					general_exams('Mucosa, conjunctiva');
					general_exams('Signs of danger present');
					general_exams('Chlorhexidine for umbilical cord care');
					general_exams('Neurological examination (Alert or lethargic)');
					general_exams('Skin');
					general_exams('State of the anus');
					general_exams('Urine output');

					?>
				</tbody>
			</table>
			<label for="">Next consultation</label>
			<input type="date" name="" class="">

		</div>
	</div>


</body>

</html>