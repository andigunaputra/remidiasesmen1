<?php
// index.php — entry point, arahkan ke dashboard atau login
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
} else {
    header("Location: login.php");
}
exit;
?>
