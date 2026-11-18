// Simple ANC front-end helper functions (Bootstrap + jQuery assumed)
// Dynamic API base to work with remote IP access
// 7 Oct 2026: every ANC section includes this file, so it runs several times on cpn.php — `const` threw
// "Identifier 'ANC_API_BASE' has already been declared" on each repeat. `var` tolerates re-declaration.
var ANC_API_BASE = (function() {
  const path = window.location.pathname;
  const segments = path.split('/');
  const ancIndex = segments.lastIndexOf('anc');
  if (ancIndex !== -1) {
    const basePath = segments.slice(0, ancIndex + 1).join('/');
    return basePath + '/api/anc_api.php';
  }
  return '../anc/api/anc_api.php'; // fallback
})();

// Global helpers
/* A non-blocking message to the midwife (save results, validation). anc-ui.js provides the toast
   (window.ancToastShow); until it has loaded, the browser's alert is the fallback. */
function ancToast(msg){
  if (typeof window.ancToastShow === 'function') return window.ancToastShow(msg);
  window.alert(msg);
}

function ancFmtDT(val){
  if(!val) return null;
  const s = String(val);
  if(s.includes('T')){
    const [d,t] = s.split('T');
    return `${d} ${t}:00`;
  }
  return s;
}
function norm01(v){
  if(v===undefined || v===null || v==='') return 0;
  const n = parseInt(v,10);
  if(isNaN(n)) return 0;
  return n ? 1 : 0;
}

// Expose helpers globally in case inline scripts call them
if (typeof window !== 'undefined') {
  window.ancFmtDT = window.ancFmtDT || ancFmtDT;
  window.norm01 = window.norm01 || norm01;
}

function ancGetPatientId() {
  // Prefer global injected by parent page if available (e.g., cpn.php)
  if (typeof window.CLIENT_ID !== 'undefined' && window.CLIENT_ID) {
    const g = parseInt(window.CLIENT_ID, 10);
    if (!isNaN(g) && g > 0) return g;
  }
  // Fallback to URL param
  const params = new URLSearchParams(window.location.search);
  const pid = parseInt(params.get('client_id') || params.get('patient_id') || '0', 10);
  return isNaN(pid) ? 0 : pid;
}

function ancGetConsultationId() {
  return parseInt(localStorage.getItem('anc_active_consultation_id') || '0', 10) || 0;
}

function ancSetConsultationId(id) {
  localStorage.setItem('anc_active_consultation_id', String(id || 0));
}

function ancList(resource, filters={}, cb){
  $.ajax({
    url: ANC_API_BASE,
    type: 'GET',
    data: Object.assign({action:'list', resource}, filters),
    dataType: 'json',
    crossDomain: true,
    timeout: 30000
  }).done(function(resp){
    if(resp.status==='success'){ cb(null, resp.data); } else { cb(resp.message || 'Error'); }
  }).fail(function(xhr){ 
    console.error('ancList failed:', xhr);
    cb(xhr.responseText || 'Request failed'); 
  });
}

