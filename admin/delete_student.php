<?php
session_start();
include(__DIR__ . "/../connection.php");

// Security: only admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// Validate and fetch id
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header("Location: manage_students.php?error=" . rawurlencode("Invalid student ID"));
    exit();
}

// Begin: fetch student info (photo filename + username) safely
$stmt = $conn->prepare("SELECT photo, username FROM students WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();

if (!$res || $res->num_rows === 0) {
    $stmt->close();
    header("Location: manage_students.php?error=" . rawurlencode("Student not found"));
    exit();
}

$row = $res->fetch_assoc();
$photo = $row['photo'];
$username = $row['username'];
$stmt->close();

// Delete photo file if exists
if (!empty($photo)) {
    $file = __DIR__ . '/../uploads/' . $photo;
    if (file_exists($file) && is_file($file)) {
        @unlink($file); // suppress errors; optional: check return value
    }
}

// Delete student row
$del = $conn->prepare("DELETE FROM students WHERE id = ?");
$del->bind_param("i", $id);
$ok = $del->execute();
$del->close();

if ($ok) {
    // Also remove the user account for this student (if exists)
    if (!empty($username)) {
        $u = $conn->prepare("DELETE FROM users WHERE username = ? AND role = 'student'");
        $u->bind_param("s", $username);
        $u->execute();
        $u->close();
    }

    header("Location: manage_students.php?msg=" . rawurlencode("Student deleted successfully"));
    exit();
} else {
    header("Location: manage_students.php?error=" . rawurlencode("Failed to delete student: " . $conn->error));
    exit();
}
?>
