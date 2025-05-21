<!-- <div id="historyPopup" class="modal" style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 80%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);"> -->
<div id="ncds_followup" class="modal" style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">

	<div class="modal-content" style="background-color: #fff; margin: 1% auto; padding: 5px; border: 1px solid #888; width: 80%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">follow-up</h5>
				<p class="text-primary mx-3 text-center">
					ncds
				</p>
				<button type="button" class="close" onclick="closePopupNCDs()">
					<span class="close text-danger text-align-right border border-danger rounded" style=" float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
				</button>
			</div>
			<div class="modal-body" style="font-size:22px;">
				<div class="row mx-3">
					<div class="col-md-4 col-lg-11 text-sm bg-light mb-3 border border-light rounded bg-name">
						<div class="row">
							<div class="col-md-4 border border-warning rounded m-1" style="font-size:16px;">
								<div class="p-1 bd-highlight">
									&nbsp;<b>NAME</b>&nbsp;:&nbsp;<b><?= strtoupper($name); ?></b>
								</div>
								<div class="p-1 bd-highlight d-none d-md-block">
									&nbsp;<b>(<?= $data['insurance']; ?></b>:&nbsp;- <?= $data['famille']; ?>&nbsp;)
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>Chef de Famille</b>&nbsp;:&nbsp;<?= strtoupper($data['chef']); ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>AGE</b>&nbsp;:&nbsp;
									<font color=salmon size=+1>
										<?php
										if ($years < 1 && $mons < 1) {
											echo $days . ' days';
										} else if ($years < 1) {
											echo $mons . ' mons';
										} else {
											echo $years . ' yrs';
										}
										echo ' </font>(' . '' . $day . ' ' . $mon . ' ' . $year . ')'
										?>&nbsp;
								</div>
							</div>
							<div class="col-md-3 border border-warning rounded mx-4 my-1" style="font-size: 16px;">
								<div class="p-1 bd-highlight">
									&nbsp;<b>District</b>&nbsp;:&nbsp;<?= strtoupper($data['district']); ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>Sector</b>&nbsp;:&nbsp;<?= strtoupper($data['sector']); ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>Cell</b>&nbsp;:&nbsp;<?= strtoupper($data['cell']); ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>Village</b>&nbsp;:&nbsp;<?= strtoupper($data['village']); ?>
								</div>

							</div>
							<div class="col-md-3 border border-warning rounded m-1" style="font-size:16px;">
								<div class="p-1 bd-highlight">
									<b>CODE</b>:&nbsp;<font color="salmon" size=+2><?= $data['client_id']; ?></font>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>DATE</b>&nbsp;:&nbsp;<?= $date; ?>
								</div>
								<div class="p-1 bd-highlight">
									&nbsp;<b>PHONE</b>&nbsp;:&nbsp;<?= strtoupper($data['tel']); ?>
								</div>
								<div class="p-1 bd-highlight d-none d-md-block">
									<b>CATEGORY</b>:&nbsp;<font color="salmon" size=+2><?= $data['categorie'] ?? ''; ?></font>
								</div>
							</div>
						</div>
					</div>
					<div class="col-md-12">
						<!DOCTYPE html>
						<html lang="en">

						<head>
							<meta charset="UTF-8" />
							<meta name="viewport" content="width=device-width, initial-scale=1.0" />
							<title>Heart Rate Dashboard</title>
							<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
							<style>
								body {
									font-family: Arial, sans-serif;
									background: #f2f2f2;
									margin: 0;
									padding: 20px;
								}

								h1 {
									text-align: center;
									margin-bottom: 30px;
								}

								.dashboard {
									display: flex;
									justify-content: center;
									align-items: flex-start;
									gap: 40px;
									flex-wrap: wrap;
								}

								.gauge-section,
								.chart-section {
									background: white;
									padding: 20px;
									border-radius: 10px;
									box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
								}

								canvas#gauge {
									border-radius: 50% 50% 0 0;
									display: block;
									margin: 0 auto;
								}

								.summary {
									margin-top: 20px;
									font-size: 1.1rem;
									color: #333;
									text-align: center;
								}

								canvas#lineChart {
									max-width: 400px;
									width: 100%;
									height: 300px !important;
								}
							</style>
						</head>

						<body>

							<h1>Heart Rate Dashboard</h1>

							<div class="dashboard">
								<!-- Gauge Section -->
								<div class="gauge-section">
									<canvas id="gauge" width="300" height="150"></canvas>
									<div class="summary">
										<p><strong>Current BPM:</strong> 128</p>
										<p><strong>Status:</strong> Elevated – monitor closely</p>
										<p><strong>Recorded:</strong> 2025-05-15 12:00</p>
									</div>
								</div>

								<!-- Line Chart Section -->
								<div class="chart-section">
									<canvas id="lineChart"></canvas>
								</div>
							</div>

							<script>
								// ----- Shared Data -----
								const bpm = 128; // same for both charts
								const bpmReadings = [{
										time: '2025-05-14 09:00',
										value: 88
									},
									{
										time: '2025-05-14 12:00',
										value: 92
									},
									{
										time: '2025-05-14 15:00',
										value: 106
									},
									{
										time: '2025-05-14 18:00',
										value: 120
									},
									{
										time: '2025-05-15 09:00',
										value: 115
									},
									{
										time: '2025-05-15 12:00',
										value: bpm
									}, // latest
								];

								// ----- Gauge Drawing -----
								const canvas = document.getElementById('gauge');
								const ctx = canvas.getContext('2d');
								const maxBPM = 200;

								ctx.beginPath();
								ctx.arc(150, 150, 120, Math.PI, 2 * Math.PI);
								ctx.lineWidth = 20;
								ctx.strokeStyle = "#eee";
								ctx.stroke();

								let color = bpm < 100 ? "#2ecc71" : bpm < 140 ? "#f1c40f" : "#e74c3c";
								const angle = Math.PI + (bpm / maxBPM) * Math.PI;

								ctx.beginPath();
								ctx.arc(150, 150, 120, Math.PI, angle);
								ctx.strokeStyle = color;
								ctx.stroke();

								const needleLength = 100;
								const x = 150 + Math.cos(angle) * needleLength;
								const y = 150 + Math.sin(angle) * needleLength;
								ctx.beginPath();
								ctx.moveTo(150, 150);
								ctx.lineTo(x, y);
								ctx.strokeStyle = "#000";
								ctx.lineWidth = 3;
								ctx.stroke();

								ctx.beginPath();
								ctx.arc(150, 150, 5, 0, 2 * Math.PI);
								ctx.fillStyle = "#000";
								ctx.fill();

								// ----- Line Chart -----
								const lineCtx = document.getElementById('lineChart').getContext('2d');
								new Chart(lineCtx, {
									type: 'line',
									data: {
										labels: bpmReadings.map(r => r.time),
										datasets: [{
											label: 'Heart Rate (BPM)',
											data: bpmReadings.map(r => r.value),
											borderColor: 'red',
											backgroundColor: 'rgba(255, 99, 132, 0.1)',
											fill: true,
											tension: 0.4,
											pointRadius: 4
										}]
									},
									options: {
										responsive: true,
										maintainAspectRatio: false,
										plugins: {
											title: {
												display: true,
												text: 'Heart Rate Over Time'
											}
										},
										scales: {
											y: {
												min: 60,
												max: 160,
												title: {
													display: true,
													text: 'BPM'
												}
											},
											x: {
												title: {
													display: true,
													text: 'Date/Time'
												}
											}
										}
									}
								});
							</script>

						</body>

						</html>


					</div>
				</div>
			</div>
		</div>
	</div>
</div>
<script src="../app/rhie/js/popup.js"></script>