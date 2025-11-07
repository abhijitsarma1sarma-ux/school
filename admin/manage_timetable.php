<?php
session_start();
include(__DIR__ . "/../connection.php");

// Security check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$msg = $error = "";

// -------------------------------
// ✏️ Add / Update Timetable
// -------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_timetable'])) {
    $class = $conn->real_escape_string($_POST['class']);
    $day = $conn->real_escape_string($_POST['day']);
    $periods = [];
    for ($i = 1; $i <= 6; $i++) {
        $periods[$i] = $conn->real_escape_string($_POST["period$i"]);
    }

    if (isset($_POST['edit_id']) && $_POST['edit_id'] != "") {
        // Update existing timetable
        $id = (int)$_POST['edit_id'];
        $sql = "UPDATE timetable SET 
                class='$class', day='$day',
                period1='{$periods[1]}', period2='{$periods[2]}', period3='{$periods[3]}',
                period4='{$periods[4]}', period5='{$periods[5]}', period6='{$periods[6]}'
                WHERE id=$id";
        if ($conn->query($sql)) $msg = "Timetable updated successfully!";
        else $error = "Database error: " . $conn->error;
    } else {
        // Insert new timetable
        $sql = "INSERT INTO timetable (class, day, period1, period2, period3, period4, period5, period6)
                VALUES ('$class', '$day', '{$periods[1]}', '{$periods[2]}', '{$periods[3]}',
                        '{$periods[4]}', '{$periods[5]}', '{$periods[6]}')";
        if ($conn->query($sql)) $msg = "New timetable added successfully!";
        else $error = "Database error: " . $conn->error;
    }
}

// -------------------------------
// 🗑️ Delete Timetable
// -------------------------------
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($conn->query("DELETE FROM timetable WHERE id=$id")) {
        $msg = "Timetable deleted successfully.";
    } else {
        $error = "Failed to delete record: " . $conn->error;
    }
}

// -------------------------------
// ✏️ Edit Timetable (Fetch Data)
// -------------------------------
$editData = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $result = $conn->query("SELECT * FROM timetable WHERE id=$edit_id");
    if ($result && $result->num_rows > 0) {
        $editData = $result->fetch_assoc();
    }
}

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/admin_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-4">
    <h2 class="fw-bold text-primary mb-4"><i class="bi bi-calendar-week"></i> Manage Timetable</h2>

    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <!-- 🧾 Add / Edit Timetable -->
    <div class="card p-4 shadow-sm mb-4">
      <h5 class="fw-bold mb-3">
        <i class="bi bi-pencil-square"></i>
        <?= $editData ? "Edit Timetable (ID: {$editData['id']})" : "Add New Timetable" ?>
      </h5>

      <form method="POST" class="row g-3">
        <input type="hidden" name="edit_id" value="<?= $editData['id'] ?? '' ?>">
        <div class="col-md-4">
          <label class="form-label">Class</label>
          <input type="text" name="class" class="form-control" placeholder="e.g. 10A"
                 value="<?= htmlspecialchars($editData['class'] ?? '') ?>" required>
        </div>

        <div class="col-md-4">
          <label class="form-label">Day</label>
          <select name="day" class="form-select" required>
            <option value="">Select Day</option>
            <?php
              $days = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday"];
              foreach ($days as $d) {
                  $selected = ($editData && $editData['day'] == $d) ? 'selected' : '';
                  echo "<option value='$d' $selected>$d</option>";
              }
            ?>
          </select>
        </div>

        <?php for ($i=1; $i<=6; $i++): ?>
          <div class="col-md-4">
            <label class="form-label">Period <?= $i ?></label>
            <input type="text" name="period<?= $i ?>" class="form-control"
                   value="<?= htmlspecialchars($editData['period'.$i] ?? '') ?>"
                   placeholder="Subject / Teacher">
          </div>
        <?php endfor; ?>

        <div class="col-12 text-end">
          <button type="submit" name="save_timetable" class="btn btn-success">
            <i class="bi bi-check2-circle"></i> <?= $editData ? "Update Timetable" : "Save Timetable" ?>
          </button>
          <?php if ($editData): ?>
            <a href="manage_timetable.php" class="btn btn-secondary">Cancel Edit</a>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <!-- 📅 Timetable List -->
    <div class="card shadow-sm p-3">
      <h5 class="fw-bold mb-3"><i class="bi bi-table"></i> Existing Timetables</h5>
      <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle text-center">
          <thead class="table-primary">
            <tr>
              <th>ID</th>
              <th>Class</th>
              <th>Day</th>
              <th>Period 1</th>
              <th>Period 2</th>
              <th>Period 3</th>
              <th>Period 4</th>
              <th>Period 5</th>
              <th>Period 6</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php
              $result = $conn->query("SELECT * FROM timetable ORDER BY class, FIELD(day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday')");
              if ($result && $result->num_rows > 0):
                while ($row = $result->fetch_assoc()):
            ?>
              <tr>
                <td><?= $row['id']; ?></td>
                <td><?= htmlspecialchars($row['class']); ?></td>
                <td><?= htmlspecialchars($row['day']); ?></td>
                <td><?= htmlspecialchars($row['period1']); ?></td>
                <td><?= htmlspecialchars($row['period2']); ?></td>
                <td><?= htmlspecialchars($row['period3']); ?></td>
                <td><?= htmlspecialchars($row['period4']); ?></td>
                <td><?= htmlspecialchars($row['period5']); ?></td>
                <td><?= htmlspecialchars($row['period6']); ?></td>
                <td>
                  <a href="manage_timetable.php?edit=<?= $row['id']; ?>" class="btn btn-sm btn-warning me-1">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <a href="manage_timetable.php?delete=<?= $row['id']; ?>" class="btn btn-sm btn-danger"
                     onclick="return confirm('Are you sure you want to delete this timetable?');">
                    <i class="bi bi-trash"></i>
                  </a>
                </td>
              </tr>
            <?php endwhile; else: ?>
              <tr><td colspan="10" class="text-center text-muted">No timetables found.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
