<?php
// HIV Care Patient Registration - Medisoft-style with modern UI
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../link.php';

if (empty($_SESSION['name'])) {
    header("Location: /hie/medisoft/login.php");
    exit;
}

// Get data from Medisoft
$insurances = $link->query("SELECT id, insurance FROM insurances");
$services = $link->query("SELECT id, service FROM services");
$stations = $link->query("SELECT sector_id, sector FROM sectors_client");
$sections = $link->query("SELECT fosaid FROM address");
$section = $sections ? ($sections->fetch_assoc() ?: []) : [];

$user = $_SESSION['user_id'] ?? '';
$sectionFosa = $section['fosaid'] ?? '';

// BASE URL calculation
$doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$dir = realpath(__DIR__);
if ($doc && $dir && strpos($dir, $doc) === 0) {
    $rel = str_replace(DIRECTORY_SEPARATOR, '/', substr($dir, strlen($doc)));
    $PHP_BASE = rtrim($rel, '/') . '/';
    if ($PHP_BASE === '//' || $PHP_BASE === '') $PHP_BASE = '/';
} else {
    $dirFromScript = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
    $PHP_BASE = ($dirFromScript === '' || $dirFromScript === '.') ? '/' : $dirFromScript . '/';
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : ($_SERVER['REQUEST_SCHEME'] ?? 'http');
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$ORIGIN = $scheme . '://' . $host;
$ROOT = $ORIGIN . (substr($PHP_BASE, 0, 1) === '/' ? $PHP_BASE : ('/' . $PHP_BASE));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HIV Care - Register New Patient</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #667eea;
            --primary-dark: #764ba2;
            --success: #198754;
            --danger: #dc3545;
            --warning: #ffc107;
            --light: #f8f9fa;
            --dark: #343a40;
        }
        body { 
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%); 
            min-height: 100vh;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        .registration-container { 
            max-width: 1200px; 
            margin: 30px auto; 
            padding: 0 20px;
        }
        .form-card { 
            background: white; 
            border-radius: 20px; 
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .form-header { 
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); 
            color: white; 
            padding: 25px 30px;
        }
        .form-header h2 { margin: 0; font-weight: 600; }
        .form-header p { margin: 5px 0 0; opacity: 0.9; }
        .form-body { 
            padding: 30px; 
            background: #f8f9fa;
        }
        .form-section { 
            background: white; 
            border-radius: 15px; 
            padding: 25px; 
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .form-section-title { 
            font-weight: 600; 
            color: var(--dark); 
            margin-bottom: 20px; 
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary);
        }
        .form-label { 
            font-weight: 500; 
            color: var(--dark); 
            margin-bottom: 6px;
        }
        .form-control, .form-select { 
            border: 2px solid #e2e8f0; 
            border-radius: 8px; 
            padding: 10px 15px;
            transition: all 0.3s;
        }
        .form-control:focus, .form-select:focus { 
            border-color: var(--primary); 
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        .btn-primary { 
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); 
            border: none; 
            border-radius: 10px; 
            padding: 12px 30px; 
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-primary:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        .btn-secondary { 
            border-radius: 10px; 
            padding: 12px 30px; 
            font-weight: 600;
        }
        .btn-outline-primary { 
            border: 2px solid var(--primary); 
            color: var(--primary); 
            border-radius: 8px;
            font-weight: 500;
        }
        .btn-outline-primary:hover { 
            background: var(--primary); 
            color: white;
        }
        .btn-outline-success { 
            border: 2px solid var(--success); 
            color: var(--success); 
            border-radius: 8px;
            font-weight: 500;
        }
        .lookup-status { 
            font-size: 12px; 
            margin-left: 8px; 
            font-weight: 500;
        }
        .lookup-loading { color: var(--warning); }
        .lookup-success { color: var(--success); }
        .lookup-error { color: var(--danger); }
        .lookup-pending { color: #6c757d; }
        .hidden { display: none !important; }
        .input-group-text { 
            background: var(--light); 
            border: 2px solid #e2e8f0;
        }
        .form-check-input:checked { 
            background-color: var(--primary); 
            border-color: var(--primary);
        }
        .status-box {
            padding: 12px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .status-box.success { background: #d4edda; color: #155724; }
        .status-box.error { background: #f8d7da; color: #721c24; }
        .status-box.warning { background: #fff3cd; color: #856404; }
    </style>
</head>
<body>
    <div class="registration-container">
        <div class="form-card">
            <div class="form-header">
                <h2><i class="bi bi-person-plus"></i> HIV Care - Register New Patient</h2>
                <p>Register a new patient with HIE integration for UPID generation</p>
            </div>
            <div class="form-body">
                <form id="patientForm" method="POST" action="/hie/medisoft/app/controllers/PatientController.php" class="needs-validation" novalidate>
                    <!-- Hidden fields -->
                    <input type="hidden" id="scheme" value="">
                    <input type="hidden" id="fosa" value="<?= htmlspecialchars($sectionFosa); ?>">
                    <input type="hidden" id="section" name="section" value="<?= htmlspecialchars($sectionFosa); ?>">
                    <input type="hidden" id="user_id" name="user_id" value="<?= htmlspecialchars($user); ?>">
                    <input type="hidden" id="date" name="date" value="<?= date('Y-m-d') ?>">

                    <!-- Insurance Section -->
                    <div class="form-section">
                        <h4 class="form-section-title">Insurance Information</h4>
                        <div class="row">
                            <div class="col-md-4">
                                <label class="form-label">Insurance *</label>
                                <select id="insurance" class="form-select controlled" required>
                                    <option value="">-- Select Insurance --</option>
                                    <option>musa</option>
                                    <option>rssb</option>
                                    <option>mmi</option>
                                    <option>prive</option>
                                    <option>sanlam</option>
                                    <option>radiant</option>
                                    <option>eden care</option>
                                    <option>ubf</option>
                                    <option>MIS.UR</option>
                                    <option>prime</option>
                                    <option>indigent</option>
                                    <option>ALIGHT/UNHCR</option>
                                    <option>prisoner</option>
                                </select>
                                <div class="invalid-feedback">Insurance is required.</div>
                            </div>
                            <div class="col-md-4 hidden" id="identifierWrapper">
                                <label class="form-label">Identifier</label>
                                <input type="text" id="identifier" name="identifier" class="form-control controlled" placeholder="Enter identifier">
                                <div class="invalid-feedback">Identifier is required.</div>
                            </div>
                            <div class="col-md-4 hidden" id="membersWrapper">
                                <label class="form-label">Select Member</label>
                                <select id="members" class="form-select">
                                    <option value="">-- Select Member --</option>
                                </select>
                            </div>
                        </div>
                        <div class="status-box hidden" id="statusBox"></div>
                    </div>

                    <!-- Document & Personal Information -->
                    <div class="form-section">
                        <h4 class="form-section-title">Document & Personal Information</h4>
                        <div class="row">
                            <div class="col-md-3">
                                <label class="form-label">Document Type *</label>
                                <select id="documentType" name="documentType" class="form-select controlled" required disabled>
                                    <option value="">-- Select Document Type --</option>
                                    <option value="NID">National ID (NIDA)</option>
                                    <option value="UPI">UPID</option>
                                    <option value="TEMPID">Unknown/Temp ID</option>
                                </select>
                                <div class="invalid-feedback">Document type is required.</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">NIDA *</label>
                                <input type="text" id="nida" name="nida" class="form-control controlled" required disabled maxlength="16" inputmode="numeric" placeholder="16-digit National ID">
                                <div class="invalid-feedback">NIDA must contain exactly 16 digits.</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">UPID</label>
                                <input type="text" id="upid" name="upid" class="form-control controlled" required disabled placeholder="From HIE lookup">
                                <div class="invalid-feedback">UPID is required.</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">&nbsp;</label>
                                <button type="button" id="lookupBtn" class="btn btn-outline-primary form-control">
                                    <span id="lookupStatus" class="lookup-status lookup-pending">Lookup HIE</span>
                                </button>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-12 hidden" id="medisoftMatchAlert">
                                <div class="alert alert-warning d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>Client already exists in Medisoft!</strong><br>
                                        Medisoft ID: <span id="matchMediId"></span> | 
                                        UPID: <span id="matchUpid"></span> | 
                                        National ID: <span id="matchNid"></span>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-warning" id="proceedMatchBtn">Proceed to Service Orientation</button>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-2">
                                <label class="form-label">Day of Birth *</label>
                                <input type="text" id="dob_day" name="dob_day" class="form-control controlled" required disabled placeholder="DD">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Month of Birth *</label>
                                <input type="text" id="dob_month" name="dob_month" class="form-control controlled" required disabled placeholder="MM">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Year of Birth *</label>
                                <input type="text" id="dob_year" name="dob_year" class="form-control controlled" required disabled placeholder="YYYY">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Family Name *</label>
                                <input type="text" id="familyName" name="familyName" class="form-control controlled" required disabled placeholder="Surname">
                                <div class="invalid-feedback">Family name is required.</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Given Name *</label>
                                <input type="text" id="givenName" name="givenName" class="form-control controlled" required disabled placeholder="Postname">
                                <div class="invalid-feedback">Given name is required.</div>
                            </div>
                        </div>
                    </div>

                    <!-- Insurance Details -->
                    <div class="form-section">
                        <h4 class="form-section-title">Insurance Details</h4>
                        <div class="row">
                            <div class="col-md-4">
                                <label class="form-label">Insurance Number *</label>
                                <input type="text" id="insuranceNumber" name="insuranceNumber" class="form-control controlled" required disabled placeholder="Card Number">
                                <div class="invalid-feedback">Insurance number is required.</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Percentage</label>
                                <select id="percentage" name="percentage" class="form-select controlled" required disabled>
                                    <option value="">-- Select --</option>
                                </select>
                                <div class="invalid-feedback">Percentage is required.</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">&nbsp;</label>
                                <button type="button" id="eligibilityBtn" class="btn btn-outline-success form-control">Check Eligibility</button>
                            </div>
                        </div>
                        <div class="row mt-3 insurance-extra hidden">
                            <div class="col-md-4">
                                <label class="form-label">Serie</label>
                                <input type="text" id="serie" name="serie" class="form-control controlled" disabled>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Adherent Name</label>
                                <input type="text" id="adherent" name="adherent" class="form-control controlled" disabled>
                            </div>
                            <div class="col-md-4 rssb-only hidden">
                                <label class="form-label">Departement</label>
                                <input type="text" id="departement" name="departement" class="form-control controlled" disabled>
                            </div>
                        </div>
                    </div>

                    <!-- Location -->
                    <div class="form-section">
                        <h4 class="form-section-title">Location</h4>
                        <div class="row">
                            <div class="col-md-3">
                                <label class="form-label">District</label>
                                <select id="district" name="district" class="form-select controlled" disabled>
                                    <option value="">-- Select District --</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Sector</label>
                                <select id="sector" name="sector" class="form-select controlled" disabled>
                                    <option value="">-- Select Sector --</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Cell</label>
                                <select id="cell" name="cell" class="form-select controlled" disabled>
                                    <option value="">-- Select Cell --</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Village</label>
                                <select id="village" name="village" class="form-select controlled" disabled>
                                    <option value="">-- Select Village --</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Personal Details -->
                    <div class="form-section">
                        <h4 class="form-section-title">Personal Details</h4>
                        <div class="row">
                            <div class="col-md-3">
                                <label class="form-label">Sex *</label>
                                <select id="sex" name="sex" class="form-select controlled" required disabled>
                                    <option value="">-- Select Sex --</option>
                                    <option>Male</option>
                                    <option>Female</option>
                                </select>
                                <div class="invalid-feedback">Sex is required.</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Phone *</label>
                                <input type="tel" id="phone" name="phone" class="form-control controlled" required disabled placeholder="07...">
                                <div class="invalid-feedback">Phone is required.</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Marital Status</label>
                                <select id="marital" name="marital" class="form-select controlled" disabled>
                                    <option value="">-- Select --</option>
                                    <option>Single</option>
                                    <option>Married</option>
                                    <option>Divorced</option>
                                    <option>Widowed</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Service *</label>
                                <select id="service_id" name="service_id" class="form-select controlled" required disabled>
                                    <option value="">-- Select Service --</option>
                                </select>
                                <div class="invalid-feedback">Service is required.</div>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-3">
                                <label class="form-label">Father Name</label>
                                <input type="text" id="fatherName" name="fatherName" class="form-control controlled" disabled>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Mother Name</label>
                                <input type="text" id="motherName" name="motherName" class="form-control controlled" disabled>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Guardian Name</label>
                                <input type="text" id="guardianName" name="guardianName" class="form-control controlled" disabled>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Spouse Name</label>
                                <input type="text" id="spouse" name="spouse" class="form-control controlled" disabled>
                            </div>
                        </div>
                    </div>

                    <!-- HIV-specific -->
                    <div class="form-section">
                        <h4 class="form-section-title">HIV Care Specific</h4>
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">Treatment Supporter</label>
                                <input type="text" id="treatmentSupporter" name="treatmentSupporter" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Entry Point</label>
                                <select id="entryPoint" name="entryPoint" class="form-select">
                                    <option value="HIV Testing & Counselling">HIV Testing & Counselling</option>
                                    <option value="PMTCT">PMTCT</option>
                                    <option value="VMMC">VMMC</option>
                                    <option value="TB Screening">TB Screening</option>
                                    <option value="Key Population">Key Population</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info">
                        <strong>Note:</strong> This will register the patient in Medisoft and create an HIV Care record. The patient will be available in both systems.
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Register Patient</button>
                        <button type="button" id="cancelBtn" class="btn btn-secondary">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        window.API = {
            citizenLookup: '<?= $ROOT ?>hivcare/api/citizen-lookup.php',
            eligibility: '<?= $ROOT ?>app/api/insurance_eligibility.php',
            getServices: '<?= $ROOT ?>app/api/get_services.php',
            ROOT: '<?= $ROOT ?>'
        };

        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('patientForm');
            const lookupBtn = document.getElementById('lookupBtn');
            const eligibilityBtn = document.getElementById('eligibilityBtn');
            const cancelBtn = document.getElementById('cancelBtn');
            const documentType = document.getElementById('documentType');
            const insurance = document.getElementById('insurance');
            const nida = document.getElementById('nida');
            const upid = document.getElementById('upid');
            const familyName = document.getElementById('familyName');
            const givenName = document.getElementById('givenName');
            const sex = document.getElementById('sex');
            const dob_day = document.getElementById('dob_day');
            const dob_month = document.getElementById('dob_month');
            const dob_year = document.getElementById('dob_year');
            const phone = document.getElementById('phone');
            const marital = document.getElementById('marital');
            const district = document.getElementById('district');
            const sector = document.getElementById('sector');
            const cell = document.getElementById('cell');
            const village = document.getElementById('village');
            const insuranceNumber = document.getElementById('insuranceNumber');
            const percentage = document.getElementById('percentage');
            const service_id = document.getElementById('service_id');
            const entryPoint = document.getElementById('entryPoint');
            const identifierWrapper = document.getElementById('identifierWrapper');
            const identifier = document.getElementById('identifier');
            const membersWrapper = document.getElementById('membersWrapper');
            const members = document.getElementById('members');
            const statusBox = document.getElementById('statusBox');
            const controlled = document.querySelectorAll('.controlled');

            // Cancel button
            cancelBtn.addEventListener('click', function() {
                window.location.href = '/hie/medisoft/hivcare/';
            });

            // Enable fields when insurance is selected
            insurance.addEventListener('change', function() {
                const ins = this.value;
                enableControlledFields();
                
                // Show/hide insurance-specific fields
                identifierWrapper.classList.add('hidden');
                membersWrapper.classList.add('hidden');
                document.querySelectorAll('.musa-only').forEach(el => el.classList.add('hidden'));
                document.querySelectorAll('.rssb-only').forEach(el => el.classList.add('hidden'));
                document.querySelectorAll('.prisoner-only').forEach(el => el.classList.add('hidden'));
                document.querySelectorAll('.insurance-extra').forEach(el => el.classList.add('hidden'));

                if (ins === 'musa') {
                    identifierWrapper.classList.remove('hidden');
                    membersWrapper.classList.remove('hidden');
                    document.querySelectorAll('.musa-only').forEach(el => el.classList.remove('hidden'));
                } else if (ins === 'rssb') {
                    document.querySelectorAll('.rssb-only').forEach(el => el.classList.remove('hidden'));
                } else if (ins === 'prisoner') {
                    document.querySelectorAll('.prisoner-only').forEach(el => el.classList.remove('hidden'));
                } else {
                    document.querySelectorAll('.insurance-extra').forEach(el => el.classList.remove('hidden'));
                }

                loadPercentages(ins);
            });

            // Enable fields when document type is selected
            documentType.addEventListener('change', function() {
                enableControlledFields();
                if (this.value === 'TEMPID') {
                    generateTempId();
                }
            });

            function enableControlledFields() {
                controlled.forEach(el => {
                    el.disabled = false;
                });
            }

            function generateTempId() {
                const fosaInput = document.getElementById('fosa');
                const fosaValue = fosaInput ? fosaInput.value : "0000";
                const YYMMDD = new Date().toISOString().slice(2, 10).replace(/-/g, "");
                const randomPart = Math.floor(Math.random() * 10000).toString().padStart(4, "0");
                const tempId = `${YYMMDD}-${fosaValue}-${randomPart}`;
                nida.value = tempId;
                upid.value = tempId;
            }

            // HIE Lookup with Local Medisoft Check
            lookupBtn.addEventListener('click', function() {
                const docType = documentType.value;
                const docNum = nida.value.trim() || upid.value.trim();
                const ins = insurance.value;

                if (!docType || !docNum) {
                    alert('Please select document type and enter document number');
                    return;
                }

                if (!ins) {
                    alert('Please select insurance first to check Medisoft records.');
                    return;
                }

                document.getElementById('medisoftMatchAlert').classList.add('hidden');

                const statusEl = document.getElementById('lookupStatus');
                statusEl.textContent = 'Checking local...';
                statusEl.className = 'lookup-status lookup-loading';

                // Check Medisoft clients first
                fetch(window.API.ROOT + 'app/api/patients/patient_search_api.php?insurance=' + encodeURIComponent(ins) + '&keyword=' + encodeURIComponent(docNum), {
                    credentials: 'same-origin'
                })
                .then(r => r.json())
                .then(res => {
                    if (res.status === 'success' && res.data && res.data.length > 0) {
                        // Match found in Medisoft!
                        const match = res.data[0];
                        document.getElementById('matchMediId').textContent = match.patient_id || 'N/A';
                        document.getElementById('matchUpid').textContent = match.upid || 'N/A';
                        document.getElementById('matchNid').textContent = match.nida || 'N/A';
                        document.getElementById('medisoftMatchAlert').classList.remove('hidden');
                        
                        statusEl.textContent = 'Found in Medisoft';
                        statusEl.className = 'lookup-status lookup-success';
                        
                        // Auto-fill from local match
                        upid.value = match.upid || '';
                        if (match.family_name || match.famille) familyName.value = match.family_name || match.famille || '';
                        if (match.given_name || match.beneficiary) givenName.value = match.given_name || match.beneficiary || '';
                        if (match.sex === 'M' || match.sex === 1) sex.value = 'Male';
                        else if (match.sex === 'F' || match.sex === 2) sex.value = 'Female';
                        
                        // Age to DOB approx if exact dob is missing
                        if (match.birth_date && match.birth_date.includes('-')) {
                            const [y, m, d] = match.birth_date.split('-');
                            dob_year.value = y; dob_month.value = m; dob_day.value = d;
                        }
                    } else {
                        // Not found locally, proceed to HIE
                        statusEl.textContent = 'Looking up HIE...';
                        doHieLookup(docType, docNum);
                    }
                })
                .catch(err => {
                    console.error('Local search error:', err);
                    statusEl.textContent = 'Looking up HIE...';
                    doHieLookup(docType, docNum);
                });
            });

            document.getElementById('proceedMatchBtn').addEventListener('click', function() {
                // Focus on service orientation
                document.getElementById('medisoftMatchAlert').classList.add('hidden');
                entryPoint.focus();
            });

            function doHieLookup(docType, docNum) {
                const statusEl = document.getElementById('lookupStatus');
                fetch(window.API.citizenLookup + '?document_number=' + encodeURIComponent(docNum) + '&document_type=' + encodeURIComponent(docType), {
                    credentials: 'same-origin'
                })
                .then(r => r.json())
                .then(res => {
                    if (res.ok && res.data) {
                        const d = res.data;

                        // ---- UPID: use registry value OR generate locally ----
                        if (d.upid) {
                            upid.value = d.upid;
                        } else {
                            // HIE did not return a UPI → generate one with the
                            // same YYMMDD-FOSA-RANDOM format used for all insurances
                            const fosaInput = document.getElementById('fosa');
                            const fosaValue = (fosaInput && fosaInput.value) ? fosaInput.value : '<?= $sectionFosa ?>';
                            const YYMMDD = new Date().toISOString().slice(2, 10).replace(/-/g, '');
                            const rnd = Math.floor(Math.random() * 10000).toString().padStart(4, '0');
                            upid.value = YYMMDD + '-' + fosaValue + '-' + rnd;
                        }

                        // ---- NID: set from HIE if not already filled ----
                        if (d.document_number && !nida.value) {
                            nida.value = d.document_number;
                        }

                        // ---- Name ----
                        if (d.surname)    familyName.value = d.surname;
                        if (d.post_names) givenName.value  = d.post_names;

                        // ---- Sex ----
                        if (d.sex) {
                            // HIE returns 'Male'/'Female' or 'M'/'F'
                            const sexMap = { male: 'Male', female: 'Female', m: 'Male', f: 'Female' };
                            sex.value = sexMap[(d.sex || '').toLowerCase()] || d.sex;
                        }

                        // ---- Date of birth ----
                        if (d.date_of_birth) {
                            // date_of_birth normalised to YYYY-MM-DD by citizen-lookup.php
                            const parts = d.date_of_birth.split('-');
                            if (parts.length === 3) {
                                dob_year.value  = parts[0];
                                dob_month.value = parts[1];
                                dob_day.value   = parts[2];
                            }
                        }

                        // ---- Address ----
                        if (d.district) loadDistricts(d.district, d.sector || '', d.cell || '');

                        // ---- Phone (if returned) ----
                        if (d.phone && phone && !phone.value) phone.value = d.phone;

                        statusEl.textContent = 'Found in HIE ✓';
                        statusEl.className = 'lookup-status lookup-success';
                    } else {
                        statusEl.textContent = 'Not found in HIE';
                        statusEl.className = 'lookup-status lookup-error';
                    }
                })
                .catch(err => {
                    console.error('Lookup error:', err);
                    statusEl.textContent = 'HIE Error';
                    statusEl.className = 'lookup-status lookup-error';
                });
            }

            // Insurance Eligibility Check
            eligibilityBtn.addEventListener('click', function() {
                const ins = insurance.value;
                const insNum = insuranceNumber.value.trim();
                const fosaid = '<?= $sectionFosa ?>';

                if (!ins || !insNum) {
                    alert('Please select insurance and enter insurance number');
                    return;
                }

                fetch(window.API.eligibility, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({ 
                        insuranceType: ins, 
                        identifier: insNum,
                        fosaid: fosaid
                    })
                })
                .then(r => r.json())
                .then(res => {
                    if (res.ok || res.eligible !== undefined) {
                        alert('Insurance eligibility: ' + (res.eligible ? 'ELIGIBLE' : 'NOT ELIGIBLE'));
                    } else {
                        alert('Error checking eligibility: ' + (res.error || res.message || 'Unknown error'));
                    }
                })
                .catch(err => {
                    console.error('Eligibility error:', err);
                    alert('Error checking eligibility');
                });
            });

            // Load districts and setup cascading
            function loadDistricts(selectedDistrict, selectedSector, selectedCell) {
                fetch(window.API.ROOT + 'insurances/php/fetch_districts.php', { credentials: 'same-origin' })
                .then(r => r.json())
                .then(data => {
                    if (!data.error) {
                        district.innerHTML = '<option value="">-- Select District --</option>';
                        data.forEach(d => {
                            const opt = document.createElement('option');
                            opt.value = d.district_id;
                            opt.textContent = d.district;
                            if (d.district === selectedDistrict || d.district_id == selectedDistrict) opt.selected = true;
                            district.appendChild(opt);
                        });
                        if (selectedDistrict) district.dispatchEvent(new Event('change'));
                    }
                })
                .catch(err => console.error('Error loading districts:', err));
            }

            district.addEventListener("change", () => {
                const districtId = district.value;
                sector.innerHTML = '<option value="">-- Select Sector --</option>';
                cell.innerHTML = '<option value="">-- Select Cell --</option>';
                village.innerHTML = '<option value="">-- Select Village --</option>';
                
                fetch(window.API.ROOT + `insurances/php/fetch_sectors.php?district_id=${districtId}`)
                    .then(r => r.json())
                    .then(data => {
                        if (!data.error) {
                            data.forEach(s => {
                                const opt = document.createElement('option');
                                opt.value = s.sector_id;
                                opt.textContent = s.sector;
                                sector.appendChild(opt);
                            });
                        }
                    })
                    .catch(err => console.error("Error fetching sectors:", err));
            });

            sector.addEventListener("change", () => {
                const sectorId = sector.value;
                cell.innerHTML = '<option value="">-- Select Cell --</option>';
                village.innerHTML = '<option value="">-- Select Village --</option>';
                
                fetch(window.API.ROOT + `insurances/php/fetch_cells.php?sector_id=${sectorId}`)
                    .then(r => r.json())
                    .then(data => {
                        if (!data.error) {
                            data.forEach(c => {
                                const opt = document.createElement('option');
                                opt.value = c.cell_id;
                                opt.textContent = c.cell;
                                cell.appendChild(opt);
                            });
                        }
                    })
                    .catch(err => console.error("Error fetching cells:", err));
            });

            cell.addEventListener("change", () => {
                const cellId = cell.value;
                village.innerHTML = '<option value="">-- Select Village --</option>';
                
                fetch(window.API.ROOT + `insurances/php/fetch_villages.php?cell_id=${cellId}`)
                    .then(r => r.json())
                    .then(data => {
                        if (!data.error) {
                            data.forEach(v => {
                                const opt = document.createElement('option');
                                opt.value = v.village_id;
                                opt.textContent = v.village;
                                village.appendChild(opt);
                            });
                        }
                    })
                    .catch(err => console.error("Error fetching villages:", err));
            });

            // Load percentages
            function loadPercentages(insurance) {
                fetch(window.API.ROOT + 'app/api/get_percentages.php?insurance=' + encodeURIComponent(insurance), { credentials: 'same-origin' })
                .then(r => r.json())
                .then(res => {
                    if (res.ok && res.percentages) {
                        percentage.innerHTML = '<option value="">-- Select --</option>';
                        res.percentages.forEach(p => {
                            const opt = document.createElement('option');
                            opt.value = p;
                            opt.textContent = p;
                            percentage.appendChild(opt);
                        });
                    }
                })
                .catch(err => console.error('Error loading percentages:', err));
            }

            // Load services
            fetch(window.API.getServices, { credentials: 'same-origin' })
                .then(r => r.json())
                .then(res => {
                    if (res.status === 'success' && res.data) {
                        service_id.innerHTML = '<option value="">-- Select Service --</option>';
                        res.data.forEach(s => {
                            const opt = document.createElement('option');
                            opt.value = s.id;
                            opt.textContent = s.service;
                            service_id.appendChild(opt);
                        });
                    }
                })
                .catch(err => console.error('Error loading services:', err));

            // Form validation
            form.addEventListener('submit', function(e) {
                if (!form.checkValidity()) {
                    e.preventDefault();
                    e.stopPropagation();
                    form.classList.add('was-validated');
                }
            }, false);

            // Load initial districts
            loadDistricts();
        });
    </script>
</body>
</html>
