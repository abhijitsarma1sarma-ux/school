<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Allow only admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$msg = $error = "";

// ✅ Fetch exams and classes
$exams = $conn->query("SELECT * FROM exams ORDER BY exam_name ASC");
$classes = $conn->query("SELECT DISTINCT class FROM students ORDER BY class ASC");

// ✅ Save results (multiple subjects)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_results'])) {
    $student_id = $_POST['student_id'];
    $exam_id = $_POST['exam_id'];
    $subjects = $_POST['subject'];
    $marks = $_POST['marks_obtained'];
    $totals = $_POST['total_marks'];

    $student = $conn->query("SELECT * FROM students WHERE id=$student_id")->fetch_assoc();
    $exam = $conn->query("SELECT * FROM exams WHERE id=$exam_id")->fetch_assoc();

    if ($student && $exam) {
        $stmt = $conn->prepare("INSERT INTO results (student_name, class, roll_no, exam_name, subject, marks_obtained, total_marks) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($subjects as $i => $sub) {
            if (!empty($sub) && $marks[$i] !== "" && $totals[$i] !== "") {
                $stmt->bind_param("ssssssd", $student['name'], $student['class'], $student['roll_no'], $exam['exam_name'], $sub, $marks[$i], $totals[$i]);
                $stmt->execute();
            }
        }
        $msg = "All subject marks saved successfully!";
    } else {
        $error = "Please fill all fields correctly!";
    }
}

