<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../database.php";

$foodResult = $conn->query("SELECT COUNT(*) AS total FROM food_items");
$totalFoods = $foodResult->fetch_assoc()["total"];

$orderResult = $conn->query("SELECT COUNT(*) AS total FROM orders");
$totalOrders = $orderResult->fetch_assoc()["total"];

$messageResult = $conn->query("SELECT COUNT(*) AS total FROM contact_messages");
$totalMessages = $messageResult->fetch_assoc()["total"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Obsidian | Admin</title>
    <link rel="stylesheet" href="admin-theme.css">
</head>
<body>
<header>
    <h2><span class="brand-mark" aria-hidden="true">&#9671;</span> Obsidian Admin</h2>
    <a href="logout.php">Logout</a>
</header>

<main class="dashboard-container">
    <section class="welcome">
        <p class="welcome-label">ADMIN DASHBOARD</p>
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION["admin_username"]); ?>!</h1>
        <p>Manage your restaurant from one place.</p>
    </section>

    <section class="stats" aria-label="Restaurant overview">
        <article class="card">
            <p>Total Food Items</p>
            <h2><?php echo $totalFoods; ?></h2>
        </article>
        <article class="card">
            <p>Total Orders</p>
            <h2><?php echo $totalOrders; ?></h2>
        </article>
        <article class="card">
            <p>Contact Messages</p>
            <h2><?php echo $totalMessages; ?></h2>
        </article>
    </section>

    <h2 class="section-title">Quick Actions</h2>
    <nav class="actions" aria-label="Admin actions">
        <a class="action" href="foods.php">
            <span class="action-number">01</span>
            <h3>Manage Food</h3>
            <p>Add, view, and delete food items.</p>
        </a>
        <a class="action" href="orders.php">
            <span class="action-number">02</span>
            <h3>Manage Orders</h3>
            <p>View customer orders and their status.</p>
        </a>
        <a class="action" href="messages.php">
            <span class="action-number">03</span>
            <h3>Contact Messages</h3>
            <p>View messages sent by customers.</p>
        </a>
        <a class="action" href="../index.php">
            <span class="action-number">04</span>
            <h3>View Website</h3>
            <p>Open the Obsidian customer website.</p>
        </a>
    </nav>
</main>
</body>
</html>
