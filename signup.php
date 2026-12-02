<?php
session_start();
require_once "database.php";
require_once "customer-auth.php";
ensureCustomerTable($conn);

$redirect = customerRedirect($_GET['redirect'] ?? 'index.php');
$errors = [];
$fullName = '';
$email = '';

if (!empty($_SESSION['customer_id'])) {
    header("Location: {$redirect}");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $redirect = customerRedirect($_POST['redirect'] ?? 'index.php');

    if ($fullName === '' || strlen($fullName) > 100) {
        $errors[] = "Enter your name (up to 100 characters).";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Enter a valid email address.";
    }
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters.";
    }

    if (!$errors) {
        $check = $conn->prepare("SELECT id FROM customer_users WHERE email = ? LIMIT 1");
        $check->bind_param("s", $email);
        $check->execute();
        $exists = $check->get_result()->fetch_assoc();
        $check->close();

        if ($exists) {
            $errors[] = "An account with this email already exists. Please log in.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                "INSERT INTO customer_users (full_name, email, password_hash) VALUES (?, ?, ?)"
            );
            $stmt->bind_param("sss", $fullName, $email, $hash);

            if ($stmt->execute()) {
                session_regenerate_id(true);
                $_SESSION['customer_id'] = (int)$conn->insert_id;
                $_SESSION['customer_name'] = $fullName;
                $_SESSION['customer_email'] = $email;
                $stmt->close();
                header("Location: {$redirect}");
                exit;
            }
            $stmt->close();
            $errors[] = "Could not create your account. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | Obsidian</title>
    <link rel="stylesheet" href="style.css?v=customer-auth-3">
</head>
<body class="customer-auth-page">
    <main class="customer-auth-card">
        <a class="logo" href="index.php"><span class="logo-mark" aria-hidden="true">&#9671;</span> Obsidian</a>
        <p class="tagline">JOIN OBSIDIAN</p>
        <h1>Create your account</h1>
        <p class="auth-intro">Sign up before placing your order.</p>

        <?php foreach ($errors as $error): ?>
            <p class="auth-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endforeach; ?>

        <form method="POST" action="signup.php">
            <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect, ENT_QUOTES, 'UTF-8') ?>">
            <label for="full-name">Full name</label>
            <input id="full-name" type="text" name="full_name" maxlength="100" value="<?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>" autocomplete="name" required>

            <label for="email">Email address</label>
            <input id="email" type="email" name="email" maxlength="190" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" autocomplete="email" required>

            <label for="password">Password</label>
            <input id="password" type="password" name="password" minlength="8" autocomplete="new-password" required>

            <button class="auth-submit" type="submit">Create account</button>
        </form>

        <p class="auth-switch">Already have an account? <a href="login.php?redirect=<?= urlencode($redirect) ?>">Log in</a></p>
        <a class="auth-home" href="menu.php">Back to menu</a>
    </main>
</body>
</html>
