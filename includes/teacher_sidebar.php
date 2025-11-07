<style>
.teacher-sidebar {
  width: 250px;
  background-color: #2a5034;
  color: #fff;
  position: fixed;
  top: 40px;
  left: 0;
  height: calc(140vh - 70px);
  padding-top: 20px;
  overflow-y: auto;
  box-shadow: 2px 0 8px rgba(0,0,0,0.1);
}

.teacher-sidebar a {
  color: #fff;
  display: block;
  padding: 12px 20px;
  text-decoration: none;
  transition: 0.3s ease;
  font-size: 18px;
}

.teacher-sidebar a:hover,
.teacher-sidebar a.active {
  background-color: #0b5ed7;
  padding-left: 25px;
}

.teacher-sidebar h4 {
  text-align: center;
  font-weight: 650;
  margin-bottom: 25px;
}

.teacher-sidebar .btn-danger {
  display: block;
  margin: 25px auto;
  width: 80%;
  font-weight: 600;
  border-radius: 10px;
}
</style>

<div class="teacher-sidebar">
  <h4><i class="bi bi-person-workspace"></i> Teacher Panel</h4>

  <a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
    <i class="bi bi-speedometer2"></i> Dashboard
  </a>

  <a href="profile.php" class="<?= basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : '' ?>">
    <i class="bi bi-person-circle"></i> My Profile
  </a>

  <a href="manage_attendance.php" class="<?= basename($_SERVER['PHP_SELF']) == 'manage_attendance.php' ? 'active' : '' ?>">
    <i class="bi bi-check2-square"></i> Manage Attendance
  </a>

  <a href="manage_results.php" class="<?= basename($_SERVER['PHP_SELF']) == 'manage_results.php' ? 'active' : '' ?>">
    <i class="bi bi-bar-chart"></i> Manage Results
  </a>

  <a href="view_timetable.php" class="<?= basename($_SERVER['PHP_SELF']) == 'view_timetable.php' ? 'active' : '' ?>">
    <i class="bi bi-calendar-week"></i> View Timetable
  </a>

  <a href="view_notices.php" class="<?= basename($_SERVER['PHP_SELF']) == 'view_notices.php' ? 'active' : '' ?>">
    <i class="bi bi-megaphone"></i> View Notices
  </a>

  <a href="change_password.php" class="<?= basename($_SERVER['PHP_SELF']) == 'change_password.php' ? 'active' : '' ?>">
    <i class="bi bi-lock"></i> Change Password
  </a>

  <a href="logout.php" class="btn btn-danger">
    <i class="bi bi-box-arrow-right"></i> Logout
  </a>
</div>
