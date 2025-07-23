<!-- Include jQuery -->
<!-- <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> -->

<center class="mt-4">
  <h5>ITBN</h5>
  <input type="date" class="form-control" id="itbn_date" name="date" required style="width: 250px; margin: auto;">
    <br>
  Yes
  <input type="radio" name="itbn" value="1" /> &nbsp;&nbsp;&nbsp;
  No
  <input type="radio" name="itbn" value="0" />
 
  <div id="responseMessage" class="mt-3"></div>
</center>

<script>
$(document).ready(function () {
  $('input[name="itbn"]').on('click', function () {
    const itbnValue = $(this).val();
    const date = $('#itbn_date').val();

    if (!date) {
      $('#responseMessage').html(`<div class="alert alert-warning">Please select a date before choosing Yes/No.</div>`);
      return;
    }

    $.ajax({
      url: 'http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php',
      method: 'POST',
      contentType: 'application/json',
      data: JSON.stringify({ itbn: parseInt(itbnValue), date: date }),
      success: function (response) {
        const type = response.success ? 'success' : 'danger';
        $('#responseMessage').html(`<div class="alert alert-${type}">${response.message}</div>`);
      },
      error: function () {
        $('#responseMessage').html(`<div class="alert alert-danger">Server error. Try again.</div>`);
      }
    });
  });
});
</script>
