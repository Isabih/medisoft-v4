// get exans
function getconsum(int, type,id,insu,date,service) {
  if (window.XMLHttpRequest) {
    xmlhttp = new XMLHttpRequest();
  } else {
    xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
  }
  // alert(int + '--' + type + '--' + id + '--' + insu + '--' + date  + '--' + service );

  xmlhttp.onreadystatechange = function () {
    if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
      document.getElementById("suggesstion-box-consum").innerHTML =
        xmlhttp.responseText;
    }
  };
  xmlhttp.open("GET", "search/labsearch.php?keyword=" + int + '&type=' + type +  '&code=' + id + '&insu=' + insu + '&date=' + date + '&service=' + service, true);
  xmlhttp.send();
}
// get exams

function selectLaboratoryAct(consum,aid,type,id,insu,date,service) {
  // alert(data);
  document.getElementById("search-box-consum").value = "";
  document.getElementById("suggesstion-box-consum").style.display = "none";

  // alert(consum + '--' + aid + '--' + type + '--' + id + '--' + insu + '--' + date + '--' + service );
  var xmlhttp = new XMLHttpRequest();
  xmlhttp.open("POST", "search/addLaboratory.php", true);
  xmlhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");

  xmlhttp.onreadystatechange = function () {
    if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
      // alert(xmlhttp.responseText);
      // displayData(consum, type, id, insu, date, service);
      refreshInputData(consum, type, id, insu, date, service);
      
    }
  };
  var requestData = "act=" + consum + "&actid=" + aid + "&labo=" + type + "&code=" + id + "&insu=" + insu + "&date=" + date + "&service=" + service;
  xmlhttp.send(requestData);
}

// function refreshInputData(consum,type,id,insu,date,service) {

//   var xhr = new XMLHttpRequest();
//   xhr.open("POST", "./php/manage_card_refresh.php", true);
//   xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
//   // alert(consum + '~~' + type + '~~' + id + '~~' + insu + '~~' + date + '~~' + service);

//   xhr.onreadystatechange = function() {
//     if (xhr.readyState == 4 && xhr.status == 200) {
//       document.getElementById("laboratory_entry").innerHTML = xhr.responseText;
//       // console.log(xhr.responseText);
//     }
//   };
//   var requestData = "consum=" + consum + "&code=" + id + "&insu=" + insu + "&date=" + date + "&type=" + type + "&service=" + service;
//   // Send data to the server
//   xhr.send(requestData);
// }

function displayData(consum, type, id, insu, date, service) {

  var xhr = new XMLHttpRequest();
  xhr.open("POST", "./php/manage_card_refresh.php", true);
  xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
  // alert(consum + '~~' + type + '~~' + id + '~~' + insu + '~~' + date + '~~' + service);

  xhr.onreadystatechange = function() {
    if (xhr.readyState == 4 && xhr.status == 200) {
      document.getElementById("laboratory_entry").innerHTML = xhr.responseText;
      // console.log(xhr.responseText);
    }
  };
  var requestData = "consum=" + consum + "&code=" + id + "&insu=" + insu + "&date=" + date + "&type=" + type + "&service=" + service;
  // Send data to the server
  xhr.send(requestData);
}
