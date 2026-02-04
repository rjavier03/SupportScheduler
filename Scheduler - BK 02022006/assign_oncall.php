<?php
include 'inc/db.php';

$employee_id = $_POST['employee_id'] ?? null;
$date_oncall = $_POST['date_oncall'] ?? null;
$shift_name  = $_POST['shift_name'] ?? ''; // Accept empty for full-day shifts

if (!$employee_id || !$date_oncall) {
    echo json_encode(['status' => 'error', 'message' => 'Missing parameters']);
    exit;
}

// Optional: sanitize shift_name to prevent SQL issues
$shift_name = mysqli_real_escape_string($conn, $shift_name);

// Insert the record
// No unique constraint now, so duplicates are allowed if needed
$res = mysqli_query($conn, "
    INSERT INTO employee_oncall (employee_id, date_oncall, shift_name)
    VALUES ($employee_id, '$date_oncall', '$shift_name')
");

if ($res) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => mysqli_error($conn)]);
}
