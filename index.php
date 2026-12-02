<?php
session_start(); // Customer ka login session shuru karta hai, jisse naam aur login status milta hai.
require_once "database.php"; // Database connection file load karta hai.

// Menu dikhane ke liye saare food records database se leta hai.
$menuResult = $conn->query(
    "SELECT id, name, category, price, image, description
     FROM food_items
     ORDER BY id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Obsidian | Delicious Food</title>

    <!-- External CSS -->
    <link rel="stylesheet" href="style.css">
</head>

<body class="home-page">

    <!-- Navigation -->
    <header>
        <nav class="navbar">

            <a href="#home" class="logo">
                <span class="logo-mark" aria-hidden="true">◇</span> Obsidian
            </a>

            <button class="menu-toggle" id="menu-toggle"
                    aria-label="Toggle navigation" aria-expanded="false">
                ☰
            </button>

            <ul class="nav-links" id="nav-links">
                <li><a href="#home">Home</a></li>
                <li><a href="#menu">Menu</a></li>
                <li><a href="#about">About</a></li>
                <li><a href="#contact">Contact</a></li>
                <li><a href="cart.php">Cart</a></li>
                <?php // Login customer ko naam/Logout, aur guest ko Login/Sign up links dikhata hai.
                if (!empty($_SESSION['customer_id'])): ?>
                    <?php // Session se customer ka naam safe text bana kar navbar mein print karta hai. ?>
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

        <!-- Hero Section -->
        <section class="hero" id="home">

            <div class="hero-content">

                <p class="tagline">A MODERN INDIAN DINING EXPERIENCE</p>

                <h1>Bold flavours.<br>Made to be remembered.</h1>

                <p>
                    Discover familiar Indian favourites, prepared fresh
                    and served with a little Obsidian character.
                </p>

                <a href="#menu" class="btn">Explore the menu <span aria-hidden="true">&rarr;</span></a>

            </div>

            <aside class="hero-note">
                <span class="hero-note-mark" aria-hidden="true">&#9671;</span>
                <p class="hero-note-label">THE OBSIDIAN WAY</p>
                <h2>Freshly made.<br>Full of flavour.</h2>
                <p>Good ingredients, thoughtful cooking, and food worth sharing.</p>
            </aside>

        </section>

        <section class="promise-strip" aria-label="What makes Obsidian special">
            <div><span>01</span> Fresh ingredients</div>
            <div><span>02</span> Made with care</div>
            <div><span>03</span> Big on flavour</div>
        </section>


        <!-- Food Menu -->
        <section class="menu-section" id="menu">

            <div class="section-heading">

                <p class="tagline">MADE FRESH, SERVED WITH SOUL</p>

                <h2>Explore Our Menu</h2>

                <p>From comfort-food classics to bold new favourites, find your next order.</p>

            </div>

            <?php // Cart se success flag ke saath wapas aane par popup message ke liye text rakhta hai.
            if (isset($_GET["cart_added"])): ?>
                <p class="cart-success-message" hidden>Added to your cart!</p>
            <?php endif; ?>


            <!-- Category Filters -->
            <div class="filters">

                <button type="button" class="filter-btn active"
                        data-category="all">All</button>

                <button type="button" class="filter-btn"
                        data-category="pizza">Pizza</button>

                <button type="button" class="filter-btn"
                        data-category="burger">Burger</button>

                <button type="button" class="filter-btn"
                        data-category="indian">Indian</button>

                <button type="button" class="filter-btn"
                        data-category="drinks">Drinks</button>

                <button type="button" class="filter-btn"
                        data-category="dessert">Dessert</button>

            </div>


            <!-- Database Food Items -->
            <div class="food-grid">

                <?php // Check karta hai ki query chali aur database mein kam se kam ek food item hai.
                if ($menuResult && $menuResult->num_rows > 0): ?>

                    <?php // Har baar database se agla food record lekar ek food card banata hai.
                    while ($food = $menuResult->fetch_assoc()): ?>

                        <?php
                        // Category ke extra spaces hatakar lowercase karta hai, taaki category filter match kare.
                        $category = strtolower(trim($food["category"] ?? ""));
                        ?>

                        <?php // Category ko HTML-safe karke card mein rakhta hai; JavaScript filter is value ko padhta hai. ?>
                        <article class="food-card"
                                 data-category="<?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>">

                            <?php // Food image maujood hai to image dikhao, warna placeholder dikhaya jayega.
                            if (!empty($food["image"])): ?>

                                <?php // Image path aur alt text ko escape karta hai, taaki text HTML code na ban sake. ?>
                                <img
                                    src="<?php echo htmlspecialchars($food["image"], ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="<?php echo htmlspecialchars($food["name"], ENT_QUOTES, 'UTF-8'); ?>"
                                    loading="lazy"
                                    onerror="this.style.display='none';"
                                >

                            <?php else: // Image na ho to yeh diamond placeholder dikhata hai. ?>

                                <div class="food-placeholder" aria-hidden="true">&#9671;</div>

                            <?php endif; ?>


                            <div class="food-info">

                                <?php // Food category ko uppercase aur safe HTML text bana kar dikhata hai. ?>
                                <span class="food-category">
                                    <?php echo htmlspecialchars(strtoupper($food["category"]), ENT_QUOTES, 'UTF-8'); ?>
                                </span>

                                <?php // Food ka naam safely page par print karta hai. ?>
                                <h3>
                                    <?php echo htmlspecialchars($food["name"], ENT_QUOTES, 'UTF-8'); ?>
                                </h3>

                                <?php // Description safely print karta hai; missing ho to empty string use hoti hai. ?>
                                <p>
                                    <?php echo htmlspecialchars($food["description"] ?? "", ENT_QUOTES, 'UTF-8'); ?>
                                </p>


                                <div class="food-bottom">

                                    <?php // Price ko number format mein karke do decimal places ke saath dikhata hai. ?>
                                    <span class="price">
                                        ₹<?php echo number_format((float)$food["price"], 2); ?>
                                    </span>


                                    <!-- Add to Cart -->
                                    <form class="add-to-cart-form" action="cart.php" method="POST">

                                        <?php // Hidden food_id cart.php ko batata hai ki kaunsa item add karna hai. ?>
                                        <input
                                            type="hidden"
                                            name="food_id"
                                            value="<?php echo (int)$food["id"]; ?>"
                                        >

                                        <?php // Hidden add_to_cart field form submit ko cart add action ke roop mein pehchanata hai. ?>
                                        <input
                                            type="hidden"
                                            name="add_to_cart"
                                            value="1"
                                        >

                                        <?php // Customer yahan item ki quantity 1 se 99 ke beech choose karta hai. ?>
                                        <label class="quantity-control">Qty
                                            <input class="add-quantity" type="number" name="quantity" value="1" min="1" max="99" aria-label="Quantity" required>
                                        </label>
                                        <?php // Cart mein add karne ke baad wapas Home page par bhejne ka naam deta hai. ?>
                                        <input type="hidden" name="return_to" value="index.php">

                                        <button type="submit" class="add-btn">
                                            + Add
                                        </button>

                                    </form>

                                </div>

                            </div>

                        </article>

                    <?php endwhile; ?>

                <?php else: ?>

                    <p>No food items available right now.</p>

                <?php endif; ?>

            </div>

            <div class="menu-more">
                <a href="menu.php" class="btn">View full menu <span aria-hidden="true">&rarr;</span></a>
            </div>

        </section>


        <!-- About Section -->
        <section class="about-section" id="about">
            <div class="about-image" role="img" aria-label="A freshly prepared Indian meal"></div>
            <div class="about-content">
                <p class="tagline">A LITTLE ABOUT US</p>
                <h2>Good food.<br>Good company.</h2>
                <p>
                    Obsidian is a place for generous plates, warm hospitality,
                    and the kind of flavours that bring everyone to the table.
                    We keep things fresh, thoughtful, and full of character.
                </p>
                <div class="about-points">
                    <span>Fresh ingredients</span>
                    <span>Made with care</span>
                </div>
                <a href="#contact" class="btn">Talk to us</a>
            </div>
        </section>


        <!-- Contact Section -->
        <section class="contact-section" id="contact">
            <div class="contact-intro">
                <p class="tagline">GET IN TOUCH</p>
                <h2>We'd love<br>to hear from you.</h2>
                <p>Questions, feedback, or just want to say hello? Leave us a message and our team will get back to you.</p>
                <a href="#menu">Explore the menu <span aria-hidden="true">&rarr;</span></a>
            </div>

            <form class="contact-form" action="contact.php" method="POST">
                <?php // URL contact=success ho to form successful submission ka confirmation dikhata hai.
                if (($_GET["contact"] ?? "") === "success"): ?>
                    <p class="form-status success" role="status">Message sent successfully. Thank you!</p>
                <?php elseif (($_GET["contact"] ?? "") === "error"): // URL contact=error ho to form error message dikhata hai. ?>
                    <p class="form-status error" role="alert">Could not send your message. Please check the details and try again.</p>
                <?php endif; ?>

                <h3>Send a message</h3>
                <label for="contact-name">Your name</label>
                <input type="text" id="contact-name" name="name" placeholder="Enter your name" required maxlength="100">

                <label for="contact-email">Email address</label>
                <input type="email" id="contact-email" name="email" placeholder="you@example.com" required maxlength="150">

                <label for="contact-message">Message</label>
                <textarea id="contact-message" name="message" placeholder="How can we help?" required maxlength="2000"></textarea>

                <button type="submit" class="btn">Send message <span aria-hidden="true">&rarr;</span></button>
            </form>
        </section>

    </main>


    <!-- Footer -->
    <footer class="footer">
        <div class="footer-main">
            <div class="footer-brand">
                <a href="#home" class="logo">
                    <span class="logo-mark" aria-hidden="true">◇</span> Obsidian
                </a>
                <p>Bold flavours. Warm hospitality.<br>Made to be remembered.</p>
            </div>
            <nav aria-label="Footer navigation">
                <a href="#menu">Menu</a>
                <a href="#about">Our story</a>
                <a href="#contact">Contact</a>
                <a href="cart.php">Your cart</a>
            </nav>
        </div>
        <p class="footer-bottom">&copy; 2026 Obsidian. All rights reserved.</p>
    </footer>


    <!-- External JavaScript -->
    <script src="script.js"></script>

</body>
</html>
