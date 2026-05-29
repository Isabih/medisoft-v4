<?php

/**
 * db_connection.php
 * Handles connections to the central medisoft DB and individual facility DBs.
 */

define('MS_HOST', '104.251.216.154');
define('MS_USER', 'remote');
define('MS_PASS', 'Raymond@1234');
define('MS_DB',   'medisoft');

function getCentralConnection()
{
  mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
  try {
    $conn = new mysqli(MS_HOST, MS_USER, MS_PASS, MS_DB);
    $conn->set_charset('utf8mb4');
    return $conn;
  } catch (Exception $e) {
    error_log('Central DB Error: ' . $e->getMessage());
    return null;
  }
}

function getFacilityConnection($facility_id)
{
  $medisoft_host = MS_HOST;
  $medisoft_user = MS_USER;
  $medisoft_pass = MS_PASS;
  $medisoft_db   = MS_DB;

  mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

  try {
    $medisoft_conn = new mysqli($medisoft_host, $medisoft_user, $medisoft_pass, $medisoft_db);
    $medisoft_conn->set_charset("utf8mb4");

    // Fetch facility record securely using prepared statement
    $stmt = $medisoft_conn->prepare("SELECT db_name, db_host, db_user, db_password FROM health_facilities WHERE id = ?");
    $stmt->bind_param("i", $facility_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
      throw new Exception("Facility not found.");
    }

    $facility = $result->fetch_assoc();
    $stmt->close();
    $medisoft_conn->close();

    // Use appropriate connection parameters, falling back to defaults if empty
    $host = !empty($facility['db_host']) ? $facility['db_host'] : 'localhost';
    $user = !empty($facility['db_user']) ? $facility['db_user'] : 'root';
    $pass = isset($facility['db_password']) && $facility['db_password'] !== '' ? $facility['db_password'] : 'raymond1';
    $dbname = $facility['db_name'];

    // Connect dramatically to the facility database
    $facility_conn = new mysqli($host, $user, $pass, $dbname);
    $facility_conn->set_charset("utf8mb4");

    return $facility_conn;
  } catch (Exception $e) {
    // Do NOT expose plain connection errors to output.
    // Log this error in production instead
    error_log("DB Connection Error: " . $e->getMessage());
    return null;
  }
}

/**
 * Get all districts
 */
function getAllDistricts()
{
  try {
    $conn = getCentralConnection();
    if (!$conn) return [];

    $query = "SELECT id, name, code FROM districts ORDER BY name";
    $result = $conn->query($query);
    $districts = [];

    if ($result) {
      while ($row = $result->fetch_assoc()) {
        $districts[] = $row;
      }
    }

    $conn->close();
    return $districts;
  } catch (Exception $e) {
    error_log('getAllDistricts Error: ' . $e->getMessage());
    return [];
  }
}

/**
 * Get facilities by district
 */
function getFacilitiesByDistrict($district_id)
{
  try {
    $conn = getCentralConnection();
    if (!$conn) return [];

    $facilities = [];

    // Helper to normalize and push rows
    $push_row = function ($row) use (&$facilities) {
      $clean_name = $row['name'];
      $clean_name = preg_replace('/(_db|_database|database)$/i', '', $clean_name);
      $clean_name = ucwords(str_replace(['_', '-'], ' ', $clean_name));
      $facilities[] = [
        'id' => $row['id'],
        'name' => $clean_name,
        'db_name' => $row['db_name']
      ];
    };

    if (empty($district_id)) {
      // No district specified: return all facilities (safe landing fallback)
      $query = "SELECT id, name, db_name FROM health_facilities ORDER BY name";
      $result = $conn->query($query);
      if ($result) {
        while ($row = $result->fetch_assoc()) {
          $push_row($row);
        }
      }
    } else {
      // Try by district first
      $stmt = $conn->prepare("SELECT id, name, db_name FROM health_facilities WHERE district_id = ? ORDER BY name");
      $stmt->bind_param("i", $district_id);
      $stmt->execute();
      $result = $stmt->get_result();

      if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
          $push_row($row);
        }
      } else {
        // Fallback: if no facilities linked to this district (pre-setup), return all facilities
        $fallback = $conn->query("SELECT id, name, db_name FROM health_facilities ORDER BY name");
        if ($fallback) {
          while ($row = $fallback->fetch_assoc()) {
            $push_row($row);
          }
        }
      }
    }

    $conn->close();
    return $facilities;
  } catch (Exception $e) {
    error_log('getFacilitiesByDistrict Error: ' . $e->getMessage());
    return [];
  }
}

/**
 * Get district info by ID
 */
function getDistrictById($district_id)
{
  try {
    $conn = getCentralConnection();
    if (!$conn) return null;

    $stmt = $conn->prepare("SELECT id, name, code FROM districts WHERE id = ?");
    $stmt->bind_param("i", $district_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $district = $result->fetch_assoc();

    $conn->close();
    return $district;
  } catch (Exception $e) {
    error_log('getDistrictById Error: ' . $e->getMessage());
    return null;
  }
}
