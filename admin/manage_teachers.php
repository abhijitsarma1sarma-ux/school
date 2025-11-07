<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include(__DIR__ . "/../connection.php");

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$msg = $_GET['msg'] ?? '';
$error = $_GET['error'] ?? '';

include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/admin_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-4">
    <h3 class="fw-bold text-primary mb-4"><i class="bi bi-receipt-cutoff"></i> Manage Teachers</h3>

 <div class="d-flex justify-content-between align-items-center mb-4">
  <!-- ✅ Search Box on Left -->
  <input type="text" id="searchInput" class="form-control" placeholder="Search teacher..." style="width: 250px;">

  <!-- ✅ Add Teacher Button on Right -->
  <a href="add_teacher.php" class="btn btn-primary">
    <i class="bi bi-plus-circle"></i> Add Teacher
  </a>
</div>


    <?php if ($msg): ?>
      <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
    <?php elseif ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php
    $result = $conn->query("SELECT * FROM teachers ORDER BY id DESC");
    if ($result && $result->num_rows > 0):
    ?>
      <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle" id="teacherTable">
          <thead class="table-primary">
            <tr>
              <th>ID</th>
              <th>Photo</th>
              <th>Name</th>
              <th>Subject</th>
              <th>Qualification</th>
              <th>Gender</th>
              <th>Username</th>
              <th>Email</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php while ($t = $result->fetch_assoc()): ?>
            <tr>
              <td><?= $t['id'] ?></td>
              <td>
                <img src="../uploads/<?= $t['photo'] ?: 'placeholder.png' ?>" 
                     alt="photo" width="50" height="50" style="border-radius:50%;object-fit:cover;">
              </td>
              <td><?= htmlspecialchars($t['name']) ?></td>
              <td><?= htmlspecialchars($t['subject']) ?></td>
              <td><?= htmlspecialchars($t['qualification']) ?></td>
              <td><?= htmlspecialchars($t['gender']) ?></td>
              <td><?= htmlspecialchars($t['username']) ?></td>
              <td><?= htmlspecialchars($t['email']) ?></td>
              <td>
                <a href="edit_teacher.php?id=<?= $t['id'] ?>" class="btn btn-warning btn-sm">
                  <i class="bi bi-pencil"></i>
                </a>
                <a href="delete_teacher.php?id=<?= $t['id'] ?>" class="btn btn-danger btn-sm" 
                   onclick="return confirm('Delete this teacher?')">
                  <i class="bi bi-trash"></i>
                </a>
              </td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="alert alert-info">No teachers found. Add a new teacher.</div>
    <?php endif; ?>
  </div>
</div>

<!-- ✅ JavaScript for live search -->
<script>
document.getElementById("searchInput").addEventListener("keyup", function() {
  const filter = this.value.toLowerCase();
  const rows = document.querySelectorAll("#teacherTable tbody tr");

  rows.forEach(row => {
    const text = row.textContent.toLowerCase();
    row.style.display = text.includes(filter) ? "" : "none";
  });
});
</script>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
