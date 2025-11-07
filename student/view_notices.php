<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Allow only students
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

$username = $_SESSION['username'];
$student = $conn->query("SELECT * FROM students WHERE username='$username'")->fetch_assoc();
if (!$student) die("Student not found!");

$class = $student['class'];

// ✅ Fetch notices (for all students or specific class)
$sql = "
    SELECT * FROM notices 
    WHERE audience='All' OR audience='{$class}'
    ORDER BY date_posted DESC
";
$notices = $conn->query($sql);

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
.notice-card {
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
  padding: 20px;
  margin-bottom: 20px;
  transition: 0.3s;
}
.notice-card:hover {
  transform: translateY(-3px);
}
.notice-date {
  font-size: 14px;
  color: gray;
}
.notice-title {
  color: #0d6efd;
  font-weight: 600;
}
.notice-content {
  color: #333;
  margin-top: 10px;
}
.notice-badge {
  font-size: 13px;
  padding: 5px 10px;
  border-radius: 10px;
}
</style>

<div class="main-content">
  <h3 class="fw-bold text-primary mb-4"><i class="bi bi-megaphone-fill"></i> School Notices</h3>

  <?php if ($notices && $notices->num_rows > 0): ?>
    <?php while ($n = $notices->fetch_assoc()): ?>
      <div class="notice-card">
        <div class="d-flex justify-content-between align-items-center">
          <h5 class="notice-title"><?= htmlspecialchars($n['title']); ?></h5>
          <span class="notice-badge bg-primary text-white">
            <?= htmlspecialchars($n['audience']); ?>
          </span>
        </div>
        <p class="notice-date"><i class="bi bi-calendar3"></i> <?= date("d M Y", strtotime($n['date_posted'])); ?></p>
        <p class="notice-content"><?= nl2br(htmlspecialchars($n['content'])); ?></p>

        <?php if (!empty($n['attachment'])): ?>
          <a href="../uploads/<?= htmlspecialchars($n['attachment']); ?>" target="_blank" class="btn btn-sm btn-outline-info">
            <i class="bi bi-paperclip"></i> View Attachment
          </a>
        <?php endif; ?>
      </div>
    <?php endwhile; ?>
  <?php else: ?>
    <div class="alert alert-info text-center">
      <i class="bi bi-info-circle"></i> No notices available for your class.
    </div>
  <?php endif; ?>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
