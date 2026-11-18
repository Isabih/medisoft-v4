<?php
// line-chart-bg.php

session_start();
include __DIR__ . '/../link.php';

$client_id = $_GET['client_id'] ?? '';
if (!$client_id) {
	echo "<p class='text-danger'>Client ID missing.</p>";
	return;
}

// Pull a full year’s worth of Blood Glucose readings (vitael_id = 13)
$oneYearAgo = date('Y-m-d', strtotime('-1 year'));
$stmt = mysqli_prepare($link, "
		SELECT `date`, value
			FROM ncds
		 WHERE client_id = ?
			 AND vitael_id = 13
			 AND `date` >= ?
		 ORDER BY `date` ASC
");
mysqli_stmt_bind_param($stmt, 'ss', $client_id, $oneYearAgo);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $rTime, $rValue);

$allBG = [];
while (mysqli_stmt_fetch($stmt)) {
	$allBG[] = [
		'time'  => date('Y-m-d H:i', strtotime($rTime)),
		'value' => $rValue
	];
}
mysqli_stmt_close($stmt);
?>

<div class="col-md-12 mb-4">
	<div class="row g-2 align-items-end">
		<input type="hidden" id="bg_client_id" value="<?= htmlspecialchars($client_id) ?>">

		<div class="col-auto">
			<label for="bg_from" class="form-label">From</label>
			<input type="date" id="bg_from" class="form-control"
				value="<?= date('Y-m-d', strtotime('-1 month')) ?>">
		</div>
		<div class="col-auto">
			<label for="bg_to" class="form-label">To</label>
			<input type="date" id="bg_to" class="form-control"
				value="<?= date('Y-m-d') ?>">
		</div>

		<div class="col-auto">
			<button type="button" class="btn btn-outline-secondary" id="bg_preset1m">Last Month</button>
			<button type="button" class="btn btn-outline-secondary" id="bg_preset1y">Last Year</button>
		</div>
	</div>
</div>

<div class="col-md-12">
	<div class="chart-section bg-white p-4 rounded shadow-sm">
		<div class="chart-responsive" style="position: relative; height:400px;">
			<canvas id="bgLineChart"></canvas>
		</div>
	</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
	// Raw Blood Glucose data
	const bgData = <?= json_encode($allBG, JSON_NUMERIC_CHECK) ?>;

	// Shadow plugin
	const shadowPlugin = {
		id: 'shadow',
		beforeDatasetDraw(chart, args, options) {
			const {
				ctx
			} = chart;
			ctx.save();
			ctx.shadowColor = options.color;
			ctx.shadowBlur = options.blur;
			ctx.shadowOffsetX = options.offsetX;
			ctx.shadowOffsetY = options.offsetY;
		},
		afterDatasetDraw(chart) {
			chart.ctx.restore();
		}
	};
	Chart.register(shadowPlugin);

	// Chart initialization
	const ctx = document.getElementById('bgLineChart').getContext('2d');

	// Purple gradient
	const gradBG = ctx.createLinearGradient(0, 0, 0, 400);
	gradBG.addColorStop(0, 'rgba(155,89,182,0.4)');
	gradBG.addColorStop(1, 'rgba(155,89,182,0)');

	const bgChart = new Chart(ctx, {
		type: 'line',
		data: {
			datasets: [{
				label: 'Blood Glucose Code',
				data: [],
				fill: true,
				backgroundColor: gradBG,
				borderColor: '#9b59b6',
				borderWidth: 2,
				tension: 0.3,
				pointRadius: 5,
				pointBackgroundColor: '#fff',
				pointBorderColor: '#9b59b6',
				pointBorderWidth: 2
			}]
		},
		plugins: [shadowPlugin],
		options: {
			responsive: true,
			maintainAspectRatio: false,
			interaction: {
				mode: 'index',
				intersect: false
			},
			plugins: {
				shadow: {
					color: 'rgba(0,0,0,0.15)',
					blur: 15,
					offsetX: 0,
					offsetY: 6
				},
				title: {
					display: true,
					text: 'Blood Glucose Over Time',
					font: {
						size: 18,
						weight: 'bold'
					}
				},
				tooltip: {
					backgroundColor: 'rgba(0,0,0,0.7)',
					titleFont: {
						size: 14,
						weight: 'bold'
					},
					bodyFont: {
						size: 12
					},
					callbacks: {
						label: ctx => `Code ${ctx.parsed.y} at ${ctx.label}`
					}
				},
				legend: {
					display: false
				}
			},
			scales: {
				x: {
					type: 'category',
					title: {
						display: true,
						text: 'Date / Time'
					},
					ticks: {
						maxRotation: 45,
						minRotation: 45,
						autoSkip: true
					},
					grid: {
						color: 'rgba(0,0,0,0.05)'
					}
				},
				y: {
					suggestedMin: 0,
					suggestedMax: 20,
					title: {
						display: true,
						text: 'mmol/L'
					},
					grid: {
						color: 'rgba(0,0,0,0.05)'
					}
				}
			}
		}
	});

	// Update chart
	function updateBG() {
		const from = new Date(document.getElementById('bg_from').value);
		const to = new Date(document.getElementById('bg_to').value + 'T23:59:59');
		const filtered = bgData.filter(pt => {
			const d = new Date(pt.time.replace(' ', 'T'));
			return d >= from && d <= to;
		});
		const dataPoints = filtered.map(pt => ({
			x: pt.time,
			y: pt.value
		}));
		bgChart.data.datasets[0].data = dataPoints;
		bgChart.update();
	}

	// Controls
	document.getElementById('bg_from').addEventListener('change', updateBG);
	document.getElementById('bg_to').addEventListener('change', updateBG);
	document.getElementById('bg_preset1m').addEventListener('click', () => {
		const today = new Date().toISOString().slice(0, 10);
		const past = new Date(Date.now() - 30 * 24 * 60 * 60 * 1000)
			.toISOString().slice(0, 10);
		document.getElementById('bg_from').value = past;
		document.getElementById('bg_to').value = today;
		updateBG();
	});
	document.getElementById('bg_preset1y').addEventListener('click', () => {
		const today = new Date().toISOString().slice(0, 10);
		const past = new Date(Date.now() - 365 * 24 * 60 * 60 * 1000)
			.toISOString().slice(0, 10);
		document.getElementById('bg_from').value = past;
		document.getElementById('bg_to').value = today;
		updateBG();
	});

	// Initial draw
	updateBG();
</script>