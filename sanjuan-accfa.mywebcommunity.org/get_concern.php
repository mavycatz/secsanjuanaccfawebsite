<?php
include 'connect.php';

if (!isset($conn)) {
    die(json_encode(["error" => "Database connection error"]));
}

try {
    $sql = "SELECT concern_id, concern_title, concern_description, concern_category, reported_at 
            FROM concern_db 
            ORDER BY reported_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute();
    
    $concerns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($concerns);
} catch (PDOException $e) {
    echo json_encode(["error" => "Query failed: " . $e->getMessage()]);
}
?>
