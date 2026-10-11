function getVote(int, id, date, service) {
  if (window.XMLHttpRequest) {
    // code for IE7+, Firefox, Chrome, Opera, Safari
    xmlhttp = new XMLHttpRequest();
  } else {
    // code for IE6, IE5
    xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
  }
  xmlhttp.onreadystatechange = function () {
    if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
      document.getElementById("poll").innerHTML = xmlhttp.responseText;
    }
  };
  xmlhttp.open(
    "GET",
    "test.php?product=" +
      int +
      "&id=" +
      id +
      "&date=" +
      date +
      "&service=" +
      service,
    true
  );
  xmlhttp.send();
}

function getVote1(int, id, date, insu) {
  if (window.XMLHttpRequest) {
    // code for IE7+, Firefox, Chrome, Opera, Safari
    xmlhttp = new XMLHttpRequest();
  } else {
    // code for IE6, IE5
    xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
  }
  xmlhttp.onreadystatechange = function () {
    if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
      document.getElementById("poll1").innerHTML = xmlhttp.responseText;
    }
  };
  xmlhttp.open(
    "GET",
    "find_diag.php?product=" +
      int +
      "&id=" +
      id +
      "&date=" +
      date +
      "&insu=" +
      insu,
    true
  );
  xmlhttp.send();
}
function autoRefresh(service) {
  var x = 1;
  $.ajax({
    url: "co-waiting-list.php",
    type: "GET",
    data: "service=" + service,
    success: function (data) {
      $("#form_output").html(data);
      console.log(data);
    },
    error: function (jXHR, textStatus, errorThrown) {
      alert(errorThrown);
    },
  }); // AJAX Get Jquery statment
}

function run(service, id, date) {
  window.location =
    "consultation.php?service=" + service + "&code=" + id + "&date=" + date;
}

// New JavaScript function to update the zone selection
function updateZoneSelection(selectedValue, date, client, service) {
  // The "selectedValue" is one of 39, 40, or 41 indicating which option was selected.
  // Using AJAX we send the new selection to the server.
  $.ajax({
    url: base_url +"consultation/pcmdata_old.php", // Server-side handler
    type: "GET",
    // Pass the selected indicator id (value), the date, client, service,
    // and add a group parameter to indicate this is the zone group update.
    data:
      "value=" +
      selectedValue +
      "&date=" +
      date +
      "&group=zone" +
      "&client=" +
      client +
      "&service=" +
      service +
      "&type=radio",
    success: function (data) {
      console.log("Server response: " + data);
    },
    error: function (jXHR, textStatus, errorThrown) {
      alert("Error: " + errorThrown);
    },
  });
}

function updateNACSelection(selectedValue, date, client, service) {
  // selectedValue is 2 for NC or 3 for AC.
  // We send an AJAX request with a "group" parameter set to "nac" so the server can handle it appropriately.
  $.ajax({
    url: base_url +"consultation/pcmdata_old.php", // Backend handler
    type: "GET",
    data:
      "value=" +
      selectedValue +
      "&date=" +
      date +
      "&group=nac" +
      "&client=" +
      client +
      "&service=" +
      service +
      "&type=radio",
    success: function (data) {
      console.log("Server response: " + data);
    },
    error: function (jXHR, textStatus, errorThrown) {
      alert("Error: " + errorThrown);
    },
  });
}

// New JavaScript function to update TB screening selection
function updateTBSelection(selectedValue, date, client, service) {
  // selectedValue: 26 (Y) or 27 (N)
  $.ajax({
    url: base_url +"consultation/pcmdata_old.php", // Server-side handler
    type: "GET",
    data:
      "value=" +
      selectedValue +
      "&date=" +
      date +
      "&group=tb" + // Group flag for TB screening
      "&client=" +
      client +
      "&service=" +
      service +
      "&type=radio",
    success: function (data) {
      console.log("Server response: " + data);
    },
    error: function (jXHR, textStatus, errorThrown) {
      alert("Error: " + errorThrown);
    },
  });
}
function checkthis(type, date, value, name, client, comment, service) {
  if (
    type == "text" ||
    type == "textarea" ||
    type == "date" ||
    type == "select-one"
  ) {
    $.ajax({
      url: base_url +"consultation/pcmdata_old.php",
      type: "GET",
      data:
        "value=" +
        value +
        "&date=" +
        date +
        "&name=" +
        name +
        "&client=" +
        client +
        "&service=" +
        service +
        "&type=" +
        type +
        "&comment=" +
        comment,
      success: function (data) {
        console.log(data);
      },
      error: function (jXHR, textStatus, errorThrown) {
        alert(errorThrown);
      },
    });
  } else {
    var y = document.getElementById("pcm" + value).type;
    if (y == "checkbox") {
      var x = document.getElementById("pcm" + value).checked;
      if (x) {
        $.ajax({
          url: base_url +"consultation/pcmdata_old.php",
          type: "GET",
          data:
            "value=" +
            value +
            "&date=" +
            date +
            "&name=" +
            name +
            "&client=" +
            client +
            "&service=" +
            service +
            "&type=" +
            y +
            "&comment=" +
            comment +
            "&action=" +
            x,
          success: function (data) {
            console.log(data);
          },
          error: function (jXHR, textStatus, errorThrown) {
            alert(errorThrown);
          },
        });
      }

      if (!x) {
        $.ajax({
          url: base_url +"consultation/pcmdata_old.php",
          type: "GET",
          data:
            "value=" +
            value +
            "&date=" +
            date +
            "&name=" +
            name +
            "&client=" +
            client +
            "&service=" +
            service +
            "&type=" +
            y +
            "&comment=" +
            comment +
            "&action=" +
            x,
          success: function (data) {
            console.log(data);
          },
          error: function (jXHR, textStatus, errorThrown) {
            alert(errorThrown);
          },
        });
      }
    }

    if (y == "radio") {
      var x = document.getElementById("pcm" + value).checked;
      if (x) {
        $.ajax({
          url: base_url +"consultation/pcmdata_old.php",
          type: "GET",
          data:
            "value=" +
            value +
            "&date=" +
            date +
            "&name=" +
            name +
            "&client=" +
            client +
            "&service=" +
            service +
            "&type=" +
            y +
            "&comment=" +
            comment +
            "&action=" +
            x,
          success: function (data) {
            console.log(data);
          },
          error: function (jXHR, textStatus, errorThrown) {
            alert(errorThrown);
          },
        });
      }

      if (!x) {
        $.ajax({
          url: base_url +"consultation/pcmdata_old.php",
          type: "GET",
          data:
            "value=" +
            value +
            "&date=" +
            date +
            "&name=" +
            name +
            "&client=" +
            client +
            "&service=" +
            service +
            "&type=" +
            y +
            "&comment=" +
            comment +
            "&action=" +
            x,
          success: function (data) {
            console.log(data);
          },
          error: function (jXHR, textStatus, errorThrown) {
            alert(errorThrown);
          },
        });
      }
    }
  }
}
