<?php
class Vitals
{
  private $conn;

  // Constructor to initialize database connection
  public function __construct($db)
  {
    $this->conn = $db;
  }

  // Method to add a patient's vitals
  public function addVitals($patient_id, $blood_pressure, $heart_rate, $temperature, $oxygen_level)
  {
    $query = "INSERT INTO vitals (patient_id, blood_pressure, heart_rate, temperature, oxygen_level) 
                  VALUES (?, ?, ?, ?, ?)";
    $stmt = $this->conn->prepare($query);
    $stmt->bind_param("isdds", $patient_id, $blood_pressure, $heart_rate, $temperature, $oxygen_level);

    if ($stmt->execute()) {
      return ["status" => "success", "message" => "Vitals added successfully"];
    } else {
      return ["status" => "error", "message" => "Error adding vitals"];
    }
  }

  // Method to get vitals for a specific patient
  public function getVitals($patient_id)
  {
    $query = "SELECT * FROM vitals WHERE patient_id = ?";
    $stmt = $this->conn->prepare($query);
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $vitals = [];
    while ($row = $result->fetch_assoc()) {
      $vitals[] = $row;
    }

    return $vitals;
  }

  // Method to update a patient's vitals
  public function updateVitals($vital_id, $blood_pressure, $heart_rate, $temperature, $oxygen_level)
  {
    $query = "UPDATE vitals SET blood_pressure = ?, heart_rate = ?, temperature = ?, oxygen_level = ? 
                  WHERE id = ?";
    $stmt = $this->conn->prepare($query);
    $stmt->bind_param("sddsi", $blood_pressure, $heart_rate, $temperature, $oxygen_level, $vital_id);

    if ($stmt->execute()) {
      return ["status" => "success", "message" => "Vitals updated successfully"];
    } else {
      return ["status" => "error", "message" => "Error updating vitals"];
    }
  }

  // Method to delete a vital record
  public function deleteVitals($vital_id)
  {
    $query = "DELETE FROM vitals WHERE id = ?";
    $stmt = $this->conn->prepare($query);
    $stmt->bind_param("i", $vital_id);

    if ($stmt->execute()) {
      return ["status" => "success", "message" => "Vitals deleted successfully"];
    } else {
      return ["status" => "error", "message" => "Error deleting vitals"];
    }
  }
}
