<?php
include 'inc/db.php';
ini_set('display_errors', 1);
error_reporting(E_ALL);

// --------------------
// Filters
// --------------------
$employee_filter = $_GET['employee'] ?? '';
$month_filter    = $_GET['month'] ?? '';
$type_filter     = $_GET['type'] ?? '';
$page            = max(1, intval($_GET['page'] ?? 1));
$perPage         = 10;
$offset          = ($page - 1) * $perPage;
$department      = $_COOKIE['department'] ?? '';
$department      = mysqli_real_escape_string($conn, $department);

date_default_timezone_set('Asia/Manila');

$currentYear = (int)date('Y');
$prevYear    = $currentYear - 1;
$currentMonth = (int)date('n'); // 1-12
$leavePerMonth = 1.25;

// --------------------
// Update accumulated leave for current year for all employees in department
// --------------------
$empRes = mysqli_query($conn, "SELECT employee_id FROM employee_details WHERE department='$department'");
while ($emp = mysqli_fetch_assoc($empRes)) {
    $empId = (int)$emp['employee_id'];

    // Check if record for current year exists
    $check = mysqli_query($conn, "SELECT id FROM accumulated_leave WHERE employee_id=$empId AND year=$currentYear LIMIT 1");
    if (mysqli_num_rows($check) > 0) {
        $update = $conn->prepare("UPDATE accumulated_leave SET current_leave=?, last_date_updated=NOW() WHERE employee_id=? AND year=?");
        $accumulatedThisYear = $leavePerMonth * $currentMonth;
        $update->bind_param("dii", $accumulatedThisYear, $empId, $currentYear);
        $update->execute();
        $update->close();
    } else {
        $insert = $conn->prepare("INSERT INTO accumulated_leave (employee_id, year, current_leave, last_date_updated) VALUES (?, ?, ?, NOW())");
        $accumulatedThisYear = $leavePerMonth * $currentMonth;
        $insert->bind_param("iid", $empId, $currentYear, $accumulatedThisYear);
        $insert->execute();
        $insert->close();
    }
}

// --------------------
// Fetch Employees
// --------------------
$empRes = mysqli_query($conn, "SELECT employee_id, CONCAT(first_name,' ',last_name) AS name FROM employee_details WHERE department='$department' ORDER BY first_name");
$employees = mysqli_fetch_all($empRes, MYSQLI_ASSOC);

// --------------------
// Fetch Leave Types
// --------------------
$typeRes = mysqli_query($conn, "SELECT id, leave_name FROM type_of_leave");
$leaveTypes = mysqli_fetch_all($typeRes, MYSQLI_ASSOC);

// Map leave types
$leaveTypeMap = [];
foreach ($leaveTypes as $type) {
    $leaveTypeMap[$type['id']] = $type['leave_name'];
}

// --------------------
// Build Leaves SQL
// --------------------
$sqlWhere = "WHERE e.department='$department'";
if ($employee_filter) $sqlWhere .= " AND l.employee_id=" . intval($employee_filter);
if ($month_filter) {
    $sqlWhere .= " AND (
        (MONTH(l.start) = " . intval($month_filter) . ") 
        OR (MONTH(l.end) = " . intval($month_filter) . ") 
        OR (l.start <= LAST_DAY(CONCAT(YEAR(l.start), '-', " . intval($month_filter) . ", '-01')) 
            AND l.end >= CONCAT(YEAR(l.start), '-', " . intval($month_filter) . ", '-01'))
    )";
}
if ($type_filter) $sqlWhere .= " AND l.type_of_leave=" . intval($type_filter);

// --------------------
// Pagination count
// --------------------
$countSql = "SELECT COUNT(*) as total 
             FROM employee_leave l 
             JOIN employee_details e ON l.employee_id=e.employee_id 
             $sqlWhere";
$countRes = mysqli_query($conn, $countSql);
$totalRows = mysqli_fetch_assoc($countRes)['total'];
$totalPages = max(1, ceil($totalRows / $perPage));

