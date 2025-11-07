<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Allow only admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// ✅ Get student and exam
$student_name = $_GET['student_name'] ?? '';
$class = $_GET['class'] ?? '';
$exam_name = $_GET['exam_name'] ?? '';

if (!$student_name || !$class || !$exam_name) {
    die("<h3 class='text-danger text-center mt-5'>❌ Missing parameters. Please go back and select student + exam.</h3>");
}

// ✅ Fetch student info
$student = $conn->query("SELECT * FROM students WHERE name='$student_name' AND class='$class'")->fetch_assoc();
if (!$student) {
    die("<h3 class='text-danger text-center mt-5'>Student not found.</h3>");
}

// ✅ Fetch exam results
$res = $conn->query("SELECT * FROM results WHERE student_name='$student_name' AND class='$class' AND exam_name='$exam_name'");
if ($res->num_rows === 0) {
    die("<h4 class='text-center mt-5 text-danger'>No results found for $student_name ($class - $exam_name)</h4>");
}

// ✅ Calculate total & percentage
$total_obt = 0;
$total_marks = 0;
$rows = [];
while ($row = $res->fetch_assoc()) {
    $total_obt += $row['marks_obtained'];
    $total_marks += $row['total_marks'];
    $rows[] = $row;
}
$percentage = $total_marks > 0 ? ($total_obt / $total_marks) * 100 : 0;

// ✅ Grade logic
if ($percentage >= 90) $grade = "A+";
elseif ($percentage >= 75) $grade = "A";
elseif ($percentage >= 60) $grade = "B";
elseif ($percentage >= 45) $grade = "C";
elseif ($percentage >= 33) $grade = "D";
else $grade = "F";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Mark Sheet - <?= htmlspecialchars($student_name) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { font-family: 'Poppins', sans-serif; background: #f8f9fa; }
.mark-card { background: #fff; border-radius: 15px; box-shadow: 0 3px 8px rgba(0,0,0,0.1); margin: 30px auto; padding: 30px; max-width: 800px; }
.header { text-align: center; border-bottom: 2px solid #0d6efd; padding-bottom: 10px; margin-bottom: 25px; }
.header h2 { color: #0d6efd; font-weight: 700; }
.table th { background-color: #0d6efd; color: #fff; }
.table td, .table th { text-align: center; vertical-align: middle; }
.summary { margin-top: 20px; font-size: 16px; }
.btn-print { position: fixed; top: 15px; right: 15px; }
</style>
</head>
<body>

<div class="btn-print">
  <button onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer"></i> Print Marksheet</button>
</div>

<div class="mark-card">
  <div class="header">
    <h2>🏫 School Management System</h2>
    <h4>Mark Sheet</h4>
  </div>

  <div class="row mb-3">
    <div class="col-md-6"><b>Student Name:</b> <?= htmlspecialchars($student_name) ?></div>
    <div class="col-md-3"><b>Class:</b> <?= htmlspecialchars($class) ?></div>
    <div class="col-md-3"><b>Exam:</b> <?= htmlspecialchars($exam_name) ?></div>
  </div>

  <table class="table table-bordered">
    <thead>
      <tr>
        <th>Subject</th>
        <th>Marks Obtained</th>
        <th>Total Marks</th>
        <th>Percentage</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): 
        $sub_percent = ($r['total_marks'] > 0) ? round(($r['marks_obtained'] / $r['total_marks']) * 100, 2) : 0;
      ?>
      <tr>
        <td><?= htmlspecialchars($r['subject']); ?></td>
        <td><?= $r['marks_obtained']; ?></td>
        <td><?= $r['total_marks']; ?></td>
        <td><?= $sub_percent; ?>%</td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div class="summary">
    <p><b>Total Marks Obtained:</b> <?= $total_obt; ?> / <?= $total_marks; ?></p>
    <p><b>Overall Percentage:</b> <?= round($percentage, 2); ?>%</p>
    <p><b>Grade:</b> <?= $grade; ?></p>
  </div>

  <div class="text-end mt-4">
    <p>__________________________</p>
    <b>Principal Signature</b>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.js"></script>
</body>
</html>
