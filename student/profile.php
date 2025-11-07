<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Allow only logged-in students
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

$username = $_SESSION['username'];

// ✅ Fetch student info
$stmt = $conn->prepare("SELECT * FROM students WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    die("Student record not found!");
}

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/student_sidebar.php");
?>

<style>
.main-content {
  margin-left: 250px;
  margin-top: 70px;
  padding: 30px;
  background-color: #f8f9fa;
  min-height: calc(100vh - 70px);
}
.profile-card {
  max-width: 750px;
  margin: 0 auto;
  background: #fff;
  border-radius: 15px;
  box-shadow: 0 2px 10px rgba(0,0,0,0.1);
  padding: 30px;
}
.profile-photo {
  width: 130px;
  height: 130px;
  border-radius: 50%;
  object-fit: cover;
  border: 3px solid #0d6efd;
}
.profile-info h4 {
  font-weight: 700;
  color: #0d6efd;
}
.profile-info p {
  margin: 5px 0;
  font-size: 20px;
}
.badge-status {
  font-size: 18px;
  padding: 6px 12px;
}
</style>

<!-- 🔹 Main Content -->
<div class="main-content">
  <div class="profile-card text-center">
    <img src="<?= !empty($student['photo']) ? '../uploads/' . htmlspecialchars($student['photo']) : '../assets/images/placeholder.png'; ?>" 
         alt="Profile Photo" class="profile-photo mb-3">

    <div class="profile-info">
      <h4><?= htmlspecialchars($student['name']); ?></h4>
      <p><b>Class:</b> <?= htmlspecialchars($student['class']); ?></p>
      <p><b>Roll No:</b> <?= htmlspecialchars($student['roll_no']); ?></p>
      <p><b>Gender:</b> <?= htmlspecialchars($student['gender']); ?></p>
      <p><b>Date of Birth:</b> <?= htmlspecialchars($student['dob']); ?></p>
      <p><b>Username:</b> <?= htmlspecialchars($student['username']); ?></p>

      <?php
      $status = $student['fee_status'] ?? 'Unpaid';
      $color = ($status === 'Paid') ? 'bg-success' : (($status === 'Pending') ? 'bg-warning' : 'bg-danger');
      ?>
      <p><b>Fee Status:</b> 
         <span class="badge <?= $color ?> badge-status"><?= htmlspecialchars($status); ?></span>
      </p>
    </div>

    <hr>
    <a href="dashboard.php" class="btn btn-primary mt-2">
      <i class="bi bi-arrow-left"></i> Back to Dashboard
    </a>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
