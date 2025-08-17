<?php
include 'connect.php';  

$base_url = "http://sanjuan-accfa.mywebcommunity.org/uploads/"; 

$sql = "SELECT dp_id, project_id, project_title, project_desc, project_status, proj_img, uploaded_at FROM project_dp";  
$stmt = $conn->prepare($sql);
$stmt->execute();
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($result) {
    foreach ($result as &$row) {
        if (!empty($row['proj_img'])) {
            $row['proj_img'] = $base_url . $row['proj_img'];
        }
    }
    echo json_encode($result);
} else {
    echo json_encode([]);  
}

$conn = null;
?>