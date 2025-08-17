<?php
session_start();
require './connect.php';

header('Content-Type: application/json');

$response = [];

// ✅ Debug: Print session before setting values
error_log("DEBUG: Existing Session - " . print_r($_SESSION, true));

// ✅ If user is already logged in, redirect them
if (isset($_SESSION['userid'])) {
    $response['success'] = "1";
    $response['message'] = "Welcome back! Redirecting you to the dashboard...";
    $response['redirect'] = "homead.php?id=" . urlencode($_SESSION['userid']);
    echo json_encode($response);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $useremail = $_POST['useremail'] ?? '';
    $userpassword = $_POST['userpassword'] ?? '';

    if (empty($useremail) || empty($userpassword)) {
        $response['success'] = "0";
        $response['message'] = "Please fill in all fields!";
        echo json_encode($response);
        exit();
    }

    // Debugging: Log received email
    error_log("Email received: " . $useremail);
    
    // Fetch user from database
    $stmt = $conn->prepare("SELECT * FROM accfausers WHERE useremail = :useremail");
    $stmt->bindParam(':useremail', $useremail);
    $stmt->execute();
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Debug: Log stored hashed password
        error_log("Stored Hashed Password: " . $user['userpassword']);
        
        // Verify password
        if (password_verify($userpassword, $user['userpassword'])) {
            session_regenerate_id(true); // Secure session

            // ✅ Store user data in session
            $_SESSION['userid'] = $user['userid'];
            $_SESSION['useremail'] = $user['useremail'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['userposition'] = $user['userposition'] ?? 'Unknown'; // ✅ Avoid undefined issues
            $_SESSION['imagename'] = $user['imagename'];
            $_SESSION['userstatus'] = $user['userstatus']; 

            // ✅ Debug: Log stored user position
            error_log("Session Started - User Position: " . $_SESSION['userposition']);

            // Redirect
            $response['success'] = "1";
            $response['message'] = "Login successful!";
            $response['redirect'] = "homead.php?id=" . urlencode($_SESSION['userid']);
            echo json_encode($response);
            exit();
        } else {
            $response['success'] = "0";
            $response['message'] = "Incorrect password!";
            echo json_encode($response);
            exit();
        }
    } else {
        $response['success'] = "0";
        $response['message'] = "Email not found!";
        echo json_encode($response);
        exit();
    }
} else {
    $response['success'] = "0";
    $response['message'] = "Invalid request method!";
    echo json_encode($response);
}
?>
