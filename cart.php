<?php
session_start();
require_once "database.php";

// Create an empty cart if it does not exist
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Add item to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $food_id = filter_input(INPUT_POST, 'food_id', FILTER_VALIDATE_INT);
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
    $returnTo = $_POST['return_to'] ?? '';
    $returnPage = in_array($returnTo, ['index.php', 'menu.php'], true) ? $returnTo : 'menu.php';

    if ($food_id && $food_id > 0 && $quantity && $quantity <= 99) {
        $stmt = $conn->prepare("SELECT id FROM food_items WHERE id = ?");
        $stmt->bind_param("i", $food_id);
        $stmt->execute();
        $food = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($food) {
            $_SESSION['cart'][$food_id] = min(
                99,
                ($_SESSION['cart'][$food_id] ?? 0) + $quantity
            );
            header("Location: {$returnPage}?cart_added=1#menu");
            exit;
        } else {
            $_SESSION['cart_message'] = "Food item not found.";
        }
    }

    header("Location: {$returnPage}#menu");
    exit;
}

// Update quantity
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['quantities'] ?? [] as $id => $quantity) {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

        if (!$id || $quantity === false) {
            continue;
        }

        if ($quantity <= 0) {
            unset($_SESSION['cart'][$id]);
        } elseif (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id] = min($quantity, 99);
        }
    }

    header("Location: cart.php");
    exit;
}

// Remove one item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_item'])) {
    $id = filter_input(INPUT_POST, 'food_id', FILTER_VALIDATE_INT);

    if ($id) {
        unset($_SESSION['cart'][$id]);
    }

    header("Location: cart.php");
    exit;
}

// Fetch current food details from database
$items = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    $stmt = $conn->prepare(
        "SELECT id, name, price, image FROM food_items WHERE id = ?"
    );

    foreach ($_SESSION['cart'] as $id => $quantity) {
        $id = (int)$id;
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $food = $stmt->get_result()->fetch_assoc();

        if ($food) {
            $food['quantity'] = (int)$quantity;
            $food['subtotal'] = (float)$food['price'] * (int)$quantity;
            $total += $food['subtotal'];
            $items[] = $food;
        } else {
            unset($_SESSION['cart'][$id]);
        }
    }

    $stmt->close();
}

$message = $_SESSION['cart_message'] ?? '';
unset($_SESSION['cart_message']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart | Obsidian</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .cart-page {
            max-width: 1080px;
            min-height: 70vh;
            margin: auto;
            padding: 55px 24px 75px;
        }

        .cart-heading {
            margin-bottom: 28px;
        }

        .cart-heading .tagline {
            margin-bottom: 8px;
        }

        .cart-heading h1 {
            color: #f3efe7;
            font-size: 40px;
        }

        .cart-heading p:last-child,
        .cart-item-info p,
        .cart-summary p,
        .cart-empty p {
            color: #b8b3aa;
        }

        .cart-item {
            display: flex;
            align-items: center;
            gap: 18px;
            margin: 12px 0;
            padding: 18px;
            border: 1px solid #303338;
            border-radius: 12px;
            background: #1c1f23;
        }

        .cart-item img,
        .cart-image-placeholder {
            width: 100px;
            height: 85px;
            border-radius: 8px;
            object-fit: cover;
        }

        .cart-image-placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            background: #26292d;
            color: #d4a455;
            font-size: 28px;
        }

        .cart-item-info {
            flex: 1;
        }

        .cart-item-info h2 {
            margin-bottom: 5px;
            color: #f3efe7;
            font-size: 18px;
        }

        .cart-item-info p,
        .cart-quantity {
            font-size: 14px;
        }

        .cart-quantity {
            color: #ded8cf;
        }

        .quantity-input {
            display: block;
            width: 78px;
            margin-top: 6px;
            padding: 9px;
            border: 1px solid #41444a;
            border-radius: 7px;
            background: #141619;
            color: #f3efe7;
        }

        .cart-item button {
            padding: 9px 12px;
            border: 1px solid #624040;
            border-radius: 7px;
            background: #2b2020;
            color: #ffb4aa;
            cursor: pointer;
        }

        .cart-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin-top: 24px;
            padding: 22px;
            border: 1px solid #39352c;
            border-radius: 12px;
            background: #191b1f;
        }

        .cart-total {
            color: #e0b96f;
            font-size: 24px;
        }

        .cart-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .cart-actions button {
            padding: 11px 15px;
            border: 1px solid #45474b;
            border-radius: 7px;
            background: #25282c;
            color: #f3efe7;
            cursor: pointer;
        }

        .cart-actions .btn {
            border: 0;
        }

        .cart-actions .checkout-btn {
            background: #d4a455;
            color: #17130c;
        }

        .cart-message {
            margin: 0 0 18px;
            color: #a8d8ac;
        }

        .cart-empty {
            padding: 50px 24px;
            border: 1px solid #303338;
            border-radius: 14px;
            background: #1c1f23;
            text-align: center;
        }

        .cart-empty-mark {
            color: #d4a455;
            font-size: 38px;
        }

        .cart-empty h2 {
            margin: 10px 0;
            color: #f3efe7;
        }

        .cart-empty p {
            margin-bottom: 20px;
        }

        @media (max-width: 700px) {
            .cart-page {
                padding: 38px 16px 55px;
            }

            .cart-heading h1 {
                font-size: 34px;
            }

            .cart-item {
                flex-wrap: wrap;
                gap: 12px;
                padding: 13px;
            }

            .cart-item img,
            .cart-image-placeholder {
                width: 76px;
                height: 72px;
            }

            .cart-item-info h2 {
                font-size: 16px;
            }

            .cart-summary {
                align-items: stretch;
                flex-direction: column;
            }

            .cart-actions {
                flex-direction: column;
            }

            .cart-actions > * {
                text-align: center;
            }
        }
    </style>
