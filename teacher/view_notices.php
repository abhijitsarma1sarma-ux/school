<?php
session_start();
include(__DIR__ . "/../connection.php");

// ✅ Only teachers allowed
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../index.php");
    exit();
}

// ✅ Filter by audience if needed (e.g., class or "All")
$filter_audience = $_GET['audience'] ?? '';

// ✅ Fetch notices
if ($filter_audience) {
    $stmt = $conn->prepare("SELECT * FROM notices WHERE audience = ? OR audience = 'All' ORDER BY date_posted DESC");
    $stmt->bind_param("s", $filter_audience);
    $stmt->execute();
    $notices = $stmt->get_result();
} else {
    $notices = $conn->query("SELECT * FROM notices ORDER BY date_posted DESC");
}

// ✅ Include sidebar and header
include(__DIR__ . "/../includes/header.php");
include(__DIR__ . "/../includes/teacher_sidebar.php");
?>

<div class="main-content">
  <div class="container mt-4">
    <h2 class="fw-bold text-primary mb-4">
      <i class="bi bi-megaphone"></i> School Notices
    </h2>

    <!-- 🔹 Filter Form -->
    <form method="GET" class="row g-3 align-items-end mb-4">
      <div class="col-md-4">
        <label class="form-label fw-semibold">Filter by Audience</label>
        <select name="audience" class="form-select">
          <option value="">All</option>
          <?php
          $audiences = $conn->query("SELECT DISTINCT audience FROM notices ORDER BY audience ASC");
          while ($row = $audiences->fetch_assoc()):
          ?>
            <option value="<?= htmlspecialchars($row['audience']); ?>" <?= ($filter_audience == $row['audience']) ? 'selected' : ''; ?>>
              <?= htmlspecialchars($row['audience']); ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-md-3">
        <button type="submit" class="btn btn-primary w-100">
          <i class="bi bi-filter-circle"></i> Apply
        </button>
      </div>
      <div class="col-md-3">
        <a href="view_notices.php" class="btn btn-secondary w-100">
          <i class="bi bi-arrow-repeat"></i> Reset
        </a>
      </div>
    </form>

    <!-- 📢 Display Notices -->
    <?php if ($notices && $notices->num_rows > 0): ?>
      <div class="row g-4">
        <?php while ($notice = $notices->fetch_assoc()): ?>
          <div class="col-md-6">
            <div class="card shadow-sm border-0 p-3 h-100 notice-card">
              <div class="card-body">
                <h5 class="card-title text-primary">
                  <i class="bi bi-bell-fill"></i> <?= htmlspecialchars($notice['title']); ?>
                </h5>
                <p class="text-muted mb-2 small">
                  <i class="bi bi-calendar-event"></i> <?= date("F j, Y", strtotime($notice['date_posted'])); ?>
                </p>
                <p class="card-text"><?= nl2br(htmlspecialchars($notice['content'])); ?></p>

                <?php if (!empty($notice['attachment'])): ?>
                  <a href="../uploads/<?= htmlspecialchars($notice['attachment']); ?>" 
                     target="_blank" class="btn btn-outline-primary btn-sm mt-2">
                    <i class="bi bi-paperclip"></i> View Attachment
                  </a>
                <?php endif; ?>

                <div class="mt-3">
                  <span class="badge bg-info text-dark">Audience: <?= htmlspecialchars($notice['audience']); ?></span>
                  <span class="badge bg-secondary">Posted by <?= htmlspecialchars($notice['posted_by']); ?></span>
                </div>
              </div>
            </div>
          </div>
        <?php endwhile; ?>
      </div>
    <?php else: ?>
      <div class="alert alert-info text-center mt-4">
        <i class="bi bi-info-circle"></i> No notices available.
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- 🌈 Styling -->
<style>
.notice-card {
  border-radius: 12px;
  transition: transform 0.25s ease, box-shadow 0.25s ease;
}
.notice-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 6px 18px rgba(0,0,0,0.15);
}
</style>

<?php include(__DIR__ . "/../includes/footer.php"); ?>
