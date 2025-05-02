<?php
    /**
     * updateDewormingVitamin.php
     * 
     * Handles PCMIDs 159–164 for:
     * - Vitamin A
     * - Deworming (Mebendazole/Albendazole)
     * - Child 6+ months old
     */

    header('Content-Type: application/json');
    error_reporting(1);
    include('../../link.php');
    session_start();

    $user_id = $_SESSION['user_id'] ?? 0;
    $date = isset($_GET['date']) ? date('Y-m-d', strtotime($_GET['date'])) : null;
    $client = isset($_GET['client']) ? intval($_GET['client']) : null;
    $service = isset($_GET['service']) ? intval($_GET['service']) : null;

    if (!$date || !$client || !$service) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
        exit;
    }

    if (isset($_GET['action']) && $_GET['action'] === 'get') {
        $query = "SELECT pcmid, value FROM evaluations 
                  WHERE client_id = $client AND date = '$date' AND user_id = $user_id 
                  AND pcmid BETWEEN 159 AND 164";
        $result = mysqli_query($link, $query);
        $data = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $data[intval($row['pcmid'])] = $row['value'];
        }
        echo json_encode(['status' => 'success', 'data' => $data]);
        exit;
    }

    $pcmid = isset($_GET['pcmid']) ? intval($_GET['pcmid']) : null;
    $value = $_GET['value'] ?? null;

    if (!$pcmid || $value === null) {
        echo json_encode(['status' => 'error', 'message' => 'Missing pcmid or value']);
        exit;
    }

    $exists = mysqli_query($link, "SELECT id FROM evaluations 
        WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");

    if (mysqli_num_rows($exists) > 0) {
        if ($value === '0' || $value === '' || $value === 'null') {
            mysqli_query($link, "DELETE FROM evaluations 
                WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");
            echo json_encode(['status' => 'success', 'message' => 'Deleted']);
        } else {
            mysqli_query($link, "UPDATE evaluations 
                SET value = '$value' 
                WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");
            echo json_encode(['status' => 'success', 'message' => 'Updated']);
        }
    } else {
        if ($value !== '' && $value !== 'null' && $value !== '0') {
            $insert = "INSERT INTO evaluations 
                (client_id, page, pcmid, value, comment, date, user_id)
                VALUES ($client, 1, $pcmid, '$value', '', '$date', $user_id)";
            mysqli_query($link, $insert);
            echo json_encode(['status' => 'success', 'message' => 'Inserted']);
        } else {
            echo json_encode(['status' => 'success', 'message' => 'No insert performed']);
        }
    }
?>
