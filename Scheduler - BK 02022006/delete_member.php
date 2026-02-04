<?php
include 'inc/db.php';

// Get employee_id from POST
$employee_id = $_POST['employee_id'] ?? '';

if (empty($employee_id)) {
    die("No employee ID provided.");
}

// Delete from employee_schedule first to avoid foreign key issues
$sql_schedule = "DELETE FROM employee_schedule WHERE employee_id=?";
$stmt_schedule = mysqli_prepare($conn, $sql_schedule);
mysqli_stmt_bind_param($stmt_schedule, "i", $employee_id);
mysqli_stmt_execute($stmt_schedule);

// Delete from employee_details
$sql_employee = "DELETE FROM employee_details WHERE employee_id=?";
$stmt_employee = mysqli_prepare($conn, $sql_employee);
mysqli_stmt_bind_param($stmt_employee, "i", $employee_id);

if (mysqli_stmt_execute($stmt_employee)) {
    // Redirect back to members page
    header("Location: members.php");
    exit;
} else {
    die("Error deleting member: " . mysqli_error($conn));
}
?>
