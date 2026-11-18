<?php
if (isset($_POST['username']) && isset($_POST['password'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $pack = "PHONE=$username\nPASSWORD=$password\n";

    file_put_contents('.env_login', $pack);

    echo "✅ Phone and OTP saved! Now start the Node.js script.";
} else {
    echo "❌ Missing phone or OTP!";
}
?>
