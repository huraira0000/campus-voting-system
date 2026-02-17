<?php
require "config.php";

if (!isset($_SESSION['admin_id'])) {
    $_SESSION['login_redirect'] = $_SERVER['REQUEST_URI'];
    redirect("../admin/login.php");
}

// Verify admin still exists
$check = $voting_db->prepare("SELECT * FROM admin WHERE admin_id = ?");
$check->bind_param("i", $_SESSION['admin_id']);
$check->execute();

if ($check->get_result()->num_rows === 0) {
    session_destroy();
    redirect("../admin/login.php?error=invalid_session");
}
?>