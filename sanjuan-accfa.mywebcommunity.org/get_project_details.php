<?php
include 'connect.php';  // Ensure correct DB connection

$base_url = "http://sanjuan-accfa.mywebcommunity.org/uploads/";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $dp_id = $_POST['dp_id'] ?? '';

    // Debugging - log the received dp_id
    file_put_contents("debug_log.txt", "Received dp_id: " . $dp_id . "\n", FILE_APPEND);

    if (empty($dp_id)) {
        echo json_encode(["error" => "Invalid project ID"]);
        exit;
    }

    $sql = "SELECT dp_id, project_id, project_title, project_desc, project_status, proj_img, uploaded_at FROM project_dp WHERE dp_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$dp_id]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($project) {
        // Append full image URL
        if (!empty($project['proj_img'])) {
            $project['proj_img'] = $base_url . $project['proj_img'];
        }
        echo json_encode($project);
    } else {
        echo json_encode(["error" => "Project not found"]);
    }

    $conn = null;
} else {
    echo json_encode(["error" => "Invalid request method"]);
}
?>
