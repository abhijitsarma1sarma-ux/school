<?php
session_start();
include(__DIR__ . "/connection.php");

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // 🟦 1. Check admin/teacher in 'users' table
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $userResult = $stmt->get_result();

    if ($userResult->num_rows === 1) {
        $row = $userResult->fetch_assoc();
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = $row['role'];
            $_SESSION['name'] = $row['name'];

            // Redirect
            if ($row['role'] == 'admin') {
                header("Location: admin/dashboard.php");
            } elseif ($row['role'] == 'teacher') {
                header("Location: teacher/dashboard.php");
            }
            exit();
        } else {
            header("Location: index.php?error=Invalid password");
            exit();
        }
    }

    // 🟩 2. Check student in 'students' table
    $stmt = $conn->prepare("SELECT * FROM students WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stuResult = $stmt->get_result();

    if ($stuResult->num_rows === 1) {
        $row = $stuResult->fetch_assoc();

        // ✅ Accept both hashed & plain passwords
        if ($password === $row['password'] || password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = 'student';
            $_SESSION['name'] = $row['name'];
            $_SESSION['class'] = $row['class'];
            $_SESSION['roll_no'] = $row['roll_no'];

            header("Location: student/dashboard.php");
            exit();
        } else {
            header("Location: index.php?error=Invalid password");
            exit();
        }
    }

    // ❌ No user found
    header("Location: index.php?error=User not found");
    exit();
} else {
    header("Location: index.php");
    exit();
}
?>
