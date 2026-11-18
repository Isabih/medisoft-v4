<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Diabetes Follow-up Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
    table th, table td {
        font-size: 0.875rem;
        white-space: normal; /* allow text to wrap */
        word-break: break-word;
    }
</style>

</head>

<body class="p-4">
  <?php include "sections/sidenav.html"; ?>

    <div class="container">
        <h4 class="mb-4">Diabetes Follow-up Reports</h4>

        <!-- Filter inputs -->
        <div class="mb-3 d-flex gap-2 flex-wrap align-items-center">
            <input type="date" id="fromDate" class="form-control form-control-sm w-auto" />
            <input type="date" id="toDate" class="form-control form-control-sm w-auto" />
            <button id="filterBtn" class="btn btn-primary btn-sm">Filter</button>
        </div>

        <!-- Table (no table-responsive to prevent horizontal scrolling) -->
        <table class="table table-bordered table-striped table-hover align-middle w-100">
            <thead class="table-primary">
                <tr class="text-nowrap">
                    <th>ID</th>
                    <th>Patient</th>
                    <th>Full Name</th>
                    <th>Date Enrollment</th>
                    <th>Date Follow-up</th>
                    <th>Glycemia</th>
                    <th>Glucose Test Method</th>
                    <th>HbA1C</th>
                    <th>Height</th>
                    <th>Systole</th>
                    <th>Diastole</th>
                    <th>Weight</th>
                    <th>BMI</th>
                    <th>Diagnosis Title</th>
                    <th>Diagnosis Follow-up Name</th>
                    <th>Selected Diagnosis Name</th>
                </tr>
            </thead>
            <tbody id="reportBody">
                <!-- Rows here -->
            </tbody>
        </table>
    </div>

    <script>
    document.getElementById('filterBtn').addEventListener('click', function (e) {
        e.preventDefault();

        const fromDate = document.getElementById('fromDate').value;
        const toDate = document.getElementById('toDate').value;

        console.log('Filter clicked!');
        console.log('From Date:', fromDate);
        console.log('To Date:', toDate);

        // Use today's date if no input is provided
        const from = fromDate || getToday();
        const to = toDate || getToday();

        fetchDataForDates(from, to);
    });

    function fetchDataForDates(from, to) {
        // Replace this with your actual base URL or API endpoint
        const base_url = "app";

        const apiUrl = `${base_url}/api/diabetes-report.php?from=${from}&to=${to}`;
        console.log('Fetching:', apiUrl);

        fetch(apiUrl)
            .then(response => {
                if (!response.ok) throw new Error('Network response was not ok');
                return response.json();
            })
            .then(res => {
                console.log('API response:', res);
                if (res.status === 'success' && Array.isArray(res.data)) {
                    populateTable(res.data);
                } else {
                    alert(res.message || 'No records found.');
                    populateTable([]); // Clear the table if no data
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                alert('Failed to fetch data.');
            });
    }

    function populateTable(data) {
        const diagnosisMap = {
            1: "Asthma",
            2: "Diabetes",
            3: "Heart Failure",
            4: "Hypertension"
        };

        const tbody = document.getElementById('reportBody');
        tbody.innerHTML = '';

        if (!Array.isArray(data) || data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="16" class="text-center">No records found.</td></tr>';
            return;
        }

        data.forEach((item, index) => {
            let hba1cDisplay = '';
            switch (Number(item.hba1c)) {
                case 1:
                    hba1cDisplay = 'Positive';
                    break;
                case 2:
                    hba1cDisplay = item.hba1c_comment || '';  // Show comment if available
                    break;
                case 3:
                    hba1cDisplay = 'Negative';
                    break;
                case 4:
                    hba1cDisplay = 'Not Done';
                    break;
                default:
                    hba1cDisplay = '';
            }

            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${index + 1}</td>
                <td>${item.patient_id || ''}</td>
                <td>${item.full_name || ''}</td>
                <td>${item.date_erollement || ''}</td>
                <td>${item.followup_date || ''}</td>
                <td>${item.glycemia || ''}</td>
                <td>${item.glucose_test_method || ''}</td>
                <td>${hba1cDisplay}</td>
                <td>${item.height || ''}</td>
                <td>${item.systole || ''}</td>
                <td>${item.diastole || ''}</td>
                <td>${item.weight || ''}</td>
                <td>${item.bmi || ''}</td>
                <td>${diagnosisMap[item.diagnosis] || ''}</td>
                <td>${item.diagnosis_followup_name || ''}</td>
                <td>Diabetes</td>
            `;
            tbody.appendChild(row);
        });
    }

    function getToday() {
        const today = new Date();
        return today.toISOString().split('T')[0];  // format: YYYY-MM-DD
    }
</script>



</body>

</html>