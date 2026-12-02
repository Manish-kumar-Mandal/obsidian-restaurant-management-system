<?php
session_start();
unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['customer_email']);
session_regenerate_id(true);
header("Location: index.php");
exit;
?>
