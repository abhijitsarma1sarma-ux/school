<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Allow only teachers
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../index.php");
    exit();
}

$teacher_username = $_SESSION['username'];

// ✅ Fetch teacher info
$teacher = $conn->query("SELECT * FROM teachers WHERE username='$teacher_username'")->fetch_assoc();
$teacher_name = $teacher['name'];

// ✅ Fetch timetable for teacher
$sql = "
  SELECT *
  FROM timetable
  WHERE 
    period1 LIKE '%$teacher_name%'
    OR period2 LIKE '%$teacher_name%'
    OR period3 LIKE '%$teacher_name%'
    OR period4 LIKE '%$teacher_name%'
    OR period5 LIKE '%$teacher_name%'
    OR period6 LIKE '%$teacher_name%'
  ORDER BY FIELD(day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday')
";
$result = $conn->query($sql);

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/teacher_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-4">
    <h2 class="fw-bold text-primary mb-4">
      <i class="bi bi-calendar-week"></i> My Teaching Timetable
    </h2>

    <?php if ($result && $result->num_rows > 0): ?>
      <div class="table-responsive">
        <table class="table table-bordered table-striped text-center align-middle shadow-sm">
          <thead class="table-primary">
            <tr>
              <th>Day</th>
              <th>Class</th>
              <th>Period 1</th>
              <th>Period 2</th>
              <th>Period 3</th>
              <th>Period 4</th>
              <th>Period 5</th>
              <th>Period 6</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
              <tr>
                <td><b><?= htmlspecialchars($row['day']); ?></b></td>
                <td><?= htmlspecialchars($row['class']); ?></td>
                <td><?= htmlspecialchars($row['period1']); ?></td>
                <td><?= htmlspecialchars($row['period2']); ?></td>
                <td><?= htmlspecialchars($row['period3']); ?></td>
                <td><?= htmlspecialchars($row['period4']); ?></td>
                <td><?= htmlspecialchars($row['period5']); ?></td>
                <td><?= htmlspecialchars($row['period6']); ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="alert alert-info text-center">
        No timetable records found for you yet.
      </div>
    <?php endif; ?>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
