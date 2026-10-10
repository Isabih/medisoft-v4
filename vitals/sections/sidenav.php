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
    <!-- ADDED: "STEP 1" banner.
         Labels this panel's purpose on sight - pick a patient here first -
         separately from the dynamic "Today's Patients (N)" line below it,
         so the count can keep changing without touching this label. -->
    <div class="step-banner step-banner-queue">
        <span class="step-number">1</span>
        <span>Patient Queue &mdash; Select a Client</span>
    </div>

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
                    <!-- ADDED: new column showing whether this client's
                         consultation has been completed. Placed just before
                         Action so the row reads left to right as
                         who -> when -> what state -> what you can do. -->
                    <th>Completed</th>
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

/* -----------------------------------------------------------------------------
 * ADDED: renders the cell for the new 'Completed' column.
 *
 * row.completed comes from the API as 1 when the client's queue token has been
 * closed, 0 otherwise.
 *
 * The comparison accepts 1, '1' and true because MySQL drivers and json_encode
 * can each hand the flag over in a different form - an integer, a numeric
 * string, or a boolean. Testing for only one of those would leave the column
 * silently showing "No" for everybody.
 * -------------------------------------------------------------------------- */
/* -----------------------------------------------------------------------------
 * ADDED: renders the cell for the V. Sign column.
 *
 * Replaces the literal "Status" text that used to sit in that cell.
 *
 * row.has_vitals comes from the API as 1 when the client already has at least
 * one vital_sign record for the current date, 0 otherwise.
 *
 * Same tolerant comparison as completedBadge() below: MySQL drivers and
 * json_encode can each hand a 1/0 flag over as an integer, a numeric string or
 * a boolean, so testing for only one of those would leave the column silently
 * showing "No" for everybody.
 * -------------------------------------------------------------------------- */
function vitalSignBadge(hasVitals) {
    const yes = hasVitals === 1 || hasVitals === '1' || hasVitals === true;
    return yes ?
        '<span class="badge bg-success">Yes</span>' :
        '<span class="badge bg-danger">No</span>';
}

function completedBadge(completed) {
    const done = completed === 1 || completed === '1' || completed === true;
    return done ?
        '<span class="badge bg-success">Yes</span>' :
        '<span class="badge bg-secondary">No</span>';
}

// Render patients table
function renderPatients(patients) {
    let rows = '';

    if (!patients || patients.length === 0) {
        // MODIFIED: colspan 6 -> 7, because the table gained the Completed column.
        rows = `<tr><td colspan="7" class="text-center text-muted">No records found</td></tr>`;
    } else {
        $.each(patients, function(index, row) {
            // MODIFIED: one extra <td> below - the Completed cell, rendered by
            // completedBadge() and sitting between Time and Action to match the
            // new column order in <thead>.
            rows += `<tr>
                <td>${index + 1}</td>
                <td>${row.code}</td>
                <td>${row.beneficiary}</td>
                <td>${vitalSignBadge(row.has_vitals)}</td>
                <td>${formatTime(row.time)}</td>
                <td>${completedBadge(row.completed)}</td>
                <td>
                    <button class="btn btn-success btn-sm ok-btn"
                        data-age="${row.age}"
                        data-birth-date="${row.birth_date || ''}"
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
            // MODIFIED: colspan 6 -> 7 to match the new Completed column.
            `<tr><td colspan="7" class="text-center text-muted"><i class="fas fa-spinner fa-spin me-1"></i> Searching...</td></tr>`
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
                    // MODIFIED: colspan 6 -> 7 to match the new Completed column.
                    `<tr><td colspan="7" class="text-danger text-center">Search failed</td></tr>`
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
                // MODIFIED: colspan was 5 on a 6-column table (pre-existing
                // mismatch); now 7 to match the new Completed column.
                `<tr><td colspan="7" class="text-danger text-center">Failed to load data</td></tr>`);
            console.error('Error loading clients:', error, xhr.responseText);
        }
    });
}

/* -----------------------------------------------------------------------------
 * ADDED: refresh entry point for other scripts on the page.
 *
 * The V. Sign badge is rendered from data fetched when the list loaded, so
 * after vitals are saved the row would keep showing "No" until a page reload.
 * triage.js calls this straight after a successful save to re-pull the list.
 *
 * The guard matters: if the nurse is looking at search results, silently
 * replacing them with today's list would yank the table out from under her.
 * So the refresh is skipped while the search box has text in it - the saved
 * vitals are in the database either way, and the badge will be correct the next
 * time the list is drawn.
 *
 * Published on window so triage.js can feature-detect it rather than assume it
 * exists.
 * -------------------------------------------------------------------------- */
function refreshTriageSidebar() {
    if ($('#patientSearch').val().trim() !== '') return;
    loadTodayClients();
}
window.refreshTriageSidebar = refreshTriageSidebar;

// Initial load
$(document).ready(function() {
    loadTodayClients();
});
</script>