<?php
require_once __DIR__ . "/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php#contact");
    exit;
}

$name = trim($_POST["name"] ?? "");
$email = trim($_POST["email"] ?? "");
$message = trim($_POST["message"] ?? "");

if ($name === "" || strlen($name) > 100 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150 ||
    $message === "" || strlen($message) > 2000) {
    header("Location: index.php?contact=error#contact");
    exit;
}

$stmt = $conn->prepare(
    "INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)"
);

if ($stmt) {
    $stmt->bind_param("sss", $name, $email, $message);
    $saved = $stmt->execute();
    $stmt->close();
} else {
    $saved = false;
}

header("Location: index.php?contact=" . ($saved ? "success" : "error") . "#contact");
exit;
?>
