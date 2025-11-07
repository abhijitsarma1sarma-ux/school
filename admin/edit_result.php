<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Allow only admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// ✅ Get result ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: manage_results.php?error=Invalid result ID");
    exit();
}

// ✅ Fetch result
$result = $conn->query("SELECT * FROM results WHERE id = $id")->fetch_assoc();
if (!$result) {
    header("Location: manage_results.php?error=Result not found");
    exit();
}

$msg = $error = "";

// ✅ Update result
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $marks = $_POST['marks_obtained'];
    $total = $_POST['total_marks'];

    if (is_numeric($marks) && is_numeric($total) && $total > 0) {
        $stmt = $conn->prepare("UPDATE results SET marks_obtained=?, total_marks=? WHERE id=?");
        $stmt->bind_param("ddi", $marks, $total, $id);
        if ($stmt->execute()) {
            header("Location: manage_results.php?msg=Result updated successfully");
            exit();
        } else {
            $error = "Database error: " . $conn->error;
        }
    } else {
        $error = "Invalid marks entered.";
    }
}

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/admin_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-5">
    <h2 class="fw-bold text-primary mb-4"><i class="bi bi-pencil-square"></i> Edit Result</h2>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="card p-4 shadow-sm">
      <div class="row mb-3">
        <div class="col-md-6">
          <label class="form-label fw-semibold">Student Name</label>
          <input type="text" class="form-control" value="<?= htmlspecialchars($result['student_name']) ?>" readonly>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Class</label>
          <input type="text" class="form-control" value="<?= htmlspecialchars($result['class']) ?>" readonly>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Exam</label>
          <input type="text" class="form-control" value="<?= htmlspecialchars($result['exam_name']) ?>" readonly>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-6">
          <label class="form-label fw-semibold">Subject</label>
          <input type="text" class="form-control" value="<?= htmlspecialchars($result['subject']) ?>" readonly>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Marks Obtained</label>
          <input type="number" name="marks_obtained" step="0.01" value="<?= htmlspecialchars($result['marks_obtained']) ?>" class="form-control" required>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold">Total Marks</label>
          <input type="number" name="total_marks" step="0.01" value="<?= htmlspecialchars($result['total_marks']) ?>" class="form-control" required>
        </div>
      </div>

      <div class="d-flex justify-content-between mt-4">
        <a href="manage_results.php" class="btn btn-secondary">
          <i class="bi bi-arrow-left"></i> Back
        </a>
        <button type="submit" class="btn btn-success">
          <i class="bi bi-save"></i> Update Result
        </button>
      </div>
    </form>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
