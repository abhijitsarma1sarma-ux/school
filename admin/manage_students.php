<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include(__DIR__ . "/../connection.php");

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$msg = isset($_GET['msg']) ? trim($_GET['msg']) : '';
$error = isset($_GET['error']) ? trim($_GET['error']) : '';

include(__DIR__ . "/../includes/header.php");
?>

<div class="dashboard-layout">
  <?php include(__DIR__ . "/../includes/admin_sidebar.php"); ?>

  <div class="main-content">
    <div class="container mt-4">
      <h3 class="fw-bold text-primary mb-4"><i class="bi bi-receipt-cutoff"></i> Manage Students</h3>

      <!-- ✅ Top Bar with Search + Add Button -->
      <div class="d-flex justify-content-between align-items-center mb-4">
        <form method="get" action="manage_students.php" class="d-flex" style="max-width:300px;">
          <input type="text" name="search" class="form-control form-control-sm me-2"
                 placeholder="Search by name, class, or roll no"
                 value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>">
          <button type="submit" class="btn btn-sm btn-secondary"><i class="bi bi-search"></i></button>
        </form>

        <a href="add_student.php" class="btn btn-primary">
          <i class="bi bi-plus-circle"></i> Add Student
        </a>
      </div>

      <?php if ($msg): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <?= htmlspecialchars($msg); ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif; ?>

      <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <?= htmlspecialchars($error); ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif; ?>

      <?php
      // ✅ Handle search
      $search = isset($_GET['search']) ? trim($_GET['search']) : '';
      if ($search !== '') {
          $safeSearch = $conn->real_escape_string($search);
          $sql = "SELECT * FROM students 
                  WHERE name LIKE '%$safeSearch%' 
                  OR class LIKE '%$safeSearch%' 
                  OR roll_no LIKE '%$safeSearch%' 
                  ORDER BY id DESC";
      } else {
          $sql = "SELECT * FROM students ORDER BY id DESC";
      }

      $result = $conn->query($sql);

      if ($result && $result->num_rows > 0):
      ?>
        <div class="table-responsive">
          <table class="table table-striped table-bordered align-middle">
            <thead class="table-primary">
              <tr>
                <th style="width:60px;">ID</th>
                <th style="width:80px;">Photo</th>
                <th>Name</th>
                <th style="width:120px;">Class</th>
                <th style="width:100px;">Roll No</th>
                <th style="width:100px;">Gender</th>
                <th style="width:140px;">Username</th>
                <th style="width:130px;">DOB</th>
                <th style="width:120px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                  <td><?= (int)$row['id']; ?></td>

                  <?php
                  $photo_filename = $row['photo'] ?? '';
                  $photo_path = __DIR__ . '/../uploads/' . $photo_filename;
                  $photo_url = (!empty($photo_filename) && file_exists($photo_path))
                      ? '/school/uploads/' . rawurlencode($photo_filename)
                      : '/school/assets/images/placeholder.png';
                  ?>
                  <td><img src="<?= $photo_url; ?>" alt="photo"
                           style="width:50px;height:50px;border-radius:50%;object-fit:cover;"></td>

                  <td><?= htmlspecialchars($row['name']); ?></td>
                  <td><?= htmlspecialchars($row['class']); ?></td>
                  <td><?= htmlspecialchars($row['roll_no']); ?></td>
                  <td><?= htmlspecialchars($row['gender']); ?></td>
                  <td><?= htmlspecialchars($row['username']); ?></td>
                  <td><?= htmlspecialchars($row['dob']); ?></td>
                  <td>
                    <a href="edit_student.php?id=<?= (int)$row['id']; ?>" class="btn btn-sm btn-warning" title="Edit">
                      <i class="bi bi-pencil"></i>
                    </a>
                    <a href="delete_student.php?id=<?= (int)$row['id']; ?>"
                       class="btn btn-sm btn-danger" title="Delete"
                       onclick="return confirm('Delete this student?');">
                      <i class="bi bi-trash"></i>
                    </a>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="alert alert-info">No students found.</div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
