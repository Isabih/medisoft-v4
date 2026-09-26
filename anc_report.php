`
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HIV Report Form - PMTCT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #0d6efd;
            --secondary-color: #198754;
            --bg-color: #f8f9fa;
            --card-header-bg: #0d6efd;
        }

        body {
            background-color: var(--bg-color);
            min-height: 100vh;
        }

        .form-header {
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
            color: white;
            padding: 2rem;
            border-radius: 0.5rem;
            margin-bottom: 2rem;
        }

        .section-card {
            border: none;
            border-radius: 0.5rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
            margin-bottom: 1.5rem;
            overflow: hidden;
        }

        .section-card .card-header {
            background: var(--card-header-bg);
            color: white;
            font-weight: 600;
            padding: 1rem 1.5rem;
            border: none;
        }

        .section-card.anc .card-header {
            background: #0d6efd;
        }

        .section-card.maternity .card-header {
            background: #198754;
        }

        .age-group-header {
            background: #e9ecef !important;
            color: #495057;
            font-weight: 600;
            text-align: center;
        }

        .form-label {
            font-weight: 500;
            color: #495057;
        }

        .form-control,
        .form-select {
            border-radius: 0.375rem;
            border: 1px solid #ced4da;
            padding: 0.5rem 0.75rem;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
        }

        .table>tbody>tr>th {
            background-color: #f8f9fa;
            font-weight: 500;
            width: 50%;
        }

        .btn-submit {
            padding: 0.75rem 2rem;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .facility-icon {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
    </style>
</head>

<body>
    <?php

    $serverName = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

    $apiBaseUrl = $isHttps . '://' . $serverName;

    // App root derived from the request instead of hardcoded (this file is
    // at the install root), so it still resolves after a move.
    $appRoot = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
    $apiRoot = $apiBaseUrl . $appRoot . '/app/api/';
    $ancReportBase = $apiRoot . 'anc/';

    $ancreporturl = $ancReportBase . 'anc_report_api.php';

    ?>
    <div class="container py-4">
        <!-- Header -->
        <div class="form-header text-center">
            <i class="bi bi-hospital facility-icon"></i>
            <h1 class="h3 mb-2">HIV REPORT FORM</h1>
            <p class="mb-0 opacity-75">PMTCT ANC, Maternity & HIV Exposed Infants Report</p>
        </div>

        <form id="hivReportForm">
            <!-- Facility Information -->
            <div class="section-card card">
                <div class="card-header">
                    <i class="bi bi-building me-2"></i>Facility Information
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="facilityName" class="form-label">Facility Name</label>
                            <input type="text" class="form-control" id="facilityName" readonly
                                placeholder="Loading facility...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">From Date</label>
                            <input type="date" id="startDate" class="form-control">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">To Date</label>
                            <input type="date" id="endDate" class="form-control">
                        </div>
                    </div>
                </div>
            </div>

            <!-- ANC Section -->
            <div class="section-card card anc">
                <div class="card-header">
                    <i class="bi bi-heart-pulse me-2"></i>Antenatal Care (ANC)
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 40%">Indicator</th>
                                    <th class="age-group-header">15-19 years</th>
                                    <th class="age-group-header">20-24 years</th>
                                    <th class="age-group-header">>=25 years</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Row 1 -->
                                <tr>
                                    <th>1. Women presenting for first antenatal care consultation</th>
                                    <td><input id="anc_1_15_19" type="number" class="form-control text-center" readonly>
                                    </td>
                                    <td><input id="anc_1_20_24" type="number" class="form-control text-center" readonly>
                                    </td>
                                    <td><input id="anc_1_25" type="number" class="form-control text-center" readonly>
                                    </td>
                                </tr>

                                <!-- Row 2 -->
                                <tr>
                                    <th>2. Known HIV positive pregnant women presenting for first ANC</th>
                                    <td><input id="anc_2_15_19" type="number" class="form-control text-center" readonly>
                                    </td>
                                    <td><input id="anc_2_20_24" type="number" class="form-control text-center" readonly>
                                    </td>
                                    <td><input id="anc_2_25" type="number" class="form-control text-center" readonly>
                                    </td>
                                </tr>

                                <!-- Row 3 -->
                                <tr>
                                    <th>3. Known HIV positive pregnant women on ART presenting for first ANC</th>
                                    <td><input id="anc_3_15_19" type="number" class="form-control text-center" readonly>
                                    </td>
                                    <td><input id="anc_3_20_24" type="number" class="form-control text-center" readonly>
                                    </td>
                                    <td><input id="anc_3_25" type="number" class="form-control text-center" readonly>
                                    </td>
                                </tr>

                                <!-- Row 4 -->
                                <tr>
                                    <th>4. Pregnant women with unknown HIV status tested for HIV</th>
                                    <td><input id="anc_4_15_19" type="number" class="form-control text-center" readonly>
                                    </td>
                                    <td><input id="anc_4_20_24" type="number" class="form-control text-center" readonly>
                                    </td>
                                    <td><input id="anc_4_25" type="number" class="form-control text-center" readonly>
                                    </td>
                                </tr>

                                <!-- Row 5 -->
                                <tr>
                                    <th>5. Pregnant women tested HIV positive</th>
                                    <td><input id="anc_5_15_19" type="number" class="form-control text-center" readonly>
                                    </td>
                                    <td><input id="anc_5_20_24" type="number" class="form-control text-center" readonly>
                                    </td>
                                    <td><input id="anc_5_25" type="number" class="form-control text-center" readonly>
                                    </td>
                                </tr>

                                <!-- Row 6 -->
                                <tr>
                                    <th>6. HIV positive pregnant women who initiated on ART this month</th>
                                    <td><input id="anc_6_15_19" type="number" class="form-control text-center" readonly>
                                    </td>
                                    <td><input id="anc_6_20_24" type="number" class="form-control text-center" readonly>
                                    </td>
                                    <td><input id="anc_6_25" type="number" class="form-control text-center" readonly>
                                    </td>
                                </tr>

                                <!-- Row 7 -->
                                <tr>
                                    <th>7. HIV+ pregnant women currently on ART (among all total on ART)</th>
                                    <td><input id="anc_7_15_19" type="number" class="form-control text-center" readonly>
                                    </td>
                                    <td><input id="anc_7_20_24" type="number" class="form-control text-center" readonly>
                                    </td>
                                    <td><input id="anc_7_25" type="number" class="form-control text-center" readonly>
                                    </td>
                                </tr>

                                <!-- Row 8 -->
                                <tr>
                                    <th>8. HIV negative pregnant women whose partners are tested HIV Positive</th>
                                    <td><input id="anc_8_15_19" type="number" class="form-control text-center" readonly>
                                    </td>
                                    <td><input id="anc_8_20_24" type="number" class="form-control text-center" readonly>
                                    </td>
                                    <td><input id="anc_8_25" type="number" class="form-control text-center" readonly>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ANC Partners Section -->
            <div class="section-card card anc">
                <div class="card-header">
                    <i class="bi bi-people me-2"></i>Antenatal Care - Partner Testing
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 40%">Indicator</th>
                                    <th class="age-group-header">15-19 years</th>
                                    <th class="age-group-header">20-24 years</th>
                                    <th class="age-group-header">25 and above</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Row 9 -->
                                <tr>
                                    <th>9. Pregnant women partners tested for HIV</th>
                                    <td><input id="anc_9_15_19" type="number" class="form-control text-center" readonly>
                                    </td>
                                    <td><input id="anc_9_20_24" type="number" class="form-control text-center" readonly>
                                    </td>
                                    <td><input id="anc_9_25" type="number" class="form-control text-center" readonly>
                                    </td>
                                </tr>

                                <!-- Row 10 -->
                                <tr>
                                    <th>10. Partners tested HIV positive</th>
                                    <td><input id="anc_10_15_19" type="number" class="form-control text-center"
                                            readonly></td>
                                    <td><input id="anc_10_20_24" type="number" class="form-control text-center"
                                            readonly></td>
                                    <td><input id="anc_10_25" type="number" class="form-control text-center" readonly>
                                    </td>
                                </tr>

                                <!-- Row 11 -->
                                <tr>
                                    <th>11. HIV positive partners of HIV negative pregnant women started on ART</th>
                                    <td><input id="anc_11_15_19" type="number" class="form-control text-center"
                                            readonly></td>
                                    <td><input id="anc_11_20_24" type="number" class="form-control text-center"
                                            readonly></td>
                                    <td><input id="anc_11_25" type="number" class="form-control text-center" readonly>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Maternity Section -->
            <div class="section-card card maternity">
                <div class="card-header">
                    <i class="bi bi-briefcase me-2"></i>PMTCT Maternity Service
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 40%">Indicator</th>
                                    <th class="age-group-header">15-19 years</th>
                                    <th class="age-group-header">20-24 years</th>
                                    <th class="age-group-header">>=25 years</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <th>1. All women giving birth in the reporting period (HIV + and HIV -)</th>
                                    <td><input id="mat_1_15_19" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_1_20_24" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_1_25" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                </tr>
                                <tr>
                                    <th>2. Known HIV Positive women giving birth at the facility</th>
                                    <td><input id="mat_2_15_19" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_2_20_24" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_2_25" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                </tr>
                                <tr>
                                    <th>3. Known HIV Positive women giving birth at home</th>
                                    <td><input id="mat_3_15_19" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_3_20_24" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_3_25" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                </tr>
                                <tr>
                                    <th>4. Women tested for HIV during labor</th>
                                    <td><input id="mat_4_15_19" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_4_20_24" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_4_25" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                </tr>
                                <tr>
                                    <th>5. Women previously tested HIV negative during ANC and tested HIV positive
                                        during labor</th>
                                    <td><input id="mat_5_15_19" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_5_20_24" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_5_25" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                </tr>
                                <tr>
                                    <th>6. Women not previously tested during ANC and tested HIV positive during labor
                                    </th>
                                    <td><input id="mat_6_15_19" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_6_20_24" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_6_25" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                </tr>
                                <tr>
                                    <th>7. HIV positive women identified at maternity who started ARVs</th>
                                    <td><input id="mat_7_15_19" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_7_20_24" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_7_25" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                </tr>
                                <tr>
                                    <th>8. Total number of children born from HIV positive mothers</th>
                                    <td><input id="mat_8_15_19" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_8_20_24" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_8_25" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                </tr>
                                <tr>
                                    <th>9. Children born from HIV positive mothers who received Nevirapine & Zidovudine
                                        at Birth [within 72 hours of birth]</th>
                                    <td><input id="mat_9_15_19" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_9_20_24" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_9_25" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                </tr>
                                <tr>
                                    <th>10. HIV+ breastfeeding women currently on ART (among all total on ART)</th>
                                    <td><input id="mat_10_15_19" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_10_20_24" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                    <td><input id="mat_10_25" type="number" class="form-control text-center" min="0"
                                            placeholder="0">
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Submit Button -->
            <!-- <div class="text-center my-4">
                <button type="submit" class="btn btn-primary btn-submit">
                    <i class="bi bi-save me-2"></i>Submit Report
                </button>
            </div> -->
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const ANC_REPORT_URL = <?= json_encode($ancreporturl); ?>;

        document.addEventListener("DOMContentLoaded", function() {

            // ===============================
            // 1. SET DEFAULT DATES (THIS MONTH → TODAY)
            // ===============================
            const today = new Date();
            const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);

            const todayStr = today.toISOString().split('T')[0];
            const firstDayStr = firstDay.toISOString().split('T')[0];

            document.getElementById('startDate').value = firstDayStr;
            document.getElementById('endDate').value = todayStr;

            // ===============================
            // 2. LOAD FACILITY
            // ===============================
            fetch(ANC_REPORT_URL + '?action=facility')
                .then(res => res.json())
                .then(res => {
                    if (!res.ok) throw res;
                    document.getElementById('facilityName').value = res.data.hc || '';
                })
                .catch(() => {
                    document.getElementById('facilityName').value = 'Error loading facility';
                });

            // ===============================
            // 3. LOAD REPORT DATA
            // ===============================
            function loadReport() {

                const start = document.getElementById('startDate').value;
                const end = document.getElementById('endDate').value;

                if (!start || !end) return;

                console.log("Loading:", start, end); // DEBUG

                fetch(ANC_REPORT_URL + `?action=data&start=${start}&end=${end}`)
                    .then(res => res.json())
                    .then(res => {
                        console.log("API:", res); // DEBUG

                        if (!res.ok) throw res;

                        const anc = res.data.anc;
                        const mat = res.data.mat;

                        // ===============================
                        // UPDATE PERIOD DISPLAY (OPTIONAL)
                        // ===============================
                        if (document.getElementById('reportFrom')) {
                            document.getElementById('reportFrom').textContent = res.data.period.start;
                            document.getElementById('reportTo').textContent = res.data.period.end;
                        }

                        // ===============================
                        // ANC
                        // ===============================
                        Object.keys(anc).forEach(indicator => {
                            const row = anc[indicator];

                            const a1 = document.getElementById(`anc_${indicator}_15_19`);
                            const a2 = document.getElementById(`anc_${indicator}_20_24`);
                            const a3 = document.getElementById(`anc_${indicator}_25`);

                            if (a1) a1.value = row['15-19'] || 0;
                            if (a2) a2.value = row['20-24'] || 0;
                            if (a3) a3.value = row['25+'] || 0;
                        });

                        // ===============================
                        // MATERNITY
                        // ===============================
                        Object.keys(mat).forEach(indicator => {
                            const row = mat[indicator];

                            const m1 = document.getElementById(`mat_${indicator}_15_19`);
                            const m2 = document.getElementById(`mat_${indicator}_20_24`);
                            const m3 = document.getElementById(`mat_${indicator}_25`);

                            if (m1) m1.value = row['15-19'] || 0;
                            if (m2) m2.value = row['20-24'] || 0;
                            if (m3) m3.value = row['25+'] || 0;
                        });

                    })
                    .catch(err => console.error("ERROR:", err));
            }

            // ===============================
            // 4. AUTO LOAD
            // ===============================
            loadReport();

            // ===============================
            // 5. RELOAD ON CHANGE
            // ===============================
            document.getElementById('startDate').addEventListener('change', loadReport);
            document.getElementById('endDate').addEventListener('change', loadReport);

        });
    </script>
</body>

</html>