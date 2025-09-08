<?php
require_once "Database.php";

class Users extends Database
{
  public function __construct()
  {
    parent::__construct("users");
  }

  // Register User (Hash Password)
  public function register($data)
  {
    $data["password"] = password_hash($data["password"], PASSWORD_DEFAULT);
    return $this->create($data);
  }

  // Login User (Check Username and Password)
  public function login($username, $password)
  {
    $query = "SELECT id, fullname, password FROM users WHERE username = ?";
    $stmt = $this->conn->prepare($query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if ($result && password_verify($password, $result["password"])) {
      return $result;
    }
    return false;
  }

  // Update Password (with Hashing)
  public function updatePassword($id, $newPassword)
  {
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    return $this->update(["password" => $hashedPassword], "id = $id");
  }

  // Get User by ID
  public function getUserById($id)
  {
    $query = "SELECT * FROM users WHERE id = ?";
    $stmt = $this->conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
  }

  // Change User Level
  public function updateLevel($id, $newLevel)
  {
    return $this->update(["levels" => $newLevel], "id = $id");
  }

  // Update Security Questions
  public function updateSecurityQuestions($id, $q1, $a1, $q2, $a2)
  {
    return $this->update([
      "1qts" => $q1,
      "1ans" => $a1,
      "2qts" => $q2,
      "2ans" => $a2
    ], "id = $id");
  }
}
