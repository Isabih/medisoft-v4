<?php
require_once "Users.php";

$users = new Users();

// Register a new user
$users->register([
    "fullname" => "John Doe",
    "post" => "Admin",
    "username" => "johndoe",
    "password" => "securepassword",
    "1qts" => "Your first pet's name?",
    "1ans" => "Fluffy",
    "2qts" => "Your favorite city?",
    "2ans" => "New York",
    "levels" => "1",
    "signature" => "John's Signature"
]);

// Login User
$user = $users->login("johndoe", "securepassword");
if ($user) {
    echo "Welcome, " . $user["fullname"];
} else {
    echo "Invalid login";
}

// Update User Level
$users->updateLevel(1, "2");

// Change Password
$users->updatePassword(1, "newsecurepassword");

// Update Security Questions
$users->updateSecurityQuestions(1, "Your mother's maiden name?", "Smith", "Your first car?", "Toyota");