// --------------------
// Fetch leaves
// --------------------
$sql = "SELECT l.*, CONCAT(e.first_name,' ',e.last_name) AS employee_name
        FROM employee_leave l
        JOIN employee_details e ON l.employee_id=e.employee_id
        $sqlWhere
        ORDER BY l.start ASC
        LIMIT $offset, $perPage";
$leaveRes = mysqli_query($conn, $sql);
$leaves = mysqli_fetch_all($leaveRes, MYSQLI_ASSOC);

// Fetch all leaves in the department
// 1. Store the SQL query as a string
// Make sure $department is properly escaped
$departmentEscaped = mysqli_real_escape_string($conn, $department);

$allLeaveSql = "
    SELECT 
        e.first_name,
        l.start,
        l.end,
        COALESCE(st.shift_name, 'Whole Day') AS shift_name,
        tl.leave_name
    FROM employee_leave l
    JOIN employee_details e ON l.employee_id = e.employee_id
    LEFT JOIN employee_schedule sch 
        ON sch.employee_id = l.employee_id
        AND sch.month = MONTH(l.start)
        AND sch.year = YEAR(l.start)
    LEFT JOIN shift_timeschedule st ON st.id = sch.shift_id
    LEFT JOIN type_of_leave tl ON tl.id = l.type_of_leave
    WHERE e.department = '$departmentEscaped'
";

