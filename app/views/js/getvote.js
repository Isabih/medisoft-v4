function getVote(int) {
  if (window.XMLHttpRequest) {
    // code for IE7+, Firefox, Chrome, Opera, Safari
    xmlhttp = new XMLHttpRequest();
  } else { // code for IE6, IE5
    xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
  }
  xmlhttp.onreadystatechange = function() {
    if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
      document.getElementById("poll").innerHTML = xmlhttp.responseText;
    }
  }
  xmlhttp.open("GET", "sec.php?district=" + int, true);
  xmlhttp.send();
}

function getVotep(int) {
  if (window.XMLHttpRequest) {
    // code for IE7+, Firefox, Chrome, Opera, Safari
    xmlhttp = new XMLHttpRequest();
  } else { // code for IE6, IE5
    xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
  }
  xmlhttp.onreadystatechange = function() {
    if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
      document.getElementById("pollz").innerHTML = xmlhttp.responseText;
    }
  }
  xmlhttp.open("GET", "sec.php?districtp=" + int, true);
  xmlhttp.send();
}

function getVotepa(int) {
  if (window.XMLHttpRequest) {
    // code for IE7+, Firefox, Chrome, Opera, Safari
    xmlhttp = new XMLHttpRequest();
  } else { // code for IE6, IE5
    xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
  }
  xmlhttp.onreadystatechange = function() {
    if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
      document.getElementById("pollza").innerHTML = xmlhttp.responseText;
    }
  }
  xmlhttp.open("GET", "sec.php?sectorp=" + int, true);
  xmlhttp.send();
}

function getVotepad(int) {
  if (window.XMLHttpRequest) {
    // code for IE7+, Firefox, Chrome, Opera, Safari
    xmlhttp = new XMLHttpRequest();
  } else { // code for IE6, IE5
    xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
  }
  xmlhttp.onreadystatechange = function() {
    if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
      document.getElementById("pollzad").innerHTML = xmlhttp.responseText;
    }
  }
  xmlhttp.open("GET", "sec.php?cellp=" + int, true);
  xmlhttp.send();
}

function getVote1(int) {
  if (window.XMLHttpRequest) {
    // code for IE7+, Firefox, Chrome, Opera, Safari
    xmlhttp = new XMLHttpRequest();
  } else { // code for IE6, IE5
    xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
  }
  xmlhttp.onreadystatechange = function() {
    if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
      document.getElementById("poll1").innerHTML = xmlhttp.responseText;
    }
  }
  xmlhttp.open("GET", "datedetails.php?date=" + int, true);
  xmlhttp.send();
}

function getVote2(int) {
  const xmlhttp = new XMLHttpRequest();
  xmlhttp.onreadystatechange = function () {
    if (xmlhttp.readyState === 4 && xmlhttp.status === 200) {
      document.getElementById("poll2").innerHTML = xmlhttp.responseText;

      // Rebind Go button logic after dynamic load
      $(".go-btn").off("click").on("click", function () {
        const clientId = $(this).data("client-id");
        const date = $(this).data("date");
        const selectId = $(this).data("select-id");
        const serviceId = $("#" + selectId).val();

        if (!serviceId) {
          alert("Please select a service.");
          return;
        }

        $.ajax({
          url: "http://localhost/hie/medisoft/app/api/add_service.php",
          type: "POST",
          data: {
            client_id: clientId,
            service_id: serviceId,
            date: date
          },
          success: function (response) {
            let data;
            try {
              data = JSON.parse(response);
            } catch (e) {
              // alert("Invalid response from server.");
              return;
            }
            if (data.status === "success") {
              window.location.href = `detail/details.php?client_id=${clientId}&date=${date}&service=${serviceId}`;
            } else {
              // alert("Failed to add service: " + (data.message || "Unknown error"));
            }
          },
          error: function () {
            alert("Error connecting to the server.");
          }
        });
      });
    }

    if (xmlhttp.readyState === 4 && xmlhttp.status === 200 && int.length === 16) {
      getVote5(int);
    }
  };

  xmlhttp.open("GET", "clid.php?codec=" + int, true);
  xmlhttp.send();
}


function getVote3(int) {
  if (window.XMLHttpRequest) {
    // code for IE7+, Firefox, Chrome, Opera, Safari
    xmlhttp = new XMLHttpRequest();
  } else { // code for IE6, IE5
    xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
  }
  xmlhttp.onreadystatechange = function() {
    if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
      document.getElementById("poll3").innerHTML = xmlhttp.responseText;
    }
  }
  xmlhttp.open("GET", "districs.php?codec=" + int, true);
  xmlhttp.send();
}

function getVote4(int) {
  if (window.XMLHttpRequest) {
    // code for IE7+, Firefox, Chrome, Opera, Safari
    xmlhttp = new XMLHttpRequest();
  } else { // code for IE6, IE5
    xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
  }
  xmlhttp.onreadystatechange = function() {
    if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
      document.getElementById("poll4").innerHTML = xmlhttp.responseText;
    }
  }
  xmlhttp.open("GET", "ages.php?age=" + int, true);
  xmlhttp.send();
}

function getVote5(int) {

  if (window.XMLHttpRequest) {
    // code for IE7+, Firefox, Chrome, Opera, Safari
    xmlhttp = new XMLHttpRequest();
  } else { // code for IE6, IE5
    xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
  }
  function startChecking() {
    var interval = setInterval(function() {
      checkFileUpdated(function(result) {
        if (result === '1') {
          document.getElementById('loader').style.display = 'block';
        } else {
          document.getElementById('loader').style.display = 'none';
          clearInterval(interval);
        }
      });
    }, 1000);
  }

  // code for IE7+, Firefox, Chrome, Opera, Safari
  if (window.XMLHttpRequest) {
    xmlhttp = new XMLHttpRequest();
  } else {
    xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
  }
  xmlhttp.onreadystatechange = function() {
    if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
      console.log(xmlhttp.responseText);
    }
  }
  alert(int);

  xmlhttp.open("GET", "scrape_login/sending.php?idx=" + int, true);
  xmlhttp.send();
}

function stringleng(inputtxt) {
  var field = inputtxt.value;
  if (isNaN(field)) {
    alert("Please Enter a valid date !");
    return false;
    document.form1.date.focus();
  }
}

function tryit() {
  document.getElementById("rssb").style.display = 'block';
  document.getElementById("rssb2").style.display = 'block';
  document.getElementById("poll2").style.display = 'none';
}

function countId(id) {
  if (id.length == 16) {

    getVote5(id);
  }
}

function senddata(event) {
  event.preventDefault();
  let username = event.target.username.value;
  let password = event.target.pswd.value;
  // let loginBtn = getElementById('login_btn');    
  var xhttp = new XMLHttpRequest();
  xhttp.onreadystatechange = function() {
    if (xhttp.readyState = 4 && xhttp.status == 200) {
      console.log(xhttp.responseText);
    }
  };
  xhttp.open("GET", "scrape_login/sending.php?username=" + username + "&password=" + password, true);
  xhttp.send();
}