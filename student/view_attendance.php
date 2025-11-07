<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Only for students
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

$username = $_SESSION['username'];
$student = $conn->query("SELECT * FROM students WHERE username='$username'")->fetch_assoc();
if (!$student) die("Student not found!");

$student_id = $student['id'];
$name = $student['name'];
$class = $student['class'];

// ✅ Filter by month and year
$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');

// ✅ Fetch attendance records
$sql = "SELECT * FROM attendance 
        WHERE student_id = $student_id 
        AND MONTH(date) = '$month' 
        AND YEAR(date) = '$year' 
        ORDER BY date DESC";
$records = $conn->query($sql);

// ✅ Attendance Summary
$total_days = $conn->query("SELECT COUNT(*) AS total FROM attendance WHERE student_id=$student_id")->fetch_assoc()['total'] ?? 0;
$present_days = $conn->query("SELECT COUNT(*) AS present FROM attendance WHERE student_id=$student_id AND status='Present'")->fetch_assoc()['present'] ?? 0;
$absent_days = $total_days - $present_days;
$attendance_percent = $total_days > 0 ? round(($present_days / $total_days) * 100, 1) : 0;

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
.summary-card {
  background: #fff;
  border-radius: 10px;
  box-shadow: 0 2px 6px rgba(0,0,0,0.1);
  padding: 20px;
  text-align: center;
}
.summary-card h5 { color: #0d6efd; font-weight: 600; }
.table th { background: #0d6efd; color: white; }
</style>

<div class="main-content">
  <h3 class="fw-bold text-primary mb-4">
    <i class="bi bi-calendar-check"></i> Attendance Report - <?= htmlspecialchars($name); ?> (<?= htmlspecialchars($class); ?>)
  </h3>

  <!-- ✅ Summary Cards -->
  <div class="row g-3 mb-4 text-center">
    <div class="col-md-3">
      <div class="summary-card bg-light">
        <h5>Total Days</h5>
        <h2><?= $total_days ?></h2>
      </div>
    </div>
    <div class="col-md-3">
      <div class="summary-card bg-success text-white">
        <h5>Present</h5>
        <h2><?= $present_days ?></h2>
      </div>
    </div>
    <div class="col-md-3">
      <div class="summary-card bg-danger text-white">
        <h5>Absent</h5>
        <h2><?= $absent_days ?></h2>
      </div>
    </div>
    <div class="col-md-3">
      <div class="summary-card bg-primary text-white">
        <h5>Attendance %</h5>
        <h2><?= $attendance_percent ?>%</h2>
      </div>
    </div>
  </div>

  <!-- ✅ Month Filter -->
  <form method="GET" class="row g-3 mb-4 align-items-end bg-light p-3 rounded shadow-sm">
    <div class="col-md-4">
      <label class="form-label">Month</label>
      <select name="month" class="form-select">
        <?php
        for ($m = 1; $m <= 12; $m++) {
          $selected = ($month == sprintf("%02d", $m)) ? 'selected' : '';
          echo "<option value='".sprintf("%02d",$m)."' $selected>".date("F", mktime(0,0,0,$m,1))."</option>";
        }
        ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label">Year</label>
      <input type="number" name="year" value="<?= htmlspecialchars($year); ?>" class="form-control">
    </div>
    <div class="col-md-4">
      <button type="submit" class="btn btn-primary w-100">
        <i class="bi bi-search"></i> Filter Attendance
      </button>
    </div>
  </form>

  <!-- ✅ Attendance Table -->
  <div class="card p-3 shadow-sm">
    <h5 class="fw-bold mb-3"><i class="bi bi-table"></i> Attendance Details</h5>

    <div class="table-responsive">
      <table class="table table-bordered text-center align-middle">
        <thead class="table-primary">
          <tr>
            <th>Date</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($records && $records->num_rows > 0): ?>
            <?php while ($row = $records->fetch_assoc()): ?>
              <tr>
                <td><?= date("d M Y", strtotime($row['date'])); ?></td>
                <td>
                  <?php if ($row['status'] == 'Present'): ?>
                    <span class="badge bg-success">Present</span>
                  <?php else: ?>
                    <span class="badge bg-danger">Absent</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="2" class="text-muted">No attendance records found for this month.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
