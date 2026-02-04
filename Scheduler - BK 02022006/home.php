<?php
include 'inc/db.php';
date_default_timezone_set('Asia/Manila');

$today = date('Y-m-d');
$department = $_COOKIE['department'] ?? '';

/* -------------------------
   COLLECT UPCOMING EVENTS
--------------------------*/
$events = [];

/* LEAVES */
if (strcasecmp($department, 'General') === 0) {
    // General → no department filter
    $stmt = $conn->prepare("
        SELECT CONCAT(ed.first_name,' ',ed.last_name) AS name,
               el.start, el.end
        FROM employee_leave el
        JOIN employee_details ed 
            ON ed.employee_id = el.employee_id
        WHERE el.end >= ?
        ORDER BY el.start ASC
    ");
    $stmt->bind_param("s", $today);
} else {
    // Specific department → filter by department
    $stmt = $conn->prepare("
        SELECT CONCAT(ed.first_name,' ',ed.last_name) AS name,
               el.start, el.end
        FROM employee_leave el
        JOIN employee_details ed 
            ON ed.employee_id = el.employee_id
        WHERE el.end >= ? AND ed.department = ?
        ORDER BY el.start ASC
    ");
    $stmt->bind_param("ss", $today, $department);
}

// $stmt->bind_param("ss", $today, $department);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
    $startDate = date('M d Y', strtotime($r['start']));
    $endDate   = date('M d Y', strtotime($r['end']));
    $dateDisplay = ($r['start'] == $r['end']) ? $startDate : "$startDate - $endDate";

    $events[] = [
        'type' => 'leave',
        'start_date' => $r['start'],
        'date' => date('M d', strtotime($r['start'])),
        'html' => "<strong>{$r['name']}</strong> will be on leave <strong>$dateDisplay</strong>"
    ];
}
$stmt->close();

/* ONCALL */
if (strcasecmp($department, 'General') === 0) {
    // General → no department filter
    $stmt = $conn->prepare("
        SELECT eo.date_oncall, ed.first_name, ed.last_name,
               ed.mobile_number, ed.oncall_notes
        FROM employee_oncall eo
        JOIN employee_details ed 
            ON ed.employee_id = eo.employee_id
        WHERE eo.date_oncall >= ?
        ORDER BY eo.date_oncall ASC
    ");
    $stmt->bind_param("s", $today);
} else {
    // Specific department → filter by department
    $stmt = $conn->prepare("
        SELECT eo.date_oncall, ed.first_name, ed.last_name,
               ed.mobile_number, ed.oncall_notes
        FROM employee_oncall eo
        JOIN employee_details ed 
            ON ed.employee_id = eo.employee_id
        WHERE eo.date_oncall >= ? AND ed.department = ?
        ORDER BY eo.date_oncall ASC
    ");
    $stmt->bind_param("ss", $today, $department);
}

$stmt->execute();
$res = $stmt->get_result();
$oncallEvents = [];
while ($r = $res->fetch_assoc()) {
    $events[] = [
        'type' => 'oncall',
        'start_date' => $r['date_oncall'],
        'date' => date('M d', strtotime($r['date_oncall'])),
        'html' => "<strong>Weekend On-Call (" . date('l', strtotime($r['date_oncall'])) . ")</strong><br>
                   Assigned to: {$r['first_name']} {$r['last_name']}<br>
                   Contact: {$r['mobile_number']}<br>
                   Note: {$r['oncall_notes']}"
    ];
    $oncallEvents[] = $r;
}
$stmt->close();

/* HOLIDAYS */
$stmt = $conn->prepare("
    SELECT holiday_name, holiday_date
    FROM holidays
    WHERE holiday_date >= ?
    ORDER BY holiday_date ASC
");
$stmt->bind_param("s", $today);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
    $events[] = [
        'type' => 'holiday',
        'start_date' => $r['holiday_date'],
        'date' => date('M d', strtotime($r['holiday_date'])),
        'html' => "<strong>{$r['holiday_name']}</strong> <strong><br>" . date('M d Y', strtotime($r['holiday_date'])) . "</strong>"
    ];
}
$stmt->close();

/* ORDER EVENTS BY DATE */
usort($events, function ($a, $b) {
    return strtotime($a['start_date']) - strtotime($b['start_date']);
});

/* -------------------------
   RTO: 16th current month → 15th next month
--------------------------*/
/* -------------------------
   RTO CUTOFF: 16th current month → 15th next month
   If today is 1–15 → previous month 16 → current month 15
--------------------------*/
$todayDay = (int)date('j'); // Day of the month (1–31)

if ($todayDay <= 15) {
    // Use previous month 16 → current month 15
    $rtoStart = new DateTime('first day of last month');
    $rtoStart->setDate((int)$rtoStart->format('Y'), (int)$rtoStart->format('m'), 16);

    $rtoEnd = new DateTime('first day of this month');
    $rtoEnd->setDate((int)$rtoEnd->format('Y'), (int)$rtoEnd->format('m'), 15);
} else {
    // Use current month 16 → next month 15
    $rtoStart = new DateTime(date('Y-m-16'));
    $rtoEnd = new DateTime(date('Y-m-d', strtotime($rtoStart->format('Y-m-d') . ' +1 month -1 day')));
}

// Strings for queries
$startStr = $rtoStart->format('Y-m-d');
$endStr   = $rtoEnd->format('Y-m-d');

// Display for frontend
$cutoffDisplay = $rtoStart->format('M d') . " – " . $rtoEnd->format('M d');


if (strcasecmp($department, 'General') === 0) {
    // General → no department filter
    $stmt = $conn->prepare("
        SELECT rto_date, department
        FROM rto_schedule
        WHERE rto_date BETWEEN ? AND ?
        ORDER BY rto_date ASC
    ");
    $stmt->bind_param("ss", $startStr, $endStr);
} else {
    // Specific department → filter by department
    $stmt = $conn->prepare("
        SELECT rto_date, department
        FROM rto_schedule
        WHERE rto_date BETWEEN ? AND ? AND department = ?
        ORDER BY rto_date ASC
    ");
    $stmt->bind_param("sss", $startStr, $endStr, $department);
}

$stmt->execute();
$res = $stmt->get_result();


$rtoGrouped = []; // department => array of dates

$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $dept = $row['department'];
    $dateFormatted = date('M d Y', strtotime($row['rto_date']));
    $rtoGrouped[$dept][] = $dateFormatted;
}
$stmt->close();

// Calculate total RTO amount
$rtoAmount = 0;
foreach ($rtoGrouped as $dates) {
    $rtoAmount += count($dates) * 100;
}

/* Weekend check for Oncall */
$todayDay = date('N'); // 6=Sat,7=Sun
$isWeekend = ($todayDay >= 6);
$displayOncall = [];
if ($isWeekend) {
    foreach ($oncallEvents as $o) {
        $dow = date('N', strtotime($o['date_oncall']));
        if ($dow == 6 || $dow == 7) {
            $displayOncall[] = $o;
        }
    }
}

/* -------------------------
   NIGHT DIFFERENTIAL SUMMARY
--------------------------*/
if (strcasecmp($department, 'General') === 0) {
    // General → no department filter
    $stmt = $conn->prepare("
        SELECT shift_name, department, time_start, time_end
        FROM shift_timeschedule
        ORDER BY shift_name, time_start ASC
    ");
} else {
    // Specific department → filter by department
    $stmt = $conn->prepare("
        SELECT shift_name, department, time_start, time_end
        FROM shift_timeschedule
        WHERE department = ?
        ORDER BY shift_name, time_start ASC
    ");
    $stmt->bind_param("s", $department);
}

$stmt->execute();
$res = $stmt->get_result();
$shifts = [];
while ($row = $res->fetch_assoc()) {
    $shifts[] = $row;
}

$stmt->close();

// Cutoff period weekdays
/* -------------------------
   NIGHT DIFFERENTIAL CUTOFF: 16th → 15th logic
--------------------------*/
$todayDay = (int)date('j'); // Day of the month

if ($todayDay <= 15) {
    // First half of month → previous month 16 → current month 15
    $ndStart = new DateTime('first day of last month');
    $ndStart->setDate((int)$ndStart->format('Y'), (int)$ndStart->format('m'), 16);

    $ndEnd = new DateTime('first day of this month');
    $ndEnd->setDate((int)$ndEnd->format('Y'), (int)$ndEnd->format('m'), 15);
} else {
    // Second half → current month 16 → next month 15
    $ndStart = new DateTime(date('Y-m-16'));
    $ndEnd = new DateTime(date('Y-m-d', strtotime($ndStart->format('Y-m-d') . ' +1 month -1 day')));
}

/* Collect all weekdays in cutoff period */
$allWeekdays = [];
$day = clone $ndStart;
while ($day <= $ndEnd) {
    if ($day->format('N') < 6) { // 1=Mon to 5=Fri
        $allWeekdays[] = $day->format('Y-m-d');
    }
    $day->modify('+1 day');
}

// You can now use $ndStart and $ndEnd for display:
$ndDisplay = $ndStart->format('M d') . " – " . $ndEnd->format('M d');


// Night Diff Calculation
$nightDiffSummary = [];
$lunchDeduct = 1; // 1 hour lunch

foreach ($shifts as $shift) {
    foreach ($allWeekdays as $day) {
        $shiftStart = strtotime("$day {$shift['time_start']}");
        $shiftEnd   = strtotime("$day {$shift['time_end']}");
        if ($shiftEnd <= $shiftStart) $shiftEnd += 24 * 3600; // cross midnight

        // Night diff window: 22:00 today → 06:00 next day
        $ndStartTime = strtotime("$day 22:00:00");
        $ndEndTime   = strtotime("$day 06:00:00 +1 day");

        // Overlap calculation
        $overlapStart = max($shiftStart, $ndStartTime);
        $overlapEnd   = min($shiftEnd, $ndEndTime);

        // Special case: shift starts before 6AM (like AU)
        if ($shiftStart < strtotime("$day 06:00:00") && $shiftEnd > strtotime("$day 00:00:00")) {
            $overlapStart = $shiftStart;
            $overlapEnd   = min($shiftEnd, strtotime("$day 06:00:00"));
        }

        $overlapHours = ($overlapEnd - $overlapStart) / 3600;

        if ($overlapHours > 0) {
            // Apply lunch deduction if shift **starts before midnight AND overlap includes normal work hours (>1 hr)**
            // i.e., shift start < 24h AND shift start >= ND start (21:00 or 22:00) AND overlap > 1 hr
            if ($shiftStart < strtotime("$day 24:00:00") && $overlapHours > 1 && $shiftStart >= strtotime("$day 21:00:00")) {
                $overlapHours -= $lunchDeduct;
            }

            $hoursWorked = max(0, $overlapHours);

            $timeStart = date('H:i', strtotime($shift['time_start']));
            $timeEnd   = date('H:i', strtotime($shift['time_end']));
            $key = $shift['shift_name'] . " ({$timeStart} to {$timeEnd})";

            if (!isset($nightDiffSummary[$key])) {
                $nightDiffSummary[$key] = ['perDay' => $hoursWorked, 'days' => 1];
            } else {
                $nightDiffSummary[$key]['days'] += 1;
            }
        }
    }
}

// Total ND hours per shift
foreach ($nightDiffSummary as $key => &$val) {
    $val['total'] = $val['perDay'] * $val['days'];
}
unset($val);


?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Home</title>
    <link rel="stylesheet" href="css/home.css">
    <script src="js/home.js" defer></script>
</head>

<body>
    <div class="container">

        <?php include 'sidebar.php'; ?>

        <main class="main">
            <h1>Dashboard</h1>
            <br>
            <hr><br><br>
            <div class="panel-container">
                <div class="dashboard two-column">

                    <!-- RTO Panel -->
                    <section class="panel rto-panel card">
                        <h2>🏢 RTO Summary</h2>
                        <div class="cutoff"><?= $rtoStart->format('M d') ?> – <?= $rtoEnd->format('M d') ?></div>
                        <br>
                        <hr><br>
                        <?php if (!empty($rtoGrouped)): ?>
                            <div class="rto-dates">
                                <?php foreach ($rtoGrouped as $dept => $dates): ?>
                                    <strong><?= htmlspecialchars($dept) ?>:</strong><br>
                                    <?= implode('<br>', $dates) ?><br><br>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty">No RTO scheduled</div>
                        <?php endif; ?>
                    </section>


                    <!-- Weekend Oncall Panel -->
                    <section class="panel scrollable-panel">
                        <h2>📞 Weekend On-Call</h2>

                        <?php if (!$isWeekend): ?>
                            <div class="empty">
                                Today is <?= date('l, M d Y') ?>. No weekend oncall.
                            </div>

                        <?php elseif (empty($displayOncall)): ?>
                            <div class="empty">
                                No weekend oncall events scheduled.
                            </div>

                        <?php else: ?>
                            <?php $o = $displayOncall[0]; // first record only 
                            ?>

                            <strong><?= htmlspecialchars($o['first_name']) ?> <?= htmlspecialchars($o['last_name']) ?></strong><br>
                            Date: <?= date('M d Y', strtotime($o['date_oncall'])) ?><br>
                            Contact: <?= htmlspecialchars($o['mobile_number']) ?><br>
                            Note: <?= htmlspecialchars($o['oncall_notes']) ?>

                        <?php endif; ?>
                    </section>

                </div>
                <div class="night-diff card">
                    <!-- Night Diff Panel -->
                    <section class="panel nightdiff-panel">
                        <h2>🌙 Night Differential</h2>
                        <div class="cutoff"><?= $ndStart->format('F d, Y') ?> - <?= $ndEnd->format('F d, Y') ?></div>

                        <?php if (empty($nightDiffSummary)): ?>
                            <div class="empty">No night differential schedules in this cutoff.</div>
                        <?php else: ?>
                            <ul>
                                <?php foreach ($nightDiffSummary as $shift => $data): ?>
                                    <li>
                                        <strong><?= $shift ?></strong> — <?= number_format($data['perDay'], 1) ?> Night Diff/Day<br>
                                        Night Differential = <?= number_format($data['total'], 1) ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </section>
                </div>
                <div class="upcoming-events card">
                    <section class="panel upcoming-panel">
                        <h2>📌 Upcoming Events</h2>
                        <?php if (empty($events)): ?>
                            <div class="empty">No upcoming events</div>
                        <?php else: ?>
                            <div class="timeline" id="timeline">
                                <?php foreach ($events as $e): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-date"><?= $e['date'] ?></div>
                                        <div class="timeline-dot <?= $e['type'] ?>"></div>
                                        <div class="timeline-content <?= $e['type'] ?>"><?= $e['html'] ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (count($events) > 0): ?>
                                <button class="view-more">View more</button>
                            <?php endif; ?>
                        <?php endif; ?>
                    </section>
                </div>
            </div>

        </main>
    </div>
</body>

</html>