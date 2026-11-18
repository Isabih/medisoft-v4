    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Arial', sans-serif;
        }
        .form-section {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1);
            margin-top: 20px;
        }
        .required:after {
            content: "*";
            color: #dc3545;
            margin-left: 2px;
        }
        .btn-loading {
            position: relative;
        }
        .btn-loading:disabled {
            pointer-events: none;
        }
        .btn-loading .spinner-border {
            width: 1rem;
            height: 1rem;
            margin-right: 8px;
        }
        .alert-dismissible {
            position: relative;
        }
        .fade-out {
            opacity: 0;
            transition: opacity 0.3s ease-out;
        }
    </style>

<div class="container">
    <h2 class="mt-4">CPNS Data Entry</h2>

    <!-- Success Alert -->
    <div id="successAlert" class="alert alert-success alert-dismissible d-none" role="alert">
        <strong>Success!</strong> <span id="successMessage">Data has been successfully saved.</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>

    <!-- Error Alert -->
    <div id="errorAlert" class="alert alert-danger alert-dismissible d-none" role="alert">
        <strong>Error!</strong> <span id="errorMessage">Please check the form and try again.</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        <ul id="errorList" class="mt-2 mb-0"></ul>
    </div>

    <div class="form-section">
        <form id="cpnsForm" novalidate>
            <!-- Hidden: client_id -->
            <input type="hidden" name="client_id" id="client_id" value="<?= isset($client_id) ? $client_id : '1' ?>">

            <div class="row mb-3">
                <div class="col-md-4">
                    <label class="form-label required" for="marital_status">Marital Status</label>
                    <select id="marital_status" name="marital_status" class="form-select" required>
                        <option value="">Select...</option>
                        <option value="0">Single</option>
                        <option value="1">Married</option>
                        <option value="2">Widowed</option>
                        <option value="3">Divorced</option>
                    </select>
                    <div class="invalid-feedback">Please select a marital status.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label required" for="parity">Parity</label>
                    <input type="number" id="parity" name="parity" class="form-control" min="0" max="20" required>
                    <div class="invalid-feedback">Please enter a valid parity value.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label required" for="n_children_alive"># Children Alive</label>
                    <input type="number" id="n_children_alive" name="n_children_alive" class="form-control" min="0" max="20" required>
                    <div class="invalid-feedback">Please enter number of children alive.</div>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-4">
                    <label class="form-label required" for="n_stillbirth"># Stillbirths</label>
                    <input type="number" id="n_stillbirth" name="n_stillbirth" class="form-control" min="0" max="10" required>
                    <div class="invalid-feedback">Please enter number of stillbirths.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label required" for="n_abortion"># Abortions</label>
                    <input type="number" id="n_abortion" name="n_abortion" class="form-control" min="0" max="10" required>
                    <div class="invalid-feedback">Please enter number of abortions.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label required" for="n_caesarian"># Caesarians</label>
                    <input type="number" id="n_caesarian" name="n_caesarian" class="form-control" min="0" max="10" required>
                    <div class="invalid-feedback">Please enter number of caesarians.</div>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-4">
                    <label class="form-label" for="last_born_birthdate">Last Born Birthdate</label>
                    <input type="date" id="last_born_birthdate" name="last_born_birthdate" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label required">Last Born Alive/Dead</label>
                    <div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="last_born_a_d" id="last_born_alive" value="0" required>
                            <label class="form-check-label" for="last_born_alive">Alive</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="last_born_a_d" id="last_born_dead" value="1">
                            <label class="form-check-label" for="last_born_dead">Dead</label>
                        </div>
                    </div>
                    <div class="invalid-feedback">Please select alive or dead.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label required" for="lmp">Last Menstrual Period (LMP)</label>
                    <input type="date" id="lmp" name="lmp" class="form-control" onchange="calculateEDDandGest()" required>
                    <div class="invalid-feedback">Please enter LMP date.</div>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-4">
                    <label class="form-label required" for="edd">Estimated Due Date (EDD)</label>
                    <input type="date" id="edd" name="edd" class="form-control" readonly required>
                    <div class="invalid-feedback">EDD will be calculated automatically.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label required" for="age_gest">Gestational Age (weeks)</label>
                    <input type="number" id="age_gest" name="age_gest" class="form-control" readonly required>
                    <div class="invalid-feedback">Gestational age will be calculated automatically.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label required">Accompanying Person</label>
                    <div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="accompany" id="accompany_yes" value="1" onchange="toggleAccompanyBy()" required>
                            <label class="form-check-label" for="accompany_yes">Yes</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="accompany" id="accompany_no" value="0" onchange="toggleAccompanyBy()">
                            <label class="form-check-label" for="accompany_no">No</label>
                        </div>
                    </div>
                    <div class="invalid-feedback">Please select if accompanied.</div>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label" for="accompany_by">If Yes, Specify</label>
                    <input type="text" id="accompany_by" name="accompany_by" class="form-control" disabled>
                </div>
                <div class="col-md-3">
                    <label class="form-label required" for="muac">MUAC</label>
                    <input type="text" id="muac" name="muac" class="form-control" placeholder="e.g., 23 cm" required>
                    <div class="invalid-feedback">Please enter MUAC measurement.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label required" for="ultrasound">Ultrasound</label>
                    <input type="text" id="ultrasound" name="ultrasound" class="form-control" placeholder="e.g., Normal" required>
                    <div class="invalid-feedback">Please enter ultrasound result.</div>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label required" for="pofa">POFA</label>
                    <input type="text" id="pofa" name="pofa" class="form-control" placeholder="e.g., Given" required>
                    <div class="invalid-feedback">Please enter POFA information.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label required" for="alv">ALV</label>
                    <input type="number" id="alv" name="alv" class="form-control" min="0" max="10" required>
                    <div class="invalid-feedback">Please enter ALV value.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">PPFP Counselling</label>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="ppfp_counselling" name="ppfp_counselling" onchange="togglePPFPMethod()">
                        <label class="form-check-label" for="ppfp_counselling">Yes</label>
                    </div>
                    <select id="ppfp_counselling_method" name="ppfp_counselling_method" class="form-select mt-1" disabled>
                        <option value="">Select method...</option>
                        <option value="Condoms">Condoms</option>
                        <option value="Pill">Pill</option>
                        <option value="IUD">IUD</option>
                        <option value="Injection">Injection</option>
                        <option value="Implant">Implant</option>
                    </select>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-4">
                    <label class="form-label" for="date_vac">Vaccination Date</label>
                    <input type="date" id="date_vac" name="date_vac" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">ITBN Given</label>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="itbn" name="itbn" onchange="toggleITBNDate()">
                        <label class="form-check-label" for="itbn">Yes</label>
                    </div>
                    <input type="date" id="itbn_date" name="itbn_date" class="form-control mt-1" disabled>
                </div>
                <div class="col-md-4">
                    <label class="form-label">ARV</label>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="arv" name="arv">
                        <label class="form-check-label" for="arv">Yes</label>
                    </div>
                    <label class="form-label mt-2">PMTCT</label>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="pmtct" name="pmtct">
                        <label class="form-check-label" for="pmtct">Yes</label>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label required" for="observation">Observation</label>
                <textarea id="observation" name="observation" class="form-control" rows="3" placeholder="Any notes…" required></textarea>
                <div class="invalid-feedback">Please enter observation notes.</div>
            </div>

            <button type="submit" id="submitBtn" class="btn btn-primary btn-loading">
                <span id="submitText">Save CPNS Data</span>
            </button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Calculate EDD (LMP + 280 days) and Gestational Age (in weeks)
    function calculateEDDandGest() {
        const lmpInput = document.getElementById('lmp');
        const eddInput = document.getElementById('edd');
        const ageGestInput = document.getElementById('age_gest');
        
        const lmpDate = new Date(lmpInput.value);
        if (isNaN(lmpDate)) return;
        
        // EDD = LMP + 280 days
        const eddDate = new Date(lmpDate);
        eddDate.setDate(eddDate.getDate() + 280);
        eddInput.value = eddDate.toISOString().slice(0, 10);
        
        // Gestational age = weeks since LMP
        const today = new Date();
        const diffMs = today - lmpDate;
        const diffWks = Math.floor(diffMs / (1000 * 60 * 60 * 24 * 7));
        ageGestInput.value = diffWks > 0 ? diffWks : 0;
    }

    // Toggle accompany_by field
    function toggleAccompanyBy() {
        const accompanyYes = document.getElementById('accompany_yes');
        const accompanyBy = document.getElementById('accompany_by');
        
        if (accompanyYes.checked) {
            accompanyBy.removeAttribute('disabled');
            accompanyBy.setAttribute('required', '');
        } else {
            accompanyBy.setAttribute('disabled', '');
            accompanyBy.removeAttribute('required');
            accompanyBy.value = '';
        }
    }

    // Toggle PPFP counselling method
    function togglePPFPMethod() {
        const ppfpCounselling = document.getElementById('ppfp_counselling');
        const ppfpMethod = document.getElementById('ppfp_counselling_method');
        
        if (ppfpCounselling.checked) {
            ppfpMethod.removeAttribute('disabled');
        } else {
            ppfpMethod.setAttribute('disabled', '');
            ppfpMethod.value = '';
        }
    }

    // Toggle ITBN date
    function toggleITBNDate() {
        const itbn = document.getElementById('itbn');
        const itbnDate = document.getElementById('itbn_date');
        
        if (itbn.checked) {
            itbnDate.removeAttribute('disabled');
        } else {
            itbnDate.setAttribute('disabled', '');
            itbnDate.value = '';
        }
    }

    // Show success message
    function showSuccess(message) {
        const successAlert = document.getElementById('successAlert');
        const successMessage = document.getElementById('successMessage');
        
        successMessage.textContent = message;
        successAlert.classList.remove('d-none');
        
        // Hide error alert if visible
        document.getElementById('errorAlert').classList.add('d-none');
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            successAlert.classList.add('fade-out');
            setTimeout(() => {
                successAlert.classList.add('d-none');
                successAlert.classList.remove('fade-out');
            }, 300);
        }, 5000);
    }

    // Show error message
    function showError(message, errors = []) {
        const errorAlert = document.getElementById('errorAlert');
        const errorMessage = document.getElementById('errorMessage');
        const errorList = document.getElementById('errorList');
        
        errorMessage.textContent = message;
        
        // Clear previous errors
        errorList.innerHTML = '';
        
        // Add error list if provided
        if (errors && errors.length > 0) {
            errors.forEach(error => {
                const li = document.createElement('li');
                li.textContent = error;
                errorList.appendChild(li);
            });
        }
        
        errorAlert.classList.remove('d-none');
        
        // Hide success alert if visible
        document.getElementById('successAlert').classList.add('d-none');
        
        // Scroll to top to show error
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Set loading state
    function setLoadingState(loading) {
        const submitBtn = document.getElementById('submitBtn');
        const submitText = document.getElementById('submitText');
        
        if (loading) {
            submitBtn.disabled = true;
            submitText.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>Saving...';
            submitBtn.classList.add('btn-loading');
        } else {
            submitBtn.disabled = false;
            submitText.textContent = 'Save CPNS Data';
            submitBtn.classList.remove('btn-loading');
        }
    }

    // Collect form data
    function collectFormData() {
        const formData = {
            client_id: parseInt(document.getElementById('client_id').value) || 1,
            marital_status: parseInt(document.getElementById('marital_status').value) || 0,
            parity: parseInt(document.getElementById('parity').value) || 0,
            n_children_alive: parseInt(document.getElementById('n_children_alive').value) || 0,
            n_stillbirth: parseInt(document.getElementById('n_stillbirth').value) || 0,
            n_abortion: parseInt(document.getElementById('n_abortion').value) || 0,
            n_caesarian: parseInt(document.getElementById('n_caesarian').value) || 0,
            last_born_birthdate: document.getElementById('last_born_birthdate').value || '',
            last_born_a_d: parseInt(document.querySelector('input[name="last_born_a_d"]:checked')?.value) || 0,
            lmp: document.getElementById('lmp').value || '',
            edd: document.getElementById('edd').value || '',
            age_gest: parseInt(document.getElementById('age_gest').value) || 0,
            accompany: parseInt(document.querySelector('input[name="accompany"]:checked')?.value) || 0,
            accompany_by: document.getElementById('accompany_by').value || '',
            muac: document.getElementById('muac').value || '',
            ultrasound: document.getElementById('ultrasound').value || '',
            pofa: document.getElementById('pofa').value || '',
            alv: parseInt(document.getElementById('alv').value) || 0,
            ppfp_counselling: document.getElementById('ppfp_counselling').checked ? 1 : 0,
            ppfp_counselling_method: document.getElementById('ppfp_counselling_method').value || '',
            date_vac: document.getElementById('date_vac').value || '',
            itbn: document.getElementById('itbn').checked ? 1 : 0,
            itbn_date: document.getElementById('itbn_date').value || '',
            arv: document.getElementById('arv').checked ? 1 : 0,
            pmtct: document.getElementById('pmtct').checked ? 1 : 0,
            observation: document.getElementById('observation').value || ''
        };
        
        return formData;
    }

    // Validate form
    function validateForm() {
        const form = document.getElementById('cpnsForm');
        const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
        let isValid = true;
        
        inputs.forEach(input => {
            if (input.type === 'radio') {
                const radioGroup = form.querySelectorAll(`input[name="${input.name}"]`);
                const isChecked = Array.from(radioGroup).some(radio => radio.checked);
                
                radioGroup.forEach(radio => {
                    if (isChecked) {
                        radio.classList.remove('is-invalid');
                    } else {
                        radio.classList.add('is-invalid');
                        isValid = false;
                    }
                });
            } else {
                if (!input.value.trim()) {
                    input.classList.add('is-invalid');
                    isValid = false;
                } else {
                    input.classList.remove('is-invalid');
                }
            }
        });
        
        return isValid;
    }

    // Handle form submission
    // Handle form submission
document.getElementById('cpnsForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    // Validate form
    if (!validateForm()) {
        showError('Please fill in all required fields.');
        return;
    }
    
    // Set loading state
    setLoadingState(true);
    
    try {
        // Collect form data
        const formData = collectFormData();
        
        // Make API call - FIXED URL PATH
        const response = await fetch('send-cpn.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(formData)
        });
        
        const result = await response.json();
        
        if (response.ok && result.success) {
            // Success
            showSuccess(result.message || 'CPNS data saved successfully!');
            
            // Reset form
            document.getElementById('cpnsForm').reset();
            
            // Reload page after 2 seconds
            setTimeout(() => {
                window.location.reload();
            }, 2000);
            
        } else {
            // Error from API
            const errorMessage = result.message || 'Failed to save data. Please try again.';
            const errors = result.errors || [];
            showError(errorMessage, errors);
        }
        
    } catch (error) {
        // Network or other errors
        console.error('Error:', error);
        showError('Network error. Please check your connection and try again.');
    } finally {
        // Remove loading state
        setLoadingState(false);
    }
});

    // Initialize form on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Set default values
        document.getElementById('client_id').value = <?= isset($client_id) ? $client_id : '1' ?>;
        
        // Initialize date fields
        const today = new Date().toISOString().slice(0, 10);
        
        // Add input event listeners for real-time validation
        const inputs = document.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                if (this.checkValidity()) {
                    this.classList.remove('is-invalid');
                }
            });
        });
    });
</script>