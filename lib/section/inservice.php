<div class="bg-white border border-secondary" style="-webkit-border-radius: 5px;width:fit-content;height: 725px;margin-bottom:5px;">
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
          // Define the number of records per page
          $records_per_page = 10;
          $date = date('Y-m-d');

          // Get the current page from the URL, default to 1 if not set
          if (isset($_GET['page']) && is_numeric($_GET['page'])) {
            $current_page = (int) $_GET['page'];
          } else {
            $current_page = 1;
          }

          // Calculate the starting record of the SQL query
          $start_record = ($current_page - 1) * $records_per_page;

          // Fetch the total number of records to calculate the total pages
          $total_records_query = "SELECT COUNT(DISTINCT clients.client_id) as total FROM clients, orders WHERE orders.client_id=clients.client_id AND orders.date='$date' AND item NOT IN(288) AND orders.done NOT IN (2) AND (orders.type='med') AND quantity > 0 AND orders.insured=1";
          $total_records_result = mysqli_query($link, $total_records_query);
          $total_records_row = mysqli_fetch_assoc($total_records_result);
          $total_records = $total_records_row['total'];
          $total_pages = ceil($total_records / $records_per_page);

          // Modify the SQL query to include LIMIT and the starting record
          $analy = "SELECT DISTINCT clients.client_id, clients.categorie, clients.beneficiary, clients.insurance, orders.date, orders.service, orders.done 
            FROM clients, orders 
            WHERE orders.client_id=clients.client_id 
              AND orders.date='$date' 
              AND item NOT IN(288) 
              AND orders.done NOT IN (2) 
              AND (orders.type='med') 
              AND quantity > 0 
              AND orders.insured=1 
            LIMIT $start_record, $records_per_page";
          $retvalanaly = mysqli_query($link, $analy);
          if (!$retvalanaly) {
            die('Could not get data: ' . mysqli_error($link));
          }

          // Output the rows
          $i = $start_record; // Start row numbering from the start record
          while ($rowanaly = mysqli_fetch_array($retvalanaly, MYSQLI_ASSOC)) {
            $code = $rowanaly['client_id'];
            $insu = $rowanaly['insurance'];
            $date = $rowanaly['date'];
            $done = $rowanaly['done'];
            $cat = $rowanaly['categorie'];
            $service = $rowanaly['service'];
            $bene = $rowanaly['beneficiary'];

            $time_query = mysqli_query($link, "SELECT time FROM orders WHERE client_id=$code AND date='$date' ORDER BY time DESC");
            $rowtime = mysqli_fetch_array($time_query);
            $time = $rowtime['time'];

            $dateTime1 = new DateTime($time);
            $dateTime2 = new DateTime();
            $difference = $dateTime1->diff($dateTime2);
            $pending = $difference->format('%H:%I');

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
              '' => 'Reception',
              0 => 'Reception'
            ];

            $ser = $services[$service] ?? 'Unknown';

            $i++;
            $row_color = ($i % 2 == 0) ? '#F1F1F1' : '';
            echo '<tr bgcolor="' . $row_color . '">';
            echo '<td width="23">' . $i . '</td>';
            echo '<td width="23">' . $code . '</td>';
            echo '<td>' . $bene . '</td>';
            echo '<td align="center"><font color="salmon" size=+2><span style="background:indigo;padding:3px;border-radius: 4px; margin:3px;">';
             if(paid($link,$code,$date)==0){ echo $pending ;}else echo'Not paid';
             echo '</span></font></td>';
            echo '<td>' . substr($ser,0,5) . '</td>';
            echo '<td>					  
            <form action="../pharmacy/pointage.php?code=' . $code . '&pending=' . $pending . '&date=' . $date . '&insu=' . $insu . '" method="post">
            <input type="hidden" name="code" value="' . $code . '" >
            <input type="hidden" name="date" value="' . $date . '" >
            <input type="hidden" name="loss" value="1" >
            <button style="submit" class="btn btn-info m-1" name="submit" ><span>OK</span></button>
            </form>					  
            </td>';
            echo '</tr>';
          }

          // Generate pagination links
          echo '<div>';
          for ($page = 1; $page <= $total_pages; $page++) {
            echo '<a href="?page=' . $page . '" class="btn btn-secondary m-1">' . $page . '</a> ';
          }
          echo '</div>';
        ?>
      </tbody>
    </table>
    <?php
    function tdHeader($title)
    {
      echo '<td><strong>' . $title . '</strong></td>';
    }

    function paid($link,$code,$date){
      $pay = mysqli_query($link, "SELECT DISTINCT client_id FROM orders WHERE orders.client_id=$code AND orders.date='$date' AND item NOT IN(288) AND orders.status!=1 AND orders.insured=0");
      $avail_paymt = mysqli_num_rows($pay);
      
      return $avail_paymt;
    }
    ?>
  </div><br />
</div>