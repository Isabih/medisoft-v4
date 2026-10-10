
function searchPatient(date, tag) { 
    var xhttp = new XMLHttpRequest();
    xhttp.onreadystatechange = function() {
      if(xhttp.readyState = 4 && xhttp.status == 200)
        document.getElementById('patients_div').innerHTML = xhttp.responseText;
    };
    xhttp.open("GET", "php/manage_kwivuza.php?action=search&date=" + date + "&tag=" + tag, true);
    xhttp.send();
}

function searchPatientDate(date, id, tag) { 
  var xhttp = new XMLHttpRequest();
  xhttp.onreadystatechange = function() {
    if(xhttp.readyState = 4 && xhttp.status == 200)
      document.getElementById('patients_div').innerHTML = xhttp.responseText;
  };
  xhttp.open("GET", "php/manage_kwivuza.php?action=searchDate&date=" + date + "&tag=" + tag + "&id=" + id, true);
  xhttp.send();
}

function searchPatientCode(id, tag) { 
    var xhttp = new XMLHttpRequest();
    xhttp.onreadystatechange = function() {
      if(xhttp.readyState = 4 && xhttp.status == 200)
        document.getElementById('patients_div').innerHTML = xhttp.responseText;
    };
    xhttp.open("GET", "php/manage_kwivuza.php?action=searchcode&id=" + id + "&tag=" + tag, true);
    xhttp.send();
}
function searchDatePatientCode(id) { 
    var xhttp = new XMLHttpRequest();
    xhttp.onreadystatechange = function() {
      if (xhttp.readyState = 4 && xhttp.status == 200)
        // console.log(xhttp.responseText);
        document.getElementById('by_date_and_id').innerHTML = xhttp.responseText;
    };
    xhttp.open("GET", "php/manage_kwivuza.php?action=searchdatecode&id=" + id, true);
    xhttp.send();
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