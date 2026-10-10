
function searchPatient(date, tag) { 
    var xhttp = new XMLHttpRequest();
    xhttp.onreadystatechange = function() {
      if(xhttp.readyState = 4 && xhttp.status == 200)
        document.getElementById('patients_div').innerHTML = xhttp.responseText;
    };
    xhttp.open("GET", "php/manage_mutuel.php?action=search&date=" + date + "&tag=" + tag, true);
    xhttp.send();
}

function searchPatientCode(id, tag) { 
    var xhttp = new XMLHttpRequest();
    xhttp.onreadystatechange = function() {
      if(xhttp.readyState = 4 && xhttp.status == 200)
        document.getElementById('patients_div').innerHTML = xhttp.responseText;
    };
    xhttp.open("GET", "php/manage_mutuel.php?action=searchcode&id=" + id + "&tag=" + tag, true);
    xhttp.send();
}
  
function updateMutuel(id,date) {
  alert('Saved Successfully!');
  var xhttp = new XMLHttpRequest();
  xhttp.onreadystatechange = function() {
    if(xhttp.readyState = 4 && xhttp.status == 200)
    console.log(xhttp.responseText);
  };
  xhttp.open("GET", "php/manage_mutuel.php?action=update_mutuel&id=" + id + "&date="+date , true);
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
  xhttp.open("GET", "php/manage_mutuel.php?action=update_voucher&id=" + id + "&date="+date+"&voucher="+vouch , true);
  xhttp.send();
}

function copyToClipboard() {
  const input = document.getElementById("myInput");
  input.select();
  input.setSelectionRange(0, 99999);
  document.execCommand("copy");
  alert("Copied the text: " + input.value);
}