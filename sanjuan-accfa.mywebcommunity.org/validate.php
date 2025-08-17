<?php
error_log(print_r($_POST, true));  // Log the contents of $_POST for debugging

$useremail = $_POST['useremail'];
$userpassword = $_POST['userpassword'];
$response = array();

// Check if all fields are given
if (isset($_POST['useremail']) && isset($_POST['userpassword'])) {
    $useremail = $_POST['useremail'];
    $userpassword = $_POST['userpassword'];
} else {
    $response['success'] = "0";
    $response['message'] = "Some fields are empty. Please try again!";
    echo json_encode($response);
    die;
}

// Insert the user into the database
$success = loginUser($useremail, $userpassword);

if (!empty($success)) {
    $response['success'] = "1";
    $response['message'] = "Login successfully!";
    $response['details'] = $success;
    echo json_encode($response);
} else {
    $response['success'] = "0";
    $response['message'] = "Login failed. Please try again!";
    echo json_encode($response);
}

function loginUser($useremail, $userpassword) {
    require './connect.php';
    $array = array();

    // Prepare the SQL query to find user by email
    $stmt = $conn->prepare("SELECT * FROM accfausers WHERE useremail = :useremail");
    $stmt->bindParam(':useremail', $useremail);
    $stmt->execute();
    
    // Fetch the user details from the database
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user && password_verify($userpassword, $user['userpassword'])) {
        // Password is correct
        return $user;
    } else {
        // Password is incorrect
        return null;
    }
}
?>
