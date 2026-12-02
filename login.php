<?php
session_start();
require_once "database.php";
require_once "customer-auth.php";
ensureCustomerTable($conn);

$redirect = customerRedirect($_GET['redirect'] ?? 'index.php');
$error = '';
$email = '';

if (!empty($_SESSION['customer_id'])) {
    header("Location: {$redirect}");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $redirect = customerRedirect($_POST['redirect'] ?? 'index.php');

    $stmt = $conn->prepare(
        "SELECT id, full_name, email, password_hash FROM customer_users WHERE email = ? LIMIT 1"
    );
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $customer = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($customer && password_verify($password, $customer['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['customer_id'] = (int)$customer['id'];
        $_SESSION['customer_name'] = $customer['full_name'];
        $_SESSION['customer_email'] = $customer['email'];
        header("Location: {$redirect}");
        exit;
    }

    $error = "Email or password is incorrect.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In | Obsidian</title>
    <link rel="stylesheet" href="style.css?v=customer-auth-3">
</head>
<body class="customer-auth-page">
    <main class="customer-auth-card">
        <a class="logo" href="index.php"><span class="logo-mark" aria-hidden="true">&#9671;</span> Obsidian</a>
        <p class="tagline">WELCOME BACK</p>
        <h1>Log in to order</h1>
        <p class="auth-intro">Log in before continuing to checkout.</p>

        <?php if ($error !== ''): ?>
            <p class="auth-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect, ENT_QUOTES, 'UTF-8') ?>">
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" autocomplete="email" required>

            <label for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required>

            <button class="auth-submit" type="submit">Log in</button>
        </form>

        <p class="auth-switch">New to Obsidian? <a href="signup.php?redirect=<?= urlencode($redirect) ?>">Create an account</a></p>
        <a class="auth-home" href="menu.php">Back to menu</a>
    </main>
</body>
</html>
