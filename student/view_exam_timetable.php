<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Only allow students
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

// ✅ Get current student info
$username = $_SESSION['username'];
$student = $conn->query("SELECT * FROM students WHERE username='$username'")->fetch_assoc();
if (!$student) die("Student not found!");

$class = $student['class'];

// ✅ Fetch all exams for the student's class
$exams = $conn->query("SELECT * FROM exams WHERE class='$class' ORDER BY exam_date DESC");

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
.exam-card {
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
  padding: 25px;
  margin-bottom: 25px;
}
.exam-card h4 {
  color: #0d6efd;
  font-weight: 600;
  margin-bottom: 20px;
}
.table th {
  background: #0d6efd;
  color: white;
}
</style>

<div class="main-content">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold text-primary"><i class="bi bi-calendar3"></i> Exam Timetable - <?= htmlspecialchars($class); ?></h3>
    <button onclick="window.print()" class="btn btn-outline-secondary">
      <i class="bi bi-printer"></i> Print
    </button>
  </div>

  <?php if ($exams && $exams->num_rows > 0): ?>
    <?php while ($exam = $exams->fetch_assoc()): ?>
      <?php
      $exam_id = $exam['id'];
      $timetable = $conn->query("SELECT * FROM exam_timetable WHERE exam_id='$exam_id' ORDER BY exam_date ASC");
      ?>
      <?php if ($timetable && $timetable->num_rows > 0): ?>
        <div class="exam-card">
          <h4><i class="bi bi-journal-text"></i> <?= htmlspecialchars($exam['exam_name']); ?></h4>
          <div class="table-responsive">
            <table class="table table-bordered align-middle text-center">
              <thead class="table-primary">
                <tr>
                  <th>Subject</th>
                  <th>Date</th>
                  <th>Time</th>
                  <th>Room</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($row = $timetable->fetch_assoc()): ?>
                  <tr>
                    <td><?= htmlspecialchars($row['subject_name']); ?></td>
                    <td><?= date("d M Y", strtotime($row['exam_date'])); ?></td>
                    <td><?= date("h:i A", strtotime($row['start_time'])) . " - " . date("h:i A", strtotime($row['end_time'])); ?></td>
                    <td><?= htmlspecialchars($row['room_no']); ?></td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    <?php endwhile; ?>
  <?php else: ?>
    <div class="alert alert-info text-center">
      No exam timetable available for your class yet.
    </div>
  <?php endif; ?>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
