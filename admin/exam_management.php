<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Allow only admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$msg = $error = "";

// ====================================================
// ✏️ Add / Update Exam
// ====================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_exam'])) {
    $exam_name = trim($_POST['exam_name']);
    $class = trim($_POST['class']);
    $exam_date = $_POST['exam_date'];

    if ($exam_name && $class && $exam_date) {
        if (!empty($_POST['edit_id'])) {
            // Update
            $id = (int)$_POST['edit_id'];
            $stmt = $conn->prepare("UPDATE exams SET exam_name=?, class=?, exam_date=? WHERE id=?");
            $stmt->bind_param("sssi", $exam_name, $class, $exam_date, $id);
            $stmt->execute();
            $msg = "Exam updated successfully!";
        } else {
            // Insert
            $stmt = $conn->prepare("INSERT INTO exams (exam_name, class, exam_date) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $exam_name, $class, $exam_date);
            $stmt->execute();
            $msg = "New exam added successfully!";
        }
    } else {
        $error = "All fields are required!";
    }
}

// ====================================================
// 🗑️ Delete Exam
// ====================================================
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($conn->query("DELETE FROM exams WHERE id=$id")) {
        $msg = "Exam deleted successfully!";
    } else {
        $error = "Failed to delete exam!";
    }
}

// ====================================================
// ✏️ Edit Mode
// ====================================================
$editData = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $result = $conn->query("SELECT * FROM exams WHERE id=$id");
    if ($result->num_rows > 0) {
        $editData = $result->fetch_assoc();
    }
}

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/admin_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-4">

    <h2 class="fw-bold text-primary mb-4">
      <i class="bi bi-calendar-event"></i> Manage Exams
    </h2>

    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <!-- =======================
         🧾 Add / Edit Exam Form
    ======================== -->
    <div class="card p-4 shadow-sm mb-4">
      <h5 class="fw-bold mb-3">
        <?= $editData ? "✏️ Edit Exam" : "➕ Add New Exam" ?>
      </h5>

      <form method="POST" class="row g-3">
        <input type="hidden" name="edit_id" value="<?= $editData['id'] ?? '' ?>">

        <div class="col-md-4">
          <label class="form-label">Exam Name</label>
          <input type="text" name="exam_name" class="form-control" placeholder="e.g. Unit Test"
                 value="<?= htmlspecialchars($editData['exam_name'] ?? '') ?>" required>
        </div>

        <div class="col-md-4">
          <label class="form-label">Class</label>
          <input type="text" name="class" class="form-control" placeholder="e.g. I"
                 value="<?= htmlspecialchars($editData['class'] ?? '') ?>" required>
        </div>

        <div class="col-md-4">
          <label class="form-label">Exam Date</label>
          <input type="date" name="exam_date" class="form-control"
                 value="<?= htmlspecialchars($editData['exam_date'] ?? '') ?>" required>
        </div>

        <div class="col-12 text-end">
          <button type="submit" name="save_exam" class="btn btn-success">
            <i class="bi bi-check2-circle"></i> <?= $editData ? "Update Exam" : "Add Exam" ?>
          </button>
          <?php if ($editData): ?>
            <a href="exam_management.php" class="btn btn-secondary">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <!-- =======================
         📅 Exam List
    ======================== -->
    <div class="card p-3 shadow-sm">
      <h5 class="fw-bold mb-3"><i class="bi bi-table"></i> Existing Exams</h5>
      <div class="table-responsive">
        <table class="table table-bordered table-striped text-center align-middle">
          <thead class="table-primary">
            <tr>
              <th>ID</th>
              <th>Exam Name</th>
              <th>Class</th>
              <th>Exam Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $res = $conn->query("SELECT * FROM exams ORDER BY exam_date DESC, class ASC");
            if ($res && $res->num_rows > 0):
              while ($row = $res->fetch_assoc()):
            ?>
              <tr>
                <td><?= $row['id']; ?></td>
                <td><?= htmlspecialchars($row['exam_name']); ?></td>
                <td><?= htmlspecialchars($row['class']); ?></td>
                <td><?= htmlspecialchars($row['exam_date']); ?></td>
                <td>
                  <a href="exam_management.php?edit=<?= $row['id']; ?>" class="btn btn-warning btn-sm me-1">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <a href="exam_management.php?delete=<?= $row['id']; ?>" class="btn btn-danger btn-sm"
                     onclick="return confirm('Delete this exam?');">
                    <i class="bi bi-trash"></i>
                  </a>
                </td>
              </tr>
            <?php endwhile; else: ?>
              <tr><td colspan="5" class="text-muted">No exams found.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
