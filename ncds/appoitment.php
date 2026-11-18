<?php
// appointment.php
// session_start();
// include '../link.php';  // make sure '../link.php' sets up $link (mysqli) correctly
error_reporting(E_ALL);
ini_set('display_errors', 1);


// 1) Fetch all upcoming (status=1, not deleted) appointments for JS filtering
$res = mysqli_query($link, "SELECT 
      client_id, 
      diagnosis, 
      app_date             -- no more `date`, use `app_date`
    FROM appointement
    WHERE status = 1
      AND deleted = 0
");
$allApts = [];
while ($row = mysqli_fetch_assoc($res)) {
    $allApts[] = $row;
}
?>
<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
<script src="https://code.iconify.design/2/2.2.1/iconify.min.js"></script>
<style>
    .card-hover {
        transition: transform .3s, box-shadow .3s;
        cursor: pointer;
    }
    .card-hover:hover {
        transform: translateY(-6px);
        box-shadow: 0 .75rem 1.5rem rgba(0, 0, 0, .15);
    }

    .card-active {
        box-shadow: 0 0 0 .25rem rgba(13, 110, 253, .5) !important;
    }

    .gradient-0 {
        background: linear-gradient(135deg, #6c757d, #5a6268);
        color: #fff;
    }
    .gradient-1 {
        background: linear-gradient(135deg, #4e73df, #224abe);
        color: #fff;
    }
    .gradient-2 {
        background: linear-gradient(135deg, #EA5E22, #EA5E22);
        color: #fff;
    }
    .gradient-3 {
        background: linear-gradient(135deg, #7D8586, #7D8586);
        color: #fff;
    }
    .gradient-4 {
        background: linear-gradient(135deg, #E80707, #E80707);
        color: #fff;
    }

    .icon-xl {
        font-size: 2.25rem;
    }

    .w-20 {
        width: 20%;
    }

    .table-section {
        display: none;
        margin-top: 20px;
    }
</style>

<div class="container-fluid py-4">
    <fieldset class="border p-3 me-4 flex-grow-1 justify-content-end align-items-center">
        <legend class="h5 mb-0">Filter by Month:</legend>
        <p class="text-muted mb-0">Select a month to view appointments </p><br>
        <input type="month" id="monthFilter" class="form-control w-auto" value="<?= date('Y-m') ?>">
    </fieldset>

    <!-- Top Summary Cards (5 cards) -->
    <div class="d-flex mb-5">
        <!-- All Appointments -->
        <div class="w-20 p-2">
            <div id="card-all" class="card gradient-0 card-hover card-active h-100">
                <div class="card-body d-flex align-items-center">
                    <span class="iconify icon-xl me-3" data-icon="mdi:calendar-multiple"></span>
                    <div>
                        <h6 class="mb-1 text-uppercase">All Appointments</h6>
                        <h2 class="fw-bold mb-0"><span id="count-all">0</span></h2>
                        <small id="label-all">--</small>
                    </div>
                </div>
            </div>
        </div>
        <!-- Diabetes -->
        <div class="w-20 p-2">
            <div id="card-diab" class="card gradient-1 card-hover h-100" data-diagnosis="2">
                <div class="card-body d-flex align-items-center">
                    <span class="iconify icon-xl me-3" data-icon="mdi:heart-pulse"></span>
                    <div>
                        <h6 class="mb-1 text-uppercase">Diabetes</h6>
                        <h2 class="fw-bold mb-0"><span id="count-diab">0</span></h2>
                        <small id="label-diab">--</small>
                    </div>
                </div>
            </div>
        </div>
        <!-- Hypertension -->
        <div class="w-20 p-2">
            <div id="card-hyp" class="card gradient-2 card-hover h-100" data-diagnosis="4">
                <div class="card-body d-flex align-items-center">
                    <span class="iconify icon-xl me-3" data-icon="mdi:chart-area"></span>
                    <div>
                        <h6 class="mb-1 text-uppercase">Hypertension</h6>
                        <h2 class="fw-bold mb-0"><span id="count-hyp">0</span></h2>
                        <small id="label-hyp">--</small>
                    </div>
                </div>
            </div>
        </div>
        <!-- Asthma -->
        <div class="w-20 p-2">
            <div id="card-asma" class="card gradient-3 card-hover h-100" data-diagnosis="1">
                <div class="card-body d-flex align-items-center">
                    <span class="iconify icon-xl me-3" data-icon="mdi:stethoscope"></span>
                    <div>
                        <h6 class="mb-1 text-uppercase">Asthma</h6>
                        <h2 class="fw-bold mb-0"><span id="count-asma">0</span></h2>
                        <small id="label-asma">--</small>
                    </div>
                </div>
            </div>
        </div>
        <!-- Heart Failure -->
        <div class="w-20 p-2">
            <div id="card-hf" class="card gradient-4 card-hover h-100" data-diagnosis="3">
                <div class="card-body d-flex align-items-center">
                    <span class="iconify icon-xl me-3" data-icon="mdi:heart-beat"></span>
                    <div>
                        <h6 class="mb-1 text-uppercase">Heart Failure</h6>
                        <h2 class="fw-bold mb-0"><span id="count-hf">0</span></h2>
                        <small id="label-hf">--</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tables -->
    <!-- All -->
    <div id="table-all" class="table-section">
        <?php include './appointments/all-appointment.php'; ?>
    </div>
    <!-- Diabetes -->
    <div id="table-diab" class="table-section">
        <?php include './appointments/diabetes-appointment.php'; ?>
    </div>
    <!-- Hypertension -->
    <div id="table-hyp" class="table-section">
        <?php include './appointments/hypertension-appointment.php'; ?>
    </div>
    <!-- Asthma -->
    <div id="table-asma" class="table-section">
        <?php include './appointments/asthma-appointment.php'; ?>
    </div>
    <!-- Heart Failure -->
    <div id="table-hf" class="table-section">
        <?php include './appointments/hf-appointment.php'; ?>
    </div>
</div><!-- /.container -->

<script>
    // initialize counts & labels
    const allApts = <?= json_encode($allApts) ?>;

    // get the YYYY-MM string from the <input type="month">
    function getYM() {
        return document.getElementById('monthFilter').value;
    }

    // count unique client_ids by diagnosis for the selected month
    function countFor(code) {
        const [y, m] = getYM().split('-').map(x => +x);
        const s = new Set();
        allApts.forEach(a => {
            // NOTE: we changed a.date → a.app_date
            const d = new Date(a.app_date);
            if (
                d.getFullYear() === y &&
                d.getMonth() + 1 === m &&
                (code === 'all' || a.diagnosis == code)
            ) {
                s.add(a.client_id);
            }
        });
        return s.size;
    }

    function updateCards() {
        const mapping = [
            ['all', 'all', 'count-all', 'label-all', 'All'],
            ['diab', 2, 'count-diab', 'label-diab', 'Diabetes'],
            ['hyp', 4, 'count-hyp', 'label-hyp', 'Hypertension'],
            ['asma', 1, 'count-asma', 'label-asma', 'Asthma'],
            ['hf', 3, 'count-hf', 'label-hf', 'Heart Failure'],
        ];
        const [y, m] = getYM().split('-').map(x => +x);
        // Display “Month Year” in the small label
        const ymText = new Date(y, m - 1, 1).toLocaleString('default', {
            month: 'long',
            year: 'numeric'
        });
        mapping.forEach(([_, code, cntId, lblId, title]) => {
            document.getElementById(cntId).textContent = countFor(code);
            document.getElementById(lblId).textContent = ymText;
        });
    }

    document.getElementById('monthFilter').addEventListener('change', updateCards);
    updateCards();

    // card click & show tables
    const cards = ['all', 'diab', 'hyp', 'asma', 'hf'];
    cards.forEach(key => {
        document.getElementById(`card-${key}`).addEventListener('click', () => {
            cards.forEach(k => {
                document.getElementById(`card-${k}`).classList.toggle('card-active', k === key);
                document.getElementById(`table-${k}`).style.display = (k === key ? 'block' : 'none');
            });
        });
    });
    // show “all” by default
    cards.forEach(k => {
        document.getElementById(`table-${k}`).style.display = (k === 'all' ? 'block' : 'none');
    });
</script>
