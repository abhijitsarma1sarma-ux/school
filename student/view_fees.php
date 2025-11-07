<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Only allow students
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

$username = $_SESSION['username'];
$student = $conn->query("SELECT * FROM students WHERE username='$username'")->fetch_assoc();
if (!$student) die("Student not found!");

$student_id = $student['id'];
$class = $student['class'];
$name = $student['name'];

// ✅ Fetch fee structure for student class
$structure = $conn->query("SELECT * FROM fees_structure WHERE class='$class'")->fetch_assoc();

// ✅ Fetch payment records
$payments = $conn->query("SELECT * FROM fees_payment WHERE student_id='$student_id' ORDER BY payment_date DESC");

// ✅ Fetch latest fee status
$fee_status = $student['fee_status'] ?? 'Unpaid';

// ✅ Calculate total paid and expected
$total_paid = $conn->query("SELECT SUM(amount_paid) AS total FROM fees_payment WHERE student_id=$student_id")->fetch_assoc()['total'] ?? 0;
$expected_total = 0;
if ($structure) {
    $expected_total = $structure['admission_fee'] + ($structure['monthly_fee'] * 12); // 12 months total for the year
}
$pending_amount = max(0, $expected_total - $total_paid);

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
.card {
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}
.table th {
  background: #0d6efd;
  color: white;
}
</style>

<div class="main-content">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold text-primary"><i class="bi bi-cash-coin"></i> My Fee Status</h3>
    <button onclick="window.print()" class="btn btn-outline-secondary">
      <i class="bi bi-printer"></i> Print
    </button>
  </div>

  <!-- ✅ Fee Summary -->
  <div class="row g-4 mb-4 text-center">
    <div class="col-md-3">
      <div class="card p-3 bg-primary text-white">
        <h5>Fee Status</h5>
        <h3><?= htmlspecialchars($fee_status); ?></h3>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card p-3 bg-success text-white">
        <h5>Total Paid</h5>
        <h3>₹<?= number_format($total_paid, 2); ?></h3>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card p-3 bg-warning text-white">
        <h5>Pending Amount</h5>
        <h3>₹<?= number_format($pending_amount, 2); ?></h3>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card p-3 bg-info text-white">
        <h5>Expected Total</h5>
        <h3>₹<?= number_format($expected_total, 2); ?></h3>
      </div>
    </div>
  </div>

  <!-- ✅ Fee Structure -->
  <?php if ($structure): ?>
  <div class="card p-3 shadow-sm mb-4">
    <h5 class="fw-bold text-primary mb-3"><i class="bi bi-journal"></i> Fee Structure (<?= htmlspecialchars($class); ?>)</h5>
    <table class="table table-bordered text-center align-middle">
      <thead class="table-primary">
        <tr>
          <th>Admission Fee</th>
          <th>Monthly Fee</th>
          <th>Total (1 Year)</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>₹<?= number_format($structure['admission_fee'], 2); ?></td>
          <td>₹<?= number_format($structure['monthly_fee'], 2); ?></td>
          <td>₹<?= number_format($expected_total, 2); ?></td>
        </tr>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

  <!-- ✅ Payment History -->
  <div class="card p-3 shadow-sm">
    <h5 class="fw-bold text-primary mb-3"><i class="bi bi-clock-history"></i> Payment History</h5>

    <div class="table-responsive">
      <table class="table table-bordered align-middle text-center">
        <thead class="table-primary">
          <tr>
            <th>ID</th>
            <th>Type</th>
            <th>Month</th>
            <th>Year</th>
            <th>Amount (₹)</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($payments && $payments->num_rows > 0): ?>
            <?php while ($pay = $payments->fetch_assoc()): ?>
              <tr>
                <td><?= $pay['id']; ?></td>
                <td><?= htmlspecialchars($pay['payment_type']); ?></td>
                <td><?= htmlspecialchars($pay['month'] ?: '-'); ?></td>
                <td><?= htmlspecialchars($pay['year']); ?></td>
                <td><b>₹<?= number_format($pay['amount_paid'], 2); ?></b></td>
                <td><?= date("d M Y", strtotime($pay['payment_date'])); ?></td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="6" class="text-muted">No payment history available.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