function ancSave(resource, data, cb){
  $.ajax({
    url: ANC_API_BASE + '?action=save&resource=' + encodeURIComponent(resource),
    type: 'POST',
    data: JSON.stringify({data}),
    contentType: 'application/json',
    dataType: 'json',
    crossDomain: true,
    xhrFields: {
      withCredentials: false
    },
    timeout: 30000
  }).done(function(resp){
    console.log('API Response:', resp);
    if(resp.status==='success'){ cb(null, resp.data); } else { 
      // Convert technical errors to user-friendly messages
      let errorMsg = resp.message || 'Error';
      if(errorMsg.includes('diabetes_history')){
        errorMsg = 'Please fill the Diabetes History field';
      } else if(errorMsg.includes('Data truncated')){
        const match = errorMsg.match(/column '([^']+)'/);
        if(match){
          const fieldName = match[1].replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
          errorMsg = `Please fill the ${fieldName} field`;
        } else {
          errorMsg = 'Please fill all required fields';
        }
      } else if(errorMsg.includes('catchment_area')){
        errorMsg = 'Please select a Catchment Area';
      } else if(errorMsg.includes('visit_date')){
        errorMsg = 'Please select a Visit Date';
      } else if(errorMsg.includes('surgical_cervical_trauma')){
        errorMsg = 'Please select Surgical History or Cervical Trauma';
      } else if(errorMsg.includes('kidney_history')){
        errorMsg = 'Please select History of Kidney Problems';
      } else if(errorMsg.includes('taking_medicines')){
        errorMsg = 'Please select if currently taking medicines';
      } else if(errorMsg.includes('diabetes_history')){
        errorMsg = 'Please select History of Diabetes';
      } else if(errorMsg.includes('lung_disease_history')){
        errorMsg = 'Please select Lung Disease History';
      } else if(errorMsg.includes('medical_allergies')){
        errorMsg = 'Please select if there are any medical allergies';
      } else if(errorMsg.includes('hypertension_history')){
        errorMsg = 'Please select History/Current Hypertension';
      } else if(errorMsg.includes('heart_disease_history')){
        errorMsg = 'Please select History of Heart Disease';
      } else if(errorMsg.includes('premature_delivery')){
        errorMsg = 'Please select History of Premature Delivery';
      } else if(errorMsg.includes('macrosomia')){
        errorMsg = 'Please select History of Macrosomia';
      } else if(errorMsg.includes('congenital_malformation')){
        errorMsg = 'Please select Congenital Fetal Malformation';
      } else if(errorMsg.includes('hypertension_disorders')){
        errorMsg = 'Please select Hypertension Disorders';
      } else if(errorMsg.includes('previous_cs')){
        errorMsg = 'Please select Previous Cesarean Section';
      } else if(errorMsg.includes('multiple_pregnancy')){
        errorMsg = 'Please select Multiple Pregnancy';
      } else if(errorMsg.includes('fp_before_pregnancy')){
        errorMsg = 'Please select Family Planning Before Pregnancy';
      } else if(errorMsg.includes('cannot be null') || errorMsg.includes('NOT NULL')){
        const match = errorMsg.match(/column '([^']+)'/);
        if(match){
          const fieldName = match[1].replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
          errorMsg = `Please fill the ${fieldName} field`;
        } else {
          errorMsg = 'Please fill all required fields';
        }
      } else if(errorMsg.includes('required') || errorMsg.includes('empty')){
        errorMsg = 'Please fill all required fields marked with *';
      }
      cb(errorMsg);
    }
  }).fail(function(xhr){ 
    console.error('API Error:', xhr.responseText);
    try {
      const err = JSON.parse(xhr.responseText);
      cb(err.message || 'Request failed');
    } catch(e) {
      cb(xhr.responseText || 'Request failed. Please try again.');
    }
  });
}

function ancDelete(resource, id, cb){
  console.log('Delete request:', resource, id);
  $.ajax({
    url: ANC_API_BASE + '?action=delete&resource=' + encodeURIComponent(resource),
    type: 'POST',
    data: {id},
    dataType: 'json',
    crossDomain: true,
    timeout: 30000
  }).done(function(resp){
    console.log('Delete response:', resp);
    if(resp.status==='success'){ cb(null, resp.data); } else { cb(resp.message || 'Error'); }
  }).fail(function(xhr){ 
    console.error('Delete error:', xhr.responseText);
    cb(xhr.responseText || 'Request failed'); 
  });
}

