<div class="bg-white border border-secondary"
    style="-webkit-border-radius: 5px;width:fit-content;height: 725px;margin-bottom:5px;">
    <div class="col-md-12 form-group d-flex mt-2">
        <input type="text" class="form-control border border-warning mt-2" placeholder="Search " id="searchInput">
    </div>
    <div class="m-1 bg-light p-1" style="width:fit-content;height: 650px; overflow-y: auto;">
        <table border="1" style="font-size:15px; border-collapse: collapse;">
            <tr bgcolor="#CCCCCC">
                <td><strong>No</strong></td>
                <td width="50"><strong>CODE</strong></td>
                <td width="150"><strong>BENEFICIARY</strong></td>
                <td><strong>TIME</strong></td>
                <td><strong>SERVICE</strong></td>
                <!-- <td><strong>DONE</strong></td> -->
                <td><strong>Action</strong></td>

            </tr>
            <tbody id="tableBody">
                <?php
        // ----------------------------
        // CONFIGURATION
        // ----------------------------
        $records_per_page = 10;
        $today = date('Y-m-d');

        // Current page
        $current_page = (isset($_GET['page']) && is_numeric($_GET['page']))
          ? (int) $_GET['page']
          : 1;

        // Starting record
        $start_record = ($current_page - 1) * $records_per_page;

        // ----------------------------
        // 1. GET TOTAL RECORD COUNT
        // ----------------------------
        $total_records_query = "
SELECT COUNT(DISTINCT o.client_id) AS total
FROM orders o
LEFT JOIN patients p ON o.client_id = p.patient_id
LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
LEFT JOIN insurances i ON ip.insu_id = i.id
WHERE o.date = '$today'
  AND o.item NOT IN (288)
  AND o.done NOT IN (2)
  AND o.type = 'med'
  AND o.quantity > 0
  AND o.insured = 1
";

        $total_records_result = mysqli_query($link, $total_records_query);
        $total_records_row = mysqli_fetch_assoc($total_records_result);
        $total_records = $total_records_row['total'];

        $total_pages = ceil($total_records / $records_per_page);

        // ----------------------------
        // 2. MAIN PAGINATED QUERY
        // ----------------------------
        $analy = "
SELECT DISTINCT 
    p.patient_id,
    ip.categorie,
    i.insurance,
    p.beneficiary,
    o.date,
    o.service,
    o.done
FROM orders o
LEFT JOIN patients p ON o.client_id = p.patient_id
LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
LEFT JOIN insurances i ON ip.insu_id = i.id
WHERE o.date='$today'
  AND o.item NOT IN (288)
  AND o.done NOT IN (2)
  AND o.type='med'
  AND o.quantity > 0
  AND o.insured = 1
LIMIT $start_record, $records_per_page
";

        $retvalanaly = mysqli_query($link, $analy);
        if (!$retvalanaly) {
          die('Could not get data: ' . mysqli_error($link));
        }

        // ----------------------------
        // 3. DISPLAY EACH ROW
        // ----------------------------
        $i = $start_record;  // correct numbering

        while ($row = mysqli_fetch_assoc($retvalanaly)) {

          $code         = $row['patient_id'];
          $insurance    = $row['insurance'];
          $visit_date   = $row['date'];
          $done         = $row['done'];
          $cat          = $row['categorie'];
          $service_id   = $row['service'];
          $beneficiary  = $row['beneficiary'];

          // Fetch last time from orders
          $time_query = mysqli_query($link, "
        SELECT time FROM orders 
        WHERE client_id = $code 
          AND date = '$visit_date' 
        ORDER BY time DESC
    ");

          $time_row = mysqli_fetch_assoc($time_query);
          $time = $time_row['time'];

          // Calculate pending time
          $dateTime1 = new DateTime($time);
          $dateTime2 = new DateTime();
          $difference = $dateTime1->diff($dateTime2);
          $pending = $difference->format('%H:%I');

          // Service mapping
          $services = [
            1 => 'OPD',
            2 => 'CPN',
            3 => 'OPHTALMOLOGY',
            4 => 'PF',
            5 => 'MATERNITY',
            6 => 'ARV',
            7 => 'PCMIE',
            8 => 'SURGERY',
            9 => 'DENTISTRY',
            10 => 'NCDs',
            11 => 'MENTAL HEALTH',
            12 => 'BABYL',
            13 => 'EMERGENCY',
            14 => 'ECHOGRAPHY',
            15 => 'PHYSIOTHERAPY',
            19 => 'ASRH',
            '' => 'Reception',
            0 => 'Reception'
          ];

          $service_name = $services[$service_id] ?? 'Unknown';

          // Row color striping
          $i++;
          $row_color = ($i % 2 == 0) ? '#F1F1F1' : '';

          echo "<tr bgcolor='$row_color'>
        <td width='23'>$i</td>
        <td width='23'>$code</td>
        <td>$beneficiary</td>
        <td align='center'>
            <font color='salmon' size='+2'>
                <span style='background:indigo;padding:3px;border-radius:4px;margin:3px;'>";
          if (paid($link, $code, $visit_date) == 0) {
            echo $pending;
          } else {
            echo 'Not paid';
          }
          echo        "</span>
            </font>
        </td>
        <td>" . substr($service_name, 0, 5) . "</td>
        <td>
            <form action='../pharmacy/dispense/index.php?code=$code&pending=$pending&date=$visit_date&insu=$insurance&service=$service_id' method='post'>
                <input type='hidden' name='code' value='$code'>
                <input type='hidden' name='date' value='$visit_date'>
                <input type='hidden' name='loss' value='1'>
                <button class='btn btn-info m-1' name='submit'><span>OK</span></button>
            </form>
        </td>
    </tr>";
        }
        ?>
            </tbody>
        </table>

        <!-- ---------------------------------------- -->
        <!-- 4. PAGINATION LINKS -->
        <!-- ---------------------------------------- -->
        <div class="pagination">
            <?php
      for ($page = 1; $page <= $total_pages; $page++) {
        $active = ($page == $current_page) ? "btn-primary" : "btn-secondary";
        echo "<a href='?page=$page' class='btn $active m-1'>$page</a>";
      }
      ?>
        </div>

        <?php
    // -------------------------------------
    // Helper function
    // -------------------------------------
    function paid($link, $code, $date)
    {
      $pay = mysqli_query($link, " SELECT DISTINCT client_id 
        FROM orders 
        WHERE client_id = $code
          AND date = '$date'
          AND item NOT IN (288)
          AND status != 1
          AND insured = 0
          AND unityp NOT IN (0)
    ");
      return mysqli_num_rows($pay);
    }
    ?>


    </div>
    <br />
</div>