<?php
// ✅ Start session and check admin login
session_start();
include(__DIR__ . "/../connection.php");

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

include(__DIR__ . "/../includes/admin_sidebar.php");

$error = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $conn->real_escape_string($_POST['name']);
    $class = $conn->real_escape_string($_POST['class']);
    $roll_no = $conn->real_escape_string($_POST['roll_no']);
    $gender = $conn->real_escape_string($_POST['gender']);
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password']; // ✅ new field
    $dob = $_POST['dob'] ? $conn->real_escape_string($_POST['dob']) : null;

    // ✅ Check for password strength
    if (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    }

    // ✅ Upload photo safely
    $photo = null;
    if (!$error && !empty($_FILES['photo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($ext, $allowed)) {
            $error = "Only JPG, PNG, or GIF files are allowed for photo.";
        } else {
            $photo = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            $target = __DIR__ . '/../uploads/' . $photo;
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $target)) {
                $error = "Failed to upload photo. Please check folder permissions.";
                $photo = null;
            }
        }
    }

    // ✅ Insert data
    if (!$error) {
        $hashed_pass = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO students (photo, name, class, roll_no, gender, username, password, dob) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssss", $photo, $name, $class, $roll_no, $gender, $username, $hashed_pass, $dob);

        if ($stmt->execute()) {
            header("Location: manage_students.php?msg=Student added successfully");
            exit();
        } else {
            $error = "Database error: " . $conn->error;
        }
    }
}

include(__DIR__ . "/../includes/header.php");
?>

<div class="main-content">
  <div class="container mt-5">
    <h3 class="fw-bold mb-4"><i class="bi bi-person-plus"></i> Add New Student</h3>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="mt-3">
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Full Name</label>
          <input type="text" name="name" class="form-control" required>
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Class</label>
          <input type="text" name="class" class="form-control" required>
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Roll No</label>
          <input type="text" name="roll_no" class="form-control" required>
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Gender</label>
          <select name="gender" class="form-select" required>
            <option value="">Select Gender</option>
            <option>Male</option>
            <option>Female</option>
            <option>Other</option>
          </select>
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Username</label>
          <input type="text" name="username" class="form-control" required>
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" placeholder="Enter password" required>
          <small class="text-muted">Minimum 6 characters</small>
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Date of Birth</label>
          <input type="date" name="dob" class="form-control">
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Photo</label>
          <input type="file" name="photo" class="form-control">
        </div>
      </div>

      <button type="submit" class="btn btn-success">
        <i class="bi bi-save"></i> Save Student
      </button>
      <a href="manage_students.php" class="btn btn-secondary">
        <i class="bi bi-x-circle"></i> Cancel
      </a>
    </form>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
