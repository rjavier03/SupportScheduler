<?php
include 'inc/db.php';
ini_set('display_errors', 1);
error_reporting(E_ALL);

// --------------------
// Manual Add / Edit
// --------------------
if (isset($_POST['holiday_name'], $_POST['holiday_date'])) {

    $id   = $_POST['holiday_id'] ?? '';
    $name = str_replace(["'", '"'], '', $_POST['holiday_name']);
    $name = mysqli_real_escape_string($conn, $name);

    $date = $_POST['holiday_date'];
    $year = intval($_POST['year']);
    $type = ($_POST['type'] === 'Special') ? 'Special' : 'Regular';

    // Skeletal yes/no
    $is_skeletal = isset($_POST['is_skeletal']) ? 'yes' : 'no';

    if (!empty($id)) {
        // Update holiday
        $sql = "
            UPDATE holidays 
            SET holiday_name='$name',
                holiday_date='$date',
                year=$year,
                type='$type',
                is_skeletal='$is_skeletal'
            WHERE ID=" . intval($id);
    } else {
        // Insert new holiday
        $sql = "
            INSERT INTO holidays (holiday_name, holiday_date, year, type, is_skeletal)
            VALUES ('$name', '$date', $year, '$type', '$is_skeletal')
        ";
    }

    if (!mysqli_query($conn, $sql)) {
        die("DB Error: " . mysqli_error($conn));
    }

    // Get the holiday ID (for update or insert)
    if (!empty($id)) {
        $holidayId = intval($id);
    } else {
        $holidayId = mysqli_insert_id($conn);
    }

    // --------------------
    // Handle Employee Leave for Skeletal Holidays
    // --------------------
    if ($is_skeletal === 'yes') {
        // Get all employees
        $res = mysqli_query($conn, "SELECT employee_id FROM employee_details");
        $employees = mysqli_fetch_all($res, MYSQLI_ASSOC);

        foreach ($employees as $emp) {
            $empId = intval($emp['employee_id']);

            // Check if leave already exists for this date
            $check = mysqli_query($conn, "
                SELECT * FROM employee_leave 
                WHERE employee_id=$empId AND start='$date' AND type_of_leave=6
            ");

            if (mysqli_num_rows($check) === 0) {
                // Insert mandatory holiday leave
                mysqli_query($conn, "
                    INSERT INTO employee_leave 
                        (employee_id, start, end, number_of_day, type_of_leave, note, eHR_id)
                    VALUES 
                        ($empId, '$date', '$date', 1, 6, 'Skeletal Holiday', 'N/A')
                ");
            }
        }
    } else {
        // If skeletal turned off, delete all holiday leave for this date
        mysqli_query($conn, "
            DELETE FROM employee_leave 
            WHERE start='$date' AND type_of_leave=6
        ");
    }

    header("Location: holiday.php");
    exit;
}

// --------------------
// CSV Import
// --------------------
if (isset($_POST['import_csv']) && isset($_FILES['holiday_csv'])) {

    $file = $_FILES['holiday_csv']['tmp_name'];
    if ($_FILES['holiday_csv']['error'] !== UPLOAD_ERR_OK) {
        die("File upload error.");
    }

    if (($handle = fopen($file, "r")) !== false) {
        fgetcsv($handle); // Skip header

        while (($data = fgetcsv($handle)) !== false) {
            $data = array_map('trim', $data);
            if (count($data) < 4) continue;

            $name = mysqli_real_escape_string($conn, str_replace(["'", '"'], '', $data[0]));
            $date = $data[1];
            $year = intval($data[2]);
            $type = ($data[3] === 'Special') ? 'Special' : 'Regular';
            $is_skeletal = (isset($data[4]) && strtolower($data[4]) === 'yes') ? 'yes' : 'no';

            $sql = "
                INSERT INTO holidays (holiday_name, holiday_date, year, type, is_skeletal)
                VALUES ('$name', '$date', $year, '$type', '$is_skeletal')
            ";
            mysqli_query($conn, $sql);

            $holidayId = mysqli_insert_id($conn);

            // Handle employee leave if skeletal
            if ($is_skeletal === 'yes') {
                $res = mysqli_query($conn, "SELECT employee_id FROM employee_details");
                $employees = mysqli_fetch_all($res, MYSQLI_ASSOC);

                foreach ($employees as $emp) {
                    $empId = intval($emp['employee_id']);

                    $check = mysqli_query($conn, "
                        SELECT * FROM employee_leave 
                        WHERE employee_id=$empId AND start='$date' AND type_of_leave=6
                    ");

                    if (mysqli_num_rows($check) === 0) {
                        mysqli_query($conn, "
                            INSERT INTO employee_leave 
                                (employee_id, start, end, number_of_day, type_of_leave, note, eHR_id)
                            VALUES 
                                ($empId, '$date', '$date', 1, 6, 'Skeletal Holiday', 'N/A')
                        ");
                    }
                }
            }
        }

        fclose($handle);
    }

    header("Location: holiday.php");
    exit;
}

header("Location: holiday.php");
exit;
