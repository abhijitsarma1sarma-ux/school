<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Detect user role → set dashboard link
$home_link = "/school/";
if (!empty($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'admin':
            $home_link = "/school/admin/dashboard.php";
            break;
        case 'teacher':
            $home_link = "/school/teacher/dashboard.php";
            break;
        case 'student':
            $home_link = "/school/student/dashboard.php";
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>School Management System</title>

  <!-- Bootstrap & Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

  <!-- Main CSS (absolute path) -->
  <link rel="stylesheet" href="/school/assets/css/style.css">

</head>
<body>
  <header class="topbar">
    <a href="<?= htmlspecialchars($home_link); ?>">
      <div class="brand">
        <img src="/school/assets/images/school_logo.png" alt="Logo" onerror="this.style.display='none'">
        <h1>School Management System</h1>
      </div>
    </a>
  </header>
