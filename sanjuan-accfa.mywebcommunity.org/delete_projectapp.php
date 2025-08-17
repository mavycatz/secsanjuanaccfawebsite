<?php
include 'connect.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['project_title']) || empty($_POST['project_title'])) {
        echo json_encode(["error" => "Missing or empty project_title"]);
        exit;
    }

    $project_title = $_POST['project_title'];
    
    error_log("Received delete request for project_title: " . $project_title);

    try {
        $stmt = $conn->prepare("DELETE FROM project_dp WHERE project_title = :title");
        $stmt->bindParam(':title', $project_title, PDO::PARAM_STR);

        if ($stmt->execute()) {
            echo json_encode(["success" => "Project deleted successfully"]);
        } else {
            echo json_encode(["error" => "Deletion failed"]);
        }
    } catch (PDOException $e) {
        echo json_encode(["error" => "Database error: " . $e->getMessage()]);
    }
}
?>
