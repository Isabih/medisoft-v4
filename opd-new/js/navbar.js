function showSearchPatient() {
  const popup = document.getElementById('searchPatient');
  if (popup) {
    popup.style.display = 'block'; // Show the modal
  } else {
    alert('Search popup is not found. Please check your modal setup.');
  }
}

function showPatientNotcomplete() {
  const popup = document.getElementById('patientNotcomplete');
  if (popup) {
    popup.style.display = 'block'; // Show the modal
  } else {
    alert('Not complete popup is not found. Please check your modal setup.');
  }
}

function showPatientLabresult() {
  const popup = document.getElementById('patientLabresult');
  if (popup) {
    popup.style.display = 'block'; // Show the modal
  } else {
    alert('Lab result popup is not found. Please check your modal setup.');
  }
}

function closeSearchPatient() {
  const popup = document.getElementById('searchPatient');
  if (popup) {
    popup.style.display = 'none'; // Hide the modal
  }
}
function closePatientNotcomplete() {
  const popup = document.getElementById('patientNotcomplete');
  if (popup) {
    popup.style.display = 'none'; // Hide the modal
  }
}
function closePatientLabresult() {
  const popup = document.getElementById('patientLabresult');
  if (popup) {
    popup.style.display = 'none'; // Hide the modal
  }
}
// serching patient to be seen
$(document).ready(function() {
  $('#search').on('keyup', function() {
    let query = $(this).val();
    if (query.length > 1) {
      $.ajax({
        url: 'http://localhost/medisoft/app/api/search_patients.php',
        method: 'GET',
        data: { search: query },
        dataType: 'json',
        success: function(response) {
          console.log("Response received:", response);
          let output = '';

          if (response && response.status === 'success') {
            response.data.forEach(client => {
              let today = new Date().toISOString().split('T')[0];
              output += `<tr>
                <td>${client.client_id}</td>
                <td>${client.beneficiary}</td>
                <td>${client.upid}</td>
                <td>${client.nida}</td>
                <td>${client.sex}</td>
                <td><input type='date' class='form-control visit-date' value='${today}'></td>
                <td><a href='#' class='btn btn-primary go-btn' data-id='${client.client_id}'>Go</a></td>
              </tr>`;
            });
          } else {
            output = '<tr><td colspan="5" class="text-center">No results found</td></tr>';
          }
          $('#results').html(output);
        },
        error: function(xhr, status, error) {
          console.error("AJAX Error:", error);
          alert("Error: " + error + "\\nResponse: " + xhr.responseText);
        }
      });
    } else {
      $('#results').html('<tr><td colspan="5" class="text-center">Start typing to search...</td></tr>');
    }
  });

  // Delegate event to dynamically created "Go" buttons
  $(document).on('click', '.go-btn', function(e) {
    e.preventDefault();
    let client_id = $(this).data('id');
    let date = $(this).closest('tr').find('.visit-date').val(); // Get selected date
    window.location.href = `opd-adult.php?service=1&client_id=${client_id}&date=${date}`;
  });
});

// search patient that are not complete
$(document).ready(function() {
  $('#searchNotcomplete').on('keyup', function() {
    let query = $(this).val();
    if (query.length > 1) {
      $.ajax({
        url: 'http://localhost/medisoft/APIs/search_patients.php',
        method: 'GET',
        data: { search: query },
        dataType: 'json',
        success: function(response) {
          console.log("Response received:", response);
          let output = '';

          if (response && response.status === 'success') {
            response.data.forEach(client => {
              let today = new Date().toISOString().split('T')[0];
              output += `<tr>
                <td>${client.client_id}</td>
                <td>${client.beneficiary}</td>
                <td>${client.upid}</td>
                <td>${client.nida}</td>
                <td>${client.sex}</td>
                <td><input type='date' class='form-control visit-date' value='${today}'></td>
                <td><a href='#' class='btn btn-primary go-btn' data-id='${client.client_id}'>Go</a></td>
              </tr>`;
            });
          } else {
            output = '<tr><td colspan="5" class="text-center">No results found</td></tr>';
          }
          $('#results').html(output);
        },
        error: function(xhr, status, error) {
          console.error("AJAX Error:", error);
          alert("Error: " + error + "\\nResponse: " + xhr.responseText);
        }
      });
    } else {
      $('#results').html('<tr><td colspan="5" class="text-center">Start typing to search...</td></tr>');
    }
  });

  // Delegate event to dynamically created "Go" buttons
  $(document).on('click', '.go-btn', function(e) {
    e.preventDefault();
    let client_id = $(this).data('id');
    let date = $(this).closest('tr').find('.visit-date').val(); // Get selected date
    window.location.href = `opd-adult.php?service=1&client_id=${client_id}&date=${date}`;
  });
});

// search patient lab result
$(document).ready(function() {
  $('#searchLabresult').on('keyup', function() {
    let query = $(this).val();
    if (query.length > 1) {
      $.ajax({
        url: 'http://localhost/medisoft/APIs/search_patients.php',
        method: 'GET',
        data: { search: query },
        dataType: 'json',
        success: function(response) {
          console.log("Response received:", response);
          let output = '';

          if (response && response.status === 'success') {
            response.data.forEach(client => {
              let today = new Date().toISOString().split('T')[0];
              output += `<tr>
                <td>${client.client_id}</td>
                <td>${client.beneficiary}</td>
                <td>${client.upid}</td>
                <td>${client.nida}</td>
                <td>${client.sex}</td>
                <td><input type='date' class='form-control visit-date' value='${today}'></td>
                <td><a href='#' class='btn btn-primary go-btn' data-id='${client.client_id}'>Go</a></td>
              </tr>`;
            });
          } else {
            output = '<tr><td colspan="5" class="text-center">No results found</td></tr>';
          }
          $('#results').html(output);
        },
        error: function(xhr, status, error) {
          console.error("AJAX Error:", error);
          alert("Error: " + error + "\\nResponse: " + xhr.responseText);
        }
      });
    } else {
      $('#results').html('<tr><td colspan="5" class="text-center">Start typing to search...</td></tr>');
    }
  });

  // Delegate event to dynamically created "Go" buttons
  $(document).on('click', '.go-btn', function(e) {
    e.preventDefault();
    let client_id = $(this).data('id');
    let date = $(this).closest('tr').find('.visit-date').val(); // Get selected date
    window.location.href = `opd-adult.php?service=1&client_id=${client_id}&date=${date}`;
  });
});
