<?php
// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include(__DIR__ . "/../connection.php");

// Allow only admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// Validate teacher ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: manage_teachers.php?error=Invalid teacher ID");
    exit();
}

$id = (int) $_GET['id'];

// Fetch teacher info to delete photo
$stmt = $conn->prepare("SELECT photo FROM teachers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: manage_teachers.php?error=Teacher not found");
    exit();
}

$teacher = $result->fetch_assoc();
$photo_path = __DIR__ . '/../uploads/' . $teacher['photo'];

// Delete teacher record
$stmt_del = $conn->prepare("DELETE FROM teachers WHERE id = ?");
$stmt_del->bind_param("i", $id);

if ($stmt_del->execute()) {
    // Remove photo file if exists
    if (!empty($teacher['photo']) && file_exists($photo_path)) {
        unlink($photo_path);
    }

    header("Location: manage_teachers.php?msg=Teacher deleted successfully");
    exit();
} else {
    header("Location: manage_teachers.php?error=Failed to delete teacher");
    exit();
}
?>
