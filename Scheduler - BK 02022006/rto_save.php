<?php
include 'inc/db.php';
header('Content-Type: application/json');

$department = $_COOKIE['department'] ?? '';

$data = json_decode(file_get_contents('php://input'), true);
$dates = $data['dates'] ?? [];

if (empty($dates)) {
    echo json_encode(['success' => false, 'message' => 'No dates provided']);
    exit;
}

// Updated query to include department
$stmt = mysqli_prepare($conn, "INSERT INTO rto_schedule (rto_date, department) VALUES (?, ?)");

$inserted = 0;
$skipped  = [];

foreach ($dates as $date) {
    mysqli_stmt_bind_param($stmt, 'ss', $date, $department);

    if (!mysqli_stmt_execute($stmt)) {
        // Duplicate entry error code = 1062
        if (mysqli_errno($conn) == 1062) {
            $skipped[] = $date;
            continue;
        }
        echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
        exit;
    }

    $inserted++;
}

echo json_encode([
    'success'   => true,
    'inserted'  => $inserted,
    'skipped'   => $skipped
]);
