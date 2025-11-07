<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Allow only teachers
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../index.php");
    exit();
}

$username = $_SESSION['username'];

// ✅ Fetch teacher info
$teacher_query = $conn->prepare("SELECT * FROM teachers WHERE username = ?");
$teacher_query->bind_param("s", $username);
$teacher_query->execute();
$teacher = $teacher_query->get_result()->fetch_assoc();

$teacher_name = $teacher['name'];
$msg = $error = "";

// ✅ Check if 'teacher' column exists in attendance table
$check_col = $conn->query("SHOW COLUMNS FROM attendance LIKE 'teacher'");
$has_teacher_col = ($check_col && $check_col->num_rows > 0);

// ✅ Save attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    $class = $_POST['class'];
    $date = $_POST['date'];
    $status = $_POST['status']; // student_id => Present/Absent

    if (!$class || !$date) {
        $error = "Please select both class and date!";
    } else {
        // 🧹 Delete existing attendance for that class/date (and teacher if available)
        if ($has_teacher_col) {
            $stmt_delete = $conn->prepare("DELETE FROM attendance WHERE class=? AND date=? AND teacher=?");
            $stmt_delete->bind_param("sss", $class, $date, $teacher_name);
        } else {
            $stmt_delete = $conn->prepare("DELETE FROM attendance WHERE class=? AND date=?");
            $stmt_delete->bind_param("ss", $class, $date);
        }
        $stmt_delete->execute();

        // 🧾 Insert new attendance
        if ($has_teacher_col) {
            $stmt = $conn->prepare("INSERT INTO attendance (student_id, name, class, roll_no, date, status, teacher) VALUES (?, ?, ?, ?, ?, ?, ?)");
        } else {
            $stmt = $conn->prepare("INSERT INTO attendance (student_id, name, class, roll_no, date, status) VALUES (?, ?, ?, ?, ?, ?)");
        }

        foreach ($status as $student_id => $value) {
            $stu = $conn->query("SELECT * FROM students WHERE id=$student_id")->fetch_assoc();
            if ($stu) {
                if ($has_teacher_col) {
                    $stmt->bind_param("issssss", $stu['id'], $stu['name'], $stu['class'], $stu['roll_no'], $date, $value, $teacher_name);
                } else {
                    $stmt->bind_param("isssss", $stu['id'], $stu['name'], $stu['class'], $stu['roll_no'], $date, $value);
                }
                $stmt->execute();
            }
        }
        $msg = "✅ Attendance saved successfully for <b>$class</b> on <b>$date</b>!";
    }
}

// ✅ Get classes
$classes = $conn->query("SELECT DISTINCT class FROM students ORDER BY class ASC");

// ✅ Filter attendance records
$filter_class = $_GET['class'] ?? '';
$filter_date = $_GET['date'] ?? '';

$where = "1"; // base
if ($has_teacher_col) $where .= " AND (teacher='" . $conn->real_escape_string($teacher_name) . "')";
if ($filter_class) $where .= " AND class='" . $conn->real_escape_string($filter_class) . "'";
if ($filter_date) $where .= " AND date='" . $conn->real_escape_string($filter_date) . "'";

$records = $conn->query("SELECT * FROM attendance WHERE $where ORDER BY date DESC, roll_no ASC");

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/teacher_sidebar.php");
?>

<style>
.main-content {
  margin-left: 250px;
  padding: 30px;
  font-family: 'Montserrat', sans-serif;
}
.table th {
  background-color: #0d6efd;
  color: white;
}
</style>

<div class="main-content">
  <h3 class="fw-bold text-primary mb-4"><i class="bi bi-check2-square"></i> Manage Attendance</h3>

  <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

  <!-- 🧾 Mark Attendance -->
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
        <thead>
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
