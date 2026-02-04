<?php
include 'inc/db.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

// Force JSON response
header('Content-Type: application/json');

// Validate input
if (!isset($_POST['id']) || !ctype_digit($_POST['id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid holiday ID11111'
    ]);
    exit;
}

$id = (int) $_POST['id'];

// Use prepared statement (IMPORTANT)
$sql = "DELETE FROM holidays WHERE ID = ?";
$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    echo json_encode([
        'success' => false,
        'message' => 'Prepare failed: ' . mysqli_error($conn)
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode([
        'success' => true,
        'message' => 'Holiday deleted successfully'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Delete failed: ' . mysqli_stmt_error($stmt)
    ]);
}

mysqli_stmt_close($stmt);
