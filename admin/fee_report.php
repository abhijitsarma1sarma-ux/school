<?php
session_start();
include(__DIR__ . "/../connection.php");

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$class_filter = $_GET['class'] ?? '';
$month_filter = $_GET['month'] ?? '';
$year_filter = $_GET['year'] ?? date('Y');

// =============================
// 1️⃣ Fee Summary by Class
// =============================
$sql = "
    SELECT s.class, 
           SUM(p.amount_paid) AS collected,
           COUNT(p.id) AS transactions
    FROM fees_payment p
    JOIN students s ON p.student_id = s.id
    WHERE p.year = '" . $conn->real_escape_string($year_filter) . "'";

if ($class_filter !== '') {
    $sql .= " AND s.class = '" . $conn->real_escape_string($class_filter) . "'";
}

if ($month_filter !== '') {
    $sql .= " AND p.month = '" . $conn->real_escape_string($month_filter) . "'";
}

$sql .= " GROUP BY s.class ORDER BY s.class ASC";
$result = $conn->query($sql);

// =============================
// 2️⃣ Total Collected
// =============================
$total_collected = $conn->query("
    SELECT SUM(amount_paid) AS total 
    FROM fees_payment 
    WHERE year = '" . $conn->real_escape_string($year_filter) . "'
")->fetch_assoc()['total'] ?? 0;

// =============================
// 3️⃣ Calculate Pending Fees per Class
// =============================
$pending_data = [];
$structure = $conn->query("SELECT * FROM fees_structure")->fetch_all(MYSQLI_ASSOC);

foreach ($structure as $row) {
    $class = $row['class'];
    $students = $conn->query("SELECT COUNT(*) AS total FROM students WHERE class='$class'")->fetch_assoc()['total'];
    $admission_fee = $row['admission_fee'] * $students;
    $monthly_fee = $row['monthly_fee'] * $students * 12; // annual
    $expected_total = $admission_fee + $monthly_fee;

    $collected = $conn->query("
        SELECT SUM(amount_paid) AS total 
        FROM fees_payment p
        JOIN students s ON p.student_id = s.id
        WHERE s.class='$class' AND p.year='" . $conn->real_escape_string($year_filter) . "'
    ")->fetch_assoc()['total'] ?? 0;

    $pending_data[$class] = [
        'expected' => $expected_total,
        'collected' => $collected,
        'pending' => $expected_total - $collected
    ];
}

// =============================
// 4️⃣ Prepare Chart Data
// =============================
$chart_classes = [];
$chart_collected = [];
$chart_pending = [];

foreach ($pending_data as $class => $data) {
    $chart_classes[] = $class;
    $chart_collected[] = $data['collected'];
    $chart_pending[] = max(0, $data['pending']);
}

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/admin_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-4">
      <?php include(__DIR__ . "/../includes/fee_navbar.php"); ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="fw-bold text-primary">
        <i class="bi bi-graph-up"></i> Fee Report & Analysis
      </h2>
      <button onclick="window.print()" class="btn btn-success">
        <i class="bi bi-printer"></i> Print Report
      </button>
    </div>

    <!-- 🔍 Filter -->
    <form method="GET" class="row g-3 align-items-end bg-light p-3 rounded shadow-sm mb-4">
      <div class="col-md-3">
        <label class="form-label fw-semibold">Class</label>
        <input type="text" name="class" class="form-control" placeholder="e.g. X" value="<?= htmlspecialchars($class_filter); ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold">Month</label>
        <select name="month" class="form-select">
          <option value="">All</option>
          <?php foreach (["January","February","March","April","May","June","July","August","September","October","November","December"] as $m): ?>
            <option value="<?= $m ?>" <?= $month_filter === $m ? 'selected' : '' ?>><?= $m ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label fw-semibold">Year</label>
        <input type="number" name="year" class="form-control" value="<?= htmlspecialchars($year_filter); ?>">
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-primary w-100">
          <i class="bi bi-search"></i> Apply
        </button>
      </div>
    </form>

    <!-- 🧾 Summary Cards -->
    <div class="row g-3 mb-4">
      <div class="col-md-4">
        <div class="card bg-success text-white text-center p-3 border-0 shadow-sm">
          <h6>Total Collected</h6>
          <h2>₹<?= number_format($total_collected, 2) ?></h2>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card bg-warning text-dark text-center p-3 border-0 shadow-sm">
          <h6>Year</h6>
          <h2><?= htmlspecialchars($year_filter) ?></h2>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card bg-primary text-white text-center p-3 border-0 shadow-sm">
          <h6>Classes Covered</h6>
          <h2><?= count($pending_data) ?></h2>
        </div>
      </div>
    </div>

    <!-- 📊 Chart Section -->
    <div class="card p-4 mb-4 shadow-sm">
      <h5 class="fw-bold text-secondary mb-3"><i class="bi bi-bar-chart"></i> Collected vs Pending Fees</h5>
      <canvas id="feeChart" height="100"></canvas>
    </div>

    <!-- 📋 Table -->
    <div class="table-responsive">
      <table class="table table-bordered align-middle table-striped shadow-sm">
        <thead class="table-primary text-center">
          <tr>
            <th>Class</th>
            <th>Expected (₹)</th>
            <th>Collected (₹)</th>
            <th>Pending (₹)</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pending_data as $class => $data): ?>
            <tr class="text-center">
              <td><b><?= htmlspecialchars($class) ?></b></td>
              <td><?= number_format($data['expected'], 2) ?></td>
              <td class="text-success fw-bold">₹<?= number_format($data['collected'], 2) ?></td>
              <td class="text-danger fw-bold">₹<?= number_format(max(0, $data['pending']), 2) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('feeChart');
const feeChart = new Chart(ctx, {
  type: 'bar',
  data: {
    labels: <?= json_encode($chart_classes) ?>,
    datasets: [
      {
        label: 'Collected (₹)',
        data: <?= json_encode($chart_collected) ?>,
        backgroundColor: 'rgba(25, 135, 84, 0.8)',
      },
      {
        label: 'Pending (₹)',
        data: <?= json_encode($chart_pending) ?>,
        backgroundColor: 'rgba(220, 53, 69, 0.8)',
      }
    ]
  },
  options: {
    responsive: true,
    scales: { y: { beginAtZero: true } },
    plugins: { legend: { position: 'bottom' } }
  }
});
</script>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
