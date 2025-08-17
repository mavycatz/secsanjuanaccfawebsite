<?php
include 'connect.php';

$sql = "SELECT 
            b.dp_id, 
            b.material_cost, 
            b.service_cost, 
            p.project_title, 
            p.project_desc, 
            p.project_cost, 
            p.project_startdate, 
            p.project_approve 
        FROM budget_db b
        INNER JOIN project_dp p ON b.dp_id = p.dp_id";

$stmt = $conn->prepare($sql);
$stmt->execute();

$budgetData = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($budgetData);
?>
