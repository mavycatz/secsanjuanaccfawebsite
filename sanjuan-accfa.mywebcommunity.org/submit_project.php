<?php
require 'connect.php'; 

error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = trim($_POST['projectTitle'] ?? '');
    $desc = trim($_POST['projectDesc'] ?? '');
    $cost = trim($_POST['projectCost'] ?? '');
    $start_date = trim($_POST['projectStartDate'] ?? '');
    $approved_by = trim($_POST['projectApprove'] ?? '');

    if (!$title || !$desc || !$cost || !$start_date || !$approved_by) {
        echo json_encode(["status" => "error", "message" => "All fields are required."]);
        exit;
    }

    $uploadDir = "uploads/";
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $projectImage = null;
    if (!empty($_FILES["projectImage"]["name"])) {
        $projectImage = time() . "_" . basename($_FILES["projectImage"]["name"]);
        move_uploaded_file($_FILES["projectImage"]["tmp_name"], $uploadDir . $projectImage);
    }

    try {
        $stmt = $conn->prepare("INSERT INTO project_dp (project_title, project_desc, project_cost, project_startdate, project_approve, proj_img) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $desc, $cost, $start_date, $approved_by, $projectImage]);

        echo json_encode(["status" => "success", "message" => "Project added successfully."]);
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => "Database Error: " . $e->getMessage()]);
    }
}
