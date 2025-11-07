<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// destroy all session data
$_SESSION = [];
session_unset();
session_destroy();

// redirect to login
header("Location: /school/index.php");
exit();
?>
