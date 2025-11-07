<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Only allow logged-in students
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

// ✅ Fetch student info
$username = $_SESSION['username'];
$student = $conn->query("SELECT * FROM students WHERE username='$username'")->fetch_assoc();
if (!$student) die("Student not found!");

$class = $student['class'];

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/student_sidebar.php");

// ✅ Fetch timetable for this class
$sql = "SELECT * FROM timetable WHERE class='$class' ORDER BY FIELD(day, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday')";
$result = $conn->query($sql);
?>

<style>
.main-content {
  margin-left: 250px;
  margin-top: 70px;
  padding: 30px;
  background-color: #f8f9fa;
  min-height: calc(100vh - 70px);
}
.timetable-card {
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
  padding: 25px;
}
.timetable-card h4 {
  color: #0d6efd;
  font-weight: 600;
  margin-bottom: 20px;
}
.table th {
  background: #0d6efd;
  color: white;
}
.badge-day {
  background: #0b5ed7;
  color: #fff;
  border-radius: 6px;
  padding: 6px 12px;
  font-size: 14px;
}
</style>

<div class="main-content">
  <div class="timetable-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h4><i class="bi bi-calendar-week"></i> Class Timetable - <?= htmlspecialchars($class); ?></h4>
      <button onclick="window.print()" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-printer"></i> Print
      </button>
    </div>

    <?php if ($result && $result->num_rows > 0): ?>
      <?php while ($row = $result->fetch_assoc()): ?>
        <div class="mb-4">
          <h5><span class="badge-day"><?= htmlspecialchars($row['day']); ?></span></h5>
          <div class="table-responsive">
            <table class="table table-bordered text-center align-middle">
              <thead>
                <tr>
                  <th>Period</th>
                  <th>Subject / Teacher</th>
                </tr>
              </thead>
              <tbody>
                <?php
                // Loop through 6 periods dynamically
                for ($i = 1; $i <= 6; $i++) {
                    $col = "period" . $i;
                    echo "<tr>";
                    echo "<td>Period $i</td>";
                    echo "<td>" . htmlspecialchars($row[$col] ?? '') . "</td>";
                    echo "</tr>";
                }
                ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <div class="alert alert-info text-center">
        No timetable found for your class.
      </div>
    <?php endif; ?>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
