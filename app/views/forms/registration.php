<?php
require __DIR__ . '/../register/manage_adress.php';
?>
<div class="card shadow-sm">
    <div class="card-header fw-bold">
        Patient & Insurance Information
    </div>

    <div class="card-body" style="background-color: #D6E4FF;">
        <div class="row">
            <div class="col-md-6 bg-light p-4 rounded">
                <form id="patientForm" method="POST" action="app/controllers/PatientController.php" class="row g-3 needs-validation" novalidate>

                    <!-- ================= INSURANCE ================= -->
                    <div class="col-md-4">
                        <label class="form-label">Insurance</label>
                        <select id="insurance" class="form-select border border-secondary" required>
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
                            <option>GBV</option>
                        </select>
                        <div class="invalid-feedback">Insurance is required.</div>
                    </div>

                    <!-- Identifier (only for MUSA) -->
                    <div class="col-md-4 mb-3 d-none" id="identifierWrapper">
                        <label class="form-label" id="identifierLabel"> Identifier </label>
                        <input type="text" id="identifier" name="identifier" class="form-control border border-secondary controlled" placeholder="Enter identifier" disabled>
                        <div class="invalid-feedback">Head of Household / Card ID RSSB is required.</div>
                    </div>


                    <!-- Hidden scheme -->
                    <?php
                    $users          = $users          ?? '';
                    $sectionFosa    = $section['fosaid'] ?? '';
                    ?>
                    <input type="hidden" id="scheme" value="">
                    <input type="hidden" id="fosa" value="<?= htmlspecialchars($sectionFosa); ?>">
                    <input type="hidden" id="section" name="section" value="<?= htmlspecialchars($sectionFosa); ?>">
                    <input type="hidden" id="user_id" name="user_id" value="<?= htmlspecialchars($users); ?>">

                    <!-- Members dropdown -->
                    <div class="col-md-4 mb-3 d-none" id="membersWrapper">
                        <label class="form-label">Select Member</label>
                        <select id="members" class="form-select border border-secondary">
                            <option value="">-- Select Member --</option>
                        </select>
                    </div>

                    <!-- Status -->
                    <div id="statusBox" class="alert d-none"></div>

                    <!-- ================= DOCUMENT TYPE ================= -->
                    <div class="col-md-4">
                        <label class="form-label">Document Type</label>
                        <select id="documentType" name="documentType" class="form-select border border-secondary controlled" required disabled>
                            <option value="">-- Select Document Type --</option>
                            <option value="NID">NIDA</option>
                            <option value="UPI">UPID</option>
                            <option value="TEMPID">Unknown</option>
                        </select>
                        <div class="invalid-feedback">Document type is required.</div>
                    </div>

                    <!-- ================= NIDA ================= -->
                    <div class="col-md-4">
                        <label for="nida" class="form-label">NIDA</label>
                        <input type="text" id="nida" name="nida" class="form-control border border-secondary" required disabled minlength="16" inputmode="numeric" oninput="this.value = this.value.replace(/\D/g, '')" placeholder="16-digit National ID">
                        <div class="invalid-feedback">
                            NIDA must contain exactly 16 numeric digits.
                        </div>
                    </div>

                    <!-- ================= UPID ================= -->
                    <div class="col-md-4">
                        <label class="form-label">UPID</label>
                        <input type="text" id="upid" name="upid" class="form-control border border-secondary" required disabled>
                        <div class="invalid-feedback">UPID is required.</div>
                    </div>

                    <!-- ================= CBHI NIDA ================= -->
                    <div class="col-md-3 musa-only d-none">
                        <label for="cbhi_nida" class="form-label">CBHI NIDA</label>
                        <input type="text" id="cbhi_nida" name="cbhi_nida" class="form-control border border-secondary controlled" required disabled minlength="16" inputmode="numeric" oninput="this.value = this.value.replace(/\D/g, '')" placeholder="16-digit National ID" readonly>
                        <div class="invalid-feedback">
                            NIDA must contain exactly 16 numeric digits.
                        </div>
                    </div>

                    <!-- ================= DATE ================= -->
                    <div class="col-md-3">
                        <label class="form-label">Date</label>
                        <input type="date" id="date" name="date" value="<?= date('Y-m-d') ?>" class="form-control border border-secondary controlled" required disabled>
                        <div class="invalid-feedback">Date is required.</div>
                    </div>


                    <!-- ================= DOB ================= -->
                    <div class="col-md-2">
                        <label class="form-label">Day of Birth</label>
                        <input type="text" id="dob_day" name="dob_day" class="form-control border border-secondary controlled" required disabled>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Month of Birth</label>
                        <input type="text" id="dob_month" name="dob_month" class="form-control border border-secondary controlled" required disabled>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Year of Birth</label>
                        <input type="text" id="dob_year" name="dob_year" class="form-control border border-secondary controlled" required disabled>
                    </div>

                    <!-- ================= FAMILY NAME ================= -->
                    <div class="col-md-4">
                        <label class="form-label">Family Name / Surname</label>
                        <input type="text" id="familyName" name="familyName" class="form-control border border-secondary controlled" required disabled>
                        <div class="invalid-feedback">Family name is required.</div>
                    </div>

                    <!-- ================= GIVEN NAME ================= -->
                    <div class="col-md-4">
                        <label class="form-label">Given Name / Postname</label>
                        <input type="text" id="givenName" name="givenName" class="form-control border border-secondary controlled" required disabled>
                        <div class="invalid-feedback">Given name is required.</div>
                    </div>

                    <!-- ================= BENEFICIARY ================= -->
                    <div class="col-md-4">
                        <label class="form-label">Beneficiary</label>
                        <input type="text" id="beneficiary" name="beneficiary" class="form-control border border-secondary controlled" readonly disabled>
                    </div>

                    <!-- ================= CHEF HOUSEHOLD NAME ================= -->
                    <div class="col-md-4 musa-only d-none">
                        <label class="form-label">Chef of Household</label>
                        <input type="text" id="chefHouseholdName" name="chefHouseholdName" class="form-control border border-secondary controlled" disabled>
                        <div class="invalid-feedback">Chef of Household is required.</div>
                    </div>

                    <!-- ================= Zone ================= -->
                    <div class="col-md-3 musa-only d-none">
                        <label class="form-label">Zone</label>
                        <select id="zone" name="zone" class="form-control border border-secondary controlled flex-fill">
                            <option value="">Select a Zone</option>
                            <option value="Z">Zone</option>
                            <option value="HZ">Hors Zone</option>
                            <option value="HD">Hors District</option>
                        </select>
                        <div class="invalid-feedback">Zone is required.</div>
                    </div>

                    <!-- ================= DISABLED / PRISONER (MUSA: checkbox yes/no for both) ================= -->
                    <div class="col-md-3 musa-only d-none">
                        <label class="form-label">Disabled / Prisoner</label>
                        <div class="form-check">
                            <input class="form-check-input controlled border border-secondary" type="checkbox" id="disability" name="disability" value="1" disabled>
                            <label class="form-check-label" for="disability">Disability</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input controlled border border-secondary" type="checkbox" id="prisoner" name="prisoner" value="1" disabled>
                            <label class="form-check-label" for="prisoner">Prisoner</label>
                        </div>
                    </div>

                    <!-- ================= LOCATION ================= -->
                    <?php location(); ?>

                    <!-- ================= SEX ================= -->
                    <div class="col-md-3">
                        <label class="form-label">Sex / Gender</label>
                        <select id="sex" name="sex" class="form-select border border-secondary controlled" required disabled>
                            <option value="">-- Select --</option>
                            <option>Male</option>
                            <option>Female</option>
                        </select>
                        <div class="invalid-feedback">Please select gender.</div>
                    </div>

                    <!-- ================= PHONE ================= -->
                    <div class="col-md-3">
                        <label class="form-label">Phone</label>
                        <input type="tel" id="phone" name="phone" class="form-control border border-secondary controlled" required disabled>
                        <div class="invalid-feedback">Phone number is required.</div>
                    </div>

                    <!-- ================= PERCENTAGE ================= -->
                    <div class="col-md-4">
                        <label id="percentageLabel" class="form-label">Percentage</label>
                        <select id="percentage" name="percentage" class="form-select border border-secondary controlled" required disabled>
                            <option value="">-- Select --</option>
                        </select>
                        <div class="invalid-feedback">Percentage is required.</div>
                    </div>

                    <!-- ================= STATION ================= -->
                    <div class="col-md-4 prisoner-only d-none">
                        <label class="form-label">Station Police</label>
                        <select id="station" name="station" class="form-control border border-secondary controlled" disabled>
                            <option value="">Select Station</option>
                            <?php foreach ($stations as $p): ?>
                                <option value="<?= (int)$p['sector_id']; ?>"><?= htmlspecialchars($p['sector']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Station is required.</div>
                    </div>

                    <!-- ================= SERVICE ================= -->
                    <div class="col-md-4">
                        <label class="form-label">Service</label>
                        <select id="service_id" name="service_id" class="form-control border border-secondary controlled" required disabled>
                            <option value="">Select a Service</option>
                        </select>
                    </div>

                    <!-- ================= INSURANCE NUMBER ================= -->
                    <div class="col-md-4">
                        <label class="form-label">Insurance / Card Number</label>
                        <input type="text" id="insuranceNumber" name="insuranceNumber" class="form-control border border-secondary controlled" required disabled>
                        <div class="invalid-feedback">Insurance / Card Number is required.</div>
                    </div>

                    <!-- ================= SERIE ================= -->
                    <div class="col-md-4 insurance-extra d-none">
                        <label class="form-label">Serie</label>
                        <input type="text" name="serie" class="form-control border border-secondary controlled" disabled>
                    </div>

                    <!-- ================= SCHEME ================= -->
                    <div class="col-md-4 insurance-extra d-none">
                        <label class="form-label">Scheme / Adherent Name</label>
                        <input type="text" id="adherent" name="adherent" class="form-control border border-secondary controlled" disabled>
                    </div>

                    <!-- ================= RSSB ================= -->
                    <div class="col-md-4 rssb-only d-none">
                        <label class="form-label">Departement</label>
                        <input type="text" id="departement" name="departement" class="form-control border border-secondary controlled" disabled>
                    </div>

                    <!-- ================= MARITAL ================= -->
                    <div class="col-md-4">
                        <label class="form-label">Marital Status</label>
                        <select class="form-select border border-secondary controlled" id="marital" name="marital" disabled>
                            <option value="">-- Select --</option>
                            <option>Single</option>
                            <option>Married</option>
                            <option>Divorced</option>
                            <option>Widowed</option>
                        </select>
                    </div>

                    <!-- ================= PARENTS ================= -->
                    <div class="col-md-4">
                        <label class="form-label">Father Name</label>
                        <input id="fatherName" name="fatherName" type="text" class="form-control border border-secondary controlled" disabled>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Mother Name</label>
                        <input id="motherName" name="motherName" type="text" class="form-control border border-secondary controlled" disabled>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Guardian Name</label>
                        <input id="guardianName" name="guardianName" type="text" class="form-control border border-secondary controlled" disabled>
                    </div>

                    <!-- ================= SPOUSE ================= -->
                    <div class="col-md-4">
                        <label class="form-label">Spouse Name</label><input id="spouse" name="spouse" type="text" class="form-control border border-secondary controlled" disabled>
                    </div>

                    <!-- ================= SUBMIT ================= -->
                    <div class="col-12 text-end">
                        <button class="btn btn-success px-4" type="button" id="savePatient" disabled>
                            Save
                        </button>
                    </div>

                </form>
            </div>
            <div class="col-md-6 bg-light p-4 border rounded">
                <div class="row" id="results"></div>

                <!-- Citizen photo under results (after member / UPID / NID lookup) -->
                <div id="citizenPhotoWrap" class="d-none mt-3 text-center">
                    <div class="d-inline-block p-3 border rounded bg-white shadow-sm">
                        <img id="citizenPhoto" alt="Citizen photo"
                             class="rounded border"
                             style="width: 220px; height: 280px; object-fit: cover; background: #eee; display: block;">
                        <div class="small text-muted mt-2">Citizen photo (National ID Registry)</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="app/views/js/registration.js?v=<?= @filemtime(__DIR__ . '/../js/registration.js') ?: '1' ?>"></script>
<script>
    // Function to fetch services and populate the select dropdown
    window.onload = function() {
        // API endpoint
        const apiUrl = base_url + 'app/api/get_services.php';

        // Fetch data from the API
        fetch(apiUrl)
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    const serviceSelect = document.getElementById('service_id');
                    // Loop through the services data and create an option for each
                    data.data.forEach(service => {
                        const option = document.createElement('option');
                        option.value = service.id;
                        option.textContent = service.service;
                        serviceSelect.appendChild(option);
                    });
                }
            })
            .catch(error => console.error('Error fetching services:', error));
    };
</script>