<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Transfer Posologie Data</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light p-5">
  <div class="container">
    <h2 class="mb-4">Transfer Posologie Data</h2>
    <button id="transferBtn" class="btn btn-primary">Transfer Now</button>
    <div id="result" class="mt-3"></div>
  </div>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script>
    $('#transferBtn').on('click', function() {
      $('#result').html('<div class="text-info">Processing...</div>');
      $.ajax({
        url: 'transfer_action.php',
        method: 'GET',
        success: function(response) {
          $('#result').html('<div class="text-success">' + response + '</div>');
        },
        error: function() {
          $('#result').html('<div class="text-danger">Error occurred during transfer.</div>');
        }
      });
    });
  </script>
</body>

</html>