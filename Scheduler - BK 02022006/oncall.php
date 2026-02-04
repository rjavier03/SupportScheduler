<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include 'inc/db.php';
date_default_timezone_set('Asia/Manila');

// ============================
// Month and Year
// ============================
$month = $_GET['month'] ?? date('n');
$year  = $_GET['year']  ?? date('Y');

$currentYear = date('Y');
if ($year < $currentYear) {
    $year = $currentYear;
}

// ============================
// Department Cookie
// ============================
$department = $_COOKIE['department'] ?? '';

// ============================
// Fetch Oncall Assignments
// ============================
$oncallAssignments = [];
$res = mysqli_query($conn, "
    SELECT oc.employee_id, oc.date_oncall, oc.shift_name
    FROM employee_oncall oc
    JOIN employee_details ed ON oc.employee_id = ed.employee_id
    WHERE MONTH(oc.date_oncall) = $month
      AND YEAR(oc.date_oncall) = $year
      AND ed.department = '$department'
");

while ($row = mysqli_fetch_assoc($res)) {
    $oncallAssignments[$row['date_oncall']][$row['shift_name']][] = $row['employee_id'];
}


$department = $_COOKIE['department'] ?? '';

// Default to no multiple shift
$multipleShift = 'no';

// Fetch from department table
$stmt = $conn->prepare("SELECT multiple_shift FROM department WHERE name = ?");
$stmt->bind_param("s", $department);
$stmt->execute();
$stmt->bind_result($multipleShiftValue);
if ($stmt->fetch() && !empty($multipleShiftValue)) {
    $multipleShift = $multipleShiftValue; // 'yes' or 'no'
}
$stmt->close();


// ============================
// Fetch Shifts (GCSSS only)
// ============================
$shifts = [];
if ($multipleShift === 'yes') {
    $shiftRes = mysqli_query($conn, "
        SELECT shift_name, shift_start, shift_end
        FROM oncall_shiftschedule
        ORDER BY shift_start
    ");
    while ($s = mysqli_fetch_assoc($shiftRes)) {
        $s['shift_start'] = date('H:i', strtotime($s['shift_start']));
        $s['shift_end']   = date('H:i', strtotime($s['shift_end']));
        $shifts[] = $s;
    }
}

// ============================
// Fetch Members
// ============================
$membersRes = mysqli_query($conn, "
    SELECT employee_id, first_name, last_name
    FROM employee_details
    WHERE department = '$department'
      AND oncall = 'YES'
    ORDER BY first_name
");

// ============================
// Generate Weekend Pairs (FIXED)
// ============================
$weekendPairs = [];
$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
$tempPair = [];

for ($d = 1; $d <= $daysInMonth; $d++) {
    $date = sprintf('%04d-%02d-%02d', $year, $month, $d);
    $dayName = date('l', strtotime($date));

    if ($dayName === 'Saturday' || $dayName === 'Sunday') {
        $tempPair[] = ['date' => $date, 'label' => $dayName];

        if (count($tempPair) === 2 || $dayName === 'Sunday') {
            $weekendPairs[] = $tempPair;
            $tempPair = [];
        }
    }
}

// 🔧 FIX: catch trailing Saturday (e.g. Jan 31)
if (!empty($tempPair)) {
    $weekendPairs[] = $tempPair;
}

// Fetch all holidays
$sql = "SELECT holiday_name, holiday_date, is_skeletal 
        FROM holidays 
        WHERE is_skeletal = 'YES' 
          AND MONTH(holiday_date) = ? 
        ORDER BY holiday_date ASC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $month);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    die("Query failed: " . mysqli_error($conn));
}

// Fetch skeletal holidays
$holidays = [];
while ($row = mysqli_fetch_assoc($result)) {
    $holidays[$row['holiday_date']] = $row;
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Oncall</title>
    <link rel="stylesheet" href="css/oncall.css">
</head>

<body>

    <div class="container">

        <?php include 'sidebar.php'; ?>

        <main class="content">
            <h1>Oncall Schedule</h1><br>
            <hr><br>
            <!-- ============================ -->
            <!-- Month / Year Filter -->
            <!-- ============================ -->
            <form method="GET" class="filter-bar">
                <label>
                    Month:
                    <select name="month" onchange="this.form.submit()">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?= $m ?>" <?= ($m == $month ? 'selected' : '') ?>>
                                <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </label>

                <label>
                    Year:
                    <select name="year" onchange="this.form.submit()">
                        <?php for ($y = $currentYear; $y <= $currentYear + 5; $y++): ?>
                            <option value="<?= $y ?>" <?= ($y == $year ? 'selected' : '') ?>>
                                <?= $y ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </label>
            </form>
            <br>

            <!-- ============================ -->
            <!-- Members Pool -->
            <!-- ============================ -->
            <div class="members-top" id="membersContainer">
                <?php while ($m = mysqli_fetch_assoc($membersRes)): ?>
                    <div class="member-box" draggable="true" data-id="<?= $m['employee_id'] ?>">
                        <?= htmlspecialchars($m['first_name'] . ' ' . $m['last_name']) ?>
                    </div>
                <?php endwhile; ?>
            </div>

            <!-- ============================ -->
            <!-- Weekend Layout -->
            <!-- ============================ -->
            <div class="weekend-container">

                <?php foreach ($weekendPairs as $pair): ?>
                    <div class="weekend-pair">

                        <?php foreach ($pair as $day): ?>
                            <div class="weekend-slot" data-date="<?= $day['date'] ?>">
                                <div class="date-label"><?= $day['label'] ?></div>
                                <div class="date-sub-label"><?= date('M d, Y', strtotime($day['date'])) ?></div>

                                <?php if ($multipleShift === 'yes'): ?>
                                    <?php foreach ($shifts as $shift): ?>
                                        <div class="shift-slot"
                                            data-date="<?= $day['date'] ?>"
                                            data-shift="<?= $shift['shift_name'] ?>">

                                            <div class="shift-label">
                                                <?= htmlspecialchars($shift['shift_name']) ?>
                                                (<?= $shift['shift_start'] . '-' . $shift['shift_end'] ?>)
                                            </div>

                                            <div class="assigned-container">
                                                <?php
                                                $assigned = $oncallAssignments[$day['date']][$shift['shift_name']] ?? [];
                                                foreach ($assigned as $empId):
                                                    $empRes = mysqli_query($conn, "
                                            SELECT first_name, last_name
                                            FROM employee_details
                                            WHERE employee_id = $empId
                                        ");
                                                    $emp = mysqli_fetch_assoc($empRes);
                                                ?>
                                                    <div class="member-box assigned-member"
                                                        draggable="true"
                                                        data-member-id="<?= $empId ?>">
                                                        <?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>

                                <?php else: ?>
                                    <div class="shift-slot" data-date="<?= $day['date'] ?>" data-shift="">
                                        <div class="shift-label">Whole Day</div>
                                        <div class="assigned-container">
                                            <?php
                                            $assigned = $oncallAssignments[$day['date']][''] ?? [];
                                            foreach ($assigned as $empId):
                                                $empRes = mysqli_query($conn, "
                                        SELECT first_name, last_name
                                        FROM employee_details
                                        WHERE employee_id = $empId
                                    ");
                                                $emp = mysqli_fetch_assoc($empRes);
                                            ?>
                                                <div class="member-box assigned-member"
                                                    draggable="true"
                                                    data-member-id="<?= $empId ?>">
                                                    <?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                            </div>
                        <?php endforeach; ?>

                    </div>
                <?php endforeach; ?>


                <?php if (!empty($holidays)): ?>
                    <div class="skeletal-header">
                        <div class="vertical-line"></div>
                        <h2 class="duty">Skeletal Duty</h2>
                    </div>

                <?php endif; ?>
                <?php foreach ($holidays as $holiday): ?>
                    <div class="skeletal" data-date="<?= $holiday['holiday_date'] ?>">
                        <div class="date-label">Holiday: <?= htmlspecialchars($holiday['holiday_name']) ?></div>
                        <div class="date-sub-label"><?= date('M d, Y', strtotime($holiday['holiday_date'])) ?></div>
                        <?php
                        $shifts = [];

                        $shiftRes = mysqli_query($conn, "
                                SELECT shift_name, shift_start, shift_end
                                FROM oncall_shiftschedule
                                ORDER BY shift_start
                            ");
                        while ($s = mysqli_fetch_assoc($shiftRes)) {
                            $s['shift_start'] = date('H:i', strtotime($s['shift_start']));
                            $s['shift_end']   = date('H:i', strtotime($s['shift_end']));
                            $shifts[] = $s;
                        }

                        ?>
                        <?php foreach ($shifts as $shift): ?>
                            <div class="shift-slot"
                                data-date="<?= $holiday['holiday_date'] ?>"
                                data-shift="<?= $shift['shift_name'] ?>">

                                <div class="shift-label">
                                    <?= htmlspecialchars($shift['shift_name']) ?>
                                    (<?= $shift['shift_start'] . '-' . $shift['shift_end'] ?>)
                                </div>

                                <div class="assigned-container">
                                    <?php
                                    $assigned = $oncallAssignments[$holiday['holiday_date']][$shift['shift_name']] ?? [];
                                    foreach ($assigned as $empId):
                                        $empRes = mysqli_query($conn, "
                                SELECT first_name, last_name
                                FROM employee_details
                                WHERE employee_id = $empId
                            ");
                                        $emp = mysqli_fetch_assoc($empRes);
                                    ?>
                                        <div class="member-box assigned-member"
                                            draggable="true"
                                            data-member-id="<?= $empId ?>">
                                            <?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                    </div>
                <?php endforeach; ?>
            </div>

        </main>
    </div>

    <script src="js/oncall.js"></script>
</body>

</html>