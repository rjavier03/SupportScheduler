<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include 'inc/db.php';

// Get POST data
$employee_id = $_POST['employee_id'] ?? null;
$date        = $_POST['date_oncall'] ?? null;
$shift_name  = $_POST['shift_name'] ?? ''; // optional, default empty for whole day

if (!$employee_id || !$date) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters.']);
    exit;
}

// ------------------------------
// Remove from employee_oncall
// ------------------------------
$stmt = $conn->prepare("
    DELETE FROM employee_oncall 
    WHERE employee_id = ? 
      AND date_oncall = ? 
      AND shift_name = ?
");
$stmt->bind_param("iss", $employee_id, $date, $shift_name);
$oncallRemoved = $stmt->execute();
$stmt->close();

// ------------------------------
// Add back leave in employee_leave
// ------------------------------
$stmt = $conn->prepare("SELECT id FROM employee_leave WHERE employee_id = ? AND start = ?");
$stmt->bind_param("is", $employee_id, $date);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    $stmt->close();
    $insert = $conn->prepare("
        INSERT INTO employee_leave 
            (employee_id, start, end, number_of_day, type_of_leave, note, eHR_id)
        VALUES (?, ?, ?, 1, 6, 'Skeletal Holiday', 'N/A')
    ");
    $insert->bind_param("iss", $employee_id, $date, $date);
    $leaveAdded = $insert->execute();
    $insert->close();

    if ($leaveAdded) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Leave added back for skeletal holiday and oncall assignment removed.'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to add leave.']);
    }
} else {
    $stmt->close();
    echo json_encode([
        'status' => 'info',
        'message' => 'Leave already exists. Oncall assignment removed.'
    ]);
}
