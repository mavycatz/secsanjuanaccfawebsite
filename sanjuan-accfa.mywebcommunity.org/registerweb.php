<?php
session_start();
require './connect.php';

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'] ?? '';
    $useremail = $_POST['useremail'] ?? '';
    $userpassword = $_POST['userpassword'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $userposition = $_POST['userposition'] ?? ''; // Optional
    $imagename = $_POST['imagename'] ?? null; // Optional

    if (empty($username) || empty($useremail) || empty($userpassword) || empty($confirm_password)) {
        echo json_encode(["success" => "0", "message" => "All required fields must be filled!"]);
        exit();
    }

    if (!filter_var($useremail, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(["success" => "0", "message" => "Invalid email format!"]);
        exit();
    }

    if ($userpassword !== $confirm_password) {
        echo json_encode(["success" => "0", "message" => "Passwords do not match!"]);
        exit();
    }

    try {
        $stmt = $conn->prepare("SELECT useremail FROM accfausers WHERE useremail = :useremail");
        $stmt->execute([':useremail' => $useremail]);

        if ($stmt->rowCount() > 0) {
            echo json_encode(["success" => "0", "message" => "Email is already registered!"]);
            exit();
        }

        $hashedPassword = password_hash($userpassword, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO accfausers (username, useremail, userpassword, userposition, imagename) VALUES (:username, :useremail, :userpassword, :userposition, :imagename)");
        $stmt->execute([
            ':username' => $username,
            ':useremail' => $useremail,
            ':userpassword' => $hashedPassword,
            ':userposition' => $userposition,
            ':imagename' => $imagename ?: null
        ]);

        $_SESSION['user'] = [
            'username' => $username,
            'useremail' => $useremail,
            'userposition' => $userposition,
            'imagename' => $imagename
        ];

        echo json_encode(["success" => "1", "message" => "Registration successful!"]);
    } catch (PDOException $e) {
        echo json_encode(["success" => "0", "message" => "Registration failed!", "error" => $e->getMessage()]);
    }
}
?>
