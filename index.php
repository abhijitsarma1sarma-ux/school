<?php
session_start();
include(__DIR__ . "/connection.php");

if (isset($_POST['login'])) {
  $username = trim($_POST['username']);
  $password = trim($_POST['password']);
  $role = trim($_POST['role']);

  if ($role === 'admin') $table = 'users';
  elseif ($role === 'teacher') $table = 'teachers';
  elseif ($role === 'student') $table = 'students';

  $stmt = $conn->prepare("SELECT * FROM $table WHERE username=?");
  $stmt->bind_param("s", $username);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    if ($user['password'] === $password || password_verify($password, $user['password'])) {
      $_SESSION['user_id'] = $user['id'];
      $_SESSION['username'] = $user['username'];
      $_SESSION['name'] = $user['name'];
      $_SESSION['role'] = $role;

      if ($role === 'admin') header("Location: admin/dashboard.php");
      elseif ($role === 'teacher') header("Location: teacher/dashboard.php");
      elseif ($role === 'student') header("Location: student/dashboard.php");
      exit();
    } else {
      $error = "Invalid password!";
    }
  } else {
    $error = "User not found!";
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>School Management System</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

  <style>
    * {
      font-family: 'Poppins', sans-serif;
    }

    body {
      margin: 0;
      height: 100vh;
      display: flex;
      overflow: hidden;
    }

    /* Left Banner */
   /* Left Banner */
.banner-section {
  flex: 2.2;
  background: #e9f3ff url('assets/images/banner.jpg') center center/contain no-repeat;
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  height: 100vh;          /* 👈 full visible height */
}



/* Optional subtle background overlay for contrast */
.banner-overlay {
  position: absolute;
  inset: 0;
  background: rgba(0, 0, 0, 0.15);
}


    /* Right Section */
    .login-section {
      flex: 0.8;
      background: linear-gradient(145deg, #004aad, #0078d4);
      display: flex;
      align-items: center;
      justify-content: flex-start;
      padding: 0 60px;
    }

    .login-container {
      width: 100%;
      max-width: 360px;
      color: #fff;
    }

    .login-container h1 {
      font-weight: 700;
      font-size: 28px;
      margin-bottom: 5px;
      color: #fff;
    }

    .login-container p {
      font-size: 14px;
      opacity: 0.9;
      margin-bottom: 25px;
    }

    .login-box {
      background: rgba(255, 255, 255, 0.12);
      backdrop-filter: blur(12px);
      border-radius: 15px;
      padding: 30px;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
      animation: fadeIn 1s ease;
    }

    .login-box h4 {
      font-weight: 600;
      margin-bottom: 20px;
      text-align: center;
      color: #fff;
    }

    .form-control, .form-select {
      border-radius: 10px;
      border: none;
      padding: 10px;
    }

    .btn-login {
      width: 100%;
      background-color: #ffc107;
      color: #000;
      font-weight: 600;
      border: none;
      border-radius: 10px;
      padding: 10px;
      transition: 0.3s;
    }

    .btn-login:hover {
      background-color: #ffcd39;
      transform: translateY(-2px);
    }

    .alert {
      background-color: rgba(255, 255, 255, 0.9);
      color: #000;
      border: none;
      font-size: 14px;
    }

    @keyframes fadeIn {
      from {opacity: 0; transform: translateY(20px);}
      to {opacity: 1; transform: translateY(0);}
    }

    @media (max-width: 992px) {
      body {
        flex-direction: column;
        height: auto;
      }

      .banner-section {
        height: 45vh;
      }

      .login-section {
        justify-content: center;
        padding: 40px 20px;
      }

      .login-container {
        max-width: 90%;
      }
    }
  </style>
</head>

<body>
  <!-- Left Banner -->
  <div class="banner-section">
    <div class="banner-overlay"></div>
  </div>

  <!-- Right Login Section -->
  <div class="login-section">
    <div class="login-container">
      <h1>School Management System</h1>
      <p>Empowering students and teachers with smart digital management.</p>

      <div class="login-box">
        <h4><i class="bi bi-box-arrow-in-right"></i> Login</h4>

        <?php if (!empty($error)): ?>
          <div class="alert alert-warning text-center py-2"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
          <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" placeholder="Enter username" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" placeholder="Enter password" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Role</label>
            <select name="role" class="form-select" required>
              <option value="">-- Choose Role --</option>
              <option value="admin">Admin</option>
              <option value="teacher">Teacher</option>
              <option value="student">Student</option>
            </select>
          </div>

          <button type="submit" name="login" class="btn btn-login">
            <i class="bi bi-door-open"></i> Login
          </button>
        </form>
      </div>
    </div>
  </div>
</body>
</html>
