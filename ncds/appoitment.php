<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Appointment & Patients</title>

</head>
<!--  -->

<?php
require '../link.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_id   = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;
    $service     = isset($_GET['service']) ? intval($_GET['service']) : 10;
    $app_date    = $_POST['app_date'];
    $date        = $_POST['date'];
    $today_date  = $_POST['today_date'];
    $comorbidity = intval($_POST['comorbidity']);


    $stmt = $dbh->prepare("INSERT INTO appointement 
        (client_id, app_date, date, service, comorbidity, status, deleted, deleted_at) 
        VALUES (:client_id, :app_date, :date, :service, :comorbidity, 1, 0, :deleted_at)");

    $stmt->execute([
        ':client_id'   => $client_id,
        ':app_date'    => $app_date,
        ':date'        => $today_date,
        ':service'     => $service,
        ':comorbidity' => $comorbidity,
        ':deleted_at'  => '0000-00-00 00:00:00'
    ]);

    echo "<div class='alert alert-success'>Appointment successfully added!</div>";
}
?>


<!--  -->

<body>

    <div class="row">

        <!-- Left Side: Form -->
        <div class="col-md-5">
            <form class="d-flex" action="" method="post" onsubmit="setTodayDate()">
                <!-- Hidden Inputs -->
                <input type="hidden" name="client_id"
                    value="<?= isset($_GET['client_id']) ? htmlspecialchars($_GET['client_id']) : '' ?>">
                <input type="hidden" name="date"
                    value="<?= isset($_GET['date']) ? htmlspecialchars($_GET['date']) : '' ?>">
                <input type="hidden" name="service" value="10">
                <input type="hidden" name="today_date" id="today_date">

                <!-- Visible Inputs -->
                <div class="mx-2">
                    <label for="cormobidity" class="form-label"><b>Comorbidity</b></label>
                    <select name="comorbidity" id="cormobidity" class="form-control" required>
                        <option value="" disabled selected>Select Comorbidity</option>
                        <option value="2">Diabetes</option>
                        <option value="3">Hypertension</option>
                        <option value="1">Asthma</option>
                    </select>
                </div>

                <div class="mx-2">
                    <label for="app_date" class="form-label"><b>Appointment Date</b></label>
                    <input type="date" name="app_date" id="app_date" class="form-control" required>
                </div>

                <!-- Buttons -->
                <!-- <div class="btn-group-vertical mx-3"> -->
                <button type="submit" class="btn btn-success my-2">OK</button>
                <!-- <button type="submit" class="btn btn-success my-2">6 last missed SMS</button>
                    <button type="submit" class="btn btn-success my-2">2 more missed</button> -->
                <!-- </div> -->
            </form>
        </div>

        <!-- Right Side: Table -->
        <div class="col-md-7" style="overflow-y: auto; height: 380px;">
            <h5 class="text-center mb-3"><b>Appointment List</b></h5>
            <table class="table table-striped table-bordered">
                <thead style="background-color: aliceblue;">
                    <tr>
                        <th>Clients</th>
                        <th>Checkup</th>
                        <th>Last Time</th>
                        <th>Disease</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>John</td>
                        <td>1 month</td>
                        <td>2025-04-22</td>
                        <td>Hypertension</td>
                        <td>
                            <form action="send_sms.php" method="post">
                                <input type="hidden" name="client_name" value="John">
                                <input type="hidden" name="phone_number" value="+1234567892">
                                <button type="submit" class="btn btn-danger">SMS</button>
                            </form>
                        </td>
                    </tr>
                    <tr>
                        <td>Mary</td>
                        <td>2 months</td>
                        <td>2025-03-18</td>
                        <td>Diabetes</td>
                        <td>
                            <form action="send_sms.php" method="post">
                                <input type="hidden" name="client_name" value="Mary">
                                <input type="hidden" name="phone_number" value="+1234567893">
                                <button type="submit" class="btn btn-danger">SMS</button>
                            </form>
                        </td>
                    </tr>
                    <tr>
                        <td>John</td>
                        <td>1 month</td>
                        <td>2025-04-22</td>
                        <td>Hypertension</td>
                        <td>
                            <form action="send_sms.php" method="post">
                                <input type="hidden" name="client_name" value="John">
                                <input type="hidden" name="phone_number" value="+1234567892">
                                <button type="submit" class="btn btn-danger">SMS</button>
                            </form>
                        </td>
                    </tr>
                    <tr>
                        <td>Mary</td>
                        <td>2 months</td>
                        <td>2025-03-18</td>
                        <td>Diabetes</td>
                        <td>
                            <form action="send_sms.php" method="post">
                                <input type="hidden" name="client_name" value="Mary">
                                <input type="hidden" name="phone_number" value="+1234567893">
                                <button type="submit" class="btn btn-danger">SMS</button>
                            </form>
                        </td>
                    </tr>
                    <tr>
                        <td>John</td>
                        <td>1 month</td>
                        <td>2025-04-22</td>
                        <td>Hypertension</td>
                        <td>
                            <form action="send_sms.php" method="post">
                                <input type="hidden" name="client_name" value="John">
                                <input type="hidden" name="phone_number" value="+1234567892">
                                <button type="submit" class="btn btn-danger">SMS</button>
                            </form>
                        </td>
                    </tr>
                    <tr>
                        <td>Mary</td>
                        <td>2 months</td>
                        <td>2025-03-18</td>
                        <td>Diabetes</td>
                        <td>
                            <form action="send_sms.php" method="post">
                                <input type="hidden" name="client_name" value="Mary">
                                <input type="hidden" name="phone_number" value="+1234567893">
                                <button type="submit" class="btn btn-danger">SMS</button>
                            </form>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

    </div>

    <script>
        function setTodayDate() {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('today_date').value = today;
        }
    </script>

</body>

</html>