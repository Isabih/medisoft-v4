<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Appointment & Patients</title>

</head>

<body>

    <div class="row">

        <!-- Left Side: Form -->
        <div class="col-md-5">
            <form class="d-flex" action="ncds/appointment.php" method="post" onsubmit="setTodayDate()">
                <!-- Hidden Inputs -->
                <input type="hidden" name="client_id" value="<?= isset($_GET['client_id']) ? htmlspecialchars($_GET['client_id']) : '' ?>">
                <input type="hidden" name="date" value="<?= isset($_GET['date']) ? htmlspecialchars($_GET['date']) : '' ?>">
                <input type="hidden" name="service" value="10">
                <input type="hidden" name="today_date" id="today_date">

                <!-- Visible Inputs -->
                <div class="mx-2">
                    <label for="cormobidity" class="form-label"><b>Comorbidity</b></label>
                    <select name="cormobidity" id="cormobidity" class="form-control" required>
                        <option value="" disabled selected>Select Comorbidity</option>
                        <option value="diabetes">Diabetes</option>
                        <option value="hypertension">Hypertension</option>
                        <option value="asthma">Asthma</option>
                    </select>
                </div>

                <div class="mx-2">
                    <label for="app_date" class="form-label"><b>Appointment Date</b></label>
                    <input type="date" name="app_date" id="app_date" class="form-control" required>
                </div>

                <!-- Buttons -->
                <div class="btn-group-vertical mx-3">
                    <button type="submit" class="btn btn-success my-2">45 SMS</button>
                    <button type="submit" class="btn btn-success my-2">6 last missed SMS</button>
                    <button type="submit" class="btn btn-success my-2">2 more missed</button>
                </div>
            </form>
        </div>

        <!-- Right Side: Table -->
        <div class="col-md-7"style="overflow-y: auto; height: 380px;">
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