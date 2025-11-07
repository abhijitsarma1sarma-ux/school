<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Allow only teachers
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'teacher') {
    header("Location: ../index.php");
    exit();
}

// ✅ Fetch teacher info
$username = $_SESSION['username'];
$stmt = $conn->prepare("SELECT * FROM teachers WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$teacher = $stmt->get_result()->fetch_assoc();

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/teacher_sidebar.php");
?>

<style>
.main-content {
  margin-left: 250px;
  padding: 30px;
  font-family: 'Montserrat', sans-serif;
}
.profile-card {
  max-width: 700px;
  margin: 0 auto;
  border-radius: 15px;
  box-shadow: 0 4px 10px rgba(0,0,0,0.1);
  overflow: hidden;
}
.profile-header {
  background-color: #198754;
  color: white;
  text-align: center;
  padding: 30px 20px;
}
.profile-header img {
  width: 120px;
  height: 120px;
  object-fit: cover;
  border-radius: 50%;
  border: 4px solid white;
  margin-bottom: 10px;
}
.profile-header h3 {
  margin-bottom: 5px;
  font-weight: 600;
}
.profile-body {
  padding: 25px;
  background-color: #fff;
}
.profile-body table {
  width: 100%;
  font-size: 16px;
}
.profile-body td {
  padding: 10px;
  vertical-align: middle;
}
.profile-body td:first-child {
  font-weight: 600;
  width: 35%;
  color: #444;
}
.btn-edit {
  display: inline-block;
  background-color: #0d6efd;
  color: white;
  border: none;
  border-radius: 10px;
  padding: 10px 25px;
  text-decoration: none;
  font-weight: 600;
  transition: background 0.3s;
}
.btn-edit:hover {
  background-color: #0b5ed7;
  color: white;
}
</style>

<div class="main-content">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold text-primary"><i class="bi bi-person-badge"></i> My Profile</h3>
    <a href="edit_profile.php" class="btn-edit">
      <i class="bi bi-pencil-square"></i> Edit Profile
    </a>
  </div>

  <?php if ($teacher): ?>
    <div class="profile-card">
      <div class="profile-header">
        <img src="<?= !empty($teacher['photo']) ? '../uploads/' . htmlspecialchars($teacher['photo']) : '../assets/images/placeholder.png'; ?>" alt="Teacher Photo">
        <h3><?= htmlspecialchars($teacher['name']); ?></h3>
        <p class="mb-0"><?= htmlspecialchars($teacher['subject']); ?></p>
      </div>

      <div class="profile-body">
        <table class="table table-borderless">
          <tr>
            <td><i class="bi bi-mortarboard"></i> Qualification</td>
            <td><?= htmlspecialchars($teacher['qualification'] ?? 'N/A'); ?></td>
          </tr>
          <tr>
            <td><i class="bi bi-gender-ambiguous"></i> Gender</td>
            <td><?= htmlspecialchars($teacher['gender'] ?? 'N/A'); ?></td>
          </tr>
          <tr>
            <td><i class="bi bi-envelope"></i> Email</td>
            <td><?= htmlspecialchars($teacher['email'] ?? 'N/A'); ?></td>
          </tr>
          <tr>
            <td><i class="bi bi-calendar-event"></i> Date of Birth</td>
            <td><?= htmlspecialchars($teacher['dob'] ?? 'N/A'); ?></td>
          </tr>
          <tr>
            <td><i class="bi bi-calendar-check"></i> Joined Date</td>
            <td><?= htmlspecialchars($teacher['joined_date'] ?? 'N/A'); ?></td>
          </tr>
          <tr>
            <td><i class="bi bi-person-vcard"></i> Username</td>
            <td><?= htmlspecialchars($teacher['username']); ?></td>
          </tr>
        </table>
      </div>
    </div>
  <?php else: ?>
    <div class="alert alert-danger text-center">Profile not found.</div>
  <?php endif; ?>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
