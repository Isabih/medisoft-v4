<?php
if (empty($_SESSION['valid_user']) || empty($_SESSION['name']) || empty($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$usr = $_SESSION['name'];
$user_id = $_SESSION['user_id'];
?>

<style>
.sidebar {
    width: 420px;
    min-width: 420px;
    max-width: 420px;
    height: 100vh;
    border-right: 1px solid #e9ecef;
    background: linear-gradient(135deg, #87CEEB 0%, #4682B4 100%);
    color: #2c3e50;
    box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
    flex-shrink: 0;
}

@media (max-width: 768px) {
    .sidebar {
        width: 100%;
        min-width: 100%;
        max-width: 100%;
        height: 100vh;
        min-height: 100vh;
        border-right: none;
        border-bottom: 1px solid #e9ecef;
    }
    
    .sidebar .table {
        font-size: 0.8rem;
    }
    
    .sidebar .table th,
    .sidebar .table td {
        padding: 0.5rem 0.25rem;
    }
    
    .search-box {
        font-size: 0.9rem;
    }
}

.sidebar h6 {
    color: #2c3e50;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    border-bottom: 2px solid rgba(44, 62, 80, 0.2);
    padding-bottom: 10px;
}

.sidebar .table {
    background: rgba(255, 255, 255, 0.1);
    border-radius: 8px;
    overflow: hidden;
}

.sidebar .table th {
    background: rgba(44, 62, 80, 0.1);
    color: #2c3e50;
    border: none;
    font-size: 0.85rem;
    font-weight: 600;
}

.sidebar .table td {
    color: #2c3e50;
    border: none;
    font-size: 0.85rem;
}

.sidebar .btn-success {
    background: linear-gradient(45deg, #28a745, #20c997);
    border: none;
    border-radius: 20px;
    padding: 4px 12px;
    font-size: 0.75rem;
    transition: all 0.3s ease;
}

.sidebar .btn-success:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
}

.table-responsive {
    max-height: calc(100vh - 120px);
    overflow-y: auto;
}

.table-responsive::-webkit-scrollbar {
    width: 6px;
}

.table-responsive::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.1);
}

.table-responsive::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.3);
    border-radius: 3px;
}

.search-box {
    background: rgba(44, 62, 80, 0.1);
    border: 1px solid rgba(44, 62, 80, 0.2);
    border-radius: 25px;
    color: #2c3e50;
    padding: 8px 15px;
    margin-bottom: 15px;
}

.search-box::placeholder {
    color: rgba(44, 62, 80, 0.7);
}

.search-box:focus {
    background: rgba(44, 62, 80, 0.15);
    border-color: rgba(44, 62, 80, 0.4);
    color: #2c3e50;
    box-shadow: none;
}
</style>

<!-- Sidebar -->
<div class="sidebar p-3">
    <h6 class="mb-3"><i class="fas fa-users me-2"></i>Today's Patients</h6>

    <!-- Search Box -->
    <input type="text" id="patientSearch" class="form-control search-box" placeholder="Search patients...">

    <div class="table-responsive">
        <table class="table table-sm align-middle">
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
const serviceId = 2;
const api = base_url.replace('/vitals/', '/') + 'app/api/vitals/NcdsClient.php';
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
            service: 10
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