<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Only Admin Access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$msg = $error = "";

// ✅ Handle New Notice Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_notice'])) {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $audience = $_POST['audience'] ?: 'All';
    $posted_by = $_SESSION['name'];

    // Handle attachment
    $attachment = NULL;
    if (!empty($_FILES['attachment']['name'])) {
        $ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
        if (in_array($ext, $allowed)) {
            $attachment = time() . "_" . basename($_FILES['attachment']['name']);
            move_uploaded_file($_FILES['attachment']['tmp_name'], __DIR__ . "/../uploads/" . $attachment);
        } else {
            $error = "Only PDF, JPG, and PNG files are allowed.";
        }
    }

    if (!$error) {
        $stmt = $conn->prepare("INSERT INTO notices (title, content, date_posted, audience, attachment, posted_by) VALUES (?, ?, CURDATE(), ?, ?, ?)");
        $stmt->bind_param("sssss", $title, $content, $audience, $attachment, $posted_by);
        if ($stmt->execute()) {
            $msg = "Notice added successfully!";
        } else {
            $error = "Database error: " . $conn->error;
        }
    }
}

// ✅ Delete Notice
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM notices WHERE id=$id");
    $msg = "Notice deleted successfully.";
}

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/admin_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-4">
    <h2 class="fw-bold text-primary mb-4">
      <i class="bi bi-megaphone-fill"></i> Manage Notices
    </h2>

    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <!-- 🧾 Add New Notice -->
    <div class="card p-4 shadow-sm mb-4">
      <h5 class="fw-bold mb-3">➕ Add New Notice</h5>

      <form method="POST" enctype="multipart/form-data">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Audience</label>
            <select name="audience" class="form-select" required>
              <option value="All">All Students</option>
              <?php
              $cls = $conn->query("SELECT DISTINCT class FROM students ORDER BY class ASC");
              while ($c = $cls->fetch_assoc()):
              ?>
                <option value="<?= htmlspecialchars($c['class']); ?>"><?= htmlspecialchars($c['class']); ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="col-md-12">
            <label class="form-label">Content</label>
            <textarea name="content" class="form-control" rows="4" required></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label">Attachment (Optional)</label>
            <input type="file" name="attachment" class="form-control">
          </div>
        </div>

        <button type="submit" name="add_notice" class="btn btn-success mt-3 w-100">
          <i class="bi bi-check2-circle"></i> Publish Notice
        </button>
      </form>
    </div>

    <!-- 📋 All Notices -->
    <div class="card p-4 shadow-sm">
      <h5 class="fw-bold mb-3"><i class="bi bi-table"></i> All Notices</h5>

      <?php
      $notices = $conn->query("SELECT * FROM notices ORDER BY date_posted DESC");
      if ($notices && $notices->num_rows > 0):
      ?>
        <div class="table-responsive">
          <table class="table table-bordered table-striped align-middle text-center">
            <thead class="table-primary">
              <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Audience</th>
                <th>Date</th>
                <th>Attachment</th>
                <th>Posted By</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($n = $notices->fetch_assoc()): ?>
                <tr>
                  <td><?= $n['id']; ?></td>
                  <td><?= htmlspecialchars($n['title']); ?></td>
                  <td><?= htmlspecialchars($n['audience']); ?></td>
                  <td><?= date("d M Y", strtotime($n['date_posted'])); ?></td>
                  <td>
                    <?php if ($n['attachment']): ?>
                      <a href="../uploads/<?= htmlspecialchars($n['attachment']); ?>" target="_blank" class="btn btn-sm btn-outline-info">
                        <i class="bi bi-paperclip"></i> View
                      </a>
                    <?php else: ?>
                      <span class="text-muted">None</span>
                    <?php endif; ?>
                  </td>
                  <td><?= htmlspecialchars($n['posted_by']); ?></td>
                  <td>
                    <a href="?delete=<?= $n['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this notice?');">
                      <i class="bi bi-trash"></i>
                    </a>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="alert alert-info text-center">No notices available.</div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
