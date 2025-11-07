<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Only admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$msg = $error = "";

// ✅ Fetch distinct classes
$classes = $conn->query("SELECT DISTINCT class FROM students ORDER BY class ASC");

// ✅ Save attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    $class = $_POST['class'];
    $date = $_POST['date'];
    $status = $_POST['status']; // array of student_id => status

    if (!$class || !$date) {
        $error = "Please select class and date!";
    } else {
        // Delete existing attendance for that class & date to avoid duplicates
        $conn->query("DELETE FROM attendance WHERE class='$class' AND date='$date'");

        $stmt = $conn->prepare("INSERT INTO attendance (student_id, name, class, roll_no, date, status) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($status as $student_id => $value) {
            $stu = $conn->query("SELECT * FROM students WHERE id=$student_id")->fetch_assoc();
            if ($stu) {
                $stmt->bind_param("isssss", $stu['id'], $stu['name'], $stu['class'], $stu['roll_no'], $date, $value);
                $stmt->execute();
            }
        }
        $msg = "Attendance saved successfully for $class on $date!";
    }
}

// ✅ Filter attendance view
$filter_class = $_GET['class'] ?? '';
$filter_date = $_GET['date'] ?? '';

$where = "1";
if ($filter_class) $where .= " AND class='" . $conn->real_escape_string($filter_class) . "'";
if ($filter_date) $where .= " AND date='" . $conn->real_escape_string($filter_date) . "'";

$records = $conn->query("SELECT * FROM attendance WHERE $where ORDER BY date DESC, class, roll_no ASC");

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/admin_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-4">
    <h2 class="fw-bold text-primary mb-4"><i class="bi bi-person-check"></i> Manage Attendance</h2>

    <a href="attendance_report.php" class="btn btn-outline-primary mb-3">
  <i class="bi bi-bar-chart-line"></i> View Monthly Report
</a>


    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <!-- 🧾 Attendance Form -->
    <div class="card p-4 shadow-sm mb-4">
      <h5 class="fw-bold mb-3">📅 Mark Attendance</h5>

      <form method="POST">
        <div class="row g-3 align-items-end">
          <div class="col-md-4">
            <label class="form-label">Select Class</label>
            <select name="class" id="classSelect" class="form-select" required onchange="loadStudents()">
              <option value="">-- Select Class --</option>
              <?php while ($cls = $classes->fetch_assoc()): ?>
                <option value="<?= $cls['class']; ?>"><?= $cls['class']; ?></option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="col-md-4">
            <label class="form-label">Select Date</label>
            <input type="date" name="date" id="attendanceDate" class="form-control" value="<?= date('Y-m-d') ?>" required>
          </div>

          <div class="col-md-4">
            <button type="button" class="btn btn-primary w-100" onclick="loadStudents()">
              <i class="bi bi-search"></i> Load Students
            </button>
          </div>
        </div>

        <div id="studentList" class="mt-4"></div>

        <button type="submit" name="save_attendance" class="btn btn-success w-100 mt-3">
          <i class="bi bi-check2-circle"></i> Save Attendance
        </button>
      </form>
    </div>

    <!-- 📊 Attendance Records -->
    <div class="card p-4 shadow-sm">
      <h5 class="fw-bold mb-3"><i class="bi bi-table"></i> Attendance Records</h5>

      <form method="GET" class="row g-3 align-items-end mb-3">
        <div class="col-md-4">
          <label class="form-label">Filter by Class</label>
          <select name="class" class="form-select">
            <option value="">All Classes</option>
            <?php
            $clsRes = $conn->query("SELECT DISTINCT class FROM students ORDER BY class ASC");
            while ($cls = $clsRes->fetch_assoc()):
            ?>
              <option value="<?= $cls['class']; ?>" <?= ($filter_class == $cls['class']) ? 'selected' : ''; ?>><?= $cls['class']; ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Filter by Date</label>
          <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($filter_date); ?>">
        </div>
        <div class="col-md-4 d-flex">
          <button type="submit" class="btn btn-primary w-100 me-2">Apply</button>
          <a href="manage_attendance.php" class="btn btn-secondary w-100">Reset</a>
        </div>
      </form>

      <div class="table-responsive">
        <table class="table table-bordered table-striped text-center align-middle">
          <thead class="table-primary">
            <tr>
              <th>Date</th>
              <th>Student</th>
              <th>Class</th>
              <th>Roll No</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($records && $records->num_rows > 0): ?>
              <?php while ($r = $records->fetch_assoc()): ?>
                <tr>
                  <td><?= htmlspecialchars($r['date']); ?></td>
                  <td><?= htmlspecialchars($r['name']); ?></td>
                  <td><?= htmlspecialchars($r['class']); ?></td>
                  <td><?= htmlspecialchars($r['roll_no']); ?></td>
                  <td>
                    <span class="badge bg-<?= $r['status'] == 'Present' ? 'success' : 'danger'; ?>">
                      <?= htmlspecialchars($r['status']); ?>
                    </span>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr><td colspan="5" class="text-muted">No attendance records found.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
function loadStudents() {
  const className = document.getElementById("classSelect").value;
  const container = document.getElementById("studentList");

  if (!className) {
    container.innerHTML = '<div class="alert alert-warning">Please select a class first.</div>';
    return;
  }

  fetch('../admin/load_students.php?class=' + encodeURIComponent(className))
    .then(res => res.json())
    .then(data => {
      if (!data.length) {
        container.innerHTML = '<div class="alert alert-info">No students found for this class.</div>';
        return;
      }

      let html = `
        <table class="table table-bordered text-center align-middle">
          <thead class="table-light">
            <tr>
              <th>Roll No</th>
              <th>Name</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
      `;
      data.forEach(stu => {
        html += `
          <tr>
            <td>${stu.roll_no}</td>
            <td>${stu.name}</td>
            <td>
              <select name="status[${stu.id}]" class="form-select form-select-sm">
                <option value="Present">Present</option>
                <option value="Absent">Absent</option>
              </select>
            </td>
          </tr>`;
      });
      html += "</tbody></table>";
      container.innerHTML = html;
    })
    .catch(err => {
      console.error(err);
      container.innerHTML = '<div class="alert alert-danger">Error loading students.</div>';
    });
}
</script>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
