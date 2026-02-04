<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include 'inc/db.php';
date_default_timezone_set('Asia/Manila');
$month       = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n'); // 1-12
$year        = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$shiftFilter = $_GET['shift'] ?? '';
$dutyType = $_GET['duty_type'] ?? ''; // NEW FILTER
$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
$department = $_COOKIE['department'] ?? '';
$currentMonth = (int)date('n'); // 1-12
/* =========================
   SHIFTS
========================= */
$shifts = [];
$res = mysqli_query($conn, "
    SELECT *
    FROM shift_timeschedule
    WHERE department = '" . mysqli_real_escape_string($conn, $department) . "'
    ORDER BY time_start
");

while ($r = mysqli_fetch_assoc($res)) {
    $shifts[$r['id']] = $r;
}


/* =========================
   MEMBERS
========================= */
$members = [];
$sql = "
    SELECT 
        ed.employee_id,
        ed.first_name AS name,
        ed.mobile_number AS contact_number,
        ed.oncall_notes,
        COALESCE(MIN(st.time_start), '00:00') AS start_time
    FROM employee_details ed
    LEFT JOIN employee_schedule es
        ON ed.employee_id = es.employee_id
        AND es.month = $month
        AND es.year = $year
    LEFT JOIN shift_timeschedule st
        ON es.shift_id = st.id
    WHERE ed.department='$department'
";

if ($shiftFilter) $sql .= " AND st.id = $shiftFilter";

$sql .= "
    GROUP BY ed.employee_id, ed.first_name, ed.last_name, ed.mobile_number, ed.oncall_notes
    ORDER BY start_time ASC, ed.first_name ASC
";

$res = mysqli_query($conn, $sql);
while ($r = mysqli_fetch_assoc($res)) {
    $members[$r['employee_id']] = $r;
}

/* =========================
   SCHEDULES (Mon–Fri)
========================= */
$schedules = [];
$res = mysqli_query($conn, "
    SELECT employee_id, shift_id
    FROM employee_schedule
    WHERE month=$month AND year=$year
");
while ($r = mysqli_fetch_assoc($res)) {
    for ($d = 1; $d <= $daysInMonth; $d++) {
        if (date('N', strtotime("$year-$month-$d")) <= 5) {
            $schedules[$r['employee_id']][$d] = $r['shift_id'];
        }
    }
}

/* =========================
   HOLIDAYS
========================= */
$holidays = [];
$res = mysqli_query($conn, "
    SELECT Holiday_name, Holiday_date
    FROM holidays
    WHERE YEAR(Holiday_date)=$year
      AND MONTH(Holiday_date)=$month
");
while ($r = mysqli_fetch_assoc($res)) {
    $dt = DateTime::createFromFormat('Y-m-d', $r['Holiday_date']);
    if ($dt) $holidays[(int)$dt->format('j')] = $r['Holiday_name'];
}

/* =========================
   RTO DATES
========================= */
$rtoDates = [];
$stmt = $conn->prepare("
    SELECT rto_date
    FROM rto_schedule
    WHERE MONTH(rto_date) = ? 
      AND YEAR(rto_date) = ? 
      AND department = ?
");
$stmt->bind_param("iis", $month, $year, $department);
$stmt->execute();
$res = $stmt->get_result();

while ($r = $res->fetch_assoc()) {
    $day = (int)date('j', strtotime($r['rto_date']));
    $rtoDates[$day] = 'RTO';
}

/* =========================
   LEAVES
========================= */
$leaves = [];
$res = mysqli_query($conn, "
    SELECT employee_id, `start`, `end`, note
    FROM employee_leave
    WHERE (`start` <= LAST_DAY('$year-$month-01'))
      AND (`end` >= '$year-$month-01')
");
while ($r = mysqli_fetch_assoc($res)) {
    $s = strtotime($r['start']);
    $e = strtotime($r['end']);
    for ($d = $s; $d <= $e; $d += 86400) {
        if (date('n', $d) == $month && date('Y', $d) == $year) {
            $leaves[$r['employee_id']][date('j', $d)] = $r;
        }
    }
}

/* =========================
   ONCALL
========================= */
$oncall = [];
$res = mysqli_query($conn, "
    SELECT 
        oc.employee_id, 
        oc.date_oncall, 
        oc.shift_name, 
        oc.notes,
        ss.shift_start, 
        ss.shift_end
    FROM employee_oncall oc
    LEFT JOIN oncall_shiftschedule ss
        ON oc.shift_name = ss.shift_name
    WHERE MONTH(oc.date_oncall) = $month
      AND YEAR(oc.date_oncall) = $year
");
while ($r = mysqli_fetch_assoc($res)) {
    $day = (int)date('j', strtotime($r['date_oncall']));
    $oncall[$r['employee_id']][$day] = $r;
}

/* =========================
   APPLY WEEKEND_SKELETAL FILTER
========================= */
if ($dutyType === 'weekend_skeletal') {
    foreach ($members as $empId => $m) {
        if (!isset($oncall[$empId]) || empty($oncall[$empId])) {
            unset($members[$empId]);
        }
    }
}
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Monthly Schedule</title>
    <link rel="stylesheet" href="css/summary.css">
    <script>
        function openModal(title, content) {
            const modal = document.getElementById('modal');
            const modalTitle = document.getElementById('modalTitle');
            const modalBody = document.getElementById('modalBody');

            // Set the title
            modalTitle.innerText = title;

            // Clear previous content
            modalBody.innerHTML = '';

            // Add new content
            if (typeof content === 'string') {
                modalBody.innerHTML = content; // accept HTML string
            } else if (content instanceof HTMLElement) {
                modalBody.appendChild(content); // accept element
            } else if (Array.isArray(content)) {
                content.forEach(el => modalBody.appendChild(el)); // accept array of elements
            }

            modal.style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('modal').style.display = 'none';
        }
    </script>
</head>

<body>
    <div class="container">
        <?php include 'sidebar.php'; ?>

        <div class="content">
            <h2>Summary | <?= date('F Y', strtotime("$year-$month-1")) ?> Schedule</h2>
            <div class="zoom-control">
                <label for="zoomRange">Cell Size:</label>
                <input type="range" id="zoomRange" min="50" max="200" value="100">
                <span id="zoomValue">100%</span>
            </div>
            <hr><br>

            <!-- Filter Form -->
            <form method="get">
                Month:
                <select name="month" onchange="this.form.submit()">
                    <?php
                    $currentMonth = (int)date('n'); // current month
                    for ($m = 1; $m <= 12; $m++):
                        // Use $month if set from GET, otherwise default to current month
                        $selected = ($m === $month) ? 'selected' : '';
                    ?>
                        <option value="<?= $m ?>" <?= $selected ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                    <?php endfor; ?>
                </select>

                Year:
                <select name="year" onchange="this.form.submit()">
                    <?php for ($y = date('Y'); $y <= date('Y') + 5; $y++): ?>
                        <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
                Shift:
                <select name="shift" onchange="this.form.submit()">
                    <option value="">All</option>
                    <?php foreach ($shifts as $id => $s): ?>
                        <option value="<?= $id ?>" <?= $id == $shiftFilter ? 'selected' : '' ?>><?= htmlspecialchars($s['shift_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                Duty Type:
                <select name="duty_type" onchange="this.form.submit()">
                    <option value="">All</option>
                    <option value="weekend_skeletal" <?= $dutyType === 'weekend_skeletal' ? 'selected' : '' ?>>Weekend Duty/Skeletal</option>
                </select>
            </form>

            <br>

            <!-- Table Wrapper -->
            <div class="table-wrapper">
                <table id="scheduleTable" <?= $dutyType === 'weekend_skeletal' ? 'class="weekend-filter"' : '' ?>>
                    <thead>
                        <?php if ($dutyType === 'weekend_skeletal'): ?>
                            <?php
                            // ----------------------------
                            // ADD: Compute visible days
                            // ----------------------------
                            $visibleDays = [];

                            if ($dutyType === 'weekend_skeletal') {
                                foreach ($oncall as $empOncall) {
                                    foreach ($empOncall as $day => $row) {
                                        $visibleDays[$day] = true;
                                    }
                                }
                                ksort($visibleDays); // chronological order
                            } else {
                                for ($d = 1; $d <= $daysInMonth; $d++) {
                                    $visibleDays[$d] = true;
                                }
                            }
                            ?>

                            <tr>
                                <th>Member</th>
                                <?php foreach (array_keys($visibleDays) as $d): ?>
                                    <?php
                                    $cls = [];
                                    $title = '';
                                    $fullDate = "$year-$month-$d";

                                    if (date('N', strtotime($fullDate)) >= 6) $cls[] = 'weekend';
                                    if (isset($holidays[$d])) {
                                        $cls[] = 'holiday';
                                        $title = $holidays[$d];
                                    }
                                    if (isset($rtoDates[$d])) {
                                        $cls[] = 'rto';
                                        if (!$title) $title = 'RTO';
                                    }
                                    ?>
                                    <<th class="<?= implode(' ', $cls) ?>"
                                        <?php if ($title): ?>
                                        onclick="openModal(
            '<?= htmlspecialchars($title) ?>',
            `<?= htmlspecialchars($title) ?><br><?= date('M d, Y', strtotime($fullDate)) ?>`
        )"
                                        <?php endif; ?>>
                                        <?= $d ?><br><?= date('D', strtotime($fullDate)) ?>
                                        </th>

                                    <?php endforeach; ?>
                            </tr>

                        <?php else: ?>
                            <tr>
                                <th>Member</th>
                                <?php for ($d = 1; $d <= $daysInMonth; $d++):
                                    $cls = [];
                                    $title = '';
                                    $fullDate = "$year-$month-$d";

                                    if (date('N', strtotime($fullDate)) >= 6) $cls[] = 'weekend';
                                    if (isset($holidays[$d])) {
                                        $cls[] = 'holiday';
                                        $title = $holidays[$d];
                                    }
                                    if (isset($rtoDates[$d])) {
                                        $cls[] = 'rto';
                                        if (!$title) $title = 'RTO';
                                    }
                                    $clsStr = implode(' ', $cls);
                                ?>
                                    <th class="<?= $clsStr ?>"
                                        <?php if ($title): ?>
                                        onclick="openModal(
            '<?= htmlspecialchars($title . ' | ' . date('M d Y', strtotime($fullDate))) ?>',
            '<?= htmlspecialchars($title) ?>'
        )"
                                        <?php endif; ?>>
                                        <?= $d ?><br><?= date('D', strtotime($fullDate)) ?>
                                    </th>

                                <?php endfor; ?>
                            </tr>
                        <?php endif; ?>
                    </thead>
                    <tbody>
                        <?php foreach ($members as $empId => $m): ?>
                            <tr>
                                <td class="fixed-column"><?= htmlspecialchars($m['name']) ?></td>

                                <?php
                                $day = 1;
                                if ($dutyType != 'weekend_skeletal') {

                                    while ($day <= $daysInMonth) {
                                        if (isset($oncall[$empId][$day])) {
                                            $oc = $oncall[$empId][$day];

                                            // Employee info
                                            $employeeName = htmlspecialchars($m['name']);
                                            $contact      = htmlspecialchars($m['contact_number'] ?? '');
                                            $shiftName    = !empty($oc['shift_name']) ? htmlspecialchars($oc['shift_name']) : 'Whole Day';
                                            $note         = !empty($m['oncall_notes']) ? htmlspecialchars($m['oncall_notes']) : 'No note';

                                            // Date info
                                            $dateRaw = $oc['date_oncall'] ?? null;
                                            $dateFormatted = ($dateRaw && strtotime($dateRaw)) ? date('M d Y', strtotime($dateRaw)) : 'N/A';
                                            $dayOfWeek = $dateRaw ? date('N', strtotime($dateRaw)) : 1;

                                            // Determine cell text and modal title prefix
                                            if ($oc['notes'] === 'Holiday Skeletal Duty') {
                                                $cellText    = 'DUTY';
                                                $titlePrefix = 'Holiday Duty';
                                            } else {
                                                $cellText    = 'ON-CALL';
                                                $titlePrefix = ($dayOfWeek >= 6) ? 'Weekend On-Call' : 'Weekday On-Call';
                                            }

                                            // Modal title
                                            $title = "$titlePrefix | $dateFormatted";

                                            // Modal content (HTML)
                                            $modalContent = "<p><strong>Name:</strong> $employeeName</p>"
                                                . "<p><strong>Shift:</strong> $shiftName</p>"
                                                . "<p><strong>Contact No:</strong> $contact</p>"
                                                . "<p><strong>Note:</strong> $note</p>";

                                            // Escape for JS
                                            $modalContentJs = str_replace(["\n", "'"], ['', "\\'"], $modalContent);
                                            $titleJs        = str_replace("'", "\\'", $title);
                                            // Get only the first word of shift name
                                            // Shorten shift name to first word for display
                                            $shiftShort = explode(' ', $shiftName)[0]; // or use strtok($shiftName, ' ')

                                            // Add cell text as a class (lowercase, safe for CSS)
                                            $cellClass = strtolower($cellText); // "DUTY" -> "duty", "ON-CALL" -> "on-call"

                                            // Output the table cell
                                            echo "<td class='oncall $cellClass' onclick=\"openModal('$titleJs','$modalContentJs')\">$cellText<br>$shiftShort</td>";



                                            $day++;
                                            continue;
                                        }



                                        if (date('N', strtotime("$year-$month-$day")) >= 6) {
                                            echo "<td class='weekend'></td>";
                                            $day++;
                                            continue;
                                        }

                                        if (isset($leaves[$empId][$day])) {
                                            $leave = $leaves[$empId][$day];
                                            $empName = htmlspecialchars($m['name']);
                                            $leaveDate = htmlspecialchars(date('M d Y', strtotime("$year-$month-$day")));
                                            $leaveType = htmlspecialchars($leave['type'] ?? 'Leave');

                                            $modalContent = "Name: $empName\nDate: $leaveDate\nLeaveType: $leaveType";
                                            $modalContentJs = str_replace(["\n", "'"], ["\\n", "\\'"], $modalContent);

                                            echo "<td class='leave' onclick=\"openModal('Leave','$modalContentJs')\">LEAVE</td>";
                                            $day++;
                                            continue;
                                        }

                                        if (!isset($schedules[$empId][$day])) {
                                            echo "<td></td>";
                                            $day++;
                                            continue;
                                        }

                                        $shiftId = $schedules[$empId][$day];
                                        $span = 1;
                                        $n = $day + 1;
                                        while ($n <= $daysInMonth) {
                                            if (date('N', strtotime("$year-$month-$n")) >= 6) break;
                                            if (isset($holidays[$n])) break;
                                            if (isset($leaves[$empId][$n])) break;
                                            if (isset($oncall[$empId][$n])) break;
                                            if (!isset($schedules[$empId][$n])) break;
                                            if ($schedules[$empId][$n] != $shiftId) break;
                                            $span++;
                                            $n++;
                                        }
                                        $color = $shifts[$shiftId]['schedule_color'] ?? '#000000';

                                        echo "<td class='shift-cell' colspan='$span' style='background-color: " . htmlspecialchars($color) . "; color: #fff;'>";

                                        $shiftName = $shifts[$shiftId]['shift_name'];
                                        if ($span < 3 && strpos($shiftName, '/') !== false) {
                                            $parts = explode('/', $shiftName);
                                            $displayName = trim($parts[1]);
                                        } else {
                                            $displayName = $shiftName;
                                        }

                                        echo htmlspecialchars($displayName) . "<br>";

                                        $start = date('H:i', strtotime($shifts[$shiftId]['time_start']));
                                        $end   = date('H:i', strtotime($shifts[$shiftId]['time_end']));
                                        echo htmlspecialchars($start) . " - " . htmlspecialchars($end);

                                        echo "</td>";
                                        $day += $span;
                                    }
                                } else {
                                    foreach (array_keys($visibleDays) as $day) {

                                        if (isset($oncall[$empId][$day])) {
                                            $oc = $oncall[$empId][$day];
                                            $employeeName = htmlspecialchars($m['name']);
                                            $contact      = htmlspecialchars($m['contact_number'] ?? '');
                                            $shiftName    = !empty($oc['shift_name']) ? htmlspecialchars($oc['shift_name']) : 'Whole Day';
                                            $note         = !empty($m['oncall_notes']) ? htmlspecialchars($m['oncall_notes']) : 'No note';

                                            $dateRaw = $oc['date_oncall'] ?? null;
                                            $dateFormatted = ($dateRaw && strtotime($dateRaw)) ? date('M d Y', strtotime($dateRaw)) : 'N/A';
                                            $dayOfWeek = $dateRaw ? date('N', strtotime($dateRaw)) : 1;
                                            $title = ($dayOfWeek >= 6 ? 'Weekend' : 'Weekday') . " On-Call | $dateFormatted";

                                            $modalContent = "Name: $employeeName\nShift: $shiftName\nContact No: $contact\nNote: $note";

                                            $modalContentJs = str_replace(["\n", "'"], ["\\n", "\\'"], $modalContent);
                                            $titleJs = str_replace("'", "\\'", $title);

                                            // ✅ Change ON-CALL to Duty if notes == 'Holiday Skeletal Duty'
                                            $cellText = ($oc['notes'] === 'Holiday Skeletal Duty') ? 'DUTY' : 'ON-CALL';

                                            echo "<td class='oncall' onclick=\"openModal('$titleJs','$modalContentJs','','oncall')\">$cellText</td>";
                                            continue;
                                        }

                                        // In weekend_skeletal mode, other days are just empty cells
                                        if ($dutyType === 'weekend_skeletal') {
                                            echo "<td></td>";
                                            continue;
                                        }

                                        // ⬇️ original weekday/shift/leave logic continues untouched ⬇️
                                    }
                                }
                                ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="legend-container">
                <h1>Legends</h1>
                <div class="color-picker-wrapper">
                    <div class="color-column">
                        <label>Holiday: <input type="color" id="holidayColor" value="#fef3c7"></label>
                        <label>On-Call: <input type="color" id="oncallColor" value="#d6a9d1"></label>
                    </div>
                    <div class="color-column">
                        <label>Shift: <input type="color" id="shiftColor" value="#e0f7fa"></label>
                        <label>Leave: <input type="color" id="leaveColor" value="#fee2e2"></label>
                    </div>
                    <div class="color-column">
                        <label>RTO: <input type="color" id="rtoColor" value="#c7d5ff"></label>
                        <label>Weekend: <input type="color" id="weekendColor" value="#f0f0f0"></label>
                    </div>
                    <div class="color-column">
                        <label>Weekday: <input type="color" id="weekdayColor" value="#ffffff"></label>
                    </div>
                </div>
            </div>

            <!-- MODAL -->
            <div class="modal" id="modal" onclick="closeModal()">
                <div class="modal-box" onclick="event.stopPropagation()">
                    <span class="modal-close" onclick="closeModal()">×</span>
                    <h3 id="modalTitle"></h3>
                    <pre id="modalBody" style="white-space: pre-wrap;"></pre>
                </div>
            </div>

            <script src="js/summary.js"></script>

</body>

</html>