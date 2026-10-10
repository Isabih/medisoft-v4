<?php
// app/views/reports/pcmi_report_filters.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PCMI Report Filters</title>
    <link rel="shortcut icon" href="../../../img/favicon.ico" type="image/x-icon" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4f6fb;
            font-family: Arial, sans-serif;
        }

        .page-wrap {
            padding: 24px;
        }

        .report-card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 10px 28px rgba(0, 0, 0, .08);
            overflow: hidden;
            max-width: 1100px;
            margin: 30px auto;
        }

        .report-header {
            padding: 20px 24px;
            border-bottom: 1px solid #e9ecef;
            background: linear-gradient(135deg, #f8fafc, #eef3f9);
        }

        .report-title {
            margin: 0;
            font-size: 1.3rem;
            font-weight: 700;
            text-align: center;
        }

        .toolbar {
            padding: 24px;
        }

        .label-text {
            font-size: .9rem;
            font-weight: 600;
            margin-bottom: 6px;
        }
    </style>
</head>
<body>
<div class="container-fluid page-wrap">
    <div class="report-card">
        <div class="report-header">
            <h3 class="report-title">PCMI Report Filter Panel</h3>
        </div>

        <div class="toolbar">
            <div class="row g-4 align-items-end">
                <div class="col-lg-4 col-md-6">
                    <label class="label-text">Service Range</label>
                    <select id="color" class="form-select">
                        <option value="">Select Service...</option>
                        <option value="white">PCIME | 2 Moths - 5 Years</option>
                        <option value="red">PCIME | 7 Days - 2 Months</option>
                        <option value="yellow">PCIME | 0 - 7 Days</option>
                    </select>
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="label-text">Date From</label>
                    <input type="date" id="dateFrom" class="form-control">
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="label-text">Date To</label>
                    <input type="date" id="dateTo" class="form-control">
                </div>

                <div class="col-lg-2 col-md-6 d-grid">
                    <button class="btn btn-primary" id="btnContinue">Open Report</button>
                </div>
            </div>

            <div id="statusArea" class="mt-3"></div>
        </div>
    </div>
</div>

<script>
const colorSelect = document.getElementById('color');
const dateFromInput = document.getElementById('dateFrom');
const dateToInput = document.getElementById('dateTo');
const btnContinue = document.getElementById('btnContinue');
const statusArea = document.getElementById('statusArea');

function showStatus(type, message) {
    if (!message) {
        statusArea.innerHTML = '';
        return;
    }

    statusArea.innerHTML = `<div class="alert alert-${type} mb-0">${message}</div>`;
}

btnContinue.addEventListener('click', function () {
    const color = colorSelect.value;
    const dateFrom = dateFromInput.value;
    const dateTo = dateToInput.value;

    if (!color) {
        showStatus('danger', 'Please select a service range.');
        return;
    }

    if (!dateFrom || !dateTo) {
        showStatus('danger', 'Please choose both Date From and Date To.');
        return;
    }

    if (dateFrom > dateTo) {
        showStatus('danger', 'Date From cannot be greater than Date To.');
        return;
    }

    const url = `pcmi_report_results.php?color=${encodeURIComponent(color)}&date_from=${encodeURIComponent(dateFrom)}&date_to=${encodeURIComponent(dateTo)}`;

    window.open(url, '_blank');
});
</script>
</body>
</html>