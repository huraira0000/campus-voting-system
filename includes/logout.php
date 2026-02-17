<?php
require "config.php";

// Unset all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to login page with correct path
redirect("../login.php");  // Added ../ to go up one directory level
?>