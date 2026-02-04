<?php
include 'inc/db.php';

$employee_id = $_POST['employee_id'] ?? null;
$date_oncall = $_POST['date_oncall'] ?? null;
$shift_name  = $_POST['shift_name'] ?? '';

if (!$employee_id || !$date_oncall) {
    echo json_encode(['status'=>'error','message'=>'Missing parameters']);
    exit;
}

// Escape inputs
$employee_id = (int)$employee_id;
$date_oncall = mysqli_real_escape_string($conn, $date_oncall);
$shift_name  = mysqli_real_escape_string($conn, $shift_name);

mysqli_query($conn, "DELETE FROM employee_oncall WHERE employee_id=$employee_id AND date_oncall='$date_oncall' AND shift_name='$shift_name'");

echo json_encode(['status'=>'success']);
