<?php
include 'inc/db.php';
date_default_timezone_set('Asia/Manila');

// Month and Year
$month = $_GET['month'] ?? date('n');
$year  = $_GET['year'] ?? date('Y');
$department = $_COOKIE['department'] ?? '';

// Fetch all assigned employee IDs for this month
$assignedEmpIds = [];
$assignRes = mysqli_query($conn, "SELECT employee_id FROM employee_schedule WHERE month=$month AND year=$year");
while ($row = mysqli_fetch_assoc($assignRes)) {
    $assignedEmpIds[] = $row['employee_id'];
}

// Fetch all members
$membersRes = mysqli_query($conn, "SELECT employee_id, first_name, last_name FROM employee_details WHERE department='$department' ORDER BY first_name");

// Fetch shifts
$shiftsRes = mysqli_query($conn, "
    SELECT id, shift_name, time_start, time_end, schedule_color
    FROM shift_timeschedule
    WHERE department = '$department'
    ORDER BY time_start
");



// Fetch assignments for this month
$assignments = [];
$assignmentsRes = mysqli_query($conn, "SELECT * FROM employee_schedule WHERE month=$month AND year=$year");
while ($row = mysqli_fetch_assoc($assignmentsRes)) {
    $assignments[$row['shift_id']][] = $row['employee_id'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Schedule</title>
    <link rel="stylesheet" href="css/schedule.css">
</head>

<body>
    <div class="container">
        <?php include 'sidebar.php'; ?>

        <!-- Main content -->
        <main class="content">
            <h1>Schedule Assignment</h1><br>
            <hr><br>
            <!-- Month/Year selector -->
            <form method="get" class="month-year-form">
                Month:
                <select name="month" onchange="this.form.submit()">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $m == $month ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                    <?php endfor; ?>
                </select>
                Year:
                <select name="year" onchange="this.form.submit()">
                    <?php for ($y = date('Y'); $y <= date('Y') + 5; $y++): ?>
                        <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </form>

            <!-- Members Top Div -->
            <div class="members-top" id="membersContainer">
                <?php while ($row = mysqli_fetch_assoc($membersRes)): ?>
                    <?php if (!in_array($row['employee_id'], $assignedEmpIds)): ?>
                        <div class="member-box" draggable="true" data-id="<?= $row['employee_id'] ?>">
                            <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                        </div>
                    <?php endif; ?>
                <?php endwhile; ?>
            </div>

            <!-- Shifts Row -->
            <div class="shift-row">
                <?php while ($shift = mysqli_fetch_assoc($shiftsRes)): ?>
                    <?php
                    $color = $shift['schedule_color'] ?? '#000000';
                    ?>
                    <div
                        class="shift-slot"
                        data-shift-id="<?= $shift['id'] ?>"
                        style="border-top: 5px solid <?= htmlspecialchars($color) ?>;">
                        <h4 style="color: <?= htmlspecialchars($color) ?>;">
                            <?= htmlspecialchars($shift['shift_name']) ?>
                            (<?= $shift['time_start'] . '-' . $shift['time_end'] ?>)
                        </h4>

                        <div class="assigned-container">
                            <?php if (isset($assignments[$shift['id']])): ?>
                                <?php foreach ($assignments[$shift['id']] as $empId):
                                    $empRes = mysqli_query(
                                        $conn,
                                        "SELECT first_name,last_name FROM employee_details WHERE employee_id=$empId"
                                    );
                                    $emp = mysqli_fetch_assoc($empRes);
                                ?>
                                    <div
                                        class="member-box assigned-member"
                                        draggable="true"
                                        data-member-id="<?= $empId ?>"
                                        data-shift-id="<?= $shift['id'] ?>"
                                        style="border-left: 4px solid <?= htmlspecialchars($color) ?>;">
                                        <?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>


            <!-- Buttons -->
            <div class="schedule-buttons">
                <button id="openAddModal">➕ Add Shift</button>
                <button id="openDeleteModal">🗑 Edit Shift</button>
            </div>

        </main>
    </div>

    <!-- Add Shift Modal -->
    <div id="addScheduleModal" class="modal">
        <div class="modal-content">
            <span class="close" id="closeAddModal">&times;</span>
            <h3>Add New Shift</h3>

            <form id="addShiftForm">
                <label>Shift Name:</label>
                <input type="text" id="shift_name" required>

                <label>Start Time:</label>
                <input type="time" id="time_start" required>

                <label>End Time:</label>
                <input type="time" id="time_end" required>

                <!-- NEW: Color -->
                <label>Shift Color:</label>
                <input type="color" id="schedule_color" value="#2196F3">

                <button type="submit">Add Shift</button>
            </form>
        </div>
    </div>

    <!-- Delete Shift Modal -->
    <div id="deleteScheduleModal" class="modal">
        <div class="modal-content">
            <span class="close" id="closeDeleteModal">&times;</span>
            <h3>Manage Shift Colors</h3>

            <ul id="deleteShiftList">
                <?php
                mysqli_data_seek($shiftsRes, 0);
                while ($shift = mysqli_fetch_assoc($shiftsRes)):
                    $color = $shift['schedule_color'] ?: '#000000';
                ?>
                    <li style="display:flex; align-items:center; gap:10px; margin-bottom:8px;">

                        <!-- color picker -->
                        <input
                            type="color"
                            class="shift-color-picker"
                            value="<?= htmlspecialchars($color) ?>"
                            data-id="<?= $shift['id'] ?>"
                            title="Change shift color">

                        <!-- shift label -->
                        <span style="flex:1;">
                            <?= htmlspecialchars(
                                $shift['shift_name'] . ' ' .
                                    $shift['time_start'] . '-' .
                                    $shift['time_end']
                            ) ?>
                        </span>

                        <!-- delete button -->
                        <button
                            class="delete-shift"
                            data-id="<?= $shift['id'] ?>">
                            Delete
                        </button>
                    </li>
                <?php endwhile; ?>
            </ul>
        </div>
    </div>


    <script>
        const month = <?= $month ?>;
        const year = <?= $year ?>;
    </script>
    <script src="js/schedule.js"></script>
</body>

</html>