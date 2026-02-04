<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'inc/db.php';

// --- Get POST data ---
$employee_id   = $_POST['employee_id'] ?? '';
$hidden_id     = $_POST['hidden_employee_id'] ?? ''; // Used for editing
$first_name    = trim($_POST['first_name'] ?? '');
$last_name     = trim($_POST['last_name'] ?? '');
$manager       = trim($_POST['manager'] ?? '');
$role          = trim($_POST['role'] ?? '');
$mobile_number = trim($_POST['mobile_number'] ?? '');
$oncall        = isset($_POST['oncall']) ? 'YES' : 'NO';
$oncall_note   = trim($_POST['oncall_note'] ?? '');

// --- Department from cookie ---
$department = $_COOKIE['department'] ?? '';

// --- Validation ---
if (empty($employee_id) && empty($hidden_id)) {
    die("Employee ID is required for new member.");
}
if (empty($first_name) || empty($last_name)) {
    die("First Name and Last Name are required.");
}

// Optional: validate mobile number
if (!empty($mobile_number) && !preg_match('/^[0-9+\-\s]+$/', $mobile_number)) {
    die("Invalid mobile number format.");
}

// --- Clear oncall_note if not on call ---
if ($oncall === 'NO') {
    $oncall_note = '';
}

// --- Determine if INSERT or UPDATE ---
if (!empty($hidden_id)) {
    // --- UPDATE existing record ---
    $sql = "
        UPDATE employee_details 
        SET first_name=?, last_name=?, manager=?, role=?, department=?, mobile_number=?, oncall=?, oncall_notes=?
        WHERE employee_id=?
    ";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param(
        $stmt,
        "ssssssssi",
        $first_name,
        $last_name,
        $manager,
        $role,
        $department,
        $mobile_number,
        $oncall,
        $oncall_note,
        $hidden_id
    );
} else {
    // --- INSERT new record ---
    $sql = "
        INSERT INTO employee_details 
        (employee_id, first_name, last_name, manager, role, department, mobile_number, oncall, oncall_notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param(
        $stmt,
        "issssssss",
        $employee_id,
        $first_name,
        $last_name,
        $manager,
        $role,
        $department,
        $mobile_number,
        $oncall,
        $oncall_note
    );
}

// --- Execute statement ---
if (mysqli_stmt_execute($stmt)) {
    header("Location: members.php");
    exit;
} else {
    die("Database error: " . mysqli_error($conn));
}
