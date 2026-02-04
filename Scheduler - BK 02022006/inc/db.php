<?php
$host = "sql104.infinityfree.com";
$db   = "if0_40944252_scheduler_v1";
$user = "if0_40944252";
$pass = "PrJUavwYukIczx";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>
