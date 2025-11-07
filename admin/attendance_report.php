<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Only admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$msg = $error = "";

// ✅ Fetch classes
$classes = $conn->query("SELECT DISTINCT class FROM students ORDER BY class ASC");

// ✅ Get filters
$class = $_GET['class'] ?? '';
$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');

$data = [];
if ($class) {
    $start_date = "$year-$month-01";
    $end_date = date("Y-m-t", strtotime($start_date));

    $sql = "
        SELECT s.id, s.name, s.roll_no, s.class,
        SUM(a.status = 'Present') AS present_days,
        SUM(a.status = 'Absent') AS absent_days,
        COUNT(a.id) AS total_days
        FROM students s
        LEFT JOIN attendance a 
        ON s.id = a.student_id AND a.date BETWEEN '$start_date' AND '$end_date'
        WHERE s.class = '$class'
        GROUP BY s.id, s.name, s.roll_no, s.class
        ORDER BY s.roll_no ASC
    ";

    $res = $conn->query($sql);
    while ($row = $res->fetch_assoc()) {
        $row['percentage'] = $row['total_days'] > 0 ? round(($row['present_days'] / $row['total_days']) * 100, 2) : 0;
        $data[] = $row;
    }
}

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/admin_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-4">
    <h2 class="fw-bold text-primary mb-4"><i class="bi bi-bar-chart-line"></i> Attendance Report</h2>

    <!-- 🔍 Filter Form -->
    <div class="card p-4 shadow-sm mb-4">
      <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-4">
          <label class="form-label fw-semibold">Select Class</label>
          <select name="class" class="form-select" required>
            <option value="">-- Choose Class --</option>
            <?php while ($cls = $classes->fetch_assoc()): ?>
              <option value="<?= $cls['class']; ?>" <?= ($cls['class'] == $class) ? 'selected' : ''; ?>>
                <?= $cls['class']; ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label fw-semibold">Month</label>
          <select name="month" class="form-select">
            <?php for ($m = 1; $m <= 12; $m++): ?>
              <option value="<?= sprintf('%02d', $m); ?>" <?= ($m == $month) ? 'selected' : ''; ?>>
                <?= date("F", mktime(0, 0, 0, $m, 1)); ?>
              </option>
            <?php endfor; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label fw-semibold">Year</label>
          <input type="number" name="year" class="form-control" value="<?= $year; ?>" min="2020" max="<?= date('Y') + 1; ?>">
        </div>

        <div class="col-md-2 d-flex">
          <button type="submit" class="btn btn-primary w-100 me-2"><i class="bi bi-search"></i> Show</button>
        </div>
      </form>
    </div>

    <?php if ($class): ?>
      <!-- 📋 Attendance Summary Table -->
      <div class="card p-3 shadow-sm mb-4">
        <h5 class="fw-bold mb-3">📆 <?= date("F Y", strtotime("$year-$month-01")); ?> Summary for Class <?= htmlspecialchars($class); ?></h5>

        <div class="table-responsive">
          <table class="table table-bordered table-striped text-center align-middle">
            <thead class="table-primary">
              <tr>
                <th>Roll No</th>
                <th>Name</th>
                <th>Present</th>
                <th>Absent</th>
                <th>Total Days</th>
                <th>Attendance %</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($data)): ?>
                <?php foreach ($data as $r): ?>
                  <tr>
                    <td><?= $r['roll_no']; ?></td>
                    <td><?= htmlspecialchars($r['name']); ?></td>
                    <td><?= $r['present_days']; ?></td>
                    <td><?= $r['absent_days']; ?></td>
                    <td><?= $r['total_days']; ?></td>
                    <td>
                      <span class="badge bg-<?= $r['percentage'] >= 75 ? 'success' : ($r['percentage'] >= 50 ? 'warning' : 'danger'); ?>">
                        <?= $r['percentage']; ?>%
                      </span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr><td colspan="6" class="text-muted">No attendance records found for this month.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- 📊 Chart Visualization -->
      <?php if (!empty($data)): ?>
      <div class="card p-4 shadow-sm">
        <h5 class="fw-bold mb-3"><i class="bi bi-graph-up"></i> Attendance Chart</h5>
        <canvas id="attendanceChart" height="120"></canvas>
      </div>
      <?php endif; ?>

    <?php else: ?>
      <div class="alert alert-info">Select a class and month to view attendance summary.</div>
    <?php endif; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
<?php if (!empty($data)): ?>
const ctx = document.getElementById('attendanceChart').getContext('2d');
new Chart(ctx, {
  type: 'bar',
  data: {
    labels: <?= json_encode(array_column($data, 'name')); ?>,
    datasets: [{
      label: 'Attendance %',
      data: <?= json_encode(array_column($data, 'percentage')); ?>,
      backgroundColor: 'rgba(13,110,253,0.7)',
      borderColor: '#0d6efd',
      borderWidth: 1
    }]
  },
  options: {
    responsive: true,
    scales: {
      y: { beginAtZero: true, max: 100 }
    },
    plugins: {
      legend: { display: false },
      title: {
        display: true,
        text: 'Student-wise Attendance Percentage'
      }
    }
  }
});
<?php endif; ?>
</script>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
