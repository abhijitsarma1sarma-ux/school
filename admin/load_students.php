<?php
include(__DIR__ . "/../connection.php");
header('Content-Type: application/json');

$class = $_GET['class'] ?? '';
$data = [];
if ($class) {
  $q = $conn->prepare("SELECT id, name, roll_no FROM students WHERE class = ? ORDER BY roll_no ASC");
  $q->bind_param("s", $class);
  $q->execute();
  $res = $q->get_result();
  while ($row = $res->fetch_assoc()) $data[] = $row;
}
echo json_encode($data);
