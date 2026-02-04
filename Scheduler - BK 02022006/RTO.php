<?php
include 'inc/db.php';
ini_set('display_errors',1);
error_reporting(E_ALL);

// Fetch RTO dates
$department = $_COOKIE['department'] ?? '';

$res = mysqli_query($conn, "
    SELECT *
    FROM rto_schedule
    WHERE department = '".mysqli_real_escape_string($conn, $department)."'
    ORDER BY rto_date DESC
");
$rtoDates = mysqli_fetch_all($res, MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>RTO Schedule</title>

<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/rto.css">

<!-- Flatpickr CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
</head>

<body>
<div class="container">
    <?php include 'sidebar.php'; ?>

    <main class="content">
        <h1>RTO Schedule</h1><br><hr><br>

        <button id="openRtoModal" class="add-button">➕ Add RTO Dates</button>

        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>RTO Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($rtoDates)): ?>
                    <?php foreach ($rtoDates as $row): ?>
                        <tr data-id="<?= (int)$row['ID'] ?>">
                            <td><?= (int)$row['ID'] ?></td>
                            <td><?= htmlspecialchars($row['rto_date']) ?></td>
                            <td>
                                <button class="delete-rto">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3" style="text-align:center;">No RTO dates found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Add RTO Modal -->
        <div id="rtoModal" class="modal">
            <div class="modal-content">
                <span class="close" id="closeRtoModal">&times;</span>
                <h3>Add RTO Dates</h3>

                <form id="rtoForm">
                    <label>Select RTO Dates:</label>
                    <input
                        type="text"
                        id="rtoDatePicker"
                        placeholder="Select multiple dates"
                        readonly
                        required
                    >
                    <button type="submit">Save</button>
                </form>
            </div>
        </div>

        <!-- Delete Confirm Modal -->
        <div id="deleteModal" class="modal">
            <div class="modal-content">
                <p>Are you sure you want to delete this RTO date?</p>
                <button id="confirmDelete">Yes</button>
                <button id="cancelDelete">No</button>
            </div>
        </div>

    </main>
</div>

<!-- Flatpickr JS -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<!-- Page JS -->
<script src="js/rto.js"></script>
</body>
</html>
