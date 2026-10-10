<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Invoice Totals</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light p-5">

  <div class="container">
    <h3>Invoice Summary</h3>

    <div class="card p-3 shadow-sm mb-4">
      <p><strong>Client ID:</strong> <span id="client_id">-</span></p>
      <p><strong>Date:</strong> <span id="date">-</span></p>
      <p><strong>Insurance:</strong> <span id="insu">-</span></p>
      <hr>
      <p><strong>Total Insured:</strong> <span id="insured">0</span> RWF</p>
      <p><strong>Total Not Insured:</strong> <span id="not_insured">0</span> RWF</p>
      <p><strong>Total Ambulance:</strong> <span id="ambulance">0</span> RWF</p>
      <p><strong>TM:</strong> <span id="tm">0</span> RWF</p>
      <hr>
      <h5>Total Amount: <span id="total" class="text-success">0</span> RWF</h5>
    </div>

    <div id="responseMsg"></div>
  </div>

  <script>
    // Get URL parameters
    const urlParams = new URLSearchParams(window.location.search);
    const client_id = urlParams.get('client_id');
    const date = urlParams.get('date');
    const insu = urlParams.get('insu');

    document.getElementById('client_id').textContent = client_id ?? '-';
    document.getElementById('date').textContent = date ?? '-';
    document.getElementById('insu').textContent = insu ?? '-';

    if (client_id && date && insu) {
      fetch(base_url + `../app/api/make_tot_invoice.php?client_id=${client_id}&date=${date}&insu=${insu}`)
        .then(response => response.json())
        .then(data => {
          if (data.status === 'success') {
            document.getElementById('insured').textContent = data.total_insured;
            document.getElementById('not_insured').textContent = data.total_not_insured;
            document.getElementById('ambulance').textContent = data.total_ambulance;
            document.getElementById('tm').textContent = data.tm;

            const grandTotal = parseInt(data.total_insured) + parseInt(data.total_not_insured) + parseInt(data.total_ambulance) + parseInt(data.tm);
            document.getElementById('total').textContent = grandTotal;
          } else {
            document.getElementById('responseMsg').innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
          }
        })
        .catch(error => {
          document.getElementById('responseMsg').innerHTML = `<div class="alert alert-danger">Error: ${error}</div>`;
        });
    } else {
      document.getElementById('responseMsg').innerHTML = `<div class="alert alert-warning">Missing URL parameters.</div>`;
    }
  </script>
</body>

</html>