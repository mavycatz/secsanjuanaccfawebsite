<?php
require './connect.php'; 

try {
    $query = "SELECT project_title, project_desc, project_status, proj_img FROM project_dp";
    $stmt = $conn->prepare($query);
    $stmt->execute();

    $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: application/json');
    echo json_encode($projects);
} catch (PDOException $e) {
    echo json_encode(["error" => "Database error: " . $e->getMessage()]);
}
?>
