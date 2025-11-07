<?php
session_start();
include(__DIR__ . "/../connection.php");

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$msg = $error = "";

// ========================
// 🧾 Record Payment
// ========================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = (int)$_POST['student_id'];
    $payment_type = $_POST['payment_type'];
    $month = $_POST['month'] ?? '';
    $year = $_POST['year'] ?? date('Y');
    $amount_paid = (float)$_POST['amount_paid'];

    if ($student_id && $payment_type && $amount_paid > 0) {
        $stmt = $conn->prepare("INSERT INTO fees_payment (student_id, month, year, amount_paid, payment_type) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issds", $student_id, $month, $year, $amount_paid, $payment_type);
        if ($stmt->execute()) {
            $msg = "Payment recorded successfully.";
        } else {
            $error = "Database error: " . $conn->error;
        }
    } else {
        $error = "Please fill all fields correctly.";
    }
}

// ========================
// 📚 Fetch Students
// ========================
$students = $conn->query("SELECT id, name, class FROM students ORDER BY class, name ASC");

// ========================
// 💰 Fetch Fee Structure
// ========================
$structure = [];
$res = $conn->query("SELECT * FROM fees_structure");
while ($row = $res->fetch_assoc()) {
    $structure[$row['class']] = [
        'admission_fee' => $row['admission_fee'],
        'monthly_fee' => $row['monthly_fee']
    ];
}

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/admin_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-4">
      <?php include(__DIR__ . "/../includes/fee_navbar.php"); ?>
    <h2 class="fw-bold text-primary mb-4"><i class="bi bi-receipt-cutoff"></i> Record Fee Payment</h2>

    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="card p-4 shadow-sm mb-4">
      <form method="POST" id="feeForm">
        <div class="row g-3 align-items-end">
          <div class="col-md-4">
            <label class="form-label">Select Student</label>
            <select name="student_id" id="studentSelect" class="form-select" required onchange="updateAmount()">
              <option value="">-- Choose Student --</option>
              <?php while ($stu = $students->fetch_assoc()): ?>
                <option value="<?= $stu['id'] ?>" data-class="<?= $stu['class'] ?>">
                  <?= htmlspecialchars($stu['name']) ?> (<?= htmlspecialchars($stu['class']) ?>)
                </option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="col-md-4">
            <label class="form-label">Payment Type</label>
            <select name="payment_type" id="paymentType" class="form-select" required onchange="updateAmount()">
              <option value="">-- Select Type --</option>
              <option value="Admission">Admission Fee</option>
              <option value="Monthly">Monthly Fee</option>
            </select>
          </div>

          <div class="col-md-2">
            <label class="form-label">Month</label>
            <select name="month" class="form-select">
              <option value="">--</option>
              <?php foreach (["January","February","March","April","May","June","July","August","September","October","November","December"] as $m): ?>
                <option value="<?= $m ?>"><?= $m ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-2">
            <label class="form-label">Year</label>
            <input type="number" name="year" class="form-control" value="<?= date('Y') ?>" required>
          </div>

          <div class="col-md-4">
            <label class="form-label">Amount (₹)</label>
            <input type="number" step="0.01" name="amount_paid" id="amountField" class="form-control" required>
          </div>

          <div class="col-md-3">
            <button type="submit" class="btn btn-primary w-100">
              <i class="bi bi-check2-circle"></i> Record Payment
            </button>
          </div>
        </div>
      </form>
    </div>

    <!-- 🧾 Payment History -->
    <h4 class="fw-bold mt-4 mb-3"><i class="bi bi-clock-history"></i> Recent Payments</h4>
    <?php
    $payments = $conn->query("
      SELECT p.*, s.name, s.class 
      FROM fees_payment p
      JOIN students s ON p.student_id = s.id
      ORDER BY p.payment_date DESC
      LIMIT 10
    ");
    if ($payments && $payments->num_rows > 0):
    ?>
      <div class="table-responsive">
        <table class="table table-bordered align-middle table-striped">
          <thead class="table-primary text-center">
            <tr>
              <th>ID</th>
              <th>Student</th>
              <th>Class</th>
              <th>Type</th>
              <th>Month</th>
              <th>Year</th>
              <th>Amount (₹)</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($pay = $payments->fetch_assoc()): ?>
              <tr class="text-center">
                <td><?= $pay['id'] ?></td>
                <td><?= htmlspecialchars($pay['name']) ?></td>
                <td><?= htmlspecialchars($pay['class']) ?></td>
                <td><?= htmlspecialchars($pay['payment_type']) ?></td>
                <td><?= htmlspecialchars($pay['month'] ?: '-') ?></td>
                <td><?= htmlspecialchars($pay['year']) ?></td>
                <td><b>₹<?= number_format($pay['amount_paid'], 2) ?></b></td>
                <td><?= date("d M Y", strtotime($pay['payment_date'])) ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="alert alert-info">No payments recorded yet.</div>
    <?php endif; ?>
  </div>
</div>

<script>
const feeData = <?= json_encode($structure) ?>;

function updateAmount() {
  const studentSelect = document.getElementById("studentSelect");
  const paymentType = document.getElementById("paymentType").value;
  const amountField = document.getElementById("amountField");

  const selectedOption = studentSelect.options[studentSelect.selectedIndex];
  const studentClass = selectedOption ? selectedOption.getAttribute("data-class") : null;

  if (studentClass && paymentType && feeData[studentClass]) {
    amountField.value = paymentType === "Admission"
      ? feeData[studentClass].admission_fee
      : feeData[studentClass].monthly_fee;
  } else {
    amountField.value = "";
  }
}
</script>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
