<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connections
$voting_db = new mysqli("localhost", "root", "", "campus_voting");
$campus_db = new mysqli("localhost", "root", "", "campus_database");

if ($voting_db->connect_error || $campus_db->connect_error) {
    die("Database connection failed. Error: " . $voting_db->connect_error . " | " . $campus_db->connect_error);
}

// Set timezone
date_default_timezone_set('UTC');

// Helper function for redirects (modified with function_exists check)
if (!function_exists('redirect')) {
    function redirect($url, $statusCode = 303) {
        header('Location: ' . $url, true, $statusCode);
        exit();
    }
}

// Security helper function
if (!function_exists('sanitize_input')) {
    function sanitize_input($data) {
        global $voting_db;
        return $voting_db->real_escape_string(htmlspecialchars(trim($data)));
    }
}
?>