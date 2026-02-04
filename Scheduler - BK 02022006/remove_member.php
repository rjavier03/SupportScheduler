<?php
include 'inc/db.php';

$employee_id = $_POST['employee_id'] ?? '';
$shift_id    = $_POST['shift_id'] ?? '';
$month       = $_POST['month'] ?? '';
$year        = $_POST['year'] ?? '';

if(!$employee_id || !$shift_id || !$month || !$year){
    http_response_code(400);
    echo "Missing parameters";
    exit;
}

// Delete assignment
$sql = "DELETE FROM employee_schedule WHERE employee_id=? AND shift_id=? AND month=? AND year=?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "iiii", $employee_id, $shift_id, $month, $year);

if(mysqli_stmt_execute($stmt)){
    echo "Removed successfully";
}else{
    http_response_code(500);
    echo "Error: ".mysqli_error($conn);
}
?>
