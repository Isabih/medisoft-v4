
/* Every search below goes through load(): a newer request of the same kind cancels the one still running, so a
   slow answer to an earlier keystroke can no longer overwrite (or queue up behind) the one the user wants.
   The patient-code box also waits a moment after the last key before asking the server. */
var pendingReq = {};
function load(slot, url, targetId) {
  if (pendingReq[slot]) pendingReq[slot].abort();
  var xhttp = pendingReq[slot] = new XMLHttpRequest();
  xhttp.onreadystatechange = function() {
    if (xhttp.readyState === 4 && xhttp.status === 200) {
      if (pendingReq[slot] === xhttp) pendingReq[slot] = null;
      document.getElementById(targetId).innerHTML = xhttp.responseText;
    }
  };
  xhttp.open("GET", url, true);
  xhttp.send();
}
var searchTimers = {};
function later(slot, fn) { clearTimeout(searchTimers[slot]); searchTimers[slot] = setTimeout(fn, 300); }

function searchPatient(date, tag) {
  load('patients', "php/manage_kwivuza.php?action=search&date=" + encodeURIComponent(date) + "&tag=" + encodeURIComponent(tag), 'patients_div');
}

function searchPatientDate(date, id, tag) {
  load('patients', "php/manage_kwivuza.php?action=searchDate&date=" + encodeURIComponent(date) + "&tag=" + encodeURIComponent(tag) + "&id=" + encodeURIComponent(id), 'patients_div');
}

function searchPatientCode(id, tag) {
  later('patients', function () {
    if (String(id).trim() === '') { if (pendingReq.patients) pendingReq.patients.abort(); document.getElementById('patients_div').innerHTML = ''; return; }
    load('patients', "php/manage_kwivuza.php?action=searchcode&id=" + encodeURIComponent(id) + "&tag=" + encodeURIComponent(tag), 'patients_div');
  });
}
function searchDatePatientCode(id) {
  later('dates', function () {
    if (String(id).trim() === '') { if (pendingReq.dates) pendingReq.dates.abort(); document.getElementById('by_date_and_id').innerHTML = ''; return; }
    load('dates', "php/manage_kwivuza.php?action=searchdatecode&id=" + encodeURIComponent(id), 'by_date_and_id');
  });
}

function updateCache(id,date) {
  alert('Saved Successfully!');
  var xhttp = new XMLHttpRequest();
  xhttp.onreadystatechange = function() {
    if(xhttp.readyState = 4 && xhttp.status == 200)
    console.log(xhttp.responseText);
  };
  xhttp.open("GET", "php/manage_kwivuza.php?action=update_cache&id=" + id + "&date="+date , true);
  xhttp.send();
}

function updateVouch(id, date) {
  alert('Saved Successfully!');
  var vouch = document.getElementById('voucher').value;
  var xhttp = new XMLHttpRequest();
  xhttp.onreadystatechange = function() {
    if(xhttp.readyState = 4 && xhttp.status == 200)
    console.log(xhttp.responseText);
  };
  xhttp.open("GET", "php/manage_kwivuza.php?action=update_voucher&id=" + id + "&date="+date+"&voucher="+vouch , true);
  xhttp.send();
}

function copyToClipboard() {
  const input = document.getElementById("myInput");
  input.select();
  input.setSelectionRange(0, 99999);
  document.execCommand("copy");
  alert("Copied the text: " + input.value);
}