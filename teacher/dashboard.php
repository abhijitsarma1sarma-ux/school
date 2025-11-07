<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Allow only teachers
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'teacher') {
    header("Location: ../index.php");
    exit();
}

// ✅ Include layout
include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/teacher_sidebar.php");

// ✅ Teacher info
$teacher_name = $_SESSION['name'];
$username = $_SESSION['username'];

// ✅ Get teacher subject
$teacherData = $conn->query("SELECT subject FROM teachers WHERE username='$username'")->fetch_assoc();
$teacher_subject = $teacherData ? $teacherData['subject'] : '';

// ✅ Classes where this subject appears
$assignedClasses = $conn->query("
    SELECT DISTINCT class 
    FROM timetable 
    WHERE 
      period1 = '$teacher_subject' OR 
      period2 = '$teacher_subject' OR 
      period3 = '$teacher_subject' OR 
      period4 = '$teacher_subject' OR 
      period5 = '$teacher_subject' OR 
      period6 = '$teacher_subject'
");

$totalClasses = $assignedClasses ? $assignedClasses->num_rows : 0;

// ✅ Total students under those classes
$totalStudents = 0;
if ($assignedClasses && $assignedClasses->num_rows > 0) {
    $assignedClasses->data_seek(0);
    while ($cls = $assignedClasses->fetch_assoc()) {
        $className = $cls['class'];
        $res = $conn->query("SELECT COUNT(*) AS cnt FROM students WHERE class = '$className'");
        $row = $res->fetch_assoc();
        $totalStudents += $row['cnt'];
    }
}

// ✅ Attendance submitted today (for teacher’s subject)
$today = date('Y-m-d');
$attendanceToday = $conn->query("
    SELECT COUNT(DISTINCT class) AS cnt 
    FROM attendance 
    WHERE date = '$today' AND name = '$teacher_name'
");
$attendanceCount = $attendanceToday ? ($attendanceToday->fetch_assoc()['cnt'] ?? 0) : 0;

// ✅ Upcoming exams related to teacher’s subject
$upcomingExams = $conn->query("
    SELECT COUNT(*) AS cnt 
    FROM exam_timetable 
    WHERE subject_name = '$teacher_subject'
      AND exam_date >= CURDATE() 
      AND exam_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
");
$upcomingCount = $upcomingExams ? ($upcomingExams->fetch_assoc()['cnt'] ?? 0) : 0;
?>

<style>
.main-content {
  margin-left: 250px;
  padding: 30px;
  font-family: 'Montserrat', sans-serif;
}
.card {
  border: none;
  border-radius: 15px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
  transition: transform 0.2s ease-in-out;
}
.card:hover {
  transform: translateY(-5px);
}
.card h5 {
  font-weight: 600;
}
</style>

<div class="main-content">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h3>👩‍🏫 Welcome, <?= htmlspecialchars($teacher_name); ?></h3>
    <span class="text-muted">Role: <?= ucfirst($_SESSION['role']); ?></span>
  </div>

  <!-- ✅ Dashboard Summary Cards -->
  <div class="row g-4">
    <div class="col-md-3">
      <div class="card p-3 text-center bg-primary text-white">
        <h5>Assigned Classes</h5>
        <h2><i class="bi bi-book"></i></h2>
        <p><b><?= $totalClasses ?></b></p>
      </div>
    </div>

    <div class="col-md-3">
      <div class="card p-3 text-center bg-success text-white">
        <h5>Total Students</h5>
        <h2><i class="bi bi-people-fill"></i></h2>
        <p><b><?= $totalStudents ?></b></p>
      </div>
    </div>

    <div class="col-md-3">
      <div class="card p-3 text-center bg-warning text-white">
        <h5>Attendance Submitted</h5>
        <h2><i class="bi bi-calendar-check"></i></h2>
        <p><b><?= $attendanceCount ?></b></p>
      </div>
    </div>

    <div class="col-md-3">
      <div class="card p-3 text-center bg-danger text-white">
        <h5>Upcoming Exams</h5>
        <h2><i class="bi bi-journal-text"></i></h2>
        <p><b><?= $upcomingCount ?></b></p>
      </div>
    </div>
  </div>

  <!-- ✅ Today’s Overview -->
  <div class="mt-5">
    <h4 class="mb-3">Today's Overview</h4>
    <div class="card p-3">
      <p>📅 <b>Date:</b> <?= date('l, F j, Y'); ?></p>
      <p>📘 Your Subject: <b><?= htmlspecialchars($teacher_subject); ?></b></p>
      <p>🏫 Assigned to <b><?= $totalClasses ?></b> class<?= ($totalClasses > 1 ? 'es' : '') ?>.</p>
      <p>👨‍🎓 You teach <b><?= $totalStudents ?></b> student<?= ($totalStudents > 1 ? 's' : '') ?> in total.</p>
      <p>✅ Attendance submitted for <b><?= $attendanceCount ?></b> class<?= ($attendanceCount > 1 ? 'es' : '') ?> today.</p>
      <p>🧾 <b><?= $upcomingCount ?></b> upcoming exam<?= ($upcomingCount > 1 ? 's' : '') ?> scheduled in the next 7 days.</p>
    </div>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