// ✅ Delete record
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM results WHERE id=$id");
    $msg = "Result deleted successfully.";
}

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/admin_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-4">
    <h2 class="fw-bold text-primary mb-4"><i class="bi bi-bar-chart"></i> Manage Exam Results</h2>

    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <!-- 🧾 Add Results Form -->
    <div class="card p-4 shadow-sm mb-4">
      <h5 class="fw-bold mb-3">➕ Add Student Marks (Auto Subjects)</h5>

      <form method="POST" id="resultForm">
        <div class="row g-3 align-items-end">
          <!-- Select Class -->
          <div class="col-md-3">
            <label class="form-label">Select Class</label>
            <select id="classSelect" class="form-select" required>
              <option value="">-- Select Class --</option>
              <?php while ($cls = $classes->fetch_assoc()): ?>
                <option value="<?= htmlspecialchars($cls['class']); ?>">
                  <?= htmlspecialchars($cls['class']); ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>

          <!-- Select Student -->
          <div class="col-md-4">
            <label class="form-label">Select Student</label>
            <select name="student_id" id="studentSelect" class="form-select" required>
              <option value="">-- Choose Student --</option>
            </select>
          </div>

          <!-- Select Exam -->
          <div class="col-md-4">
            <label class="form-label">Select Exam</label>
            <select name="exam_id" id="examSelect" class="form-select" required>
              <option value="">-- Select Exam --</option>
              <?php while ($exam = $exams->fetch_assoc()): ?>
                <option value="<?= $exam['id']; ?>" data-class="<?= htmlspecialchars($exam['class']); ?>">
                  <?= htmlspecialchars($exam['exam_name']); ?> (<?= htmlspecialchars($exam['class']); ?>)
                </option>
              <?php endwhile; ?>
            </select>
          </div>
        </div>

        <hr>
        <div id="subjectContainer"></div>

        <button type="submit" name="save_results" class="btn btn-success w-100 mt-3">
          <i class="bi bi-check2-circle"></i> Save All Marks
        </button>
      </form>
    </div>

    <!-- 📋 Filters -->
    <div class="card p-3 shadow-sm mb-4 bg-light">
      <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-3">
          <label class="form-label fw-semibold">Filter by Class</label>
          <select name="class" class="form-select">
            <option value="">All Classes</option>
            <?php
            $clsRes = $conn->query("SELECT DISTINCT class FROM students ORDER BY class ASC");
            while ($cls = $clsRes->fetch_assoc()):
            ?>
              <option value="<?= $cls['class']; ?>" <?= ($_GET['class'] ?? '') === $cls['class'] ? 'selected' : ''; ?>>
                <?= $cls['class']; ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label fw-semibold">Filter by Exam</label>
          <select name="exam" class="form-select">
            <option value="">All Exams</option>
            <?php
            $examRes = $conn->query("SELECT DISTINCT exam_name FROM results ORDER BY exam_name ASC");
            while ($ex = $examRes->fetch_assoc()):
            ?>
              <option value="<?= $ex['exam_name']; ?>" <?= ($_GET['exam'] ?? '') === $ex['exam_name'] ? 'selected' : ''; ?>>
                <?= $ex['exam_name']; ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label fw-semibold">Search Student</label>
          <input type="text" name="search" class="form-control" placeholder="Enter name or roll no" value="<?= htmlspecialchars($_GET['search'] ?? ''); ?>">
        </div>

        <div class="col-md-3 d-flex">
          <button type="submit" class="btn btn-primary w-100 me-2">
            <i class="bi bi-search"></i> Apply
          </button>
          <a href="manage_results.php" class="btn btn-secondary w-100">
            <i class="bi bi-arrow-clockwise"></i> Reset
          </a>
        </div>
      </form>
    </div>

    <!-- 📋 Results Table -->
    <div class="card p-3 shadow-sm">
      <h5 class="fw-bold mb-3"><i class="bi bi-table"></i> All Results</h5>

      <?php
      $where = "1";
      if (!empty($_GET['class'])) {
        $cls = $conn->real_escape_string($_GET['class']);
        $where .= " AND class='$cls'";
      }
      if (!empty($_GET['exam'])) {
        $exam = $conn->real_escape_string($_GET['exam']);
        $where .= " AND exam_name='$exam'";
      }
      if (!empty($_GET['search'])) {
        $search = $conn->real_escape_string($_GET['search']);
        $where .= " AND (student_name LIKE '%$search%' OR roll_no LIKE '%$search%')";
      }

      $res = $conn->query("SELECT * FROM results WHERE $where ORDER BY exam_name, class, student_name");
      ?>

      <div class="table-responsive">
        <table class="table table-bordered table-striped text-center align-middle">
          <thead class="table-primary">
            <tr>
              <th>ID</th>
              <th>Student</th>
              <th>Class</th>
              <th>Exam</th>
              <th>Subject</th>
              <th>Marks</th>
              <th>Total</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($res && $res->num_rows > 0): ?>
              <?php while ($row = $res->fetch_assoc()): ?>
                <tr>
                  <td><?= $row['id']; ?></td>
                  <td><?= htmlspecialchars($row['student_name']); ?></td>
                  <td><?= htmlspecialchars($row['class']); ?></td>
                  <td><?= htmlspecialchars($row['exam_name']); ?></td>
                  <td><?= htmlspecialchars($row['subject']); ?></td>
                  <td><?= htmlspecialchars($row['marks_obtained']); ?></td>
                  <td><?= htmlspecialchars($row['total_marks']); ?></td>
                  <td>
                    <a href="edit_result.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-warning">
                      <i class="bi bi-pencil"></i>
                    </a>
                    <a href="?delete=<?= $row['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this result?');">
                      <i class="bi bi-trash"></i>
                    </a>
                    <a href="view_result_report.php?student_name=<?= urlencode($row['student_name']); ?>&class=<?= urlencode($row['class']); ?>&exam_name=<?= urlencode($row['exam_name']); ?>" 
                        class="btn btn-sm btn-info" target="_blank" title="View Marksheet">
                        <i class="bi bi-file-earmark-text"></i>
                    </a>

                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr><td colspan="8" class="text-muted">No results available.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script src="/school/assets/js/manage_results.js"></script>
<?php include(__DIR__ . "/../includes/footer.php"); ?>
