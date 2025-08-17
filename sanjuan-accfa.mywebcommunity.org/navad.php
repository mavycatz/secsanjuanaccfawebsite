<?php
session_start();
require 'connect.php'; 

$userId = $_SESSION['userid'] ?? null;

if (!$userId) {
    header("Location: login.html");
    exit();
}

$query = "SELECT userposition FROM accfausers WHERE userid = :userid";
$stmt = $conn->prepare($query); 
$stmt->execute(['userid' => $userId]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);
$userPosition = $user['userposition'] ?? 'Unknown';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>San Juan ACCFA</title>
    <link rel="stylesheet" href="navad.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>

<body>

<header class="navbar top-nav">
    <div class="logo-container">
        <img src="images/logo.png" alt="Logo" class="logo">
        <span class="logo-text">ACCFA</span> 
    </div>
    <div class="user">
        <i class="fas fa-user"></i> <?= htmlspecialchars($userPosition) ?>
    </div>
</header>

<aside class="sidebar">
    <nav class="nav-links">
        <div class="nav-item">
            <a href="homead.php?id=<?= urlencode($userId) ?>">
                <i class="fas fa-home"></i> Home
            </a>
        </div>
        <div class="nav-item">
            <a href="projectad.php?id=<?= urlencode($userId) ?>">
                <i class="fas fa-cogs"></i> Projects
            </a>
        </div>
        <div class="nav-item">
            <a href="newsad.php?id=<?= urlencode($userId) ?>">
                <i class="fas fa-newspaper"></i> News
            </a>
        </div>
        <div class="nav-item">
            <a href="budgetsad.php?id=<?= urlencode($userId) ?>">
                <i class="fas fa-wallet"></i> Budgets
            </a>
        </div>
        <div class="nav-item">
            <a href="concernsad.php?id=<?= urlencode($userId) ?>">
                <i class="fas fa-exclamation-circle"></i> Concerns
            </a>
        </div>
        <div class="nav-item">
            <a href="register.html?id=<?= urlencode($userId) ?>">
                <i class="fas fa-user-plus"></i> Register
            </a>
        </div>
        <div class="nav-item">
            <a href="logout.php">
                <i class="fas fa-user"></i> Logout
            </a>
        </div>
        <footer class="sidebar-footer">
            <p>&copy; 2025 San Juan ACCFA. All rights reserved.</p>
        </footer>
    </nav>
</aside>

</body>
</html>
