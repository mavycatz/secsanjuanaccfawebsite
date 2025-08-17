<?php
require 'connect.php';
session_start();

if (!isset($_SESSION['userposition']) || strcasecmp($_SESSION['userposition'], 'Captain') !== 0) {
    echo json_encode(["success" => false, "message" => "Unauthorized action."]);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['userid'])) {
    $userid = intval($_POST['userid']);

    $stmt = $conn->prepare("SELECT * FROM accfausers WHERE userid = ?");
    $stmt->execute([$userid]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(["success" => false, "message" => "User not found."]);
        exit();
    }

    $deleteStmt = $conn->prepare("DELETE FROM accfausers WHERE userid = ?");
    if ($deleteStmt->execute([$userid])) {
        echo json_encode(["success" => true, "message" => "User deleted successfully."]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to delete user."]);
    }
    exit();
}
?>
