<div class="container mt-2">
  <input type="hidden" id="client_id" value="<?= htmlspecialchars($client_id) ?>">

  <form id="healthInfoForm">
    <section class="questions">
      <div class="row">
        <div class="col-md-5">
          <label for="contact" class="font-weight-bold">Conduct</label>
          <select class="form-control mt-2" id="contact" name="contact" required>
            <option value="">-- Select conduct --</option>
            <option value="2">second conduct</option>
            <option value="3">third conduct</option>
            <option value="4">forth conduct</option>
            <option value="5">fifth conduct</option>
            <option value="6">sixth conduct</option>
            <option value="7">seventh conduct</option>
            <option value="8">eighth conduct</option>
          </select>
        </div>

        <div class="col-md-4">
          <label>Risk factors</label>
          <textarea name="risk" id="risk" class="form-control" required></textarea>
        </div>

        <div class="col-md-3">
          <label>Urinary infection</label><br>
          N <input type="radio" name="urinary" value="0">
          P <input type="radio" name="urinary" value="1"><br>

          <label class="mt-2">Provision of folic acid</label><br>
          N <input type="radio" name="pofa" value="0">
          Y <input type="radio" name="pofa" value="1">
        </div>
      </div>
    </section>

    <section class="form-section mt-3">
      <table id="historyTable" class="table table-bordered table-sm bg-white">
        <thead>
          <tr style="font-size: small;">
            <th>Date</th>
            <th>Contact number</th>
            <th>Risk factor</th>
            <th>Provision of folic acid</th>
            <th>Urinary infection</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </section>
  </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
  // Extract client_id from the URL
  const urlParams = new URLSearchParams(window.location.search);
  const clientId = urlParams.get("client_id");
  document.getElementById("client_id").value = clientId; // set hidden input

  function submitData() {
    const data = {
      client_id: clientId,
      contact: $('#contact').val(),
      risk: $('#risk').val(),
      pofa: $('input[name="pofa"]:checked').val(),
      urinary: $('input[name="urinary"]:checked').val()
    };

    // prevent blank submission
    if (!data.contact && !data.risk && data.pofa === undefined && data.urinary === undefined) return;

    $.ajax({
      url: 'http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php',
      type: 'POST',
      contentType: 'application/json',
      data: JSON.stringify(data),
      success: function (res) {
        if (res.success) {
          fetchHistory(); // refresh table
        } else {
          console.log("Insert failed:", res.message);
        }
      }
    });
  }

  function fetchHistory() {
    $.ajax({
      url: 'http://localhost/hie/medisoft/app/api/cpn/other_table.php',
      type: 'GET',
      data: { client_id: clientId },
      success: function (res) {
        if (res.success && res.data.length > 0) {
          const tbody = $('#historyTable tbody');
          tbody.empty();

          const usedContacts = [];

          res.data.forEach(row => {
            const pofaText = row.pofa == '1' ? 'Yes' : 'No';
            const urinaryText = row.urinary == '1' ? 'Yes' : 'No';

            tbody.append(`
              <tr style="font-size: small;">
                <td>${row.updated_at}</td>
                <td>${row.contact}</td>
                <td>${row.risk}</td>
                <td>${pofaText}</td>
                <td>${urinaryText}</td>
              </tr>
            `);

            usedContacts.push(row.contact);
          });

          // hide already used contacts
          $('#contact option').each(function () {
            if (usedContacts.includes(this.value)) {
              $(this).hide();
            }
          });
        }
      }
    });
  }

  $(document).ready(function () {
    fetchHistory();

    // Only submit if the value is changed and not empty
    $('#contact').on('change', function () {
      if ($(this).val()) {
        submitData();
      }
    });

    $('#risk').on('input', submitData);
    $('input[name="pofa"], input[name="urinary"]').on('change', submitData);
  });
</script>

