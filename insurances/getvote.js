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
  xmlhttp.open("GET", "../sec.php?district=" + int, true);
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
  xmlhttp.open("GET", "../sec.php?districtp=" + int, true);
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
  xmlhttp.open("GET", "../sec.php?sectorp=" + int, true);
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
  xmlhttp.open("GET", "../sec.php?cellp=" + int, true);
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
  xmlhttp.open("GET", "../datedetails.php?date=" + int, true);
  xmlhttp.send();
}

function getVote2(int) {
  if (window.XMLHttpRequest) {
    // code for IE7+, Firefox, Chrome, Opera, Safari
    xmlhttp = new XMLHttpRequest();
  } else { // code for IE6, IE5
    xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
  }
  xmlhttp.onreadystatechange = function() {
    if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
      document.getElementById("poll2").innerHTML = xmlhttp.responseText;
      // document.getElementById("rssb2").style.display='none';
      // document.getElementById("rssb").style.display='none';
    }
    if (xmlhttp.readyState == 4 && xmlhttp.status == 200 && int.length == 16) {
      getVote5(int);
    }
  }
  xmlhttp.open("GET", "../clid.php?codec=" + int, true);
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
  xmlhttp.open("GET", "../districs.php?codec=" + int, true);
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
  xmlhttp.open("GET", "../ages.php?age=" + int, true);
  xmlhttp.send();
}

function getVote5(int) {
  //     checkFileUpdated(function(result) {
  //   // console.log('Returned value:', result);
  //   if(result===1){
  //     document.getElementById('loader').style.display = 'block';
  //     var interval = setInterval(checkFileUpdated, 1000);
  //   }else{
  //     document.getElementById('loader').style.display = 'none';
  //     clearInterval(interval);
  //   }
  // });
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

  // Start the interval
  // startChecking();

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
  xmlhttp.open("GET", "../scrape_login/sending.php?idx=" + int, true);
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
  xhttp.open("GET", "../scrape_login/sending.php?username=" + username + "&password=" + password, true);
  xhttp.send();
}