function ancBindForm(formId, resource, extraProvider, successCallback) {
  const $form = $('#' + formId);
  // ancToast(resource + ' form binding initialized.' + (extraProvider ? ' with extraProvider.' : ''));
  $form.on('submit', function(e){
    e.preventDefault();
    // Block submit when no patient is selected
    const pid = ancGetPatientId();
    if (!pid) {
      ancToast('No patient selected. Please select a patient to start ANC.');
      return;
    }
    
    // Validate required fields for General Information form
    if (formId === 'form-anc-general-info') {
      const requiredFields = [
        {name: 'surgical_cervical_trauma', label: 'Surgical history or cervical trauma'},
        {name: 'kidney_history', label: 'History of kidney problems'},
        {name: 'taking_medicines', label: 'Currently taking medicines'},
        {name: 'diabetes_history', label: 'History of Diabetes'},
        {name: 'lung_disease_history', label: 'Lung disease history'},
        {name: 'medical_allergies', label: 'Medical allergies'},
        {name: 'hypertension_history', label: 'History/current hypertension'},
        {name: 'heart_disease_history', label: 'History of heart disease'},
        {name: 'torch_screening', label: 'TORCH Screening'},
        {name: 'sti_screening', label: 'STI Screening'}
      ];
      
      for (const field of requiredFields) {
        const value = $form.find(`[name="${field.name}"]`).val();
        if (!value || value === '... Select ...') {
          ancToast(`Please fill the required field: ${field.label}`);
          $form.find(`[name="${field.name}"]`).focus();
          return;
        }
      }
      
      // Check conditional required fields
      if ($form.find('[name="taking_medicines"]').val() === 'Yes') {
        if (!$form.find('[name="specify_medicines"]').val()) {
          ancToast('Please specify the medicines');
          $form.find('[name="specify_medicines"]').focus();
          return;
        }
      }
      
      if ($form.find('[name="diabetes_history"]').val() === 'Yes') {
        if (!$form.find('[name="diabetes_medication"]').val() || $form.find('[name="diabetes_medication"]').val() === '... Select ...') {
          ancToast('Please select if currently on diabetes medication');
          $form.find('[name="diabetes_medication"]').focus();
          return;
        }
        if ($form.find('[name="diabetes_medication"]').val() === 'Yes' && !$form.find('[name="diabetes_medication_specify"]').val()) {
          ancToast('Please specify diabetes medication');
          $form.find('[name="diabetes_medication_specify"]').focus();
          return;
        }
      }
      
      if ($form.find('[name="medical_allergies"]').val() === 'Yes' && !$form.find('[name="allergy_spec"]').val()) {
        ancToast('Please specify allergies');
        $form.find('[name="allergy_spec"]').focus();
        return;
      }
      
      if ($form.find('[name="hypertension_history"]').val() === 'Yes') {
        if (!$form.find('[name="hypertension_medication"]').val() || $form.find('[name="hypertension_medication"]').val() === '... Select ...') {
          ancToast('Please select if currently on hypertension medication');
          $form.find('[name="hypertension_medication"]').focus();
          return;
        }
      }
    }
    const formData = Object.fromEntries(new FormData(this).entries());
    // Normalize checkboxes
    $(this).find('input[type=checkbox]').each(function(){
      formData[this.name] = this.checked ? 1 : 0;
    });
    // Ensure patient_id and consultation_id where expected
    formData['patient_id'] = pid;
    if($('#'+formId+' [name=consultation_id]').length){
      formData['consultation_id'] = ancGetConsultationId();
    }
    if(typeof extraProvider === 'function'){
      try {
        Object.assign(formData, extraProvider() || {});
      } catch (e) {
        console.error('extraProvider error:', e);
      }
    }
    ancSave(resource, formData, function(err, data){
      if(err){ 
        ancToast(err); 
        return; 
      }
      ancToast('Data saved successfully!');
      $form[0].reset();
      $('.anc-refresh').click(); // convention: any list refresh button
      
      // Call success callback if provided
      if(typeof successCallback === 'function'){
        try {
          successCallback(data);
        } catch (e) {
          console.error('successCallback error:', e);
        }
      }
    });
  });
}

