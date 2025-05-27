            <label class="my-1 h6 bg-light border border-light p-2 rounded">
              Zone:
              <input type="radio" name="zone_selection" id="pcm39"
                onclick="updateZoneSelection(39, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />
              HZ:
              <input type="radio" name="zone_selection" id="pcm40"
                onclick="updateZoneSelection(40, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />
              HD:
              <input type="radio" name="zone_selection" id="pcm41"
                onclick="updateZoneSelection(41, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />
              <script>
                // Function to update zone selection via API.
                function updateZoneSelection(selectedValue, date, client, service) {
                  $.ajax({
                    url: "http://localhost/hie/medisoft/APIs/opd/updateZoneSelection.php",
                    type: "GET",
                    data: "value=" + selectedValue +
                      "&date=" + date +
                      "&client=" + client +
                      "&service=" + service +
                      "&type=radio",
                    success: function(response) {
                      console.log("Zone selection updated: " + response.message);
                    },
                    error: function(jXHR, textStatus, errorThrown) {
                      alert("Error updating zone selection: " + errorThrown);
                    }
                  });
                }

                // On page load, retrieve the existing zone selection and pre-check the radio button.
                $(document).ready(function() {
                  $.ajax({
                    url: "http://localhost/hie/medisoft/APIs/opd/updateZoneSelection.php",
                    type: "GET",
                    data: "action=get" +
                      "&date=" + "<?= $date_opd ?>" +
                      "&client=" + "<?= $code ?>" +
                      "&service=" + "<?= $service ?>",
                    success: function(response) {
                      if (response.status === 'success' && response
                        .selected !== null) {
                        $("input[name='zone_selection'][id='pcm" + response
                          .selected + "']").prop("checked", true);
                      }
                    },
                    error: function(jXHR, textStatus, errorThrown) {
                      console.log("Error retrieving zone selection: " +
                        errorThrown);
                    }
                  });
                });
              </script>
              ,&nbsp;&nbsp;
              Poids:
              <?= input_box($link, 7, $code, $date, 45, $service); ?>, &nbsp;&nbsp;
              NC:
              <input type="radio" name="nac_selection" id="pcm2"
                onclick="updateNACSelection(2, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />
              AC:
              <input type="radio" name="nac_selection" id="pcm3"
                onclick="updateNACSelection(3, '<?= $date ?>', '<?= $code ?>', '<?= $service ?>')" />
              <script>
                // Function to update NAC selection via API.
                function updateNACSelection(selectedValue, date, client, service) {
                  $.ajax({
                    url: "http://localhost/hie/medisoft/APIs/opd/updateNACSelection.php",
                    type: "GET",
                    data: "value=" + selectedValue +
                      "&date=" + date +
                      "&client=" + client +
                      "&service=" + service +
                      "&type=radio",
                    success: function(response) {
                      console.log("NAC selection updated: " + response.message);
                    },
                    error: function(jXHR, textStatus, errorThrown) {
                      alert("Error updating NAC selection: " + errorThrown);
                    }
                  });
                }

                // On page load, retrieve the existing NAC selection and pre-check the radio button.
                $(document).ready(function() {
                  $.ajax({
                    url: "http://localhost/hie/medisoft/APIs/opd/updateNACSelection.php",
                    type: "GET",
                    data: "action=get" +
                      "&date=" + "<?= $date_opd ?>" +
                      "&client=" + "<?= $code ?>" +
                      "&service=" + "<?= $service ?>",
                    success: function(response) {
                      if (response.status === 'success' && response
                        .selected !== null) {
                        $("input[name='nac_selection'][id='pcm" + response
                          .selected + "']").prop("checked", true);
                      }
                    },
                    error: function(jXHR, textStatus, errorThrown) {
                      console.log("Error retrieving NAC selection: " +
                        errorThrown);
                    }
                  });
                });
              </script>
              ,&nbsp;&nbsp;
              Taille:
              <?= input_box($link, 8, $code, $date, 45, $service); ?>,
              Temperature:
              <?= input_box($link, 37, $code, $date, 45, $service); ?> &deg;C,
              Tension:
              <?= input_box_depistage($link, 45, $code, $date, 45, $service); //input_box(403, $code, $date, 45, $service); 
              ?>&nbsp;,
              Oxygen:
              <?= input_box($link, 38, $code, $date, 45, $service); ?>&nbsp;,
              Transferée par CHW:
              Oui
              <?= check_box($link, 1, '', $code, $date, $service); ?>
              </form>
            </label>