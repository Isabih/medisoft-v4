function showSuggestions(text, action) {
  // runeli(text);
  var xhttp = new XMLHttpRequest();
  xhttp.onreadystatechange = function() {
    if(xhttp.readyState = 4 && xhttp.status == 200)
      document.getElementById(action + "_suggestions").innerHTML = xhttp.responseText;
  };
  xhttp.open("GET", "scrape_login/suggestions.php?action=" + action + "&text=" + text, true);
  xhttp.send();
}

function clearSuggestions(id) { 
  var div = document.getElementById(id + "_suggestions");
  if(div)
    div.innerHTML = "";
} 

function suggestionClick(value, id, district, sector, cell, village, code_id) {
  document.getElementById(id + "s_name").value = value;
  if(id == "bene") {
    console.log(value + " = value & id = " + id + " district = " + district + " sector = " + sector + " cell = " + cell + " village = " + village + " code_id = " + code_id );
    fillBeneDetails(value, district, sector, cell, village, code_id);
  }
  clearSuggestions(id);
}

function fillBeneDetails(name, district, sector, cell, village, code_id) {
  console.log(name, district, sector, cell, village, code_id);
  getBeneDetail("famille", name, district, sector, cell, village, code_id);
  getBeneDetail("benes_sex", name, district, sector, cell, village, code_id);
  getBeneDetail("benes_age", name, district, sector, cell, village, code_id);
  getBeneDetail("benes_eligibility", name, district, sector, cell, village, code_id);
  getBeneDetail("benes_district", name, district, sector, cell, village, code_id);
  getBeneDetail("benes_sector", name, district, sector, cell, village, code_id);
  getBeneDetail("benes_cell", name, district, sector, cell, village, code_id);
  getBeneDetail("benes_village", name, district, sector, cell, village, code_id);
  getBeneDetail("benes_chef", name, district, sector, cell, village, code_id);
  getBeneDetail("benes_cat", name, district, sector, cell, village, code_id);
}

function getBeneDetail(id, name, district, sector, cell, village, code_id) {
  var xhttp = new XMLHttpRequest();
  xhttp.onreadystatechange = function() {
    if (xhttp.readyState = 4 && xhttp.status == 200)
      if (id == "benes_chef") {
        document.getElementById(id).value = code_id;
      } else {
        if (id == "benes_eligibility") {
          document.getElementById(id).innerHTML = xhttp.responseText;        
        }else{
          document.getElementById(id).value = xhttp.responseText;        
        }
      }
  };
  xhttp.open("GET", "scrape_login/suggestions.php?action=" + id + "&name=" + name, true);
  xhttp.send();
}

document.addEventListener("click", (evt) => {
    const dn3 = document.getElementById("bene_suggestions");
    const dn4 = document.getElementById("beneficiary");
    const dn5 = document.getElementById("bene_eligibility");
    const dn6 = document.getElementById("famille");
    let te = evt.target;
    do {
        if (te == dn3 || te == dn4 || te == dn5 || te == dn6)
          return;
        te = te.parentNode;
    } while(te);
    clearSuggestions("bene");
});


