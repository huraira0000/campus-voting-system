<?php
require "config.php";

if (!isset($_SESSION['student_id'])) {
    redirect("../login.php");
}

// Verify student is still active in official records
$check = $campus_db->prepare("SELECT * FROM official_students WHERE student_id=? AND is_active=TRUE");
$check->bind_param("s", $_SESSION['student_id']);
$check->execute();

if ($check->get_result()->num_rows == 0) {
    session_destroy();
    redirect("../login.php?error=inactive_account");
}
?>