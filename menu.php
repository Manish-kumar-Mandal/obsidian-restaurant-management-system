<?php
session_start();
require_once "database.php";

$result = $conn->query("SELECT id, name, category, price, image, description FROM food_items ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu | Obsidian</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="menu-page">
    <header>
        <nav class="navbar">
            <a href="index.php" class="logo"><span class="logo-mark" aria-hidden="true">&#9671;</span> Obsidian</a>
            <button class="menu-toggle" id="menu-toggle" aria-label="Toggle navigation" aria-expanded="false">&#9776;</button>
            <ul class="nav-links" id="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="menu.php" aria-current="page">Menu</a></li>
                <li><a href="index.php#about">About</a></li>
                <li><a href="index.php#contact">Contact</a></li>
                <li><a href="cart.php">Cart</a></li>
                <?php if (!empty($_SESSION['customer_id'])): ?>
                    <li><span class="nav-account">Hi, <?= htmlspecialchars($_SESSION['customer_name'], ENT_QUOTES, 'UTF-8') ?></span></li>
                    <li><a class="nav-logout" href="customer-logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a class="nav-auth-button" href="login.php">Login</a></li>
                    <li><a class="nav-signup" href="signup.php">Sign up</a></li>
                <?php endif; ?>
                <li><a class="nav-order" href="#menu">Order now</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <section class="menu-page-hero">
            <div class="menu-page-hero-content">
                <p class="tagline">THE OBSIDIAN MENU</p>
                <h1>Find your new<br>favourite.</h1>
                <p>Freshly prepared, full of flavour, and ready to enjoy.</p>
                <a class="btn" href="#menu">Browse dishes <span aria-hidden="true">&darr;</span></a>
            </div>
            <div class="menu-page-emblem" aria-hidden="true">&#9671;</div>
        </section>

        <section class="menu-section menu-page-section" id="menu">
            <div class="section-heading">
                <p class="tagline">MADE FRESH, SERVED WITH SOUL</p>
                <h2>Explore the menu</h2>
                <p>Choose a dish and make it part of your day.</p>
            </div>

            <?php if (isset($_GET["cart_added"])): ?>
                <p class="cart-success-message" hidden>Added to your cart!</p>
            <?php endif; ?>

            <div class="filters" aria-label="Filter dishes by category">
                <button type="button" class="filter-btn active" data-category="all">All dishes</button>
                <button type="button" class="filter-btn" data-category="pizza">Pizza</button>
                <button type="button" class="filter-btn" data-category="burger">Burgers</button>
                <button type="button" class="filter-btn" data-category="indian">Indian</button>
                <button type="button" class="filter-btn" data-category="drinks">Drinks</button>
                <button type="button" class="filter-btn" data-category="dessert">Desserts</button>
            </div>

            <div class="food-grid">
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($food = $result->fetch_assoc()): ?>
                        <?php $category = strtolower(trim($food["category"] ?? "")); ?>
                        <article class="food-card" data-category="<?= htmlspecialchars($category, ENT_QUOTES, "UTF-8") ?>">
                            <?php if (!empty($food["image"])): ?>
                                <img src="<?= htmlspecialchars($food["image"], ENT_QUOTES, "UTF-8") ?>"
                                     alt="<?= htmlspecialchars($food["name"], ENT_QUOTES, "UTF-8") ?>"
                                     loading="lazy" onerror="this.style.display='none';">
                            <?php else: ?>
                                <div class="food-placeholder" aria-hidden="true">&#9671;</div>
                            <?php endif; ?>

                            <div class="food-info">
                                <span class="food-category"><?= htmlspecialchars(strtoupper($food["category"]), ENT_QUOTES, "UTF-8") ?></span>
                                <h3><?= htmlspecialchars($food["name"], ENT_QUOTES, "UTF-8") ?></h3>
                                <p><?= htmlspecialchars($food["description"] ?? "", ENT_QUOTES, "UTF-8") ?></p>
                                <div class="food-bottom">
                                    <span class="price">&#8377;<?= number_format((float)$food["price"], 2) ?></span>
                                    <form class="add-to-cart-form" action="cart.php" method="POST">
                                        <input type="hidden" name="food_id" value="<?= (int)$food["id"] ?>">
                                        <label class="quantity-control">Qty
                                            <input class="add-quantity" type="number" name="quantity" value="1" min="1" max="99" aria-label="Quantity" required>
                                        </label>
                                        <input type="hidden" name="return_to" value="menu.php">
                                        <button class="add-btn" type="submit" name="add_to_cart" value="1">Add to cart <span aria-hidden="true">+</span></button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="menu-empty">No dishes are available right now. Please check back soon.</p>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <footer class="footer menu-footer">
        <a href="index.php" class="logo"><span class="logo-mark" aria-hidden="true">&#9671;</span> Obsidian</a>
        <p>Bold flavours. Warm hospitality. Made to be remembered.</p>
        <a href="index.php">Back to home <span aria-hidden="true">&rarr;</span></a>
    </footer>

    <script src="script.js"></script>
</body>
</html>
