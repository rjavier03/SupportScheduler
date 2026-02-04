<?php
include 'inc/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $leave_id = intval($_POST['leave_id']);
    if($leave_id){
        $stmt = $conn->prepare("DELETE FROM employee_leave WHERE ID=?");
        $stmt->bind_param("i",$leave_id);
        if($stmt->execute()){
            echo "Leave deleted successfully";
        } else {
            echo "Error deleting leave: ".$stmt->error;
        }
        $stmt->close();
    } else {
        echo "Invalid leave ID";
    }
}
?>