$allLeaveRes = mysqli_query($conn, $allLeaveSql);
if (!$allLeaveRes) {
    die("MySQL Error: " . mysqli_error($conn) . "<br>Query: " . $allLeaveSql);
}
$allLeaves = mysqli_fetch_all($allLeaveRes, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Employee Leave</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/leave.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .autocomplete-items {
            position: absolute;
            border: 1px solid #ccc;
            background: #fff;
            max-height: 200px;
            overflow-y: auto;
            z-index: 999;
            width: 100%;
        }

        .autocomplete-items div {
            padding: 8px;
            cursor: pointer;
        }

        .autocomplete-active {
            background-color: #3b82f6;
            color: #fff;
        }
    </style>
</head>

<body>
    <div class="container">
        <?php include 'sidebar.php'; ?>
        <main class="content">
            <h1>Employee Leaves</h1><br>
            <hr><br>

            <!-- Filters -->
            <form class="month-year-form" method="get">
                <label>Employee:</label>
                <select name="employee" id="filterEmployee">
                    <option value="">All</option>
                    <?php foreach ($employees as $row): ?>
                        <option value="<?= $row['employee_id'] ?>" <?= $row['employee_id'] == $employee_filter ? 'selected' : '' ?>><?= htmlspecialchars($row['name']) ?></option>
                    <?php endforeach; ?>
                </select>

                <label>Month:</label>
                <select name="month" id="filterMonth">
                    <option value="">All</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $m == $month_filter ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                    <?php endfor; ?>
                </select>

                <label>Type:</label>
                <select name="type" id="filterType">
                    <option value="">All</option>
                    <?php foreach ($leaveTypes as $row): ?>
                        <option value="<?= $row['id'] ?>" <?= $row['id'] == $type_filter ? 'selected' : '' ?>><?= htmlspecialchars($row['leave_name']) ?></option>
                    <?php endforeach; ?>
                </select>

            </form>

            <button id="openAddLeave" class="add-button">➕ Add Leave</button>
            <button id="openLeaveCount" class="add-button leave-count-btn">📊 View Leave Count</button>

            <!-- Leave Table -->
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Number of Days</th>
                        <th>eHR ID</th>
                        <th>Type</th>
                        <th>Note</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($leaves) > 0): ?>
                        <?php foreach ($leaves as $row): ?>
                            <tr data-id="<?= $row['ID'] ?>" data-employee="<?= $row['employee_id'] ?>" data-type="<?= $row['type_of_leave'] ?>">
                                <td class="emp-name"><?= htmlspecialchars($row['employee_name']) ?></td>
                                <td class="start"><?= $row['start'] ?></td>
                                <td class="end"><?= $row['end'] ?></td>
                                <td class="num_days"><?= $row['number_of_day'] ?></td>
                                <td class="eHR_id"><?= htmlspecialchars($row['eHR_id']) ?></td>
                                <td class="type"><?= htmlspecialchars($leaveTypeMap[$row['type_of_leave']] ?? '') ?></td>
                                <td class="note-cell"><?= htmlspecialchars($row['note']) ?></td>
                                <td>
                                    <button class="edit-leave">Edit</button>
                                    <button class="delete-leave">Delete</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align:center;">No leaves found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <?php $prevParams = $_GET;
                        $prevParams['page'] = $page - 1; ?>
                        <a href="?<?= http_build_query($prevParams) ?>">&laquo; Prev</a>
                    <?php endif; ?>

                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php $pageParams = $_GET;
                        $pageParams['page'] = $p; ?>
                        <a href="?<?= http_build_query($pageParams) ?>" class="<?= $p == $page ? 'active' : '' ?>"><?= $p ?></a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <?php $nextParams = $_GET;
                        $nextParams['page'] = $page + 1; ?>
                        <a href="?<?= http_build_query($nextParams) ?>">Next &raquo;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Leave Count Modal -->
            <div id="leaveCountModal" class="modal leave-count-panel">
                <div class="modal-content" style="width: 900px; max-width: 95%;">
                    <span class="close" id="closeLeaveCount">&times;</span>
                    <h3>📊 Leave Count Summary</h3><br>

                    <!-- Filter -->
                    <input type="text" id="leaveFilter" placeholder="🔍 Filter employee name..."
                        style="width:100%; padding:10px; margin-bottom:15px;">

                    <table class="data-table leave-count-table">
                        <thead>
                            <tr>
                                <th>Employee Name</th>
                                <th><?= $prevYear ?> Credits</th>
                                <th><?= $currentYear ?> Credits</th>
                                <th>Used Leave</th>
                                <th><?= $prevYear ?> Balance</th>
                                <th><?= $currentYear ?> Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $empSql = "SELECT e.employee_id, CONCAT(e.first_name,' ',e.last_name) AS employee_name,
                                          COALESCE(prev.current_leave,0) AS leave_prev,
                                          COALESCE(curr.current_leave,0) AS leave_current
                                   FROM employee_details e
                                   LEFT JOIN accumulated_leave prev ON prev.employee_id=e.employee_id AND prev.year=$prevYear
                                   LEFT JOIN accumulated_leave curr ON curr.employee_id=e.employee_id AND curr.year=$currentYear
                                   WHERE e.department='$department'
                                   ORDER BY e.first_name";

                            $empRes = mysqli_query($conn, $empSql);

                            while ($emp = mysqli_fetch_assoc($empRes)) {
                                $empId = (int)$emp['employee_id'];
                                $leavePrev = (float)$emp['leave_prev'];
                                $leaveCurrent = (float)$emp['leave_current'];
                                $usedLeave = 0;

                                $stmt = $conn->prepare("
                                SELECT start, COALESCE(number_of_day,0) AS days
                                FROM employee_leave
                                WHERE employee_id=? AND YEAR(start)=?
                            ");
                                $stmt->bind_param("ii", $empId, $currentYear);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                $stmt->close();

                                while ($row = $result->fetch_assoc()) {
                                    $leaveDate = strtotime($row['start']);
                                    $days = (float)$row['days'];
                                    if ($leaveDate < strtotime("$currentYear-04-01")) {
                                        $leavePrev -= $days;
                                    } else {
                                        $leaveCurrent -= $days;
                                    }
                                    $usedLeave += $days;
                                }

                                // Carry negative previous year balance to current year
                                if ($leavePrev < 0) {
                                    $leaveCurrent += $leavePrev;
                                    $leavePrev = 0;
                                }

                                echo "<tr class='leave-row'>
                                    <td>" . htmlspecialchars($emp['employee_name']) . "</td>
                                    <td>" . number_format($emp['leave_prev'], 2) . "</td>
                                    <td>" . number_format($emp['leave_current'], 2) . "</td>
                                    <td>" . number_format($usedLeave, 2) . "</td>
                                    <td><strong>" . number_format($leavePrev, 2) . "</strong></td>
                                    <td><strong>" . number_format($leaveCurrent, 2) . "</strong></td>
                                  </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="addLeaveModal" class="modal leave-count-panel">
                <div class="modal-content"> <span class="close" id="closeAddLeave">&times;</span>
                    <h3 id="modalTitle">Add Leave</h3>
                    <form id="addLeaveForm"> <input type="hidden" name="leave_id" value=""> <!-- Employee Input with autocomplete wrapper --> <label>Employee:</label>
                        <div class="autocomplete-wrapper" style="position: relative;"> <input type="text" id="employee_name" name="employee_name" autocomplete="off" required data-employees='<?= json_encode(array_column($employees, 'name')) ?>'>
                            <div id="employee_suggestions" class="autocomplete-items"></div>
                        </div> <!-- Dates with Flatpickr -->
                        <label>Dates:</label>
                        <input type="text" name="dates" id="leave_dates" placeholder="Select dates" required>
                        <div id="leaveConflicts" style="margin-top:5px; color:red;"></div>

                        <label>eHR ID:</label>
                        <input type="text" name="eHR_id">
                        <label>Type of Leave:</label>
                        <select name="type_of_leave" required> <?php foreach ($leaveTypes as $row): ?> <option value="<?= $row['id'] ?>"><?= htmlspecialchars($row['leave_name']) ?></option> <?php endforeach; ?> </select>
                        <label>Note:</label>
                        <input type="text" name="note"> <button type="submit">Save</button>
                    </form>
                </div>
            </div> <!-- Delete Modal -->
            <div id="deleteConfirm" class="modal">
                <div class="modal-content">
                    <p>Are you sure you want to delete this leave?</p> <button class="confirm-yes">Yes</button> <button class="confirm-no">No</button>
                </div>
            </div>
            <script>
                const leaveFilter = document.getElementById('leaveFilter');
                leaveFilter.addEventListener('input', () => {
                    const value = leaveFilter.value.toLowerCase();
                    document.querySelectorAll('.leave-row').forEach(row => {
                        const name = row.cells[0].textContent.toLowerCase();
                        row.style.display = name.includes(value) ? '' : 'none';
                    });
                });

                // Close modal
                document.getElementById('closeLeaveCount').onclick = () => {
                    document.getElementById('leaveCountModal').style.display = 'none';
                };
                window.onclick = e => {
                    if (e.target.id === 'leaveCountModal') {
                        document.getElementById('leaveCountModal').style.display = 'none';
                    }
                };
            </script>

            <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
            <script src="js/leave.js"></script>


            <script>
                const leavesByDate = {};
                <?php foreach ($allLeaves as $l):
                    $firstName = addslashes($l['first_name']);
                    $shiftName = addslashes($l['shift_name']);
                    $leaveType = addslashes($l['leave_name']);

                    $start = new DateTime($l['start'], new DateTimeZone('Asia/Manila'));
                    $end = new DateTime($l['end'], new DateTimeZone('Asia/Manila'));

                    for ($d = clone $start; $d <= $end; $d->modify('+1 day')):
                        $dateKey = $d->format('Y-m-d');
                ?>
                        if (!leavesByDate['<?= $dateKey ?>']) leavesByDate['<?= $dateKey ?>'] = [];
                        leavesByDate['<?= $dateKey ?>'].push('<?= $firstName ?> (<?= $shiftName ?> - <?= $leaveType ?>)');
                <?php endfor;
                endforeach; ?>
            </script>



</body>

</html>