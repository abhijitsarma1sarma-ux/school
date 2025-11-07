<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Allow only Admin users
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// =========================
// 📊 FETCH REAL DATA
// =========================

// Total Students
$total_students = $conn->query("SELECT COUNT(*) AS total FROM students")->fetch_assoc()['total'] ?? 0;

// Total Teachers
$total_teachers = $conn->query("SELECT COUNT(*) AS total FROM teachers")->fetch_assoc()['total'] ?? 0;

// Fees Collected
$fees_collected = $conn->query("SELECT SUM(amount_paid) AS total FROM fees_payment")->fetch_assoc()['total'] ?? 0;

// Pending Approvals (Pending or Unpaid students)
$pending_approvals = $conn->query("SELECT COUNT(*) AS total FROM students WHERE fee_status IN ('Pending', 'Unpaid')")->fetch_assoc()['total'] ?? 0;

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/admin_sidebar.php");
?>

<!-- ✅ Main Content -->
<div class="main-content">
  <div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h3>👨‍💼 Welcome, <?= htmlspecialchars($_SESSION['name']); ?></h3>
      <span class="text-muted">Role: <?= ucfirst($_SESSION['role']); ?></span>
    </div>

    <!-- 📊 Dashboard Summary Cards -->
    <div class="row g-4">
      <!-- 🧑‍🎓 Total Students -->
      <div class="col-md-3">
        <div class="card p-3 text-center bg-primary text-white shadow-sm border-0 rounded-3">
          <h5>Total Students</h5>
          <h2><i class="bi bi-people-fill"></i></h2>
          <p class="fs-4 fw-bold"><?= number_format($total_students); ?></p>
        </div>
      </div>

      <!-- 👩‍🏫 Total Teachers -->
      <div class="col-md-3">
        <div class="card p-3 text-center bg-success text-white shadow-sm border-0 rounded-3">
          <h5>Total Teachers</h5>
          <h2><i class="bi bi-person-workspace"></i></h2>
          <p class="fs-4 fw-bold"><?= number_format($total_teachers); ?></p>
        </div>
      </div>

      <!-- 💰 Fees Collected -->
      <div class="col-md-3">
        <div class="card p-3 text-center bg-warning text-white shadow-sm border-0 rounded-3">
          <h5>Fees Collected</h5>
          <h2><i class="bi bi-cash-coin"></i></h2>
          <p class="fs-4 fw-bold">₹<?= number_format($fees_collected, 2); ?></p>
        </div>
      </div>

      <!-- ⏳ Pending Approvals -->
      <div class="col-md-3">
        <div class="card p-3 text-center bg-danger text-white shadow-sm border-0 rounded-3">
          <h5>Pending Approvals</h5>
          <h2><i class="bi bi-hourglass-split"></i></h2>
          <p class="fs-4 fw-bold"><?= number_format($pending_approvals); ?></p>
        </div>
      </div>
    </div>

    <!-- 📰 Today's Overview -->
    <div class="card p-4 shadow-sm border-0 mt-5">
      <h4 class="mb-3 text-primary"><i class="bi bi-calendar-event"></i> Today's Overview</h4>
      <p>📅 <b>Date:</b> <?= date('l, F j, Y'); ?></p>
      <ul class="mt-3">
        <li>🎓 <b><?= $total_students ?></b> students are currently enrolled.</li>
        <li>👩‍🏫 <b><?= $total_teachers ?></b> teachers are managing classes.</li>
        <li>💰 Total fees collected so far: <b>₹<?= number_format($fees_collected, 2); ?></b></li>
        <li>⏳ <b><?= $pending_approvals ?></b> students have pending fee approvals.</li>
      </ul>
    </div>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
