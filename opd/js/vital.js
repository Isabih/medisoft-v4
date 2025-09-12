// Function to update zone selection via API.
function updateZoneSelection(selectedValue, date, client, service) {
  $.ajax({
    url: base_url + "APIs/opd/updateZoneSelection.php",
    type: "GET",
    data:
      "value=" +
      selectedValue +
      "&date=" +
      date +
      "&client=" +
      client +
      "&service=" +
      service +
      "&type=radio",
    success: function (response) {
      console.log("Zone selection updated: " + response.message);
    },
    error: function (jXHR, textStatus, errorThrown) {
      alert("Error updating zone selection: " + errorThrown);
    },
  });
}

// On page load, retrieve the existing zone selection and pre-check the radio button.
$(document).ready(function () {
  $.ajax({
    url: base_url + "APIs/opd/updateZoneSelection.php",
    type: "GET",
    data:
      "action=get" +
      "&date=" +
      "<?= $date_opd ?>" +
      "&client=" +
      "<?= $code ?>" +
      "&service=" +
      "<?= $service ?>",
    success: function (response) {
      if (response.status === "success" && response.selected !== null) {
        $(
          "input[name='zone_selection'][id='pcm" + response.selected + "']"
        ).prop("checked", true);
      }
    },
    error: function (jXHR, textStatus, errorThrown) {
      console.log("Error retrieving zone selection: " + errorThrown);
    },
  });
});
