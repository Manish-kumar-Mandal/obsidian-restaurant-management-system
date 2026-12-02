<?php
session_start();
require_once "database.php";

if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

if (empty($_SESSION['customer_id'])) {
    header("Location: login.php?redirect=checkout.php");
    exit;
}

$errors = [];
$customer_name = $_SESSION['customer_name'] ?? "";
$phone = "";
$address = "";

// Load cart items and calculate prices from the database
function getCartItems($conn, $cart) {
    $items = [];
    $total = 0;

    $stmt = $conn->prepare(
        "SELECT id, name, price FROM food_items WHERE id = ?"
    );

    foreach ($cart as $id => $quantity) {
        $id = (int)$id;
        $quantity = (int)$quantity;

        if ($quantity < 1 || $quantity > 99) {
            continue;
        }

        $stmt->bind_param("i", $id);
        $stmt->execute();
        $food = $stmt->get_result()->fetch_assoc();

        if ($food) {
            $food['quantity'] = $quantity;
            $food['subtotal'] = (float)$food['price'] * $quantity;
            $total += $food['subtotal'];
            $items[] = $food;
        }
    }

    $stmt->close();

    return [$items, $total];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = trim($_POST['customer_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($customer_name === '' || strlen($customer_name) > 100) {
        $errors[] = "Please enter your name (maximum 100 characters).";
    }

    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
        $errors[] = "Please enter a valid phone number.";
    }

    if ($address === '' || strlen($address) > 2000) {
        $errors[] = "Please enter your delivery address.";
    }

    if (empty($errors)) {
        [$items, $total] = getCartItems($conn, $_SESSION['cart']);

        if (empty($items)) {
            $errors[] = "Your cart has no valid items. Please return to the menu.";
        } else {
            try {
                $conn->begin_transaction();

                $stmt = $conn->prepare(
                    "INSERT INTO orders
                    (customer_name, phone, address, total_amount)
                    VALUES (?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "sssd",
                    $customer_name,
                    $phone,
                    $address,
                    $total
                );

                $stmt->execute();
                $order_id = $conn->insert_id;
                $stmt->close();

                $itemStmt = $conn->prepare(
                    "INSERT INTO order_items
                    (order_id, food_item_id, quantity, item_price)
                    VALUES (?, ?, ?, ?)"
                );

                foreach ($items as $item) {
                    $food_id = (int)$item['id'];
                    $quantity = (int)$item['quantity'];
                    $price = (float)$item['price'];

                    $itemStmt->bind_param(
                        "iiid",
                        $order_id,
                        $food_id,
                        $quantity,
                        $price
                    );

                    $itemStmt->execute();
                }

                $itemStmt->close();
                $conn->commit();

                $_SESSION['cart'] = [];
                $_SESSION['last_order_id'] = $order_id;

                header("Location: checkout.php?success=1");
                exit;
            } catch (Throwable $e) {
                $conn->rollback();
                $errors[] = "We could not place your order. Please try again.";
            }
        }
    }
}

[$items, $total] = getCartItems($conn, $_SESSION['cart']);
$success = isset($_GET['success'])
    && isset($_SESSION['last_order_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Obsidian</title>
    <link rel="stylesheet" href="style.css">

    <style>
        .checkout-page {
            max-width: 850px;
            margin: 40px auto;
            padding: 20px;
        }

        .checkout-box {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.08);
        }

        .checkout-box label {
            display: block;
            margin: 15px 0 6px;
            font-weight: bold;
        }

        .checkout-box input,
        .checkout-box textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 7px;
            font: inherit;
        }

        .checkout-box textarea {
            min-height: 100px;
            resize: vertical;
        }

        .checkout-box button {
            margin-top: 20px;
            padding: 12px 20px;
            background: #f47721;
            color: #fff;
            border: none;
            border-radius: 7px;
            cursor: pointer;
        }

        .checkout-error {
            color: #b42318;
            margin-bottom: 10px;
        }

        .checkout-success {
            background: #eaf7ec;
            padding: 20px;
            border-radius: 10px;
        }

        .order-summary {
            margin: 20px 0;
            padding: 15px;
            background: #fffaf3;
            border-radius: 8px;
        }

        .checkout-box {
            background: #1c1f23;
            color: #f3efe7;
            border: 1px solid #303338;
            box-shadow: 0 10px 28px rgba(0, 0, 0, 0.24);
        }

        .order-summary {
            background: #141619;
        }

        .checkout-box input,
        .checkout-box textarea {
            background: #141619;
            color: #f3efe7;
            border-color: #41444a;
        }

        .checkout-box button {
            background: #d4a455;
            color: #17130c;
            transition: background 0.2s, transform 0.2s;
        }

        .checkout-box button:hover {
            background: #e0b96f;
            transform: translateY(-1px);
        }

        .checkout-success {
            background: #203326;
            color: #c9ebcf;
        }

        .checkout-error {
            color: #ff9c92;
        }
    </style>
</head>
<body>

<header class="navbar">
    <a href="index.php" class="logo"><span class="logo-mark" aria-hidden="true">◇</span> Obsidian</a>
    <nav class="nav-links">
        <a href="index.php">Home</a>
        <a href="menu.php">Menu</a>
        <a href="cart.php">Cart</a>
        <span class="nav-account">Hi, <?= htmlspecialchars($_SESSION['customer_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
        <a class="nav-logout" href="customer-logout.php">Logout</a>
    </nav>
</header>

<main class="checkout-page">
    <h2>Checkout</h2>

    <?php if ($success): ?>

        <div class="checkout-success">
            <h3>Order placed successfully!</h3>
            <p>Your order number is #<?= (int)$_SESSION['last_order_id'] ?>.</p>
            <p>Thank you for ordering from Obsidian.</p>
            <a href="menu.php">Continue Shopping</a>
        </div>

    <?php elseif (empty($items)): ?>

        <p>Your cart is empty. Please add food before checkout.</p>
        <a href="menu.php">Browse Menu</a>

    <?php else: ?>

        <?php foreach ($errors as $error): ?>
            <p class="checkout-error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endforeach; ?>

        <div class="checkout-box">
            <h3>Order Summary</h3>

            <div class="order-summary">
                <?php foreach ($items as $item): ?>
                    <p>
                        <?= htmlspecialchars($item['name']) ?>
                        × <?= (int)$item['quantity'] ?>
                        — ₹<?= number_format($item['subtotal'], 2) ?>
                    </p>
                <?php endforeach; ?>

                <h3>Total: ₹<?= number_format($total, 2) ?></h3>
            </div>

            <h3>Delivery Details</h3>

            <form method="POST" action="checkout.php">
                <label for="customer_name">Full Name</label>
                <input
                    type="text"
                    id="customer_name"
                    name="customer_name"
                    maxlength="100"
                    value="<?= htmlspecialchars($customer_name) ?>"
                    required
                >

                <label for="phone">Phone Number</label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    maxlength="20"
                    value="<?= htmlspecialchars($phone) ?>"
                    required
                >

                <label for="address">Delivery Address</label>
                <textarea
                    id="address"
                    name="address"
                    maxlength="2000"
                    required
                ><?= htmlspecialchars($address) ?></textarea>

                <button type="submit">Place Order</button>
            </form>
        </div>

    <?php endif; ?>
</main>

</body>
</html>
