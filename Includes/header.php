<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Smart Bus Ticketing System - Nepal</title>
<link rel="stylesheet" href="assets/css/style.css" />
</head>
<body>
<header>
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="logo">Bus Ticketing</a>
            <ul class="nav-links">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="logout.php">Logout</a></li>
                    <li><span class="nav-user">Hello, <?php echo htmlspecialchars($_SESSION['name'] ?? 'User'); ?></span></li>
                <?php else: ?>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
</header>
<main class="container">
