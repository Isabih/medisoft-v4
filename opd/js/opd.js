/* OPD page helpers. 11 Sep 2026: the mouse-move validators were removed (they
   painted a red border whenever the pointer crossed an unanswered box) and
   native alert() calls now log to the console instead -- an alert freezes the
   page. Every endpoint, parameter and behaviour is otherwise unchanged. */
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
    true,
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
    true,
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
      console.error(errorThrown);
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
    url: base_url + "opd/pcmdata_old.php", // Server-side handler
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
      console.error("NOT saved: " + errorThrown);
    },
  });
}

function updateNACSelection(selectedValue, date, client, service) {
  // selectedValue is 2 for NC or 3 for AC.
  // We send an AJAX request with a "group" parameter set to "nac" so the server can handle it appropriately.
  $.ajax({
    url: base_url + "../opd/pcmdata_old.php", // Backend handler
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
      console.error("NOT saved: " + errorThrown);
    },
  });
}

// New JavaScript function to update TB screening selection
function updateTBSelection(selectedValue, date, client, service) {
  // selectedValue: 26 (Y) or 27 (N)
  $.ajax({
    url: base_url + "../opd/pcmdata_old.php", // Server-side handler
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
      console.error("NOT saved: " + errorThrown);
    },
  });
}
function checkthis(type, date, value, name, client, comment, service) {
  const input = $("#pcm" + name);
  const errorId = "error" + name;

  // Remove previous error/success messages
  $("#" + errorId).remove();

  $.ajax({
    url: base_url + "opd/pcmdata_old.php",
    type: "GET",
    data: {
      value: value,
      date: date,
      name: name,
      client: client,
      service: service,
      type: type,
      comment: comment,
    },
    success: function (data) {
      // Parse server response
      if (data.startsWith("Error:")) {
        input.after(
          '<div id="' +
            errorId +
            '" style="color:red;font-size:12px;">' +
            data +
            "</div>",
        );
      } else if (data.startsWith("Success:")) {
        input.after(
          '<div id="' +
            errorId +
            '" style="color:green;font-size:12px;">' +
            data +
            "</div>",
        );
        setTimeout(() => $("#" + errorId).fadeOut(), 3000);

        // 👇 BMI Auto Update if BMI was calculated
        const bmiMatch = data.match(/BMI:\s*([\d.]+)/);
        if (bmiMatch) {
          const bmiValue = bmiMatch[1];
          $("#pcm46").val(bmiValue);
        }
      } else {
        console.log("Unknown response:", data);
      }
    },
    error: function (jXHR, textStatus, errorThrown) {
      console.error("NOT saved: " + errorThrown);
    },
  });
}

// ================================
// UPDATE (your original function)
// ================================
function updateFeverHistorySelection(selectedValue, date, client, service) {
  $.ajax({
    url: base_url + "../APIs/opd/updateFeverHistorySelection.php",
    type: "GET",
    data: {
      value: selectedValue,
      date: date,
      client: client,
      service: service,
      type: "radio",
    },
    success: function (response) {
      console.log("Fever history updated: ", response);
      clearFeverError();
    },
    error: function (jXHR, textStatus, errorThrown) {
      console.error("Fever history NOT saved: " + errorThrown);
    },
  });
}

// ^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^
// History of fever within 48 hours
// ^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^

$(document).ready(function () {
  // Use global variables defined in HTML
  $.ajax({
    url: base_url + "../APIs/opd/updateFeverHistorySelection.php",
    type: "GET",
    data: {
      action: "get",
      date: opdData.date,
      client: opdData.client,
      service: opdData.service,
    },
    success: function (response) {
      if (typeof response === "string") {
        try {
          response = JSON.parse(response);
        } catch (e) {
          console.log("Invalid JSON response");
          return;
        }
      }

      if (response.status === "success" && response.selected !== null) {
        $("input[name='fever_history'][id='pcm" + response.selected + "']")
          .prop("checked", true);
      }
    },
  });

  // Clear error on selection
  $("input[name='fever_history']").on("change", function () {
    clearFeverError();
  });
});

// Validation
function validateFeverHistory() {
  let selected = $("input[name='fever_history']:checked").length;

  if (selected === 0) {
    $("#fever_error").show();

    $("#fever_history_container").css({
      border: "1px solid red",
      padding: "8px",
      borderRadius: "5px",
    });
  } else {
    clearFeverError();
  }
}

// Clear error
function clearFeverError() {
  $("#fever_error").hide();

  $("#fever_history_container").css({
    border: "none",
    padding: "0",
  });
}


// ==========================================
// UPDATE OUTCOME (your original logic improved)
// ==========================================
function updateOutcomeSelection(selectedValue, date, client, service) {
  $.ajax({
    url: base_url + "../APIs/opd/updateOutcomeSelection.php",
    type: "GET",
    data: {
      value: selectedValue,
      date: date,
      client: client,
      service: service,
      type: "radio",
    },
    success: function (response) {
      console.log("Outcome selection updated:", response);

      clearOutcomeError();
    },
    error: function (jXHR, textStatus, errorThrown) {
      console.error("Outcome NOT saved: " + errorThrown);
    },
  });
}

// ==========================================
// LOAD EXISTING VALUE
// ==========================================
$(document).ready(function () {
  $.ajax({
    url: base_url + "../APIs/opd/updateOutcomeSelection.php",
    type: "GET",
    data: {
      action: "get",
      date: opdData.date,
      client: opdData.client,
      service: opdData.service,
    },
    success: function (response) {
      if (typeof response === "string") {
        try {
          response = JSON.parse(response);
        } catch (e) {
          console.log("Invalid JSON response");
          return;
        }
      }

      if (response.status === "success" && response.selected !== null) {
        $("input[name='outcome_selection'][id='pcm" + response.selected + "']")
          .prop("checked", true);
      }
    },
  });

  // ==========================================
  // CLEAR ERROR WHEN SELECTED
  // ==========================================
  $("input[name='outcome_selection']").on("change", function () {
    clearOutcomeError();
  });
});

// ==========================================
// VALIDATION FUNCTION
// ==========================================
function validateOutcome() {
  let selected = $("input[name='outcome_selection']:checked").length;

  if (selected === 0) {
    $("#outcome_error").show();

    $("#outcome_container").css({
      border: "1px solid red",
      padding: "8px",
      borderRadius: "5px",
    });
  } else {
    clearOutcomeError();
  }
}

// ==========================================
// CLEAR ERROR
// ==========================================
function clearOutcomeError() {
  $("#outcome_error").hide();

  $("#outcome_container").css({
    border: "none",
    padding: "0",
  });
}