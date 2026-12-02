
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../database.php";

$message = "";

// Update order status
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_status"])) {
    $orderId = (int) ($_POST["order_id"] ?? 0);
    $status = $_POST["order_status"] ?? "";

    $allowedStatuses = ["Pending", "Confirmed", "Preparing", "Out for Delivery", "Delivered", "Cancelled"];

    if ($orderId > 0 && in_array($status, $allowedStatuses, true)) {
        $stmt = $conn->prepare(
            "UPDATE orders SET order_status = ? WHERE id = ?"
        );
        $stmt->bind_param("si", $status, $orderId);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            header("Location: orders.php?updated=1");
            exit;
        }

        // An unchanged status is also a valid save.
        $check = $conn->prepare("SELECT id FROM orders WHERE id = ?");
        $check->bind_param("i", $orderId);
        $check->execute();
        $exists = $check->get_result()->num_rows > 0;
        $check->close();
        $stmt->close();

        if ($exists) {
            header("Location: orders.php?updated=1");
            exit;
        }

        $message = "Order not found.";
    } else {
        $message = "Invalid order status.";
    }
}

if (isset($_GET["updated"])) {
    $message = "Order status updated successfully!";
}

$result = $conn->query("SELECT * FROM orders ORDER BY order_date DESC, id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders | Obsidian</title>
<link rel="stylesheet" href="admin-theme.css">
</head>

<body>

<header>
    <h2><span class="brand-mark" aria-hidden="true">&#9671;</span> Obsidian Admin</h2>
    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<div class="container">

    <a class="back" href="dashboard.php">← Back to Dashboard</a>

    <div class="panel">
        <h1>Manage Customer Orders</h1>

        <?php if ($message !== ""): ?>
            <p class="notice"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Total</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($order = $result->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo (int) $order["id"]; ?></td>

                                <td>
                                    <?php echo htmlspecialchars($order["customer_name"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($order["phone"]); ?>
                                </td>

                                <td>
                                    <?php echo nl2br(htmlspecialchars($order["address"])); ?>
                                </td>

                                <td>
                                    ₹<?php echo number_format((float) $order["total_amount"], 2); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($order["order_date"]); ?>
                                </td>

                                <td>
                                    <form method="POST">
                                        <input type="hidden" name="order_id"
                                               value="<?php echo (int) $order["id"]; ?>">

                                        <select name="order_status">
                                            <?php
                                            $statuses = [
                                                "Pending",
                                                "Confirmed",
                                                "Preparing",
                                                "Out for Delivery",
                                                "Delivered",
                                                "Cancelled"
                                            ];
                                            foreach ($statuses as $status):
                                            ?>
                                                <option value="<?php echo htmlspecialchars($status); ?>"
                                                    <?php echo ($order["order_status"] === $status) ? "selected" : ""; ?>>
                                                    <?php echo htmlspecialchars($status); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <button type="submit" name="update_status">
                                            Update
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty">
                                No customer orders yet. Orders will appear here after a customer checks out.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

</body>
</html>
