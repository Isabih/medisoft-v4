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
    <h6 class="mb-3"><i class="fas fa-users me-2"></i>Today's Patients (<?= $consltation ?>)</h6>

    <!-- Search Box -->
    <input type="text" id="patientSearch" class="form-control search-box" placeholder="Search patients (any date)...">

    <div class="table-responsive">
        <table class="table table-sm align-middle text">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Code</th>
                    <th>Beneficiary</th>
                    <th>V. Sign</th>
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

// Format timestamp: time only if today, otherwise date + time
function formatTime(timestamp) {
    if (!timestamp) return '';
    let date = new Date(timestamp.replace(' ', 'T'));
    if (isNaN(date)) return timestamp;

    const timeStr = date.toLocaleTimeString([], {
        hour: '2-digit',
        minute: '2-digit'
    });

    const now = new Date();
    const isToday = date.getFullYear() === now.getFullYear() &&
        date.getMonth() === now.getMonth() &&
        date.getDate() === now.getDate();

    if (isToday) return timeStr;

    const dateStr = date.toLocaleDateString([], {
        day: '2-digit',
        month: 'short',
        year: 'numeric'
    });
    return `${dateStr} ${timeStr}`;
}

// Render patients table
function renderPatients(patients) {
    let rows = '';

    if (!patients || patients.length === 0) {
        rows = `<tr><td colspan="6" class="text-center text-muted">No records found</td></tr>`;
    } else {
        $.each(patients, function(index, row) {
            rows += `<tr>
                <td>${index + 1}</td>
                <td>${row.code}</td>
                <td>${row.beneficiary}</td>
                <td>Status</td>
                <td>${formatTime(row.time)}</td>
                <td>
                    <button class="btn btn-success btn-sm ok-btn"
                        data-age="${row.age}"
                        data-code="${row.code}"
                        data-time="${row.time || ''}"
                        data-beneficiary="${row.beneficiary}">
                        <i class="fas fa-check"></i>
                    </button>
                </td>
            </tr>`;
        });
    }

    $('#clientTable').html(rows);
}

// Live search: queries the server across ALL dates (debounced).
// Empty search restores today's list.
let searchTimer = null;
let searchRequest = null;

$(document).on('input', '#patientSearch', function() {
    const searchTerm = $(this).val().trim();

    clearTimeout(searchTimer);

    if (searchTerm === '') {
        if (searchRequest) searchRequest.abort();
        renderPatients(allPatients);
        return;
    }

    searchTimer = setTimeout(function() {
        // cancel any in-flight search so an older response can't overwrite a newer one
        if (searchRequest) searchRequest.abort();

        $('#clientTable').html(
            `<tr><td colspan="6" class="text-center text-muted"><i class="fas fa-spinner fa-spin me-1"></i> Searching...</td></tr>`
        );

        searchRequest = $.ajax({
            url: api,
            type: 'GET',
            data: {
                q: searchTerm
            },
            dataType: 'json',
            success: function(response) {
                if (response.status && response.data) {
                    renderPatients(response.data);
                } else {
                    renderPatients([]);
                }
            },
            error: function(xhr, status, error) {
                if (status === 'abort') return;
                $('#clientTable').html(
                    `<tr><td colspan="6" class="text-danger text-center">Search failed</td></tr>`
                );
                console.error('Error searching clients:', error, xhr.responseText);
            }
        });
    }, 300);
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