function ancRenderRows($tbody, rows, cols, pk, resource, formId){
  $tbody.empty();
  if(!rows || !rows.length){
    $tbody.append('<tr><td colspan="'+(cols.length+1)+'"><em>No records</em></td></tr>');
    return;
  }
  rows.forEach((r, index) => {
    // Skip first column (ID) and use index+1 instead
    const tds = cols.slice(1).map(c => `<td>${(r[c] ?? '')}</td>`).join('');
    const indexTd = `<td>${index + 1}</td>`;
    const viewBtn = `<button class="btn btn-sm btn-outline-info me-1" data-view="${r[pk]}" title="View"><i class="fas fa-eye"></i></button>`;
    const editBtn = `<button class="btn btn-sm btn-outline-primary me-1" data-edit="${r[pk]}" title="Edit"><i class="fas fa-edit"></i></button>`;
    const delBtn = `<button class="btn btn-sm btn-outline-danger" data-del="${r[pk]}" title="Delete"><i class="fas fa-trash"></i></button>`;
    $tbody.append(`<tr>${indexTd}${tds}<td class="text-end">${viewBtn}${editBtn}${delBtn}</td></tr>`);
  });
  $tbody.find('button[data-view]').on('click', function(){
    const id = parseInt(this.getAttribute('data-view'),10);
    const record = rows.find(r => r[pk] === id);
    if(record){
      let html = '<div class="table-responsive"><table class="table table-sm table-bordered">';
      Object.keys(record).forEach(k => {
        html += `<tr><th>${k.replace(/_/g,' ')}</th><td>${record[k] ?? ''}</td></tr>`;
      });
      html += '</table></div>';
      const modal = $('<div class="modal fade" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">View Record</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body">'+html+'</div></div></div></div>');
      modal.modal('show').on('hidden.bs.modal', function(){ modal.remove(); });
    }
  });
  $tbody.find('button[data-edit]').on('click', function(){
    const id = parseInt(this.getAttribute('data-edit'),10);
    const record = rows.find(r => r[pk] === id);
    if(record){
      const targetFormId = formId || ('form-anc-' + resource.replace('anc_','').replace(/_/g,'-'));
      const $form = $('#'+targetFormId);
      if($form.length){
        Object.keys(record).forEach(k => {
          const $field = $form.find(`[name="${k}"]`);
          if($field.length) $field.val(record[k]);
        });
        $form[0].scrollIntoView({behavior:'smooth', block:'center'});
      }
    }
  });
  $tbody.find('button[data-del]').on('click', function(e){
    e.preventDefault();
    e.stopPropagation();
    const id = parseInt(this.getAttribute('data-del'),10);
    if(!confirm('Are you sure you want to delete this record? This action cannot be undone.')) return;
    ancDelete(resource, id, function(err){
      if(err){ 
        ancToast('Delete failed: ' + err); 
        return; 
      }
      ancToast('Record deleted successfully!');
      $('.anc-refresh').click();
    });
  });
}

function ancGuardPatientDetails(cbIfOk){
  const pid = ancGetPatientId();
  if (!pid) {
    const alertHtml = '<div class="alert alert-warning"><strong>No patient selected.</strong> Please select a patient to start ANC.</div>';
    $('.anc-guard-container').html(alertHtml);
    return;
  }
  $.get(ANC_API_BASE, {action:'list', resource:'anc_patient_details', patient_id: pid}, function(resp){
    if(resp.status==='success' && resp.data && resp.data.length){
      cbIfOk();
    }else{
      const alertHtml = '<div class="alert alert-warning"><strong>Patient detail of pregnant woman needed.</strong> Please fill the Patient Details tab.</div>';
      $('.anc-guard-container').html(alertHtml);
    }
  }, 'json');
}

function ancCheckDischargeAndDisable(){
  const pid = ancGetPatientId();
  if (!pid) return;
  
  const apiPath = window.location.pathname.split('/').slice(0, -1).join('/') + '/api/check_discharge.php';
  $.get(apiPath, {patient_id: pid}, function(resp){
    if(resp.status === 'success' && resp.discharged){
      // Disable all inputs, textareas, selects, and buttons except in discharge tab
      $('input, textarea, select, button').not('#tab-discharge input, #tab-discharge textarea, #tab-discharge select, #tab-discharge button').prop('disabled', true);
      
      // Show alert
      const alertHtml = `<div class="alert alert-danger"><strong>Patient Discharged:</strong> This patient has been discharged with status "${resp.discharge_status}". All inputs are disabled.</div>`;
      if(!$('.discharge-alert').length){
        $('.anc-guard-container').prepend('<div class="discharge-alert">' + alertHtml + '</div>');
      }
    }
  }, 'json');
}