</head>
<body>

<header>
    <nav class="navbar">
        <a href="index.php" class="logo"><span class="logo-mark" aria-hidden="true">&#9671;</span> Obsidian</a>
        <button class="menu-toggle" id="menu-toggle" aria-label="Toggle navigation" aria-expanded="false">&#9776;</button>
        <ul class="nav-links" id="nav-links">
            <li><a href="index.php">Home</a></li>
            <li><a href="menu.php">Menu</a></li>
            <li><a href="index.php#about">About</a></li>
            <li><a href="index.php#contact">Contact</a></li>
            <li><a href="cart.php" aria-current="page">Cart</a></li>
            <?php if (!empty($_SESSION['customer_id'])): ?>
                <li><span class="nav-account">Hi, <?= htmlspecialchars($_SESSION['customer_name'], ENT_QUOTES, 'UTF-8') ?></span></li>
                <li><a class="nav-logout" href="customer-logout.php">Logout</a></li>
            <?php else: ?>
                <li><a class="nav-auth-button" href="login.php">Login</a></li>
                <li><a class="nav-signup" href="signup.php">Sign up</a></li>
            <?php endif; ?>
            <li><a class="nav-order" href="menu.php">Order food</a></li>
        </ul>
    </nav>
</header>

<main class="cart-page">
    <div class="cart-heading">
        <p class="tagline">YOUR OBSIDIAN ORDER</p>
        <h1>Your cart</h1>
        <p>Review your picks before you check out.</p>
    </div>

    <?php if ($message !== ''): ?>
        <p class="cart-message">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php endif; ?>

    <?php if (empty($items)): ?>

        <div class="cart-empty">
            <span class="cart-empty-mark" aria-hidden="true">&#9671;</span>
            <h2>Your cart is waiting</h2>
            <p>Find something delicious and it will show up here.</p>
            <a class="btn" href="menu.php">Browse the menu <span aria-hidden="true">&rarr;</span></a>
        </div>

    <?php else: ?>

        <form method="POST" action="cart.php">
            <?php foreach ($items as $item): ?>

                <div class="cart-item">
                    <?php if (!empty($item['image'])): ?>
                        <img src="<?= htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php else: ?>
                        <div class="cart-image-placeholder" aria-hidden="true">&#9671;</div>
                    <?php endif; ?>

                    <div class="cart-item-info">
                        <h2><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p>Price: ₹<?= number_format((float)$item['price'], 2) ?></p>
                        <p>Subtotal: ₹<?= number_format($item['subtotal'], 2) ?></p>
                    </div>

                    <label class="cart-quantity">
                        Quantity
                        <input
                            class="quantity-input"
                            type="number"
                            name="quantities[<?= (int)$item['id'] ?>]"
                            value="<?= (int)$item['quantity'] ?>"
                            min="0"
                            max="99"
                        >
                    </label>

                    <button
                        type="submit"
                        name="remove_item"
                        value="1"
                        form="remove-<?= (int)$item['id'] ?>"
                    >
                        Remove
                    </button>
                </div>

            <?php endforeach; ?>

            <div class="cart-summary">
            <div class="cart-total">
                <h3>Total: ₹<?= number_format($total, 2) ?></h3>
            </div>

            <div class="cart-actions">
                <button type="submit" name="update_cart" value="1">
                    Update cart
                </button>
                <a class="btn" href="menu.php">Continue shopping</a>
                <a class="btn checkout-btn" href="checkout.php">Proceed to checkout <span aria-hidden="true">&rarr;</span></a>
            </div>
            </div>
        </form>

        <?php foreach ($items as $item): ?>
            <form
                id="remove-<?= (int)$item['id'] ?>"
                method="POST"
                action="cart.php"
            >
                <input type="hidden" name="food_id" value="<?= (int)$item['id'] ?>">
            </form>
        <?php endforeach; ?>

    <?php endif; ?>
</main>

<script src="script.js"></script>

</body>
</html>
