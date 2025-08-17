<?php
require 'connect.php';
session_start();

if (!isset($_SESSION['userposition']) || strcasecmp($_SESSION['userposition'], 'Captain') !== 0) {
    echo json_encode(["success" => false, "message" => "Unauthorized action."]);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['dp_id'])) {
    $dp_id = intval($_POST['dp_id']);

    $stmt = $conn->prepare("SELECT project_approve FROM project_dp WHERE dp_id = ?");
    $stmt->execute([$dp_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        echo json_encode(["success" => false, "message" => "Project not found."]);
        exit();
    }

    $newStatus = ($row['project_approve'] == 1) ? 0 : 1; 

    $updateStmt = $conn->prepare("UPDATE project_dp SET project_approve = ? WHERE dp_id = ?");
    if ($updateStmt->execute([$newStatus, $dp_id])) {
        echo json_encode(["success" => true, "new_status" => $newStatus]);
    } else {
        echo json_encode(["success" => false, "message" => "Database update failed."]);
    }
    exit();
}

echo json_encode(["success" => false, "message" => "Invalid request."]);
?>
