<?php
function ensureCustomerTable(mysqli $conn): void
{
    $conn->query(
        "CREATE TABLE IF NOT EXISTS customer_users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function customerRedirect(string $destination): string
{
    $allowed = ['checkout.php', 'index.php', 'menu.php'];
    return in_array($destination, $allowed, true) ? $destination : 'index.php';
}
?>
