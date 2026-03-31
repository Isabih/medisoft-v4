<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="bootstrap/css/jquery.dataTables.min.css" rel="stylesheet">
  <link href="dist/css/style.min.css" rel="stylesheet">
  <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #096;
      color: #FFF;
      text-align: center;
      font-size: 16px;
      padding: 10px;
      width: auto;
      transition: all 0.5s;
      cursor: pointer;
      margin: 2px;
    }

    .button span {
      cursor: pointer;
      display: inline-block;
      position: relative;
      transition: 0.5s;
    }

    .button span:after {
      content: 'OK';
      position: absolute;
      opacity: 0;
      top: 0;
      right: -20px;
      transition: 0.5s;
    }

    .button:hover span:after {
      opacity: 1;
      right: 0;
    }

    input,
    select {
      border: 1px solid #069;
      height: 22px;
      padding-left: 5px;
      font-size: 16px;
    }

    tr:hover {
      border: 1px thin #BDF;
    }

    /* Make table scrollable */
    .table-container {
      max-height: 600px;
      overflow-y: auto;
    }
  </style>
</head>

<body>
  <form id="reportForm">
    <table bgcolor="#CCC">
      <tr>
        <td>
          <select class="form-control" style="width:150px;" name="service" required>
            <option value="">Select Service...</option>
            <option value="1">OPD ADULTS</option>
            <option value="2">CPN</option>
            <option value="3">OPTHALMOLOGY</option>
            <option value="4">PF</option>
            <option value="5">MATERNITY</option>
            <option value="6">ARV</option>
            <option value="8">SURGERY</option>
            <option value="9">DENTISTRY</option>
            <option value="10">NCDs</option>
            <option value="11">MENTAL HEALTH</option>
            <option value="12">BABYL</option>
            <option value="13">EMERGENCY</option>
            <option value="14">ECHOGRAPHY</option>
            <option value="15">PHYSIOTHERAPY</option>
          </select>
        </td>
        <td>&nbsp;Period:&nbsp;&nbsp;From</td>
        <td>
          <input type="date" name="p1">&nbsp;&nbsp;To
          <input type="date" name="p2">
        </td>
        <td><button type="submit" class="button"><span>OK</span></button></td>
      </tr>
    </table>
  </form>

  <hr />

  <div class="table-container p-2">
    <table width="99%" border="1" id="serviceTable" class="display" cellspacing="0" cellpadding="0">
      <thead>
        <tr bgcolor="#AAD5FF">
          <th colspan="25">
            <center>From <i><u id="fromDate"></u></i>&nbsp; To &nbsp;<i><u id="toDate"></u></i></center>
          </th>
        </tr>
        <tr bgcolor="#CCCCCC">
          <th>No</th>
          <th>CLIENT ID</th>
          <th>BENEFICIARY</th>
          <th>DISTRICT</th>
          <th>SECTOR</th>
          <th>CELL</th>
          <th>VILLAGE</th>
          <th>SEX</th>
          <th>D.O.B</th>
          <th>AGE</th>
          <th>Z/HZ/HD</th>
          <th>OUTCOME</th>
          <th>INSURANCE</th>
          <th>DATE</th>
          <th>SERVICE</th>
          <th>TEMPERATURE</th>
          <th>COMPLAINTS</th>
          <th>DIAGNOSTICS</th>
          <th>MEDICINES</th>
          <th>EXAMS</th>
          <th>ACTS</th>
          <th>FEVER</th>
          <th>CASE</th>
          <th>CONSULTANT</th>
          <th>RECORDS</th>
        </tr>
      </thead>
      <tbody></tbody>
      <tfoot>
        <tr bgcolor="#CCCCCC">
          <th colspan="7">&nbsp;</th>
          <th>
            M: <span id="maleCount">0</span> <br>
            F: <span id="femaleCount">0</span> <br>
            n-S: <span id="nsexCount">0</span>
          </th>
          <th colspan="2">&nbsp;</th>
          <th>
            Z: <span id="zCount">0</span> <br>
            HZ: <span id="hzCount">0</span> <br>
            HD: <span id="hdCount">0</span> <br>
            n-Z: <span id="ozCount">0</span>
          </th>
          <th colspan="16">&nbsp;</th>
        </tr>
      </tfoot>
    </table>
  </div>

  <script src="js/jquery-3.6.0.min.js"></script>
  <script src="bootstrap/js/jquery.dataTables.min.js"></script>
  <script>
    $(document).ready(function () {
      const today = new Date().toISOString().split('T')[0];
      $('input[name="p1"]').val(today);
      $('input[name="p2"]').val(today);

      const table = $('#serviceTable').DataTable({
        ordering: false,
        pageLength: 25
      });

      $('#reportForm').on('submit', function (e) {
        e.preventDefault();

        const p1 = $('input[name="p1"]').val();
        const p2 = $('input[name="p2"]').val();
        const service = $('select[name="service"]').val();

        if (!p1 || !p2 || !service) {
          alert('Please fill all required fields');
          return;
        }

        $('#fromDate').text(p1);
        $('#toDate').text(p2);

        const API_URL = "./app/api/reports/client_servicesx_api.php";

        $.post(API_URL, { p1, p2, service })
          .done(function (response) {
            let data;
            try {
              data = typeof response === "string" ? JSON.parse(response) : response;
              if (!data.data) {
                console.error("API response has no data field:", data);
                alert("API returned no data.");
                return;
              }
            } catch (err) {
              console.error("Error parsing API response:", err, response);
              alert("Failed to parse API response. Check console.");
              return;
            }

            table.clear();

            // Initialize counters
            let maleCount = 0, femaleCount = 0, nsexCount = 0;
            let zCount = 0, hzCount = 0, hdCount = 0, ozCount = 0;

            data.data.forEach((item, index) => {
              const sex = item.sex || 'n-S';
              const zone = item.zone || 'n-Z';
              const dob = item.dob || '';
              const age = dob ? new Date().getFullYear() - new Date(dob).getFullYear() : '';

              table.row.add([
                index + 1,
                item.client_id || '',
                item.beneficiary || '',
                item.district || '',
                item.sector || '',
                item.cell || '',
                item.village || '',
                sex,
                dob,
                age,
                zone,
                Array.isArray(item.outcome) ? item.outcome.join(', ') : item.outcome || '',
                item.insurance || '',
                item.date || '',
                item.service || '',
                Array.isArray(item.temperature) ? item.temperature.join(', ') : item.temperature || '',
                Array.isArray(item.complaints) ? item.complaints.join(', ') : item.complaints || '',
                Array.isArray(item.diagnostics) ? item.diagnostics.join(', ') : item.diagnostics || '',
                JSON.stringify(item.medicines || []),
                Array.isArray(item.exams) ? item.exams.join(', ') : item.exams || '',
                JSON.stringify(item.acts || []),
                Array.isArray(item.fever) ? item.fever.join(', ') : item.fever || '',
                Array.isArray(item.case) ? item.case.join(', ') : item.case || '',
                Array.isArray(item.consultant) ? item.consultant.join(', ') : item.consultant || '',
                item.records ? `<a href="${item.records}" target="_blank">View</a>` : ''
              ]);

              // Update counters
              if (sex === 'M') maleCount++;
              else if (sex === 'F') femaleCount++;
              else nsexCount++;

              if (zone === 'Z') zCount++;
              else if (zone === 'HZ') hzCount++;
              else if (zone === 'HD') hdCount++;
              else ozCount++;
            });

            $('#maleCount').text(maleCount);
            $('#femaleCount').text(femaleCount);
            $('#nsexCount').text(nsexCount);
            $('#zCount').text(zCount);
            $('#hzCount').text(hzCount);
            $('#hdCount').text(hdCount);
            $('#ozCount').text(ozCount);

            table.draw();
          })
          .fail(function (jqXHR, textStatus, errorThrown) {
            console.error("API request failed:", textStatus, errorThrown);
            alert("Failed to fetch data from API. Check console for details.");
          });
      });
    });
  </script>
</body>
</html>