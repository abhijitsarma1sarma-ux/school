<?php
session_start();
include(__DIR__ . "/../connection.php");

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$msg = $error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class = trim($_POST['class']);
    $admission_fee = (float)$_POST['admission_fee'];
    $monthly_fee = (float)$_POST['monthly_fee'];

    if ($class && $admission_fee >= 0 && $monthly_fee >= 0) {
        // Check if class already exists
        $check = $conn->prepare("SELECT id FROM fees_structure WHERE class=?");
        $check->bind_param("s", $class);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE fees_structure SET admission_fee=?, monthly_fee=? WHERE class=?");
            $stmt->bind_param("dds", $admission_fee, $monthly_fee, $class);
            $stmt->execute();
            $msg = "Fee structure updated successfully for Class $class.";
        } else {
            $stmt = $conn->prepare("INSERT INTO fees_structure (class, admission_fee, monthly_fee) VALUES (?, ?, ?)");
            $stmt->bind_param("sdd", $class, $admission_fee, $monthly_fee);
            $stmt->execute();
            $msg = "Fee structure added successfully.";
        }
    } else {
        $error = "Please enter valid data.";
    }
}

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/admin_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-4">
      <?php include(__DIR__ . "/../includes/fee_navbar.php"); ?>
    <h2 class="fw-bold text-primary mb-4"><i class="bi bi-cash-stack"></i> Manage Fee Structure</h2>

    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="card p-4 shadow-sm mb-4">
      <form method="POST">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Class</label>
            <input type="text" name="class" class="form-control" placeholder="e.g. 10A" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Admission Fee (₹)</label>
            <input type="number" name="admission_fee" class="form-control" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Monthly Fee (₹)</label>
            <input type="number" name="monthly_fee" class="form-control" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary mt-3"><i class="bi bi-save"></i> Save Fee Structure</button>
      </form>
    </div>

    <h4 class="fw-bold mt-4 mb-3">Existing Fee Structure</h4>
    <?php
    $res = $conn->query("SELECT * FROM fees_structure ORDER BY class ASC");
    if ($res && $res->num_rows > 0):
    ?>
      <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">
          <thead class="table-primary">
            <tr>
              <th>ID</th>
              <th>Class</th>
              <th>Admission Fee (₹)</th>
              <th>Monthly Fee (₹)</th>
              <th>Last Updated</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $res->fetch_assoc()): ?>
              <tr>
                <td><?= $row['id'] ?></td>
                <td><?= htmlspecialchars($row['class']); ?></td>
                <td><?= number_format($row['admission_fee'], 2); ?></td>
                <td><?= number_format($row['monthly_fee'], 2); ?></td>
                <td><?= htmlspecialchars($row['created_at']); ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="alert alert-info">No fee structures defined yet.</div>
    <?php endif; ?>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
