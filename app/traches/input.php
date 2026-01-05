<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>

    <div class="container mt-5">
        <h2 class="text-center">Order Management</h2>

        <!-- Order Form -->
        <div class="card p-4 mb-4">
            <h4>Insert Order</h4>
            <form id="orderForm">
                <div class="row">
                    <div class="col-md-4">
                        <label>Client ID:</label>
                        <input type="number" class="form-control" name="client_id" required>
                    </div>
                    <div class="col-md-4">
                        <label>Item:</label>
                        <input type="text" class="form-control" name="item" required>
                    </div>
                    <div class="col-md-4">
                        <label>Type:</label>
                        <input type="text" class="form-control" name="type" required>
                    </div>
                </div>

                <div class="row mt-2">
                    <div class="col-md-4">
                        <label>Quantity:</label>
                        <input type="number" class="form-control" name="quantity" required>
                    </div>
                    <div class="col-md-4">
                        <label>Unit Price:</label>
                        <input type="text" class="form-control" name="unityp" required>
                    </div>
                    <div class="col-md-4">
                        <label>Service:</label>
                        <input type="text" class="form-control" name="service" required>
                    </div>
                </div>

                <div class="row mt-2">
                    <div class="col-md-4">
                        <label>Period:</label>
                        <input type="text" class="form-control" name="period" value="<?= date('F-Y') ?>">
                    </div>
                    <div class="col-md-4">
                        <label>Date:</label>
                        <input type="date" class="form-control" name="date" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-4">
                        <label>Status:</label>
                        <select class="form-control" name="status">
                            <option value="pending">Pending</option>
                            <option value="finished">Finished</option>
                        </select>
                    </div>
                </div>

                <div class="row mt-2">
                    <div class="col-md-4">
                        <label>Insured:</label>
                        <input type="text" class="form-control" name="insured">
                    </div>
                    <div class="col-md-4">
                        <label>User:</label>
                        <input type="text" class="form-control" name="user" required>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">Submit Order</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Orders Table -->
        <div class="card p-4">
            <h4>Orders List</h4>
            <table class="table table-bordered" id="ordersTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Client ID</th>
                        <th>Item</th>
                        <th>Type</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Service</th>
                        <th>Period</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>User</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Orders will be loaded here dynamically -->
                </tbody>
            </table>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            loadOrders(); // Load orders when page loads

            // Form submission with AJAX
            $("#orderForm").submit(function(e) {
                e.preventDefault();
                var formData = JSON.stringify(Object.fromEntries(new FormData(this)));

                $.ajax({
                    url: base_url + "../app/api/orders.php",
                    type: "POST",
                    contentType: "application/json",
                    data: formData,
                    success: function(response) {
                        // alert(response.message);
                        $("#orderForm")[0].reset();
                        loadOrders();
                    },
                    error: function() {
                        alert("Error submitting order!");
                    }
                });
            });

            // Load orders dynamically
            function loadOrders() {
                $.ajax({
                    url: base_url + "../app/api/orders.php?client_id=1", // Change to dynamic client_id
                    type: "GET",
                    success: function(response) {
                        var ordersTable = $("#ordersTable tbody");
                        ordersTable.empty();
                        response.forEach(function(order) {
                            ordersTable.append(`
                        <tr>
                            <td>${order.order_id}</td>
                            <td>${order.client_id}</td>
                            <td>${order.item}</td>
                            <td>${order.type}</td>
                            <td>${order.quantity}</td>
                            <td>${order.unityp}</td>
                            <td>${order.service}</td>
                            <td>${order.period}</td>
                            <td>${order.date}</td>
                            <td>${order.time}</td>
                            <td>${order.status}</td>
                            <td>${order.user}</td>
                        </tr>
                    `);
                        });
                    },
                    error: function() {
                        alert("Error loading orders!");
                    }
                });
            }
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>