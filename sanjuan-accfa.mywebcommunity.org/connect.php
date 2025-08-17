<?php
$host = "fdb1030.awardspace.net";
$database = "4585003_accfatracker";
$username = "4585003_accfatracker";
$password = "Marmicmac15";

try {
    $conn = new PDO("mysql:host=$host;dbname=$database;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die(json_encode(["success" => 0, "message" => "Database connection failed: " . $e->getMessage()]));
}
?>
