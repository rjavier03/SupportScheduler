<?php
include 'inc/db.php';
session_start();

/* --------------------
   Salt for password hashing
-------------------- */
$salt = 'btwoB3GTSSS';

/* --------------------
   Selected Department
-------------------- */
$cookieDept = $_COOKIE['department'] ?? '';
$selectedDepartment = ucwords(strtolower($cookieDept));

/* --------------------
   Fetch Departments
-------------------- */
$departments = [];
$result = mysqli_query($conn, "SELECT name FROM department ORDER BY name ASC");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $departments[] = $row['name'];
    }
}

/* --------------------
   Dynamic Oncall Label
-------------------- */
$oncallLabel = 'Oncall';
if (!empty($selectedDepartment) && strcasecmp($selectedDepartment, 'General') !== 0) {
    $stmt = $conn->prepare("SELECT weekend_name FROM department WHERE name = ?");
    $stmt->bind_param("s", $selectedDepartment);
    $stmt->execute();
    $stmt->bind_result($weekendName);
    if ($stmt->fetch() && !empty($weekendName)) {
        $oncallLabel = $weekendName;
    }
    $stmt->close();
}

/* --------------------
   Current Page
-------------------- */
$currentPage = basename($_SERVER['PHP_SELF']);

/* --------------------
   Check Login via Session ID Cookie
-------------------- */
$loggedIn = false;
if (!empty($_COOKIE['admin_session'])) {
    $sessionId = $_COOKIE['admin_session'];
    $stmt = $conn->prepare("SELECT id FROM admin_user WHERE session_id=?");
    $stmt->bind_param("s", $sessionId);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $loggedIn = true;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Sidebar</title>
    <style>
        html,
        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        .sidebar {
            width: 220px;
            background: #1e293b;
            color: #fff;
            padding: 20px;
            height: 100vh;
        }

        .sidebar .logo {
            margin-bottom: 30px;
        }

        .sidebar select {
            width: 100%;
            padding: 10px;
            font-size: 16px;
            font-weight: bold;
            background: #334155;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .sidebar ul {
            list-style: none;
            padding: 0;
        }

        .sidebar ul li {
            margin-bottom: 15px;
        }

        .sidebar ul li a {
            color: #cbd5e1;
            text-decoration: none;
            display: block;
            padding: 10px 12px;
            border-radius: 6px;
            transition: 0.3s;
        }

        .sidebar ul li.active a,
        .sidebar ul li a:hover {
            background: #3b82f6;
            color: #fff;
        }

        /* Login Button */
        .login-btn {
            display: block;
            margin-top: 20px;
            padding: 10px 12px;
            background: #10b981;
            color: #fff;
            text-align: center;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
        }

        /* Login Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: #fff;
            padding: 30px;
            border-radius: 8px;
            width: 300px;
            max-width: 90%;
        }

        .modal-content input {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
        }

        .modal-content button {
            padding: 10px 15px;
            background: #3b82f6;
            color: #fff;
            border: none;
            cursor: pointer;
            border-radius: 6px;
        }

        .close-modal {
            float: right;
            cursor: pointer;
            font-weight: bold;
        }
    </style>
</head>

<body>

    <aside class="sidebar">

        <!-- Department Dropdown -->
        <div class="logo">
            <select id="departmentSelect">
                <option value="General" <?= empty($selectedDepartment) ? 'selected' : '' ?>>General</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?= htmlspecialchars($dept) ?>" <?= strcasecmp(trim($dept), trim($selectedDepartment)) === 0 ? 'selected' : '' ?>>
                        <?= htmlspecialchars($dept) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Navigation -->
        <ul>
            <li class="<?= $currentPage == 'home.php' ? 'active' : '' ?>"><a href="home.php">Home</a></li>

            <?php if (!empty($selectedDepartment) || $loggedIn): ?>
                <li class="<?= $currentPage == 'summary.php' ? 'active' : '' ?>"><a href="summary.php">Summary</a></li>
            <?php endif; ?>

            <?php if ($loggedIn): ?>
                <li class="<?= $currentPage == 'members.php' ? 'active' : '' ?>"><a href="members.php">Member</a></li>
                <li class="<?= $currentPage == 'schedule.php' ? 'active' : '' ?>"><a href="schedule.php">Schedule</a></li>
                <li class="<?= $currentPage == 'leaves.php' ? 'active' : '' ?>"><a href="leaves.php">Leaves</a></li>
                <li class="<?= $currentPage == 'holiday.php' ? 'active' : '' ?>"><a href="holiday.php">Holidays</a></li>
                <li class="<?= $currentPage == 'oncall.php' ? 'active' : '' ?>"><a href="oncall.php"><?= htmlspecialchars($oncallLabel) ?></a></li>
                <li class="<?= $currentPage == 'RTO.php' ? 'active' : '' ?>"><a href="RTO.php">RTO</a></li>
            <?php endif; ?>
        </ul>

        <!-- Login Button -->
        <?php if (!$loggedIn): ?>
            <a href="#" class="login-btn" id="loginBtn">Login</a>
        <?php endif; ?>

    </aside>

    <!-- Login Modal -->
    <div class="modal" id="loginModal">
        <div class="modal-content">
            <span class="close-modal" id="closeLogin">&times;</span>
            <h3>Admin Login</h3>
            <form id="loginForm">
                <input type="text" id="username" placeholder="Username" required>
                <input type="password" id="password" placeholder="Password" required>
                <button type="submit">Login</button>
            </form>
            <p id="loginError" style="color:red; display:none;">Invalid credentials</p>
        </div>
    </div>

    <script>
        // Department select
        document.getElementById('departmentSelect').addEventListener('change', function() {
            const dept = this.value;
            document.cookie = "department=" + encodeURIComponent(dept) + "; path=/; max-age=" + (60 * 60 * 24 * 30);
            location.reload();
        });

        // Login modal
        const loginBtn = document.getElementById('loginBtn');
        const loginModal = document.getElementById('loginModal');
        const closeLogin = document.getElementById('closeLogin');
        loginBtn?.addEventListener('click', () => {
            loginModal.style.display = 'flex';
        });
        closeLogin?.addEventListener('click', () => {
            loginModal.style.display = 'none';
        });
        window.addEventListener('click', e => {
            if (e.target == loginModal) loginModal.style.display = 'none';
        });

        // Handle login form
        document.getElementById('loginForm')?.addEventListener('submit', async function(e) {
            e.preventDefault();
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;

            const salt = '<?= $salt ?>';
            const hash = await sha256(salt + password);

            fetch('login.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `username=${encodeURIComponent(username)}&password=${encodeURIComponent(hash)}`
            }).then(res => res.json()).then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    document.getElementById('loginError').style.display = 'block';
                }
            });
        });

        // SHA-256 function
        async function sha256(message) {
            const msgBuffer = new TextEncoder().encode(message);
            const hashBuffer = await crypto.subtle.digest('SHA-256', msgBuffer);
            const hashArray = Array.from(new Uint8Array(hashBuffer));
            return hashArray.map(b => b.toString(16).padStart(2, '0')).join('');
        }
    </script>

</body>

</html>