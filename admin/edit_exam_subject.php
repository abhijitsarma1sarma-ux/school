<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Allow only admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// ✅ Get subject ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: manage_exam_timetable.php");
    exit();
}
$id = (int)$_GET['id'];

// ✅ Fetch existing record
$result = $conn->query("
    SELECT t.*, e.exam_name, e.class 
    FROM exam_timetable t
    JOIN exams e ON t.exam_id = e.id
    WHERE t.id = $id
");
if (!$result || $result->num_rows == 0) {
    header("Location: manage_exam_timetable.php?error=Record not found");
    exit();
}
$row = $result->fetch_assoc();

$msg = $error = "";

// ✅ Update subject details
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject_name = trim($_POST['subject_name']);
    $exam_date = $_POST['exam_date'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $room_no = trim($_POST['room_no']);

    if ($subject_name && $exam_date && $start_time && $end_time) {
        $stmt = $conn->prepare("UPDATE exam_timetable 
                                SET subject_name=?, exam_date=?, start_time=?, end_time=?, room_no=? 
                                WHERE id=?");
        $stmt->bind_param("sssssi", $subject_name, $exam_date, $start_time, $end_time, $room_no, $id);
        if ($stmt->execute()) {
            header("Location: manage_exam_timetable.php?msg=Subject updated successfully");
            exit();
        } else {
            $error = "Database error: " . $conn->error;
        }
    } else {
        $error = "Please fill in all required fields.";
    }
}

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/admin_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-4">
    <h2 class="fw-bold text-primary mb-4"><i class="bi bi-pencil-square"></i> Edit Exam Subject</h2>

    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="card p-4 shadow-sm">
      <form method="POST">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Exam</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($row['exam_name']); ?>" disabled>
          </div>
          <div class="col-md-6">
            <label class="form-label">Class</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($row['class']); ?>" disabled>
          </div>

          <div class="col-md-4">
            <label class="form-label">Subject Name</label>
            <input type="text" name="subject_name" class="form-control" value="<?= htmlspecialchars($row['subject_name']); ?>" required>
          </div>

          <div class="col-md-3">
            <label class="form-label">Date</label>
            <input type="date" name="exam_date" class="form-control" value="<?= htmlspecialchars($row['exam_date']); ?>" required>
          </div>

          <div class="col-md-2">
            <label class="form-label">Start Time</label>
            <input type="time" name="start_time" class="form-control" value="<?= htmlspecialchars($row['start_time']); ?>" required>
          </div>

          <div class="col-md-2">
            <label class="form-label">End Time</label>
            <input type="time" name="end_time" class="form-control" value="<?= htmlspecialchars($row['end_time']); ?>" required>
          </div>

          <div class="col-md-3">
            <label class="form-label">Room No.</label>
            <input type="text" name="room_no" class="form-control" value="<?= htmlspecialchars($row['room_no']); ?>">
          </div>
        </div>

        <div class="mt-4">
          <button type="submit" class="btn btn-success"><i class="bi bi-check2-circle"></i> Update Subject</button>
          <a href="manage_exam_timetable.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
