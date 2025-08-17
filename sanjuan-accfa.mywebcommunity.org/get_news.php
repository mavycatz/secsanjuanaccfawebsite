<?php
include 'connect.php'; 

if (!isset($conn)) {
    die(json_encode(["error" => "Database connection error"]));
}

try {
    $sql = "SELECT id, title, content, uploaded_by, timestamp FROM news_db";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    
    $news = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($news);
} catch (PDOException $e) {
    echo json_encode(["error" => "Query failed: " . $e->getMessage()]);
}
?>
