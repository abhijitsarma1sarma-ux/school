<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Allow only students
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

$msg = $error = "";

// ✅ Get the logged-in student's username
$username = $_SESSION['username'];

// ✅ Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = trim($_POST['current_password']);
    $new = trim($_POST['new_password']);
    $confirm = trim($_POST['confirm_password']);

    // Fetch the current password from DB
    $stmt = $conn->prepare("SELECT password FROM students WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($hashedPassword);
        $stmt->fetch();

        // Verify current password
        if (password_verify($current, $hashedPassword)) {
            if ($new === $confirm) {
                $newHash = password_hash($new, PASSWORD_DEFAULT);
                $update = $conn->prepare("UPDATE students SET password = ? WHERE username = ?");
                $update->bind_param("ss", $newHash, $username);

                if ($update->execute()) {
                    $msg = "✅ Password updated successfully!";
                } else {
                    $error = "❌ Database update failed.";
                }
            } else {
                $error = "⚠️ New password and confirm password do not match!";
            }
        } else {
            $error = "⚠️ Current password is incorrect!";
        }
    } else {
        $error = "❌ Student not found!";
    }
}

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/student_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-4">
    <h2 class="fw-bold text-primary mb-4"><i class="bi bi-lock"></i> Change Password</h2>

    <?php if ($msg): ?>
      <div class="alert alert-success"><?= htmlspecialchars($msg); ?></div>
    <?php elseif ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="card shadow-sm p-4 border-0">
      <form method="POST">
        <div class="mb-3">
          <label class="form-label fw-semibold">Current Password</label>
          <input type="password" name="current_password" class="form-control" required>
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold">New Password</label>
          <input type="password" name="new_password" class="form-control" required minlength="6">
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold">Confirm New Password</label>
          <input type="password" name="confirm_password" class="form-control" required minlength="6">
        </div>

        <button type="submit" class="btn btn-primary w-100 mt-3">
          <i class="bi bi-check-circle"></i> Update Password
        </button>
      </form>
    </div>
  </div>
</div>

<style>
.card {
  border-radius: 12px;
  box-shadow: 0 3px 10px rgba(0,0,0,0.1);
}
.form-label {
  color: #333;
}
.btn-primary {
  font-weight: 600;
}
</style>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
