<?php
    /**
     * updateVaccinToAdminister.php
     *
     * Handles retrieval and update of "Vaccins à administrer ce jour"
     * - pcmid 157: checkbox (value 1/0)
     * - pcmid 158: date input stored in comment
     */

    header('Content-Type: application/json');
    error_reporting(1);
    include('../../link.php');
    session_start();

    $user_id = $_SESSION['user_id'] ?? 0;
    $date = isset($_GET['date']) ? date('Y-m-d', strtotime($_GET['date'])) : null;
    $client = $_GET['client'] ?? null;
    $service = $_GET['service'] ?? null;

    if (!$date || !$client || !$service) {
        echo json_encode(['status' => 'error', 'message' => 'Missing parameters']);
        exit;
    }

    if (isset($_GET['action']) && $_GET['action'] === 'get') {
        $data = [];

        $query = "SELECT pcmid, value, comment FROM evaluations 
                  WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid IN (157,158)";
        $result = mysqli_query($link, $query);
        while ($row = mysqli_fetch_assoc($result)) {
            if ($row['pcmid'] == 158) {
                $data['158'] = $row['comment'];
            } else {
                $data[$row['pcmid']] = $row['value'];
            }
        }
        echo json_encode(['status' => 'success', 'data' => $data]);
        exit;
    }

    $pcmid = $_GET['pcmid'] ?? null;
    $value = $_GET['value'] ?? null;
    $isComment = isset($_GET['comment']) && $_GET['comment'] === 'true';

    if (!$pcmid || $value === null) {
        echo json_encode(['status' => 'error', 'message' => 'Missing pcmid or value']);
        exit;
    }

    // Check if record exists
    $check = mysqli_query($link, "SELECT id FROM evaluations 
        WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");

    if (mysqli_num_rows($check) > 0) {
        if ($value === '0' || $value === '') {
            mysqli_query($link, "DELETE FROM evaluations 
                WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");
            echo json_encode(['status' => 'success', 'message' => 'Deleted']);
        } else {
            $query = $isComment ?
                "UPDATE evaluations SET comment = '$value' WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid" :
                "UPDATE evaluations SET value = '$value' WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid";
            mysqli_query($link, $query);
            echo json_encode(['status' => 'success', 'message' => 'Updated']);
        }
    } else {
        if ($value !== '' && $value !== '0') {
            $query = $isComment ?
                "INSERT INTO evaluations (client_id, page, pcmid, value, comment, date, user_id) VALUES ($client, 1, $pcmid, NULL, '$value', '$date', $user_id)" :
                "INSERT INTO evaluations (client_id, page, pcmid, value, comment, date, user_id) VALUES ($client, 1, $pcmid, '$value', '', '$date', $user_id)";
            mysqli_query($link, $query);
            echo json_encode(['status' => 'success', 'message' => 'Inserted']);
        } else {
            echo json_encode(['status' => 'success', 'message' => 'No insert']);
        }
    }
?>
