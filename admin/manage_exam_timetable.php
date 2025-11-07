<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Allow only admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$msg = $error = "";

// ✅ Fetch all exams
$exams = $conn->query("SELECT * FROM exams ORDER BY exam_date DESC");

// ✅ Save multiple subjects at once
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_timetable'])) {
    $exam_id = $_POST['exam_id'];
    $subjects = $_POST['subject_name'];
    $dates = $_POST['exam_date'];
    $starts = $_POST['start_time'];
    $ends = $_POST['end_time'];
    $rooms = $_POST['room_no'];

    if ($exam_id && !empty($subjects)) {
        $stmt = $conn->prepare("INSERT INTO exam_timetable (exam_id, subject_name, exam_date, start_time, end_time, room_no) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($subjects as $index => $subject) {
            if (!empty($subject) && !empty($dates[$index]) && !empty($starts[$index]) && !empty($ends[$index])) {
                $stmt->bind_param("isssss", $exam_id, $subject, $dates[$index], $starts[$index], $ends[$index], $rooms[$index]);
                $stmt->execute();
            }
        }
        $msg = "All subjects added successfully!";
    } else {
        $error = "Please fill in all required fields!";
    }
}

// ✅ Delete record
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM exam_timetable WHERE id=$id");
    $msg = "Subject deleted successfully!";
}

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/admin_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-4">
    <h2 class="fw-bold text-primary mb-4"><i class="bi bi-calendar-week"></i> Manage Exam Timetable</h2>

    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <!-- 🧾 Add Multiple Subjects Form -->
    <div class="card p-4 shadow-sm mb-4">
      <h5 class="fw-bold mb-3">➕ Add Exam Subjects</h5>

      <form method="POST" id="timetableForm">
        <div class="row g-3 align-items-end">
          <div class="col-md-6">
            <label class="form-label">Select Exam</label>
            <select name="exam_id" class="form-select" required>
              <option value="">-- Select Exam --</option>
              <?php while ($exam = $exams->fetch_assoc()): ?>
                <option value="<?= $exam['id'] ?>">
                  <?= htmlspecialchars($exam['exam_name']) ?> (<?= htmlspecialchars($exam['class']) ?>)
                </option>
              <?php endwhile; ?>
            </select>
          </div>
        </div>

        <hr>

        <!-- Container for subjects -->
        <div id="subjectContainer">
          <div class="row g-3 align-items-end subject-row mb-3">
            <div class="col-md-3">
              <label class="form-label">Subject</label>
              <input type="text" name="subject_name[]" class="form-control" required>
            </div>
            <div class="col-md-2">
              <label class="form-label">Date</label>
              <input type="date" name="exam_date[]" class="form-control" required>
            </div>
            <div class="col-md-2">
              <label class="form-label">Start</label>
              <input type="time" name="start_time[]" class="form-control" required>
            </div>
            <div class="col-md-2">
              <label class="form-label">End</label>
              <input type="time" name="end_time[]" class="form-control" required>
            </div>
            <div class="col-md-2">
              <label class="form-label">Room</label>
              <input type="text" name="room_no[]" class="form-control">
            </div>
            <div class="col-md-1 text-center">
              <button type="button" class="btn btn-danger removeRow"><i class="bi bi-trash"></i></button>
            </div>
          </div>
        </div>

        <div class="text-end">
          <button type="button" id="addRow" class="btn btn-outline-primary mb-3">
            <i class="bi bi-plus-circle"></i> Add Another Subject
          </button>
        </div>

        <button type="submit" name="save_timetable" class="btn btn-success w-100">
          <i class="bi bi-check2-circle"></i> Save All Subjects
        </button>
      </form>
    </div>

    <!-- 📅 Grouped Exam Timetable -->
    <div class="card p-3 shadow-sm">
      <h5 class="fw-bold mb-3"><i class="bi bi-table"></i> Exam Timetable</h5>

      <?php
      $res = $conn->query("
        SELECT t.*, e.exam_name, e.class 
        FROM exam_timetable t 
        JOIN exams e ON t.exam_id = e.id 
        ORDER BY e.exam_name, e.class, t.exam_date
      ");

      if ($res && $res->num_rows > 0):
        $current_section = "";
        while ($row = $res->fetch_assoc()):
          $section_key = $row['exam_name'] . "_class_" . $row['class'];

          if ($current_section != $section_key) {
            if ($current_section != "") echo "</tbody></table></div></div>";
            $current_section = $section_key;

            echo "<div class='mb-4'>";
            echo "<h5 class='text-primary fw-bold mt-3'>
                    <i class='bi bi-calendar-event'></i> "
                    . htmlspecialchars($row['exam_name']) . " – Class "
                    . htmlspecialchars($row['class']) .
                 "</h5>";

            echo "<div class='table-responsive'>";
            echo "<table class='table table-bordered table-striped text-center align-middle mt-2'>";
            echo "<thead class='table-primary'>
                    <tr>
                      <th>Subject</th>
                      <th>Date</th>
                      <th>Time</th>
                      <th>Room</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>";
          }

      ?>
          <tr>
            <td><?= htmlspecialchars($row['subject_name']); ?></td>
            <td><?= htmlspecialchars($row['exam_date']); ?></td>
            <td><?= date("h:i A", strtotime($row['start_time'])) . " - " . date("h:i A", strtotime($row['end_time'])); ?></td>
            <td><?= htmlspecialchars($row['room_no']); ?></td>
            <td>
                <a href="edit_exam_subject.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-warning me-1">
                    <i class="bi bi-pencil"></i> Edit
                </a>
                <a href="?delete=<?= $row['id']; ?>" class="btn btn-sm btn-danger"
                    onclick="return confirm('Delete this subject?');">
                    <i class="bi bi-trash"></i>
                </a>
            </td>

          </tr>
      <?php
        endwhile;
        echo "</tbody></table></div></div>";
      else:
        echo "<div class='alert alert-info'>No exam timetable available.</div>";
      endif;
      ?>
    </div>
  </div>
</div>

<script>
// 🧠 Add/Remove dynamic subject rows
document.getElementById('addRow').addEventListener('click', function() {
  const container = document.getElementById('subjectContainer');
  const newRow = container.firstElementChild.cloneNode(true);
  newRow.querySelectorAll('input').forEach(input => input.value = '');
  container.appendChild(newRow);
});

document.addEventListener('click', function(e) {
  if (e.target.classList.contains('removeRow') || e.target.closest('.removeRow')) {
    const rows = document.querySelectorAll('.subject-row');
    if (rows.length > 1) {
      e.target.closest('.subject-row').remove();
    }
  }
});
</script>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
