<?php
include 'inc/db.php';
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Get POST data
$leave_id      = $_POST['leave_id'] ?? '';
$employee_name = $_POST['employee_name'] ?? '';
$dates         = $_POST['dates'] ?? ''; // comma-separated from flatpickr
$eHR_id        = $_POST['eHR_id'] ?? '';
$type_of_leave = $_POST['type_of_leave'] ?? '';
$note          = $_POST['note'] ?? '';

// --- Lookup employee_id by name ---
$employee_name = trim($employee_name);
$employee_id = 0;
$stmt = $conn->prepare("SELECT employee_id FROM employee_details WHERE CONCAT(first_name,' ',last_name)=?");
$stmt->bind_param("s", $employee_name);
$stmt->execute();
$stmt->bind_result($employee_id);
$stmt->fetch();
$stmt->close();

if(!$employee_id){
    die("error: employee not found");
}

// --- Helper to count weekdays ---
function countWeekdays($start, $end){
    $startDate = new DateTime($start);
    $endDate   = new DateTime($end);
    $endDate->modify('+1 day'); // include end
    $interval = new DatePeriod($startDate, new DateInterval('P1D'), $endDate);
    $weekdays = 0;
    foreach($interval as $date){
        if(!in_array($date->format('N'), [6,7])) $weekdays++;
    }
    return $weekdays;
}

// --- Process dates ---
$datesArray = array_map('trim', explode(',', $dates));
sort($datesArray); // sort ascending

$groups = [];
$currentGroup = [];

foreach($datesArray as $i => $date){
    if(empty($currentGroup)){
        $currentGroup[] = $date;
    } else {
        $prev = new DateTime(end($currentGroup));
        $curr = new DateTime($date);
        $prev->modify('+1 day');
        if($prev == $curr){
            $currentGroup[] = $date; // consecutive
        } else {
            $groups[] = $currentGroup;
            $currentGroup = [$date];
        }
    }
}
if($currentGroup) $groups[] = $currentGroup;

// --- Insert/Update leaves ---
foreach($groups as $grp){
    $start = $grp[0];
    $end   = end($grp);
    $number_of_day = countWeekdays($start, $end);

    if(empty($leave_id)){
        // Insert
        $stmt = $conn->prepare("
            INSERT INTO employee_leave 
            (employee_id, start, end, number_of_day, eHR_id, type_of_leave, note)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("isssiss", $employee_id, $start, $end, $number_of_day, $eHR_id, $type_of_leave, $note);
        $stmt->execute();
        $stmt->close();
    } else {
        // Update only the first group
        $stmt = $conn->prepare("
            UPDATE employee_leave
            SET employee_id=?, start=?, end=?, number_of_day=?, eHR_id=?, type_of_leave=?, note=?
            WHERE ID=?
        ");
        $stmt->bind_param("isssissi", $employee_id, $start, $end, $number_of_day, $eHR_id, $type_of_leave, $note, $leave_id);
        $stmt->execute();
        $stmt->close();
    }
}

echo "success";
$conn->close();
