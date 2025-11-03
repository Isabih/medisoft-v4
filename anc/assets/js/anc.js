// Simple ANC front-end helper functions (Bootstrap + jQuery assumed)
const ANC_API_BASE = '../anc/api/anc_api.php';

// Global helpers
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
  $.get(ANC_API_BASE, Object.assign({action:'list', resource}, filters), function(resp){
    if(resp.status==='success'){ cb(null, resp.data); } else { cb(resp.message || 'Error'); }
  }, 'json').fail(function(xhr){ cb(xhr.responseText || 'Request failed'); });
}

function ancSave(resource, data, cb){
  $.ajax({
    url: ANC_API_BASE + '?action=save&resource=' + encodeURIComponent(resource),
    type: 'POST',
    data: JSON.stringify({data}),
    contentType: 'application/json',
    dataType: 'json'
  }).done(function(resp){
    if(resp.status==='success'){ cb(null, resp.data); } else { cb(resp.message || 'Error'); }
  }).fail(function(xhr){ cb(xhr.responseText || 'Request failed'); });
}

function ancDelete(resource, id, cb){
  $.post(ANC_API_BASE + '?action=delete&resource=' + encodeURIComponent(resource), {id}, function(resp){
    if(resp.status==='success'){ cb(null, resp.data); } else { cb(resp.message || 'Error'); }
  }, 'json').fail(function(xhr){ cb(xhr.responseText || 'Request failed'); });
}

function ancBindForm(formId, resource, extraProvider) {
  const $form = $('#' + formId);
  $form.on('submit', function(e){
    e.preventDefault();
    // Block submit when no patient is selected
    const pid = ancGetPatientId();
    if (!pid) {
      alert('No patient selected. Please select a patient to start ANC.');
      return;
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
      if(err){ alert(err); return; }
      $form[0].reset();
      $('.anc-refresh').click(); // convention: any list refresh button
    });
  });
}

function ancRenderRows($tbody, rows, cols, pk, resource){
  $tbody.empty();
  if(!rows || !rows.length){
    $tbody.append('<tr><td colspan="'+cols.length+'"><em>No records</em></td></tr>');
    return;
  }
  rows.forEach(r => {
    const tds = cols.map(c => `<td>${(r[c] ?? '')}</td>`).join('');
    const delBtn = `<button class="btn btn-sm btn-outline-danger" data-del="${r[pk]}">Delete</button>`;
    $tbody.append(`<tr>${tds}<td class="text-end">${delBtn}</td></tr>`);
  });
  $tbody.find('button[data-del]').on('click', function(){
    const id = parseInt(this.getAttribute('data-del'),10);
    if(confirm('Delete this record?')){
      ancDelete(resource, id, function(err){
        if(err){ alert(err); return; }
        $('.anc-refresh').click();
      });
    }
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

