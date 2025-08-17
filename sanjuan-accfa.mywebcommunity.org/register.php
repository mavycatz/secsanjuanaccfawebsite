<?php
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache"); 
header("Expires: 0"); 
session_start();

$timeout_duration = 10 * 60;

if (!isset($_SESSION['userid']) || empty($_SESSION['userid'])) {
    session_unset();
    session_destroy();
    header("Location: login.html");
    exit();
}

if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY']) > $timeout_duration) {
    session_unset(); 
    session_destroy(); 
    header("Location: login.html"); 
    exit();
}

$_SESSION['LAST_ACTIVITY'] = time(); 

error_log("Session User ID: " . ($_SESSION['userid'] ?? 'Not set'));
error_log("Session User Email: " . ($_SESSION['useremail'] ?? 'Not set'));
file_put_contents('php://stderr', print_r($_POST, TRUE));  // Log POST data

$useremail = $_POST['useremail'];
$userpassword = $_POST['userpassword'];
$userpassword1 = $_POST['userpassword1'];
$username = $_POST['username'];
$response = array();

if (empty($_POST['useremail']) || empty($_POST['username']) || empty($_POST['userpassword'])) {
    $response['success'] = "0";
    $response['message'] = "Some fields are empty. Please try again!";
    echo json_encode($response);
    die();
}



if ($userpassword !== $userpassword1) {
    $response['success'] = "0";
    $response['message'] = "Passwords do not match. Please try again!";
    echo json_encode($response);
    die();
}

if (!filter_var($useremail, FILTER_VALIDATE_EMAIL)) {
    $response['success'] = "0";
    $response['message'] = "Invalid email. Please try again!";
    echo json_encode($response);
    die();
}

if (checkUserEmail($useremail)) {
    $response['success'] = "0";
    $response['message'] = "Email already exists. Please try again!";
    echo json_encode($response);
    die();
}

if (checkUserName($username)) {
    $response['success'] = "0";
    $response['message'] = "Username already exists. Please try again!";
    echo json_encode($response);
    die();
}

$hashedPassword = password_hash($userpassword, PASSWORD_DEFAULT);

$userdetails = array(
    'useremail' => $useremail,
    'username' => $username,
    'userpassword' => $hashedPassword,
    'userstatus' => 1,  
);


if (registerUser($userdetails)) {
    $response['success'] = "1";
    $response['message'] = "User registered successfully!";
    echo json_encode($response);
} else {
    $response['success'] = "0";
    $response['message'] = "User registration failed. Please try again!";
    echo json_encode($response);
}

function registerUser($userdetails) {
    require './connect.php';
    $query = "INSERT INTO accfausers (useremail, username, userpassword, userstatus) VALUES (:useremail, :username, :userpassword, :userstatus)";
    $stmt = $conn->prepare($query);
    if ($stmt->execute($userdetails)) {
        return true;
    } else {
        $error = $stmt->errorInfo();
        file_put_contents('php://stderr', print_r($error, TRUE));  
        return false;
    }
}


function checkUserEmail($value) {
    require './connect.php';
    $stmt = $conn->prepare("SELECT * FROM accfausers WHERE useremail = ?");
    $stmt->execute([$value]);
    $array = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt = null;
    return !empty($array);
}

function checkUserName($value) {
    require './connect.php';
    $stmt = $conn->prepare("SELECT * FROM accfausers WHERE username = ?");
    $stmt->execute([$value]);
    $array = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt = null;
    return !empty($array);
}
?>
