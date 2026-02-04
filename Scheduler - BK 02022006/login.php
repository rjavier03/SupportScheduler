<?php
include 'inc/db.php';
session_start();

header('Content-Type: application/json');

// Define the same salt as in the sidebar
$salt = 'btwoB3GTSSS';

// Get POST data
$username = $_POST['username'] ?? '';
$hashedPassword = $_POST['password'] ?? ''; // SHA-256(salt + password) from client

if (!$username || !$hashedPassword) {
    echo json_encode(['success' => false, 'msg' => 'Missing credentials']);
    exit;
}

// Fetch user record
$stmt = $conn->prepare("SELECT id, password FROM admin_user WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($userId, $storedPassword);
if ($stmt->fetch()) {
    $stmt->close();

    // Compare the hashed password
    if ($hashedPassword === $storedPassword) {
        // Password matches → generate session ID
        $sessionId = bin2hex(random_bytes(32)); // 64-char session id
        $expire = time() + (12 * 60 * 60); // 12 hours

        // Update session_id in DB
        $stmt = $conn->prepare("UPDATE admin_user SET session_id=?, last_update=NOW() WHERE id=?");
        $stmt->bind_param("si", $sessionId, $userId);
        $stmt->execute();
        $stmt->close();

        // Set cookies
        setcookie('admin_session', $sessionId, $expire, '/');
        setcookie('admin_username', $username, $expire, '/');

        echo json_encode(['success' => true]);
        exit;
    }
}

// Invalid login
echo json_encode(['success' => false, 'msg' => 'Invalid username or password']);
exit;
