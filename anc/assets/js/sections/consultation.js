/* =============================================================================
   anc/assets/js/sections/consultation.js — the ANC consultation step (general info · clinical considerations · obstetric history · current pregnancy; auto-creates the consultation row).
   Moved out of anc/sections/consultation.php on 7 Oct 2026 (code quality pass, phase 4): the 3 inline
   script blocks of the section, unchanged and in their order, loaded where the last one stood.
   Per-visit values the PHP used to print into the script now arrive in window.ANC_CTX (set by the section just before this file).
   Relies on anc/assets/js/anc.js (ancSave / ancList / ancBindForm …) and jQuery, loaded earlier on cpn.php.
   ========================================================================== */
    const takingMedicinesSelect = document.getElementById('taking_medicines');
    const specifyGroup = document.getElementById('specify_medicines_group');
    const specifyInput = document.getElementById('specify_medicines');
    const specifyLabel = document.getElementById('specify_medicines_label');

    const heartSelect = document.getElementById('heart_disease_type');
    const tagContainer = document.getElementById('selected_tags');
    const hiddenInput = document.getElementById('heart_disease_hidden');
    let selectedValues = [];



    // When user selects an option (Heart disease types)
    if (heartSelect) {
        heartSelect.addEventListener('change', () => {
            const value = heartSelect.value;
            if (value && !selectedValues.includes(value)) {
                selectedValues.push(value);
                renderTags();
            }
            heartSelect.value = ""; // reset dropdown
        });
    }

    // Render selected tags visually
    function renderTags() {
        if (!tagContainer || !hiddenInput) return;
        tagContainer.innerHTML = '';
        selectedValues.forEach(val => {
            const tag = document.createElement('div');
            tag.className = 'badge bg-primary me-2 mb-2 d-flex align-items-center';
            tag.style.fontSize = '0.9rem';
            tag.innerHTML = `
      <span>${val}&nbsp;</span>
      <button type="button" class="btn-close btn-close-white btn-sm ms-2" aria-label="Remove">x</button>
    `;
            tag.querySelector('button').addEventListener('click', () => {
                removeTag(val);
            });
            tagContainer.appendChild(tag);
        });

        // Update hidden input with selected values (comma separated)
        hiddenInput.value = selectedValues.join(',');
    }

    // Remove tag
    function removeTag(value) {
        selectedValues = selectedValues.filter(v => v !== value);
        renderTags();
    }

    takingMedicinesSelect.addEventListener('change', function() {
        if (this.value === 'Yes') {
            specifyGroup.style.display = 'block';
            specifyInput.required = true;
            specifyLabel.innerHTML = "Specify Medicines <span style='color:red;'>*</span>";
        } else {
            specifyGroup.style.display = 'none';
            specifyInput.required = false;
            specifyInput.value = '';
            specifyLabel.innerHTML = "Specify Medicines";
        }
    });

    // Form validation function
    function validateForm(formId) {
        const form = document.getElementById(formId);
        const errors = [];

        // Get all required fields
        const requiredFields = form.querySelectorAll('[required]');

        requiredFields.forEach(field => {
            const label = form.querySelector(`label[for="${field.id}"]`) ||
                field.closest('.col-md-6, .col-md-4, .col-md-12')?.querySelector('label');
            const fieldName = label ? label.textContent.replace('*', '').trim() : field.name;

            if (!field.value || field.value.trim() === '' || field.value === '... Select ...') {
                errors.push(fieldName);
                field.classList.add('is-invalid');
            } else {
                field.classList.remove('is-invalid');
            }
        });

        if (errors.length > 0) {
            const errorMsg = `Please fill in the following required fields:\n\n• ${errors.join('\n• ')}`;
            ancToast(errorMsg);
            return false;
        }

        return true;
    }

    $(function() {
        ancGuardPatientDetails(function() {
            // enable forms
        });

        // Add validation to form submissions
        $('#form-anc-consultation').on('submit', function(e) {
            if (!validateForm('form-anc-consultation')) {
                e.preventDefault();
                return false;
            }
        });

        $('#form-anc-general-info').on('submit', function(e) {
            if (!validateForm('form-anc-general-info')) {
                e.preventDefault();
                return false;
            }
        });

        $('#form-anc-prev-preg').on('submit', function(e) {
            if (!validateForm('form-anc-prev-preg')) {
                e.preventDefault();
                return false;
            }
        });


        // ancBindForm('form-anc-general-info', 'anc_general_info');
        ancBindForm('form-anc-prev-preg', 'anc_previous_pregnancy');
        ancBindForm('form-anc-obst', 'anc_obstetrical_history');
        ancBindForm('form-anc-current', 'anc_current_pregnancy');

        // Direct form submission for general info
        $(document).ready(function() {

            /* ---------------------------
             DEPENDENCY TOGGLING
            ---------------------------- */

            function toggleGroup(show, groupSelector, inputSelector) {
                if (show) {
                    $(groupSelector).show();
                    $(inputSelector).prop('disabled', false);
                } else {
                    $(groupSelector).hide();
                    $(inputSelector).prop('disabled', true).val('');
                }
            }

            $('#taking_medicines').on('change', function() {
                toggleGroup(
                    $(this).val() === 'Yes',
                    '#specify_medicines_group',
                    '#specify_medicines'
                );
            });

            $('#diabetes_history').on('change', function() {
                const show = $(this).val() === 'Yes';

                toggleGroup(show, '#diabetes_med_group', '#diabetes_medication');

                if (!show) {
                    toggleGroup(false, '#diabetes_specify_group', '#diabetes_medication_specify');
                }
            });


            $('#diabetes_medication').on('change', function() {
                toggleGroup(
                    $(this).val() === 'Yes',
                    '#diabetes_specify_group',
                    '#diabetes_medication_specify'
                );
            });

            $('#hypertension_history').on('change', function() {
                toggleGroup(
                    $(this).val() === 'Yes',
                    '#hypertension_med_group',
                    '#hypertension_medication'
                );
            });

            $('#hypertension_medication').on('change', function() {
                toggleGroup(
                    $(this).val() === 'Yes',
                    '#hypertension_specify_group',
                    '#hypertension_medication_specify'
                );
            });

            $('#medical_allergies').on('change', function() {
                toggleGroup(
                    $(this).val() === 'Yes',
                    '#allergies_specify_group',
                    '#allergies_specify'
                );
            });

            $('#heart_disease_history').on('change', function() {
                toggleGroup(
                    $(this).val() === 'Yes',
                    '#heart_disease_med_group',
                    '#heart_disease_med_specify'
                );
            });

            /* ---------------------------
             CUSTOM VALIDATION
            ---------------------------- */

            function showError(msg) {
                ancToast(msg);
                return false;
            }

            function validateDependentFields() {

                if ($('#taking_medicines').val() === 'Yes' &&
                    !$('#specify_medicines').val().trim()) {
                    return showError('Please specify the medicines.');
                }

                if ($('#diabetes_history').val() === 'Yes') {
                    if (!$('#diabetes_medication').val()) {
                        return showError('Please indicate if you are on diabetes medication.');
                    }

                    if ($('#diabetes_medication').val() === 'Yes' &&
                        !$('#diabetes_medication_specify').val().trim()) {
                        return showError('Please specify diabetes medication.');
                    }
                }

                if ($('#hypertension_history').val() === 'Yes') {
                    if (!$('#hypertension_medication').val()) {
                        return showError('Please indicate if you are on hypertension medication.');
                    }

                    if ($('#hypertension_medication').val() === 'Yes' &&
                        !$('#hypertension_medication_specify').val().trim()) {
                        return showError('Please specify hypertension medication.');
                    }
                }

                if ($('#medical_allergies').val() === 'Yes' &&
                    !$('#allergies_specify').val().trim()) {
                    return showError('Please specify medical allergies.');
                }

                if ($('#heart_disease_history').val() === 'Yes' &&
                    !$('#heart_disease_med_specify').val().trim()) {
                    return showError('Please specify heart disease medication.');
                }

                return true;
            }

            /* ---------------------------
             FORM SUBMIT
            ---------------------------- */

            $('#form-anc-general-info').on('submit', function(e) {
                e.preventDefault();

                // Native validation for non-dependent required fields
                if (!this.checkValidity()) {
                    this.reportValidity();
                    return;
                }

                // Custom dependent validation
                if (!validateDependentFields()) {
                    return;
                }

                const formData = new FormData(this);
                const data = Object.fromEntries(formData.entries());

                data.patient_id = ancGetPatientId();
                data.consultation_id = ancGetConsultationId();

                if (!data.torch_screening || data.torch_screening.trim() === '') {
                    delete data.torch_screening;
                }

                $.ajax({
                        url: '../anc/api/anc_api.php?action=save&resource=anc_general_info',
                        type: 'POST',
                        data: JSON.stringify({
                            data
                        }),
                        contentType: 'application/json',
                        dataType: 'json'
                    })
                    .done(function(resp) {
                        if (resp.status === 'success') {
                            ancToast('Data saved successfully!');
                            $('#form-anc-general-info')[0].reset();
                            $('.dependent-group').hide()
                                .find('input, select')
                                .prop('disabled', true)
                                .val('');
                            loadGeneralInfo();
                        } else {
                            ancToast(resp.message || 'Error saving data');
                        }
                    })
                    .fail(function(xhr) {
                        ancToast(
                            xhr.responseJSON?.message ||
                            xhr.responseText ||
                            'Failed to save data'
                        );
                    });
            });

        });


        // Auto-create consultation on page load
        setTimeout(() => {
            loadConsultations();
        }, 100);
        loadObstHistory();
        loadGeneralInfo();
        loadPrevPreg();
        loadCurrentPreg();

        // Initialize collapse state
        setTimeout(() => {
            $('.collapse.show').each(function() {
                $(this).closest('.card').find('.fa-chevron-down').removeClass('fa-chevron-down')
                    .addClass('fa-chevron-up');
            });
        }, 100);
    });

    function loadConsultations() {
        ancList('anc_consultation', {
            patient_id: ancGetPatientId()
        }, function(err, rows) {
            if (err) {
                ancToast(err);
                return;
            }

            if (!rows.length) {
                // Auto-create consultation if none exists
                const consultationData = {
                    patient_id: ancGetPatientId(),
                    practitioner_name: window.ANC_CTX.practitionerName,
                    catchment_area: 'zone',
                    visit_date: new Date().toISOString().split('T')[0]
                };

                ancSave('anc_consultation', consultationData, function(err, data) {
                    if (err) {
                        console.error('Failed to create consultation:', err);
                        return;
                    }
                    // Set the new consultation as active
                    ancSetConsultationId(data.inserted);
                    $('form input[name=consultation_id]').val(data.inserted);
                });
                return;
            }

            // Remove duplicates based on consultation_id
            const uniqueRows = rows.filter((row, index, self) =>
                index === self.findIndex(r => r.anc_consultation_id === row.anc_consultation_id)
            );

            let active = ancGetConsultationId();

            // If no active consultation set, auto-set the first one
            if (!active && uniqueRows.length > 0) {
                active = uniqueRows[0].anc_consultation_id;
                ancSetConsultationId(active);
            }

            // write consultation_id into all subforms
            $('form input[name=consultation_id]').val(active || '');
        });
    }

    function loadObstHistory() {
        const filters = {
            patient_id: ancGetPatientId()
        };
        const cid = ancGetConsultationId();
        if (cid) filters.consultation_id = cid;
        ancList('anc_obstetrical_history', filters, function(err, rows) {
            if (err) {
                ancToast(err);
                return;
            }
            // Remove duplicates and render with proper indexing
            const uniqueRows = rows.filter((row, index, self) =>
                index === self.findIndex(r => r.anc_obstetrical_history_id === row.anc_obstetrical_history_id)
            );
            const cols = ['pregnancy_number', 'gest_age_at_birth', 'outcome', 'birth_weight_kg', 'fetuses_count',
                'child_alive_now', 'delivery_mode'
            ];
            ancRenderRowsWithIndex($('#tbl-obst-body'), uniqueRows, cols, 'anc_obstetrical_history_id',
                'anc_obstetrical_history', 'form-anc-obst');
        });
    }

    function loadGeneralInfo() {
        const filters = {
            patient_id: ancGetPatientId()
        };
        const cid = ancGetConsultationId();
        if (cid) filters.consultation_id = cid;
        ancList('anc_general_info', filters, function(err, rows) {
            if (err) {
                ancToast(err);
                return;
            }
            // Remove duplicates and render with proper indexing
            const uniqueRows = rows.filter((row, index, self) =>
                index === self.findIndex(r => r.anc_general_info_id === row.anc_general_info_id)
            );
            // Convert is_risky from 1/0 to Yes/No
            uniqueRows.forEach(row => {
                row.is_risky = row.is_risky == 1 ? 'Yes' : 'No';
            });
            const cols = ['surgical_cervical_trauma', 'kidney_history', 'diabetes_history',
                'hypertension_history',
                'hiv_test', 'is_risky'
            ];
            ancRenderRowsWithIndex($('#tbl-general-info-body'), uniqueRows, cols, 'anc_general_info_id',
                'anc_general_info', 'form-anc-general-info');
        });
    }

    function loadPrevPreg() {
        const filters = {
            patient_id: ancGetPatientId()
        };
        const cid = ancGetConsultationId();
        if (cid) filters.consultation_id = cid;
        ancList('anc_previous_pregnancy', filters, function(err, rows) {
            if (err) {
                ancToast(err);
                return;
            }
            // Remove duplicates and render with proper indexing
            const uniqueRows = rows.filter((row, index, self) =>
                index === self.findIndex(r => r.anc_previous_pregnancy_id === row
                    .anc_previous_pregnancy_id)
            );
            const cols = ['premature_delivery', 'macrosomia', 'hypertension_disorders', 'previous_cs',
                'multiple_pregnancy'
            ];
            ancRenderRowsWithIndex($('#tbl-prev-preg-body'), uniqueRows, cols,
                'anc_previous_pregnancy_id',
                'anc_previous_pregnancy', 'form-anc-prev-preg');
        });
    }

    function loadCurrentPreg() {
        const filters = {
            patient_id: ancGetPatientId()
        };
        const cid = ancGetConsultationId();
        if (cid) filters.consultation_id = cid;
        ancList('anc_current_pregnancy', filters, function(err, rows) {
            if (err) {
                ancToast(err);
                return;
            }
            // Remove duplicates and render with proper indexing
            const uniqueRows = rows.filter((row, index, self) =>
                index === self.findIndex(r => r.anc_current_pregnancy_id === row
                    .anc_current_pregnancy_id)
            );
            const cols = ['age_risk', 'vaginal_bleeding'];
            ancRenderRowsWithIndex($('#tbl-current-preg-body'), uniqueRows, cols,
                'anc_current_pregnancy_id',
                'anc_current_pregnancy', 'form-anc-current');
        });
    }

    // Helper function for show/hide logic
    function toggleField(triggerId, targetId, whenValue = 'Yes', required = true, labelId = null, labelText =
        '', inputId =
        null) {
        const trigger = document.getElementById(triggerId);
        const target = document.getElementById(targetId);
        const label = labelId ? document.getElementById(labelId) : null;
        const input = inputId ? document.getElementById(inputId) : null;

        trigger.addEventListener('change', function() {
            if (this.value === whenValue) {
                target.style.display = 'block';
                if (input) input.required = required;
                if (label) label.innerHTML = labelText + ' <span style="color:red;">*</span>';
            } else {
                target.style.display = 'none';
                if (input) {
                    input.required = false;
                    input.value = '';
                }
                if (label) label.innerHTML = labelText;
            }
        });
    }

    // Diabetes logic
    toggleField('diabetes_history', 'diabetes_med_group');
    toggleField('diabetes_medication',
        'diabetes_specify_group', 'Yes', false, 'diabetes_specify_label',
        'Please specify diabetes medication', 'diabetes_medication_specify');

    // Allergies logic
    toggleField('medical_allergies', 'allergies_specify_group', 'Yes', true, 'allergies_specify_label',
        'Specify allergies',
        'allergies_specify');

    // Hypertension logic
    toggleField('hypertension_history', 'hypertension_med_group');
    toggleField('hypertension_medication',
        'hypertension_specify_group', 'Yes', true, 'hypertension_specify_label',
        'Specify medication of hypertension', 'hypertension_medication_specify');

    // Heart disease logic
    toggleField('heart_disease_history', 'heart_disease_type_group');
    toggleField('heart_disease_history',
        'heart_disease_med_group', 'Yes', true, 'heart_disease_med_label',
        'Please specify heart disease medication', 'heart_disease_med_specify');

    // Hypertension disorder: show textarea
    toggleField('hypertension_disorders', 'hypertension_disorder_specify_group', 'Yes', true,
        'hypertension_disorder_specify_label', 'Specify History', 'hypertension_disorder_specify');

    // Previous cesarean section: show date field
    toggleField('previous_cs', 'previous_cs_date_group', 'Yes', true, 'previous_cs_date_label', 'Specify Date',
        'previous_cs_date');

    // Family planning: show FP methods list
    toggleField('fp_before_pregnancy', 'fp_method_group', 'Yes', true, 'fp_method_label',
        'Select Family Planning Method',
        'fp_method');

    // Helper function to render rows with proper indexing (starting from 1)
    function ancRenderRowsWithIndex($tbody, rows, cols, idCol, resource, formId) {
        $tbody.empty();
        if (!rows.length) {
            $tbody.append(`<tr><td colspan="${cols.length + 2}"><em>No records yet.</em></td></tr>`);
            return;
        }
        rows.forEach((row, index) => {
            const cells = [`<td>${index + 1}</td>`]; // Start counting from 1
            cols.forEach(col => {
                cells.push(`<td>${row[col] || ''}</td>`);
            });
            const editBtn =
                `<button class="btn btn-sm btn-outline-primary" data-edit="${row[idCol]}" title="Edit"><i class="fas fa-edit"></i></button>`;
            const viewBtn =
                `<button class="btn btn-sm btn-outline-info" data-view="${row[idCol]}" title="View"><i class="fas fa-eye"></i></button>`;
            const deleteBtn =
                `<button class="btn btn-sm btn-outline-danger" data-del="${row[idCol]}" title="Delete"><i class="fas fa-trash"></i></button>`;
            cells.push(`<td class="text-end">${editBtn} ${viewBtn} ${deleteBtn}</td>`);
            $tbody.append(`<tr>${cells.join('')}</tr>`);
        });

        // Bind event handlers
        $tbody.find('button[data-view]').off('click').on('click', function() {
            const id = parseInt(this.getAttribute('data-view'), 10);
            const record = rows.find(r => r[idCol] == id);
            if (record) {
                showRecordDetails(resource, record);
            }
        });

        $tbody.find('button[data-edit]').off('click').on('click', function() {
            const id = parseInt(this.getAttribute('data-edit'), 10);
            const record = rows.find(r => r[idCol] === id);
            if (record) editRecord(resource, record, formId);
        });

        $tbody.find('button[data-del]').off('click').on('click', function() {
            const id = parseInt(this.getAttribute('data-del'), 10);
            if (confirm('Are you sure you want to delete this record? This action cannot be undone.')) {
                deleteRecord(resource, id);
            }
        });
    }

    // Show record details function
    function showRecordDetails(resource, record) {
        const fieldLabels = {
            'surgical_cervical_trauma': 'Surgical/Cervical Trauma',
            'kidney_history': 'Kidney History',
            'taking_medicines': 'Taking Medicines',
            'specify_medicines': 'Specify Medicines',
            'diabetes_history': 'Diabetes History',
            'diabetes_medication': 'Diabetes Medication',
            'diabetes_medication_specify': 'Diabetes Medication Details',
            'lung_disease_history': 'Lung Disease History',
            'medical_allergies': 'Medical Allergies',
            'allergy_spec': 'Allergy Specification',
            'hypertension_history': 'Hypertension History',
            'hypertension_medication': 'Hypertension Medication',
            'hypertension_medication_specify': 'Hypertension Medication Details',
            'alcohol_use': 'Alcohol Use',
            'mental_illness': 'Mental Illness',
            'tobacco_use': 'Tobacco Use',
            'hiv_test': 'HIV Test',
            'heart_disease_history': 'Heart Disease History',
            'heart_disease_type': 'Heart Disease Type',
            'heart_disease_med_specify': 'Heart Disease Medication',
            'torch_screening': 'TORCH Screening',
            'sti_screening': 'STI Screening',
            'is_risky': 'Is Risky',
            'hiv_status_type': 'HIV Status Type',
            'on_art': 'On ART',
            'art_start_date': 'ART Start Date',
            'premature_delivery': 'Premature Delivery',
            'macrosomia': 'Macrosomia',
            'congenital_malformation': 'Congenital Malformation',
            'hypertension_disorders': 'Hypertension Disorders',
            'hypertension_specific': 'Hypertension Details',
            'previous_cs': 'Previous C/S',
            'previous_cs_date': 'Previous C/S Date',
            'multiple_pregnancy': 'Multiple Pregnancy',
            'ante_post_bleeding': 'Ante/Post Bleeding',
            'stillbirth_or_neonatal_death': 'Stillbirth/Neonatal Death',
            'fp_before_pregnancy': 'Family Planning Before Pregnancy',
            'fp_method': 'Family Planning Method',
            'recurrent_pregnancy_loss': 'Recurrent Pregnancy Loss',
            'lt_25kg_term': '< 2.5kg at Term',
            'pregnancy_number': 'Pregnancy Number',
            'gest_age_at_birth': 'Gestational Age at Birth',
            'outcome': 'Outcome',
            'birth_weight_kg': 'Birth Weight (kg)',
            'fetuses_count': 'Number of Fetuses',
            'child_alive_now': 'Child Alive Now',
            'delivery_mode': 'Delivery Mode',
            'child_death_time_months': 'Child Death Time (months)',
            'age_risk': 'Age Risk',
            'vaginal_bleeding': 'Vaginal Bleeding',
            'created_at': 'Created At',
            'updated_at': 'Updated At'
        };

        // Filter out unwanted fields and numeric keys
        const filteredRecord = {};
        Object.keys(record).forEach(key => {
            // Skip numeric keys, IDs, and system fields
            if (!isNaN(key) ||
                key.includes('_id') ||
                key === 'patient_id' ||
                key === 'consultation_id' ||
                key === 'created_at' ||
                key === 'updated_at') {
                return;
            }
            filteredRecord[key] = record[key];
        });

        let content = '<div class="table-responsive"><table class="table table-sm table-bordered">';

        Object.keys(filteredRecord).forEach(key => {
            const label = fieldLabels[key] || key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
            let value = filteredRecord[key];

            // Format values
            if (value === '1' || value === 1) {
                value = '<span class="badge bg-success">Yes</span>';
            } else if (value === '0' || value === 0) {
                value = '<span class="badge bg-secondary">No</span>';
            } else if (value === null || value === undefined || value === '') {
                value = '';
            } else if (key.includes('date') && value) {
                // Format dates
                value = new Date(value).toLocaleDateString();
            }

            content += `<tr><th style="width: 40%;">${label}</th><td>${value}</td></tr>`;
        });

        content += '</table></div>';

        // Create and show modal
        const modal = $(`
      <div class="modal fade" tabindex="-1">
        <div class="modal-dialog modal-lg">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">View Record Details</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">${content}</div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
          </div>
        </div>
      </div>
    `);

        modal.modal('show').on('hidden.bs.modal', function() {
            modal.remove();
        });
    }

    // Edit record function
    function editRecord(resource, record, formId) {
        const $form = $('#' + formId);
        if (!$form.length) {
            ancToast('Form not found: ' + formId);
            return;
        }

        // Populate form fields
        Object.keys(record).forEach(key => {
            const $field = $form.find(`[name="${key}"]`);
            if ($field.length) {
                $field.val(record[key]);
            }
        });

        // Scroll to form
        $form[0].scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });

        // Trigger change events for conditional fields
        $form.find('select').trigger('change');
    }

    // Delete record function
    function deleteRecord(resource, id) {
        ancDelete(resource, id, function(err) {
            if (err) {
                ancToast('Delete failed: ' + err);
                return;
            }
            ancToast('Record deleted successfully!');
            // Refresh the appropriate table
            switch (resource) {
                case 'anc_general_info':
                    loadGeneralInfo();
                    break;
                case 'anc_previous_pregnancy':
                    loadPrevPreg();
                    break;
                case 'anc_obstetrical_history':
                    loadObstHistory();
                    break;
                case 'anc_current_pregnancy':
                    loadCurrentPreg();
                    break;
                default:
                    $('.anc-refresh').click();
            }
        });
    }

    // Auto-assess risk based on form selections
    function assessRisk() {
        const riskFactors = {
            'surgical_cervical_trauma': 'Surgical history or cervical trauma',
            'kidney_history': 'History of kidney problems',
            'diabetes_history': 'History of Diabetes',
            'lung_disease_history': 'Lung disease history',
            'medical_allergies': 'Medical allergies',
            'hypertension_history': 'History/current hypertension',
            'mental_illness': 'Mental illness',
            'heart_disease_history': 'History of heart disease'
        };

        let isRisky = false;
        const reasons = [];

        Object.keys(riskFactors).forEach(factor => {
            const field = document.querySelector(`[name="${factor}"]`);
            if (field && field.value === 'Yes') {
                isRisky = true;
                reasons.push(riskFactors[factor]);
            }
        });

        // Check HIV test for positive result
        const hivTest = document.querySelector('[name="hiv_test"]');
        if (hivTest && hivTest.value === 'Positive') {
            isRisky = true;
            reasons.push('HIV Test is Positive');
        }

        // Check STI screening for positive result
        const stiScreening = document.querySelector('[name="sti_screening"]');
        if (stiScreening && stiScreening.value === 'Positive') {
            isRisky = true;
            reasons.push('STI Screening is Positive');
        }

        // Update is_risky field
        const isRiskyField = document.querySelector('[name="is_risky"]');
        if (isRiskyField) {
            isRiskyField.value = isRisky ? '1' : '0';
        }

        // Show/hide warning with reasons
        const warningDiv = document.getElementById('risk-warning');
        const reasonsList = document.getElementById('risk-reasons');

        if (isRisky && reasons.length > 0) {
            reasonsList.innerHTML = reasons.map(r => `<li>${r}</li>`).join('');
            warningDiv.style.display = 'block';
        } else {
            warningDiv.style.display = 'none';
        }
    }

    // Add event listeners to all risk factor fields when document is ready
    $(document).ready(function() {
        const riskFields = document.querySelectorAll(
            '[name="surgical_cervical_trauma"], [name="kidney_history"], [name="diabetes_history"], [name="lung_disease_history"], [name="medical_allergies"], [name="hypertension_history"], [name="mental_illness"], [name="heart_disease_history"], [name="hiv_test"], [name="sti_screening"]'
        );

        riskFields.forEach(field => {
            field.addEventListener('change', assessRisk);
        });

        // Fix collapse functionality
        $('.card-header[data-toggle="collapse"]').on('click', function(e) {
            if (e.target.tagName === 'BUTTON') return; // Don't trigger on refresh button

            const target = $(this).data('target');
            const $target = $(target);
            const $icon = $(this).find('i');

            $target.collapse('toggle');

            $target.on('shown.bs.collapse', function() {
                $icon.removeClass('fa-chevron-down').addClass('fa-chevron-up');
            });

            $target.on('hidden.bs.collapse', function() {
                $icon.removeClass('fa-chevron-up').addClass('fa-chevron-down');
            });
        });
    });

    document.addEventListener("DOMContentLoaded", function() {

        const hivSelect = document.querySelector('[name="hiv_test"]');
        const hivSection = document.getElementById('hivPositiveSection');
        const onArt = document.getElementById('onArt');
        const artDateSection = document.getElementById('artDateSection');

        // Show/hide HIV section
        hivSelect.addEventListener('change', function() {
            if (this.value === 'Positive') {
                hivSection.style.display = 'block';
            } else {
                hivSection.style.display = 'none';

                // reset values
                document.getElementById('hivStatusType').value = '';
                onArt.value = '';
                artDateSection.style.display = 'none';
            }
        });

        // Show ART date only if ON ART
        onArt.addEventListener('change', function() {
            if (this.value === '1') {
                artDateSection.style.display = 'block';
            } else {
                artDateSection.style.display = 'none';
            }
        });


    });

    flatpickr("#art_start_date", {
        dateFormat: "Y-m-d",
        maxDate: "today"
    });
