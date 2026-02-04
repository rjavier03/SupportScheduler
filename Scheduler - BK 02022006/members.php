<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include 'inc/db.php';
$department = $_COOKIE['department'] ?? '';
// Fetch members
$sql = "SELECT employee_id, first_name, last_name, manager, role, mobile_number, oncall, oncall_notes
        FROM employee_details 
        WHERE UPPER(department) = UPPER(?) 
        ORDER BY employee_id ASC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $department);
mysqli_stmt_execute($stmt);
$result_members = mysqli_stmt_get_result($stmt);
if (!$result_members) {
    die("Query failed: " . mysqli_error($conn));
}
// Get number of rows
$numRows = mysqli_num_rows($result_members);


?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Members</title>
    <link rel="stylesheet" href="css/members.css">
    <script src="js/script.js"></script>
    <style>
        /* Optional styling for On Call status */
        .oncall-YES {
            color: green;
            font-weight: bold;
            text-align: center;
        }

        .oncall-NO {
            color: red;
            font-weight: bold;
            text-align: center;
        }

        .data-table td {
            text-align: center;
        }
    </style>
</head>

<body>

    <div class="container">
        <?php include 'sidebar.php'; ?>

        <main class="content">
            <h1>Members</h1><br>
            <hr><br>

            <!-- Search -->
            <input type="text" id="searchInput" placeholder="Search by ID, First Name, Last Name">

            <!-- Members Table -->
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>First Name</th>
                            <th>Last Name</th>
                            <th>Manager</th>
                            <th>Role</th>
                            <th>Mobile Number</th>
                            <th>On Call</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $numRows = mysqli_num_rows($result_members);
                        if ($numRows > 0):
                            while ($row = mysqli_fetch_assoc($result_members)): ?>
                                <tr
                                    data-id="<?= $row['employee_id'] ?>"
                                    data-first="<?= htmlspecialchars($row['first_name']) ?>"
                                    data-last="<?= htmlspecialchars($row['last_name']) ?>"
                                    data-manager="<?= htmlspecialchars($row['manager']) ?>"
                                    data-role="<?= htmlspecialchars($row['role']) ?>"
                                    data-mobile="<?= htmlspecialchars($row['mobile_number']) ?>"
                                    data-oncall="<?= $row['oncall'] ?>"
                                    data-oncall-note="<?= htmlspecialchars($row['oncall_notes'] ?? '') ?>">
                                    <td><?= $row['employee_id'] ?></td>
                                    <td><?= htmlspecialchars($row['first_name']) ?></td>
                                    <td><?= htmlspecialchars($row['last_name']) ?></td>
                                    <td><?= htmlspecialchars($row['manager']) ?></td>
                                    <td><?= htmlspecialchars($row['role']) ?></td>
                                    <td><?= htmlspecialchars($row['mobile_number']) ?></td>
                                    <td class="oncall-<?= strtoupper($row['oncall']) ?>"><?= strtoupper($row['oncall']) ?></td>
                                    <td>
                                        <button type="button" class="editBtn">Edit</button>
                                        <button type="button" class="deleteBtn">Delete</button>
                                    </td>
                                </tr>
                            <?php endwhile;
                        else: ?>
                            <tr>
                                <td colspan="8" style="text-align:center;">No members found in this department.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>

                </table>
            </div>

            <button class="add-button" id="addBtn">➕ Add Member</button>
        </main>
    </div>

    <!-- Add/Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2 id="modalTitle">Add Member</h2>
            <form id="editForm" method="post" action="save_member.php">
                <label>Employee ID:</label>
                <input type="number" name="employee_id" id="employee_id" required>

                <label>First Name:</label>
                <input type="text" name="first_name" id="first_name" required>

                <label>Last Name:</label>
                <input type="text" name="last_name" id="last_name" required>

                <label>Mobile:</label>
                <input type="text" name="mobile_number" id="mobile_number" required>

                <label>Manager:</label>
                <input type="text" name="manager" id="manager">

                <label>Role:</label>
                <input type="text" name="role" id="role">

                <label>On Call:</label>
                <label class="toggle-switch">
                    <input type="checkbox" id="oncall" name="oncall" onchange="toggleOncallNote()">
                    <span class="slider"></span>
                </label>

                <div id="oncall_note_container" style="display:none;">
                    <label>Oncall Note:</label>
                    <input type="text" name="oncall_note" id="oncall_note">
                </div>

                <button type="submit">Save</button>
            </form>
        </div>
    </div>

    <!-- Delete Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Delete Member</h2>
            <p>Are you sure you want to delete this member?</p>
            <form id="deleteForm" method="post" action="delete_member.php">
                <input type="hidden" name="employee_id" id="delete_employee_id">
                <button type="submit">Yes, Delete</button>
                <button type="button" id="cancelDelete">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        function toggleOncallNote() {
            const checkbox = document.getElementById('oncall');
            const noteContainer = document.getElementById('oncall_note_container');
            const noteInput = document.getElementById('oncall_note');

            if (checkbox.checked) {
                noteContainer.style.display = 'block';
                noteInput.required = true;
            } else {
                noteContainer.style.display = 'none';
                noteInput.value = '';
                noteInput.required = false;
            }
        }

        // Populate form when Edit is clicked
        document.querySelectorAll('.editBtn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const row = e.target.closest('tr');

                document.getElementById('modalTitle').textContent = 'Edit Member';

                document.getElementById('employee_id').value = row.dataset.id;
                document.getElementById('first_name').value = row.dataset.first;
                document.getElementById('last_name').value = row.dataset.last;
                document.getElementById('manager').value = row.dataset.manager;
                document.getElementById('role').value = row.dataset.role;
                document.getElementById('mobile_number').value = row.dataset.mobile;

                const isOncall = row.dataset.oncall.toUpperCase() === 'YES';
                const oncallCheckbox = document.getElementById('oncall');
                oncallCheckbox.checked = isOncall;

                document.getElementById('oncall_note').value = row.dataset.oncallNote || '';
                toggleOncallNote();

                document.getElementById('editModal').style.display = 'block';
            });
        });
    </script>

</body>

</html>