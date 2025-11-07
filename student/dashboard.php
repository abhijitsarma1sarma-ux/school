<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Allow only logged-in students
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

// ✅ Get current student details
$username = $_SESSION['username'];
$student = $conn->query("SELECT * FROM students WHERE username='$username'")->fetch_assoc();

if (!$student) {
    die("Student record not found!");
}

$student_id = $student['id'];
$class = $student['class'];
$name = $student['name'];

// ================================
// 📊 ATTENDANCE
// ================================
$total_days = $conn->query("SELECT COUNT(*) AS total FROM attendance WHERE student_id=$student_id")->fetch_assoc()['total'] ?? 0;
$present_days = $conn->query("SELECT COUNT(*) AS present FROM attendance WHERE student_id=$student_id AND status='Present'")->fetch_assoc()['present'] ?? 0;
$attendance_percent = $total_days > 0 ? round(($present_days / $total_days) * 100, 1) : 0;

// ================================
// 🧾 FEE STATUS
// ================================
$fee_status = $student['fee_status'] ?? 'Unpaid';

// ================================
// 🧮 LATEST EXAM SCORE
// ================================
$latest_exam = $conn->query("
    SELECT exam_name, AVG((marks_obtained / total_marks) * 100) AS avg_percent
    FROM results 
    WHERE class='$class' AND student_name='$name'
    GROUP BY exam_name 
    ORDER BY id DESC LIMIT 1
")->fetch_assoc();

$latest_exam_score = $latest_exam['avg_percent'] ?? 0;

// ================================
// 🧠 UPCOMING EXAMS
// ================================
$today = date('Y-m-d');
$upcoming_exams = $conn->query("
    SELECT COUNT(DISTINCT e.id) AS upcoming
    FROM exams e
    JOIN exam_timetable t ON e.id = t.exam_id
    WHERE e.class='$class' AND t.exam_date >= '$today'
")->fetch_assoc()['upcoming'] ?? 0;

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/student_sidebar.php");
?>

<!-- =======================
     MAIN CONTENT
     ======================= -->
<div class="main-content">
  <h3 class="fw-bold text-primary mb-4">🎓 Welcome, <?= htmlspecialchars($name); ?></h3>

  <!-- Stats Cards -->
  <div class="row g-4">
    <!-- Attendance -->
    <div class="col-md-3">
      <div class="card p-3 text-center bg-primary text-white">
        <h5>Attendance</h5>
        <h2><i class="bi bi-calendar-check"></i></h2>
        <p><b><?= $attendance_percent; ?>%</b></p>
      </div>
    </div>

    <!-- Exam -->
    <div class="col-md-3">
      <div class="card p-3 text-center bg-success text-white">
        <h5>Latest Exam Score</h5>
        <h2><i class="bi bi-clipboard-data"></i></h2>
        <p><b><?= round($latest_exam_score, 1); ?>%</b></p>
      </div>
    </div>

    <!-- Fee -->
    <?php
      $fee_color = ($fee_status == 'Paid') ? 'bg-warning' : (($fee_status == 'Pending') ? 'bg-secondary' : 'bg-danger');
    ?>
    <div class="col-md-3">
      <div class="card p-3 text-center text-white <?= $fee_color; ?>">
        <h5>Fee Status</h5>
        <h2><i class="bi bi-cash-stack"></i></h2>
        <p><b><?= htmlspecialchars($fee_status); ?></b></p>
      </div>
    </div>

    <!-- Upcoming Exams -->
    <div class="col-md-3">
      <div class="card p-3 text-center bg-danger text-white">
        <h5>Upcoming Exams</h5>
        <h2><i class="bi bi-journal-text"></i></h2>
        <p><b><?= $upcoming_exams; ?></b></p>
      </div>
    </div>
  </div>

  <!-- Today's Updates -->
  <div class="mt-5">
    <h4 class="mb-3">Today's Updates</h4>
    <div class="card p-3">
      <p>📅 <b>Date:</b> <?= date('l, F j, Y'); ?></p>
      <p>📚 You have your regular classes today for Class <?= htmlspecialchars($class); ?>.</p>
      <?php if ($upcoming_exams > 0): ?>
          <p>🕓 You have <b><?= $upcoming_exams; ?></b> upcoming exam(s). Check your timetable!</p>
      <?php endif; ?>
      <p>📢 Check your <a href="view_results.php">results</a> and <a href="view_fees.php">fees</a> pages for latest updates.</p>
    </div>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
