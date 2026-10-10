<?php
if (empty($_SESSION['valid_user']) || empty($_SESSION['name']) || empty($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$usr = $_SESSION['name'];
$user_id = $_SESSION['user_id'];
?>

<!-- Sidebar -->
<div class="sidebar p-3">
    <h6 class="mb-3"><i class="fas fa-users me-2"></i><?= $title ?> (<?= $consltation ?>)</h6>

    <!-- Search Box -->
    <input type="text" id="patientSearch" class="form-control search-box" placeholder="Search patients...">

    <div class="table-responsive">
        <table class="table table-sm align-middle text">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Code</th>
                    <th>Beneficiary</th>
                    <th>Time</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="clientTable">
                <!-- AJAX DATA GOES HERE -->
            </tbody>
        </table>
    </div>
</div>

<script>
const userId = "<?= $_SESSION['user_id'] ?? 0 ?>";
//service id from url
const serviceId = "<?= $_GET['service'] ?>";
const api = base_url.replace('/vitals/', '/') + 'app/api/vitals/get_triage_vitals_patient.php';
let allPatients = []; // Store all patients for search

// Format timestamp
function formatTime(timestamp) {
    let date = new Date(timestamp.replace(' ', 'T'));
    return date.toLocaleTimeString([], {
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Render patients table
function renderPatients(patients) {
    let rows = '';

    if (!patients || patients.length === 0) {
        rows = `<tr><td colspan="5" class="text-center text-muted">No records found</td></tr>`;
    } else {
        $.each(patients, function(index, row) {
            rows += `<tr>
                <td>${index + 1}</td>
                <td>${row.code}</td>
                <td>${row.beneficiary}</td>
                <td>${formatTime(row.time)}</td>
                <td>
                    <button class="btn btn-success btn-sm ok-btn"
                        data-age="${row.age}"
                        data-code="${row.code}"
                        data-beneficiary="${row.beneficiary}">
                        <i class="fas fa-check"></i>
                    </button>
                </td>
            </tr>`;
        });
    }

    $('#clientTable').html(rows);
}

// Live search functionality
$(document).on('input', '#patientSearch', function() {
    const searchTerm = $(this).val().toLowerCase();
    console.log('Search term:', searchTerm);
    console.log('All patients:', allPatients);

    if (searchTerm === '') {
        renderPatients(allPatients);
    } else {
        const filtered = allPatients.filter(patient => {
            const codeMatch = patient.code && patient.code.toString().toLowerCase().includes(
                searchTerm);
            const nameMatch = patient.beneficiary && patient.beneficiary.toLowerCase().includes(
                searchTerm);
            return codeMatch || nameMatch;
        });
        console.log('Filtered patients:', filtered);
        renderPatients(filtered);
    }
});

// Load today's clients
function loadTodayClients() {
    $.ajax({
        url: api,
        type: 'GET',
        data: {
            service: serviceId
        },
        dataType: 'json',
        success: function(response) {
            if (response.status && response.data) {
                allPatients = response.data;
                renderPatients(allPatients);
            } else {
                allPatients = [];
                renderPatients([]);
            }
        },
        error: function(xhr, status, error) {
            $('#clientTable').html(
                `<tr><td colspan="5" class="text-danger text-center">Failed to load data</td></tr>`);
            console.error('Error loading clients:', error, xhr.responseText);
        }
    });
}

// Initial load
$(document).ready(function() {
    loadTodayClients();
});
</script>