<?php
session_start();
include(__DIR__ . "/../connection.php");

// Only allow admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) $_POST['id'];
    $fee_status = $_POST['fee_status'] ?? 'Unpaid';

    $fee_receipt = match($fee_status) {
        'Paid' => 'Approved by Admin',
        'Pending' => 'Under Verification',
        'Unpaid' => 'Not Submitted',
        default => 'Unknown'
    };

    $stmt = $conn->prepare("UPDATE students SET fee_status=?, fee_receipt=? WHERE id=?");
    $stmt->bind_param("ssi", $fee_status, $fee_receipt, $id);

    if ($stmt->execute()) {
        header("Location: manage_fees.php?msg=Fee status updated successfully");
        exit();
    } else {
        header("Location: manage_fees.php?error=Database error: " . urlencode($conn->error));
        exit();
    }
} else {
    header("Location: manage_fees.php?error=Invalid request");
    exit();
}
