<?php
// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include(__DIR__ . "/../connection.php");

// Only admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($conn->real_escape_string($_POST['name']));
    $subject = trim($conn->real_escape_string($_POST['subject']));
    $qualification = trim($conn->real_escape_string($_POST['qualification']));
    $gender = trim($conn->real_escape_string($_POST['gender']));
    $username = trim($conn->real_escape_string($_POST['username']));
    $password = trim($_POST['password']);
    $email = trim($conn->real_escape_string($_POST['email']));
    $dob = $_POST['dob'] ?: null;
    $joined_date = $_POST['joined_date'] ?: null;

    // Validation
    if (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    }

    // Handle photo upload
    $photo = null;
    if (!empty($_FILES['photo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];
        if (!in_array($ext, $allowed)) {
            $error = "Only JPG, PNG, or GIF files are allowed.";
        } else {
            $photo = time() . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
            $target = __DIR__ . '/../uploads/' . $photo;
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $target)) {
                $error = "Photo upload failed. Please check permissions.";
                $photo = null;
            }
        }
    }

    // Insert teacher
    if (!$error) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO teachers (photo, name, subject, qualification, gender, username, password, email, dob, joined_date)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssssss", $photo, $name, $subject, $qualification, $gender, $username, $hashed_password, $email, $dob, $joined_date);
        
        if ($stmt->execute()) {
            header("Location: manage_teachers.php?msg=Teacher added successfully");
            exit();
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/admin_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-5">
    <h3 class="fw-bold mb-4"><i class="bi bi-person-plus"></i> Add New Teacher</h3>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Full Name</label>
          <input type="text" name="name" class="form-control" required>
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Subject</label>
          <input type="text" name="subject" class="form-control" required>
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Qualification</label>
          <input type="text" name="qualification" class="form-control">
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
          <input type="password" name="password" class="form-control" placeholder="Minimum 6 characters" required>
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control">
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Date of Birth</label>
          <input type="date" name="dob" class="form-control">
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Joining Date</label>
          <input type="date" name="joined_date" class="form-control">
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Photo</label>
          <input type="file" name="photo" class="form-control">
        </div>
      </div>

      <button type="submit" class="btn btn-success">
        <i class="bi bi-save"></i> Save Teacher
      </button>
      <a href="manage_teachers.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Cancel
      </a>
    </form>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
