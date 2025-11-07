<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Allow only teachers
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'teacher') {
    header("Location: ../index.php");
    exit();
}

$username = $_SESSION['username'];
$msg = $error = "";

// ✅ Fetch current teacher details
$stmt = $conn->prepare("SELECT * FROM teachers WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$teacher = $stmt->get_result()->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $conn->real_escape_string($_POST['email']);
    $qualification = $conn->real_escape_string($_POST['qualification']);
    $dob = $conn->real_escape_string($_POST['dob']);
    $photo = $teacher['photo']; // keep old photo by default

    // ✅ Handle photo upload
    if (!empty($_FILES['photo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($ext, $allowed)) {
            $newPhoto = time() . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
            $target = __DIR__ . '/../uploads/' . $newPhoto;

            if (move_uploaded_file($_FILES['photo']['tmp_name'], $target)) {
                // delete old photo if exists
                if (!empty($teacher['photo']) && file_exists(__DIR__ . '/../uploads/' . $teacher['photo'])) {
                    unlink(__DIR__ . '/../uploads/' . $teacher['photo']);
                }
                $photo = $newPhoto;
            } else {
                $error = "❌ Failed to upload photo. Please check folder permissions.";
            }
        } else {
            $error = "❌ Only JPG, JPEG, PNG, and GIF files are allowed.";
        }
    }

    if (!$error) {
        $update = $conn->prepare("UPDATE teachers SET email=?, qualification=?, dob=?, photo=? WHERE username=?");
        $update->bind_param("sssss", $email, $qualification, $dob, $photo, $username);

        if ($update->execute()) {
            $msg = "✅ Profile updated successfully!";
            // refresh teacher data
            $stmt->execute();
            $teacher = $stmt->get_result()->fetch_assoc();
        } else {
            $error = "Database error: " . $conn->error;
        }
    }
}

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/teacher_sidebar.php");
?>

<style>
.main-content {
  margin-left: 250px;
  padding: 30px;
  font-family: 'Montserrat', sans-serif;
}
.edit-card {
  max-width: 700px;
  margin: 0 auto;
  background: #fff;
  border-radius: 15px;
  box-shadow: 0 4px 10px rgba(0,0,0,0.1);
  padding: 25px;
}
.edit-card h4 {
  font-weight: 600;
  margin-bottom: 20px;
}
</style>

<div class="main-content">
  <h3 class="fw-bold text-primary mb-4"><i class="bi bi-pencil-square"></i> Edit My Profile</h3>

  <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <div class="edit-card">
    <form method="POST" enctype="multipart/form-data">
      <div class="text-center mb-4">
        <img src="<?= !empty($teacher['photo']) ? '../uploads/' . htmlspecialchars($teacher['photo']) : '../assets/images/placeholder.png'; ?>"
             alt="Teacher Photo"
             style="width:120px;height:120px;border-radius:50%;object-fit:cover;border:3px solid #198754;">
        <div class="mt-2">
          <label class="form-label fw-semibold">Change Photo</label>
          <input type="file" name="photo" class="form-control">
        </div>
      </div>

      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-semibold">Full Name</label>
          <input type="text" class="form-control" value="<?= htmlspecialchars($teacher['name']); ?>" readonly>
        </div>

        <div class="col-md-6">
          <label class="form-label fw-semibold">Subject</label>
          <input type="text" class="form-control" value="<?= htmlspecialchars($teacher['subject']); ?>" readonly>
        </div>

        <div class="col-md-6">
          <label class="form-label fw-semibold">Qualification</label>
          <input type="text" name="qualification" class="form-control" value="<?= htmlspecialchars($teacher['qualification']); ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label fw-semibold">Date of Birth</label>
          <input type="date" name="dob" class="form-control" value="<?= htmlspecialchars($teacher['dob']); ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label fw-semibold">Email</label>
          <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($teacher['email']); ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label fw-semibold">Username</label>
          <input type="text" class="form-control" value="<?= htmlspecialchars($teacher['username']); ?>" readonly>
        </div>
      </div>

      <div class="mt-4 d-flex justify-content-between">
        <button type="submit" class="btn btn-success px-4">
          <i class="bi bi-check2-circle"></i> Save Changes
        </button>
        <a href="profile.php" class="btn btn-secondary px-4">
          <i class="bi bi-arrow-left"></i> Back to Profile
        </a>
      </div>
    </form>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
