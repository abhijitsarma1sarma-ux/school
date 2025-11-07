<?php
include(__DIR__ . "/../connection.php");
header('Content-Type: application/json');

$exam_id = (int)($_GET['exam_id'] ?? 0);
$data = [];
if ($exam_id) {
  $res = $conn->query("SELECT subject_name FROM exam_timetable WHERE exam_id = $exam_id");
  while ($row = $res->fetch_assoc()) $data[] = $row;
}
echo json_encode($data);
