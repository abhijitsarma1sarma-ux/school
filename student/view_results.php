<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Only logged-in students allowed
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

$username = $_SESSION['username'];

// ✅ Fetch student details
$student = $conn->query("SELECT * FROM students WHERE username='$username'")->fetch_assoc();
if (!$student) die("Student not found!");

$name = $student['name'];
$class = $student['class'];
$roll_no = $student['roll_no'];

// ✅ Fetch student's results
$query = $conn->prepare("SELECT exam_name, subject, marks_obtained, total_marks 
                         FROM results 
                         WHERE student_name=? AND class=? AND roll_no=? 
                         ORDER BY exam_name");
$query->bind_param("sss", $name, $class, $roll_no);
$query->execute();
$res = $query->get_result();

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/student_sidebar.php");
?>

<style>
.main-content {
  margin-left: 250px;
  margin-top: 70px;
  padding: 30px;
  background: #f8f9fa;
  min-height: calc(100vh - 70px);
}
.result-card {
  background: #fff;
  border-radius: 10px;
  box-shadow: 0 2px 10px rgba(0,0,0,0.1);
  padding: 25px;
  margin-bottom: 20px;
}
.table th {
  background: #0d6efd;
  color: #fff;
}
.grade {
  font-weight: bold;
  color: #fff;
  padding: 3px 10px;
  border-radius: 6px;
}
.grade-A { background: #28a745; }
.grade-B { background: #ffc107; color: #000; }
.grade-C { background: #fd7e14; }
.grade-F { background: #dc3545; }
</style>

<div class="main-content">
  <h2 class="fw-bold text-primary mb-4"><i class="bi bi-clipboard-data"></i> My Results</h2>

  <?php if ($res->num_rows > 0): ?>
    <?php
      $exams = [];
      while ($r = $res->fetch_assoc()) {
          $exams[$r['exam_name']][] = $r;
      }

      foreach ($exams as $exam => $subjects):
        $total_marks = 0;
        $obtained_marks = 0;
    ?>
      <div class="result-card" id="exam_<?= md5($exam); ?>">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h4 class="text-primary fw-bold"><?= htmlspecialchars($exam); ?></h4>
          <button class="btn btn-sm btn-outline-secondary" onclick="printReport('exam_<?= md5($exam); ?>')">
            <i class="bi bi-printer"></i> Print
          </button>
        </div>

        <div class="table-responsive">
          <table class="table table-bordered text-center align-middle">
            <thead>
              <tr>
                <th>Subject</th>
                <th>Marks Obtained</th>
                <th>Total Marks</th>
                <th>Percentage</th>
                <th>Grade</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($subjects as $s): 
                $marks = (float)$s['marks_obtained'];
                $total = (float)$s['total_marks'];
                $total_marks += $total;
                $obtained_marks += $marks;
                $percent = $total > 0 ? round(($marks / $total) * 100, 2) : 0;
                $grade = ($percent >= 80) ? 'A' : (($percent >= 60) ? 'B' : (($percent >= 40) ? 'C' : 'F'));
              ?>
                <tr>
                  <td><?= htmlspecialchars($s['subject']); ?></td>
                  <td><?= $marks; ?></td>
                  <td><?= $total; ?></td>
                  <td><?= $percent; ?>%</td>
                  <td><span class="grade grade-<?= $grade; ?>"><?= $grade; ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <?php
          $overall = $total_marks > 0 ? round(($obtained_marks / $total_marks) * 100, 2) : 0;
          $finalGrade = ($overall >= 80) ? 'A' : (($overall >= 60) ? 'B' : (($overall >= 40) ? 'C' : 'F'));
          $status = ($finalGrade == 'F') ? 'Fail' : 'Pass';
        ?>
        <div class="text-center mt-3">
          <p><b>Total:</b> <?= $obtained_marks; ?> / <?= $total_marks; ?></p>
          <p><b>Overall Percentage:</b> <?= $overall; ?>%</p>
          <p><b>Result:</b> 
            <span class="badge <?= ($status == 'Pass') ? 'bg-success' : 'bg-danger'; ?>">
              <?= $status; ?> (Grade <?= $finalGrade; ?>)
            </span>
          </p>
        </div>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="alert alert-info text-center">No results available yet.</div>
  <?php endif; ?>
</div>

<script>
function printReport(id) {
  const divContent = document.getElementById(id).innerHTML;
  const printWindow = window.open('', '_blank');
  printWindow.document.write(`
    <html>
      <head>
        <title>Student Report</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
        <style>
          body { padding: 20px; }
          h2 { text-align: center; color: #0d6efd; }
        </style>
      </head>
      <body>
        <h2>Report Card - <?= htmlspecialchars($name); ?> (Class <?= htmlspecialchars($class); ?>)</h2>
        ${divContent}
      </body>
    </html>
  `);
  printWindow.document.close();
  printWindow.print();
}
</script>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
