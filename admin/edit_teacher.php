<?php
// ✅ Secure session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include(__DIR__ . "/../connection.php");

// ✅ Only admin can access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// ✅ Get teacher ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: manage_teachers.php?error=Invalid teacher ID");
    exit();
}

$id = (int) $_GET['id'];
$error = "";

// ✅ Fetch teacher data
$stmt = $conn->prepare("SELECT * FROM teachers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$teacher = $result->fetch_assoc();

if (!$teacher) {
    header("Location: manage_teachers.php?error=Teacher not found");
    exit();
}

// ✅ Update logic
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($conn->real_escape_string($_POST['name']));
    $subject = trim($conn->real_escape_string($_POST['subject']));
    $qualification = trim($conn->real_escape_string($_POST['qualification']));
    $gender = trim($conn->real_escape_string($_POST['gender']));
    $username = trim($conn->real_escape_string($_POST['username']));
    $email = trim($conn->real_escape_string($_POST['email']));
    $dob = $_POST['dob'] ?: null;
    $joined_date = $_POST['joined_date'] ?: null;
    $new_password = trim($_POST['password']);

    $photo = $teacher['photo'];

    // ✅ Handle new photo upload
    if (!empty($_FILES['photo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];
        if (!in_array($ext, $allowed)) {
            $error = "Only JPG, PNG, or GIF files are allowed.";
        } else {
            $photo_name = time() . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
            $target = __DIR__ . '/../uploads/' . $photo_name;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $target)) {
                // Delete old photo if exists
                if (!empty($teacher['photo']) && file_exists(__DIR__ . '/../uploads/' . $teacher['photo'])) {
                    unlink(__DIR__ . '/../uploads/' . $teacher['photo']);
                }
                $photo = $photo_name;
            } else {
                $error = "Photo upload failed.";
            }
        }
    }

    // ✅ Update teacher record
    if (!$error) {
        if (!empty($new_password)) {
            if (strlen($new_password) < 6) {
                $error = "Password must be at least 6 characters.";
            } else {
                $hashed_pass = password_hash($new_password, PASSWORD_DEFAULT);
                $sql = "UPDATE teachers SET photo=?, name=?, subject=?, qualification=?, gender=?, username=?, password=?, email=?, dob=?, joined_date=? WHERE id=?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssssssi", $photo, $name, $subject, $qualification, $gender, $username, $hashed_pass, $email, $dob, $joined_date, $id);
            }
        } else {
            $sql = "UPDATE teachers SET photo=?, name=?, subject=?, qualification=?, gender=?, username=?, email=?, dob=?, joined_date=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssssssi", $photo, $name, $subject, $qualification, $gender, $username, $email, $dob, $joined_date, $id);
        }

        if (!$error && $stmt->execute()) {
            header("Location: manage_teachers.php?msg=Teacher updated successfully");
            exit();
        } else {
            $error = $conn->error ?: "Failed to update teacher.";
        }
    }
}

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/admin_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-5">
    <h3 class="fw-bold mb-4"><i class="bi bi-pencil-square"></i> Edit Teacher</h3>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Full Name</label>
          <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($teacher['name']); ?>" required>
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Subject</label>
          <input type="text" name="subject" class="form-control" value="<?= htmlspecialchars($teacher['subject']); ?>" required>
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Qualification</label>
          <input type="text" name="qualification" class="form-control" value="<?= htmlspecialchars($teacher['qualification']); ?>">
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Gender</label>
          <select name="gender" class="form-select" required>
            <option value="Male" <?= $teacher['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
            <option value="Female" <?= $teacher['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
            <option value="Other" <?= $teacher['gender'] === 'Other' ? 'selected' : ''; ?>>Other</option>
          </select>
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Username</label>
          <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($teacher['username']); ?>" required>
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">New Password (optional)</label>
          <input type="password" name="password" class="form-control" placeholder="Leave blank to keep current password">
          <small class="text-muted">Minimum 6 characters</small>
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($teacher['email']); ?>">
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Date of Birth</label>
          <input type="date" name="dob" class="form-control" value="<?= htmlspecialchars($teacher['dob']); ?>">
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Joining Date</label>
          <input type="date" name="joined_date" class="form-control" value="<?= htmlspecialchars($teacher['joined_date']); ?>">
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Photo</label><br>
          <?php if ($teacher['photo'] && file_exists(__DIR__ . '/../uploads/' . $teacher['photo'])): ?>
            <img src="../uploads/<?= htmlspecialchars($teacher['photo']); ?>" alt="photo" style="width:60px;height:60px;border-radius:50%;object-fit:cover;margin-bottom:8px;">
          <?php else: ?>
            <img src="../assets/images/placeholder.png" alt="no photo" style="width:60px;height:60px;border-radius:50%;object-fit:cover;margin-bottom:8px;">
          <?php endif; ?>
          <input type="file" name="photo" class="form-control mt-2">
        </div>
      </div>

      <button type="submit" class="btn btn-success">
        <i class="bi bi-save"></i> Update Teacher
      </button>
      <a href="manage_teachers.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Back
      </a>
    </form>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
