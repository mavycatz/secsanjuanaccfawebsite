<?php
require "connect.php"; // Ensure database connection

header("Content-Type: application/json"); // Set JSON response header
$response = ["success" => 0, "message" => "Unknown error"];

try {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        throw new Exception("Invalid request method.");
    }

    // Validate input
    $title = $_POST['title'] ?? null;
    $content = $_POST['content'] ?? null;
    $uploaded_by = $_POST['uploaded_by'] ?? null;

    if (!$title || !$content || !$uploaded_by) {
        throw new Exception("All fields are required.");
    }

    // Prepare the statement using PDO
    $stmt = $conn->prepare("INSERT INTO news_db (title, content, uploaded_by) VALUES (:title, :content, :uploaded_by)");
    $stmt->bindParam(":title", $title, PDO::PARAM_STR);
    $stmt->bindParam(":content", $content, PDO::PARAM_STR);
    $stmt->bindParam(":uploaded_by", $uploaded_by, PDO::PARAM_STR);

    if ($stmt->execute()) {
        $response["success"] = 1;
        $response["message"] = "News added successfully!";
    } else {
        throw new Exception("Database error.");
    }
} catch (Exception $e) {
    $response["message"] = $e->getMessage();
}

// Output JSON response
echo json_encode($response);
?>
