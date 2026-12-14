/* =============================================================================
   anc/assets/js/sections/vaccination.js — the vaccination (TD) form.
   Moved out of anc/sections/vaccination.php on 7 Oct 2026 (code quality pass, phase 4): the 1 inline
   script block of the section, unchanged and in their order, loaded where the last one stood.
   Per-visit values the PHP used to print into the script now arrive in window.ANC_CTX (set by the section just before this file).
   Relies on anc/assets/js/anc.js (ancSave / ancList / ancBindForm …) and jQuery, loaded earlier on cpn.php.
   ========================================================================== */
	$(function() {
		ancGuardPatientDetails(() => {});
		$('input[name=consultation_id]').val(ancGetConsultationId() || '');
		ancBindForm('form-vax', 'anc_vaccinations');
		loadVax();
	});

	function loadVax() {
		ancList('anc_vaccinations', {
			patient_id: ancGetPatientId()
		}, function(err, rows) {
			if (err) {
				ancToast(err);
				return;
			}
			renderVaxRows(rows);
		});
	}

	function renderVaxRows(rows) {
		const $tbody = $('#tbl-vax');
		const $form = $('#form-vax');
		const $showBtn = $('#btn-show-vax-form');

		$tbody.empty();

		// NO records → show form, hide button
		if (!rows || !rows.length) {
			$tbody.append('<tr><td colspan="8"><em>No records</em></td></tr>');
			$form.show();
			$showBtn.hide();
			return;
		}

		// HAS records → hide form, show "Add Vaccination" button
		$form.hide();
		$showBtn.show();

		rows.forEach((r, index) => {
			const editBtn =
				`<button class="btn btn-sm btn-outline-primary me-1" onclick="editVax(${r.anc_vaccination_id})">Edit</button>`;
			const delBtn =
				`<button class="btn btn-sm btn-outline-danger" onclick="deleteVax(${r.anc_vaccination_id})">Delete</button>`;
			$tbody.append(`
            <tr>
                <td>${index + 1}</td>
                <td>${r.taken_on || ''}</td>
                <td>${r.vaccine || ''}</td>
                <td>${r.dosage || ''}</td>
                <td>${r.next_appointment || ''}</td>
                <td>${r.practitioner_name || ''}</td>
                <td>${r.company || ''}</td>
                <td class="text-end">${editBtn}${delBtn}</td>
            </tr>
        `);
		});
	}


	function ancGet(resource, id, cb) {
		$.ajax({
			url: ANC_API_BASE,
			type: 'GET',
			data: {
				action: 'get',
				resource: resource,
				id: id
			},
			dataType: 'json',
			crossDomain: true,
			timeout: 30000
		}).done(function(resp) {
			if (resp.status === 'success') {
				cb(null, resp.data);
			} else {
				cb(resp.message || 'Error');
			}
		}).fail(function(xhr) {
			console.error('ancGet failed:', xhr);
			cb(xhr.responseText || 'Request failed');
		});
	}

	function editVax(id) {
		ancGet('anc_vaccinations', id, function(err, data) {
			if (err) {
				ancToast(err);
				return;
			}

			$('#form-vax').show();
			$('#btn-show-vax-form').hide();

			$('input[name=anc_vaccination_id]').val(data.anc_vaccination_id);
			$('input[name=taken_on]').val(data.taken_on);
			$('select[name=vaccine]').val(data.vaccine);
			$('select[name=dosage]').val(data.dosage);
			$('input[name=next_appointment]').val(data.next_appointment || '');
			$('input[name=practitioner]').val(data.practitioner);
			$('input[name=practitioner_name]').val(data.practitioner_name);
			$('input[name=company]').val(data.company);

			$('#btn-submit').text('Update Vaccination');
			$('#btn-cancel').show();
		});
	}


	function deleteVax(id) {
		if (confirm('Delete this vaccination record?')) {
			ancDelete('anc_vaccinations', id, function(err) {
				if (err) {
					ancToast(err);
					return;
				}
				loadVax();
			});
		}
	}
	$('#btn-show-vax-form').on('click', function() {
		resetForm();
		$('#form-vax').slideDown();
		$(this).hide();
	});

	function resetForm() {
		$('#form-vax')[0].reset();
		$('input[name=anc_vaccination_id]').val('');
		$('input[name=taken_on]').val(window.ANC_CTX.today);
		$('input[name=practitioner]').val(window.ANC_CTX.userPost);
		$('input[name=practitioner_name]').val(window.ANC_CTX.userName);
		$('input[name=company]').val(window.ANC_CTX.facility);
		$('#btn-submit').text('Add Vaccination');
		$('#btn-cancel').hide();
	}
