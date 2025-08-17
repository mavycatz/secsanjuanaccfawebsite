<?php
header('Content-Type: application/json'); // Ensure JSON response
require 'connect.php'; // Database connection

$response = ["success" => "0", "message" => ""];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Ensure fields exist and are trimmed
    $title = trim($_POST['projectTitle'] ?? '');
    $desc = trim($_POST['projectDesc'] ?? '');
    $status = trim($_POST['projectStatus'] ?? '');

    // Validate required fields
    if (empty($title) || empty($desc) || empty($status)) {
        $response["message"] = "Error: All fields are required.";
        echo json_encode($response);
        exit();
    }

    // Function to sanitize file name
    function sanitizeFileName($filename) {
        return preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    }

    // Image Upload Handling
    $projectImage = null;
    if (!empty($_FILES["projectImage"]["name"]) && $_FILES["projectImage"]["error"] === UPLOAD_ERR_OK) {
        $uploadDir = "uploads/";
        $originalFileName = $_FILES["projectImage"]["name"];
        $sanitizedFileName = sanitizeFileName($originalFileName);
        $projectImage = time() . "_" . $sanitizedFileName;
        $targetFilePath = $uploadDir . $projectImage;

        // Validate file type and size
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $fileType = mime_content_type($_FILES["projectImage"]["tmp_name"]);
        $maxFileSize = 2 * 1024 * 1024; // 2MB

        if (!in_array($fileType, $allowedTypes)) {
            $response["message"] = "Error: Invalid file type. Only JPG, PNG, and GIF are allowed.";
            echo json_encode($response);
            exit();
        }
        if ($_FILES["projectImage"]["size"] > $maxFileSize) {
            $response["message"] = "Error: File size exceeds 2MB limit.";
            echo json_encode($response);
            exit();
        }

        if (!move_uploaded_file($_FILES["projectImage"]["tmp_name"], $targetFilePath)) {
            $response["message"] = "Error uploading image.";
            echo json_encode($response);
            exit();
        }
    }

    try {
        if (!$conn) {
            $response["message"] = "Database connection failed.";
            echo json_encode($response);
            exit();
        }

        // Use prepared statements to prevent SQL injection
        $query = "INSERT INTO project_dp (project_title, project_desc, project_status, proj_img) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bindValue(1, $title, PDO::PARAM_STR);
        $stmt->bindValue(2, $desc, PDO::PARAM_STR);
        $stmt->bindValue(3, $status, PDO::PARAM_STR);
        $stmt->bindValue(4, $projectImage !== null ? $projectImage : null, $projectImage !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);

        if ($stmt->execute()) {
            $response["success"] = "1";
            $response["message"] = "Project added successfully!";
        } else {
            $response["message"] = "Database Error: Could not insert project.";
        }
    } catch (PDOException $e) {
        $response["message"] = "Database Error: " . $e->getMessage();
    }
}

// Send JSON response
echo json_encode($response);
?>