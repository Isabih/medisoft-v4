<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Product NCDS Annotation</title>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body class="p-4">
  <div class="container">
    <h2 class="mb-4">Set NCDS Annotation</h2>
    <div class="row mb-3">
      <div class="col-md-5">
        <select id="productSelect" class="form-control">
          <option value="">Select Product Description</option>
        </select>
      </div>
      <div class="col-md-3">
        <input type="text" id="ncdsInput" class="form-control" placeholder="Ex: 1A">
      </div>
      <div class="col-md-2">
        <button id="setNcdsBtn" class="btn btn-primary w-100">Set NCDS</button>
      </div>
    </div>

    <table class="table table-bordered" id="productsTable">
      <thead class="table-light">
        <tr>
          <th>prod_id</th>
          <th>description</th>
          <th>full_desc</th>
          <th>ncds</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>

  <script>
    // Load product descriptions
    function loadProductOptions() {
      $.getJSON('drugs/get_products.php', function(data) {
        $('#productSelect').empty().append('<option value="">Select Product Description</option>');
        data.forEach(item => {
          $('#productSelect').append(`<option value="${item.prod_id}">${item.description}</option>`);
        });
      });
    }

    // Load table of products with ncds = 0
    function loadProductTable() {
      $.getJSON('drugs/get_zero_ncds.php', function(data) {
        let rows = '';
        data.forEach(p => {
          rows += `<tr>
            <td>${p.prod_id}</td>
            <td>${p.description}</td>
            <td>${p.full_desc}</td>
            <td>${p.ncds}</td>
          </tr>`;
        });
        $('#productsTable tbody').html(rows);
      });
    }

    // Set NCDS for selected product
    $('#setNcdsBtn').click(function () {
      const prod_id = $('#productSelect').val();
      const ncds = $('#ncdsInput').val();

      if (!prod_id || !ncds) {
        alert('Please select a product and enter a NCDS value.');
        return;
      }

      $.post('drugs/set_ncds.php', { prod_id, ncds }, function(response) {
        if (response.success) {
          loadProductTable();
          $('#ncdsInput').val('');
          // alert('NCDS updated successfully!');
        } else {
          alert('Error: ' + response.message);
        }
      }, 'json');
    });

    // Initial load
    $(function () {
      loadProductOptions();
      loadProductTable();
    });
  </script>
</body>
</html>
