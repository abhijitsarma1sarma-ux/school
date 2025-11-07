<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Allow only teachers
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../index.php");
    exit();
}

$username = $_SESSION['username'];

// ✅ Get teacher info
$teacher = $conn->query("SELECT * FROM teachers WHERE username='$username'")->fetch_assoc();
$teacher_name = $teacher['name'];

$msg = $error = "";

// ✅ Fetch Exams and Classes
$exams = $conn->query("SELECT * FROM exams ORDER BY exam_name ASC");
$classes = $conn->query("SELECT DISTINCT class FROM students ORDER BY class ASC");

// ✅ Save Results
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_results'])) {
    $student_id = $_POST['student_id'];
    $exam_id = $_POST['exam_id'];
    $subjects = $_POST['subject'];
    $marks = $_POST['marks_obtained'];
    $totals = $_POST['total_marks'];

    $student = $conn->query("SELECT * FROM students WHERE id=$student_id")->fetch_assoc();
    $exam = $conn->query("SELECT * FROM exams WHERE id=$exam_id")->fetch_assoc();

    $student_name = $student['name'];
    $class = $student['class'];
    $roll_no = $student['roll_no'];
    $exam_name = $exam['exam_name'];

    if ($exam_name && !empty($subjects)) {
        $stmt = $conn->prepare("INSERT INTO results (student_name, class, roll_no, exam_name, subject, marks_obtained, total_marks, teacher_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($subjects as $i => $sub) {
            if (!empty($sub) && $marks[$i] !== "" && $totals[$i] !== "") {
                $stmt->bind_param("sssssdss", $student_name, $class, $roll_no, $exam_name, $sub, $marks[$i], $totals[$i], $teacher_name);
                $stmt->execute();
            }
        }
        $msg = "Results successfully recorded for $student_name.";
    } else {
        $error = "Please fill all required fields.";
    }
}

// ✅ Delete Record
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM results WHERE id=$id");
    $msg = "Result deleted successfully.";
}

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/teacher_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-4">
    <h2 class="fw-bold text-primary mb-4"><i class="bi bi-bar-chart"></i> Manage Results</h2>

    <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

    <!-- 🧾 Add Results Form -->
    <div class="card p-4 shadow-sm mb-4">
      <h5 class="fw-bold mb-3">➕ Add Student Marks</h5>

      <form method="POST" id="resultForm">
        <div class="row g-3 align-items-end">
          <div class="col-md-3">
            <label class="form-label">Class</label>
            <select id="classSelect" class="form-select" required>
              <option value="">-- Select Class --</option>
              <?php while ($cls = $classes->fetch_assoc()): ?>
                <option value="<?= htmlspecialchars($cls['class']); ?>"><?= htmlspecialchars($cls['class']); ?></option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="col-md-4">
            <label class="form-label">Student</label>
            <select name="student_id" id="studentSelect" class="form-select" required>
              <option value="">-- Choose Student --</option>
            </select>
          </div>

          <div class="col-md-4">
            <label class="form-label">Exam</label>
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

        <!-- Subjects auto-load here -->
        <div id="subjectContainer"></div>

        <button type="submit" name="save_results" class="btn btn-success w-100 mt-3">
          <i class="bi bi-check2-circle"></i> Save Results
        </button>
      </form>
    </div>

    <!-- 📋 Results Table -->
    <div class="card p-3 shadow-sm">
      <h5 class="fw-bold mb-3"><i class="bi bi-table"></i> Results Entered</h5>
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
              <th>Teacher</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $res = $conn->query("SELECT * FROM results WHERE teacher_name='$teacher_name' ORDER BY exam_name, class, student_name");
            if ($res && $res->num_rows > 0):
              while ($row = $res->fetch_assoc()):
            ?>
              <tr>
                <td><?= $row['id']; ?></td>
                <td><?= htmlspecialchars($row['student_name']); ?></td>
                <td><?= htmlspecialchars($row['class']); ?></td>
                <td><?= htmlspecialchars($row['exam_name']); ?></td>
                <td><?= htmlspecialchars($row['subject']); ?></td>
                <td><?= htmlspecialchars($row['marks_obtained']); ?></td>
                <td><?= htmlspecialchars($row['total_marks']); ?></td>
                <td><?= htmlspecialchars($row['teacher_name']); ?></td>
                <td>
                  <a href="?delete=<?= $row['id']; ?>" class="btn btn-sm btn-danger"
                     onclick="return confirm('Delete this record?');"><i class="bi bi-trash"></i></a>
                </td>
              </tr>
            <?php endwhile; else: ?>
              <tr><td colspan="9" class="text-muted">No results entered yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
// 🧠 Load students dynamically
document.addEventListener('DOMContentLoaded', function() {
  const classSelect = document.getElementById('classSelect');
  const studentSelect = document.getElementById('studentSelect');
  const examSelect = document.getElementById('examSelect');
  const subjectContainer = document.getElementById('subjectContainer');

  classSelect.addEventListener('change', () => {
    const cls = classSelect.value;
    if (!cls) return;
    studentSelect.innerHTML = '<option>Loading...</option>';
    fetch('../admin/load_students.php?class=' + encodeURIComponent(cls))
      .then(res => res.json())
      .then(data => {
        studentSelect.innerHTML = '<option value="">-- Choose Student --</option>';
        data.forEach(stu => {
          const opt = document.createElement('option');
          opt.value = stu.id;
          opt.textContent = `${stu.name} (Roll: ${stu.roll_no})`;
          studentSelect.appendChild(opt);
        });
      });
  });

  examSelect.addEventListener('change', () => {
    const examId = examSelect.value;
    if (!examId) return;
    subjectContainer.innerHTML = '<p class="text-center text-muted">Loading subjects...</p>';
    fetch('../admin/load_exam_subjects.php?exam_id=' + encodeURIComponent(examId))
      .then(res => res.json())
      .then(data => {
        if (!data.length) {
          subjectContainer.innerHTML = '<div class="alert alert-warning text-center">No subjects found.</div>';
          return;
        }
        let html = '';
        data.forEach(sub => {
          html += `
            <div class="row g-3 align-items-end mb-3">
              <div class="col-md-4">
                <label class="form-label">Subject</label>
                <input type="text" name="subject[]" value="${sub.subject_name}" class="form-control" readonly>
              </div>
              <div class="col-md-3">
                <label class="form-label">Marks</label>
                <input type="number" step="0.01" name="marks_obtained[]" class="form-control" required>
              </div>
              <div class="col-md-3">
                <label class="form-label">Total Marks</label>
                <input type="number" step="0.01" name="total_marks[]" class="form-control" required>
              </div>
            </div>`;
        });
        subjectContainer.innerHTML = html;
      });
  });
});
</script>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
