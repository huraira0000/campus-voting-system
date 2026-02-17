<?php
require "config.php";

function generate_verification_token() {
    return bin2hex(random_bytes(16));
}

function validate_university_email($email) {
    return preg_match("/@university\.edu$/i", $email);
}

function is_valid_student_id($id) {
    return preg_match('/^[A-Za-z]{2}\d{4}$/', $id); // Example: AB1234
}
?>