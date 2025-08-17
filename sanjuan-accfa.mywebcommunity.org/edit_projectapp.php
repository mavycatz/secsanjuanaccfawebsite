<?php
require 'connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["error" => "Invalid request method"]);
    exit;
}

// Get input data
$dpId = isset($_POST['dp_id']) ? intval($_POST['dp_id']) : 0; // Ensure dp_id is an integer
$newProjectTitle = isset($_POST['new_project_title']) ? trim($_POST['new_project_title']) : '';
$projectDesc = isset($_POST['project_desc']) ? trim($_POST['project_desc']) : '';
$projectStatus = isset($_POST['project_status']) ? trim($_POST['project_status']) : '';
$uploadedAt = isset($_POST['uploaded_at']) ? trim($_POST['uploaded_at']) : '';

// Validate input
if ($dpId <= 0) {
    echo json_encode(["error" => "Invalid or missing project ID"]);
    exit;
}
if (empty($newProjectTitle) || empty($projectDesc) || empty($projectStatus) || empty($uploadedAt)) {
    echo json_encode(["error" => "All fields are required"]);
    exit;
}

try {
    // Update project details using dp_id
    $sql = "UPDATE project_dp 
            SET project_title = :new_project_title, 
                project_desc = :project_desc, 
                project_status = :project_status, 
                uploaded_at = :uploaded_at 
            WHERE dp_id = :dp_id";

    $stmt = $conn->prepare($sql);

    // Bind parameters
    $stmt->bindParam(':new_project_title', $newProjectTitle, PDO::PARAM_STR);
    $stmt->bindParam(':project_desc', $projectDesc, PDO::PARAM_STR);
    $stmt->bindParam(':project_status', $projectStatus, PDO::PARAM_STR);
    $stmt->bindParam(':uploaded_at', $uploadedAt, PDO::PARAM_STR);
    $stmt->bindParam(':dp_id', $dpId, PDO::PARAM_INT);

    // Execute update
    if ($stmt->execute()) {
        echo json_encode(["success" => "Project updated successfully"]);
    } else {
        echo json_encode(["error" => "Failed to update project"]);
    }
} catch (PDOException $e) {
    echo json_encode(["error" => "Database error: " . $e->getMessage()]);
}
?>
