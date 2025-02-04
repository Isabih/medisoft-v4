<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Medisoft</title>

    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <!-- Custom CSS -->
    <link href="dist/css/style.min.css" rel="stylesheet">
    <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link href="dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
    <link href="dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
    <link href="boot.css" rel="stylesheet" type="text/css" media="screen" />
    <script src="./jquery.js"></script>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://kit.fontawesome.com/a076d05399.js"></script>

    <style>
        body {
            background-color: #f8f9fa;
        }

        .login-container {
            max-width: 1100px;
            margin: auto;
            padding-top: 50px;
        }

        .login-box {
            padding: 40px;
            border-radius: 8px;
            background: white;
            box-shadow: 0px 0px 15px rgba(0, 0, 0, 0.1);
        }

        .login-box h4 {
            font-weight: bold;
        }

        .sidebar {
            background-color: rgb(26, 76, 129);
            color: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px;
            text-align: center;
        }

        .sidebar img {
            max-width: 70%;
            border-radius: 10px;
            margin-bottom: 15px;
        }

        .form-control {
            height: 50px;
            padding-left: 50px;
        }

        .input-group-text {
            background: rgb(23, 64, 108);
            color: white;
            border-radius: 0px;
        }

        .btn-info {
            width: 100%;
            padding: 10px;
        }

        .forgot-password {
            font-size: 14px;
        }

        .services-list {
            text-align: left;
            padding-left: 20px;
            font-size: 14px;
        }

        .services-list li {
            margin-bottom: 5px;
        }
    </style>
</head>

<body>

    <div class="container login-container">
        <div class="row g-0 shadow-lg">
            <!-- Sidebar Section -->
            <div class="col-md-5 sidebar">
                <img src="img/ministry_of_health_logo.png" alt="Ministry of Health Logo">


                <h3>Welcome to Medisoft</h3>
                <p>Medisoft is an advanced medical software designed for **efficient patient management, insurance
                    processing, and secure data handling**.</p>

                <h5>Connected to RHIE</h5>
                <p>This system is securely connected to the **Rwanda Health Information Exchange (RHIE)**, enabling
                    seamless **data exchange and patient history retrieval**.</p>

                <h5>Available RHIE Services:</h5>
                <ul class="services-list">
                    <li>✅ Patient Registration</li>
                    <li>✅ Medical History Access</li>
                    <li>✅ Prescription Tracking</li>
                    <li>✅ Encounter and Observation Retrieval</li>
                </ul>
            </div>

            <!-- Login Form Section -->
            <div class="col-md-7 p-5 login-box">
                <img src="img/medisoft.JPG" alt="Medisoft Logo">
                <h4 class="text-center">Login to Your Account</h4>
                <hr>

                <form action="authentificating.php" method="post" autocomplete="off">
                    <div class="mb-3 input-group">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                        <input type="text" name="username" class="form-control" placeholder="Enter your username"
                            required autofocus>
                    </div>

                    <div class="mb-3 input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="Enter your password"
                            required>
                    </div>

                    <button type="submit" class="btn btn-info"><i class="fas fa-sign-in-alt"></i> Login</button>

                    <div class="text-center mt-3">
                        <a href="forgot_password.php" class="forgot-password">Forgot Password?</a>
                    </div>
                </form>

                <div class="text-center mt-4">
                    <small>For support, call <b>0788210800</b></small>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>