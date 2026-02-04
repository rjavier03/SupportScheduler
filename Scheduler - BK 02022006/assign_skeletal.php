<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include 'inc/db.php';

// Get POST data
$employee_id = $_POST['employee_id'] ?? null;
$date        = $_POST['date_oncall'] ?? null;
$shift_name  = $_POST['shift_name'] ?? ''; // optional

if (!$employee_id || !$date) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters.']);
    exit;
}

// -------------------------------
// 1️⃣ Remove leave for skeletal holiday
// -------------------------------
$stmt = $conn->prepare("DELETE FROM employee_leave WHERE employee_id = ? AND start = ? AND type_of_leave = 6");
$stmt->bind_param("is", $employee_id, $date);
$leaveRemoved = $stmt->execute();
$stmt->close();

// -------------------------------
// 2️⃣ Insert into employee_oncall
// -------------------------------
$stmt = $conn->prepare("
    INSERT INTO employee_oncall (employee_id, date_oncall, shift_name, notes)
    VALUES (?, ?, ?, ?)
");
$note = "Holiday Skeletal Duty";
$stmt->bind_param("isss", $employee_id, $date, $shift_name, $note);
$oncallInserted = $stmt->execute();
$stmt->close();

// -------------------------------
// Response
// -------------------------------
if ($leaveRemoved && $oncallInserted) {
    echo json_encode(['status' => 'success', 'message' => 'Leave removed and employee assigned to skeletal duty.']);
} else {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Failed to update skeletal duty.']);
}
