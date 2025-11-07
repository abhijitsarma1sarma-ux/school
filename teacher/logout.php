<?php
session_start();

// ✅ Completely destroy the session
session_unset();
session_destroy();

// ✅ Prevent browser from caching the dashboard after logout
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// ✅ Redirect to main login page
header("Location: ../index.php");
exit();
?>
