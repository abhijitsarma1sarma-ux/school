<?php
session_start();
include(__DIR__ . "/../connection.php");

// Security: only admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// Validate ID
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header("Location: manage_students.php?error=Invalid%20student%20ID");
    exit();
}

// Fetch existing student
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows !== 1) {
    header("Location: manage_students.php?error=Student%20not%20found");
    exit();
}
$student = $res->fetch_assoc();
$old_photo = $student['photo'];
$old_username = $student['username'];

$error = "";
$success = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Gather and sanitize inputs
    $name = $conn->real_escape_string(trim($_POST['name'] ?? ''));
    $class = $conn->real_escape_string(trim($_POST['class'] ?? ''));
    $roll_no = $conn->real_escape_string(trim($_POST['roll_no'] ?? ''));
    $gender = $conn->real_escape_string(trim($_POST['gender'] ?? ''));
    $username = $conn->real_escape_string(trim($_POST['username'] ?? ''));
    $dob = !empty($_POST['dob']) ? $conn->real_escape_string($_POST['dob']) : null;

    // Basic validation
    if ($name === "" || $class === "" || $roll_no === "" || $username === "") {
        $error = "Please fill required fields (Name, Class, Roll No, Username).";
    }

    // Check username uniqueness (exclude current student)
    if (!$error) {
        $ucheck = $conn->prepare("SELECT id FROM students WHERE username = ? AND id != ?");
        $ucheck->bind_param("si", $username, $id);
        $ucheck->execute();
        $ucheck_res = $ucheck->get_result();
        if ($ucheck_res->num_rows > 0) {
            $error = "Username already taken by another student.";
        }
        $ucheck->close();
    }

    // Handle photo upload (if provided)
    $new_photo = $old_photo;
    if (!$error && isset($_FILES['photo']) && !empty($_FILES['photo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];
        if (!in_array($ext, $allowed)) {
            $error = "Only JPG, PNG, GIF files are allowed for photo.";
        } else {
            // Prepare unique filename
            try {
                $new_photo = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            } catch (Exception $e) {
                $new_photo = time() . '_' . mt_rand(1000,9999) . '.' . $ext;
            }
            $target = __DIR__ . "/../uploads/" . $new_photo;
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $target)) {
                $error = "Failed to upload photo. Check uploads folder permissions.";
            } else {
                // successfully uploaded — delete old photo file if exists
                if (!empty($old_photo)) {
                    $old_file = __DIR__ . "/../uploads/" . $old_photo;
                    if (file_exists($old_file)) {
                        @unlink($old_file);
                    }
                }
            }
        }
    }

    // If no error, update DB
    if (!$error) {
        $update = $conn->prepare("UPDATE students SET photo = ?, name = ?, class = ?, roll_no = ?, gender = ?, username = ?, dob = ? WHERE id = ?");
        $update->bind_param("sssssssi", $new_photo, $name, $class, $roll_no, $gender, $username, $dob, $id);
        if ($update->execute()) {
            // Update users table to reflect username/name change (if user exists)
            // Only update rows with role = 'student' and matching old username
            if ($old_username !== $username) {
                $uupdate = $conn->prepare("UPDATE users SET username = ?, name = ? WHERE username = ? AND role = 'student'");
                $uupdate->bind_param("sss", $username, $name, $old_username);
                $uupdate->execute();
                $uupdate->close();
            } else {
                // If username didn't change, still ensure name is synced
                $nupdate = $conn->prepare("UPDATE users SET name = ? WHERE username = ? AND role = 'student'");
                $nupdate->bind_param("ss", $name, $username);
                $nupdate->execute();
                $nupdate->close();
            }

            $update->close();
            header("Location: manage_students.php?msg=Student%20updated%20successfully");
            exit();
        } else {
            $error = "Database update failed: " . $conn->error;
        }
    }
}

// Close initial statement
$stmt->close();

include(__DIR__ . "/../includes/header.php");
?>

<div class="content-wrap">
  <div class="container mt-4">
    <p class="mb-3"><b>Edit Student</b></p>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="mt-3">
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Full Name</label>
          <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($student['name']); ?>">
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Class</label>
          <input type="text" name="class" class="form-control" required value="<?= htmlspecialchars($student['class']); ?>">
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Roll No</label>
          <input type="text" name="roll_no" class="form-control" required value="<?= htmlspecialchars($student['roll_no']); ?>">
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Gender</label>
          <select name="gender" class="form-select" required>
            <option value="">Select Gender</option>
            <option <?= ($student['gender'] === 'Male') ? 'selected' : ''; ?>>Male</option>
            <option <?= ($student['gender'] === 'Female') ? 'selected' : ''; ?>>Female</option>
            <option <?= ($student['gender'] === 'Other') ? 'selected' : ''; ?>>Other</option>
          </select>
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Username</label>
          <input type="text" name="username" class="form-control" required value="<?= htmlspecialchars($student['username']); ?>">
          <small class="text-muted">This is the login username for the student.</small>
        </div>

         <div class="col-md-6 mb-3">
          <label class="form-label">New Password (optional)</label>
          <input type="password" name="password" class="form-control" placeholder="Leave blank to keep old password">
          <small class="text-muted">Minimum 6 characters</small>
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Date of Birth</label>
          <input type="date" name="dob" class="form-control" value="<?= htmlspecialchars($student['dob']); ?>">
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Current Photo</label><br>
          <?php
            $photo_file = $student['photo'] ? __DIR__ . '/../uploads/' . $student['photo'] : '';
            if ($student['photo'] && file_exists($photo_file)) {
                $photo_url = '/school/uploads/' . rawurlencode($student['photo']);
            } else {
                $photo_url = '/school/assets/images/placeholder.png';
            }
          ?>
          <img src="<?= $photo_url; ?>" alt="photo" style="width:90px;height:90px;border-radius:8px;object-fit:cover;border:1px solid #eee;">
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Replace Photo (optional)</label>
          <input type="file" name="photo" class="form-control">
          <small class="text-muted">Only JPG, PNG, GIF allowed. Leave empty to keep existing photo.</small>
        </div>
      </div>

      <div class="mt-3">
        <button type="submit" class="btn btn-primary">Update Student</button>
        <a href="manage_students.php" class="btn btn-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
