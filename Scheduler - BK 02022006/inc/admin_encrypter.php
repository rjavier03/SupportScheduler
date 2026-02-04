<?php
// Define your salt here
$salt = 'btwoB3GTSSS';
$hashed = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    if ($password !== '') {
        $hashed = hash('sha256', $salt . $password);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Salt Encrypter</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 50px;
        }

        input[type="text"],
        input[type="password"] {
            padding: 10px;
            width: 300px;
            margin-bottom: 10px;
        }

        button {
            padding: 10px 15px;
            cursor: pointer;
        }

        .result {
            margin-top: 20px;
            font-family: monospace;
            color: #007acc;
        }
    </style>
</head>

<body>

    <h2>SHA-256 Salt Encrypter</h2>
    <form method="post">
        <label>Enter Password:</label><br>
        <input type="text" name="password" required><br>
        <button type="submit">Encrypt</button>
    </form>

    <?php if ($hashed !== ''): ?>
        <div class="result">
            <strong>Salted SHA-256 Hash:</strong><br>
            <?= htmlspecialchars($hashed) ?>
        </div>
    <?php endif; ?>

</body>

</html>