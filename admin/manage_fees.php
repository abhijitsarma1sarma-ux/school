<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include(__DIR__ . "/../connection.php");

// Only allow admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// Messages
$msg = $_GET['msg'] ?? '';
$error = $_GET['error'] ?? '';

// =========================
// 🔍 FILTER LOGIC
// =========================
$class_filter = $_GET['class'] ?? '';
$status_filter = $_GET['fee_status'] ?? '';
$search = $_GET['search'] ?? '';

$sql = "SELECT * FROM students WHERE 1";

if ($class_filter !== '') {
    $sql .= " AND class = '" . $conn->real_escape_string($class_filter) . "'";
}

if ($status_filter !== '') {
    $sql .= " AND fee_status = '" . $conn->real_escape_string($status_filter) . "'";
}

if ($search !== '') {
    $searchTerm = "%" . $conn->real_escape_string($search) . "%";
    $sql .= " AND (name LIKE '$searchTerm' OR roll_no LIKE '$searchTerm')";
}

$sql .= " ORDER BY class, roll_no ASC";
$result = $conn->query($sql);

// =========================
// 📊 FEE SUMMARY COUNTS
// =========================
$total = $conn->query("SELECT COUNT(*) AS total FROM students")->fetch_assoc()['total'] ?? 0;
$paid = $conn->query("SELECT COUNT(*) AS paid FROM students WHERE fee_status='Paid'")->fetch_assoc()['paid'] ?? 0;
$pending = $conn->query("SELECT COUNT(*) AS pending FROM students WHERE fee_status='Pending'")->fetch_assoc()['pending'] ?? 0;
$unpaid = $conn->query("SELECT COUNT(*) AS unpaid FROM students WHERE fee_status='Unpaid'")->fetch_assoc()['unpaid'] ?? 0;

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/admin_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-4">
  <!-- 💰 Quick Fee Navigation Toolbar -->
<div class="card p-3 shadow-sm mb-4 bg-light border-0">
  <div class="d-flex flex-wrap justify-content-center gap-2 text-center">

    <!-- Current page highlighted -->
    <button class="btn btn-primary active" disabled>
      🧾 Manage Fees
    </button>

    <a href="manage_fees_master.php" class="btn btn-outline-success">
      💰 Manage Master Fee
    </a>

    <a href="record_fee_payment.php" class="btn btn-outline-secondary">
      ✍️ Record Fee Payment
    </a>

    <a href="fee_report.php" class="btn btn-outline-info">
      📈 Fee Report & Summary
    </a>

  </div>
</div>




    <!-- ✅ Summary Cards -->
    <div class="row g-3 mb-4">
      <div class="col-md-3">
        <div class="card text-center p-3 shadow-sm border-0 bg-primary text-white">
          <h6>Total Students</h6>
          <h3><?= $total ?></h3>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center p-3 shadow-sm border-0 bg-success text-white">
          <h6>Paid</h6>
          <h3><?= $paid ?></h3>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center p-3 shadow-sm border-0 bg-warning text-dark">
          <h6>Pending</h6>
          <h3><?= $pending ?></h3>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center p-3 shadow-sm border-0 bg-danger text-white">
          <h6>Unpaid</h6>
          <h3><?= $unpaid ?></h3>
        </div>
      </div>
    </div>

    <!-- ✅ Messages -->
    <?php if ($msg): ?>
      <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
    <?php elseif ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- ✅ Filter Form -->
    <form method="GET" class="row g-3 align-items-end mb-4 bg-light p-3 rounded shadow-sm">
      <div class="col-md-3">
        <label class="form-label fw-semibold">Filter by Class</label>
        <input type="text" name="class" class="form-control" placeholder="e.g. 10A" value="<?= htmlspecialchars($class_filter); ?>">
      </div>

      <div class="col-md-3">
        <label class="form-label fw-semibold">Filter by Fee Status</label>
        <select name="fee_status" class="form-select">
          <option value="">All</option>
          <option value="Paid" <?= $status_filter === 'Paid' ? 'selected' : ''; ?>>Paid</option>
          <option value="Pending" <?= $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
          <option value="Unpaid" <?= $status_filter === 'Unpaid' ? 'selected' : ''; ?>>Unpaid</option>
        </select>
      </div>

      <div class="col-md-3">
        <label class="form-label fw-semibold">Search Name / Roll No</label>
        <input type="text" name="search" class="form-control" placeholder="Enter keyword" value="<?= htmlspecialchars($search); ?>">
      </div>

      <div class="col-md-3">
        <button type="submit" class="btn btn-primary w-100">
          <i class="bi bi-search"></i> Apply Filter
        </button>
      </div>
    </form>

    <!-- ✅ Fee Table -->
    <?php if ($result && $result->num_rows > 0): ?>
      <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle shadow-sm">
          <thead class="table-primary text-center">
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th>Class</th>
              <th>Roll No</th>
              <th>Fee Status</th>
              <th>Admin Remark</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
              <tr class="text-center">
                <td><?= $row['id'] ?></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['class']) ?></td>
                <td><?= htmlspecialchars($row['roll_no']) ?></td>

                <?php
                  $status = $row['fee_status'] ?? 'Unpaid';
                  $badge = ($status == 'Paid') ? 'success' : (($status == 'Pending') ? 'warning' : 'danger');
                ?>
                <td><span class="badge bg-<?= $badge ?>"><?= htmlspecialchars($status) ?></span></td>
                <td><?= htmlspecialchars($row['fee_receipt'] ?? 'Not Submitted'); ?></td>

                <td>
                  <form action="update_fee_status.php" method="POST" class="d-flex justify-content-center align-items-center">
                    <input type="hidden" name="id" value="<?= $row['id']; ?>">
                    <select name="fee_status" class="form-select form-select-sm me-2" required>
                      <option value="Paid" <?= $row['fee_status'] == 'Paid' ? 'selected' : ''; ?>>Paid</option>
                      <option value="Pending" <?= $row['fee_status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                      <option value="Unpaid" <?= $row['fee_status'] == 'Unpaid' ? 'selected' : ''; ?>>Unpaid</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary">
                      <i class="bi bi-check2-circle"></i> Update
                    </button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="alert alert-info text-center mt-4">
        No student records found for your search or filters.
      </div>
    <?php endif; ?>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
