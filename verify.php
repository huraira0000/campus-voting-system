<?php
require_once "includes/config.php"; 

$token = $_GET['token'] ?? '';

if (!empty($token)) {
    $stmt = $voting_db->prepare("UPDATE student SET is_verified=1 WHERE verification_token=? AND is_verified=0");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    
    if ($voting_db->affected_rows > 0) {
        $message = "Email verified successfully! You can now login.";
    } else {
        $message = "Invalid or expired verification link.";
    }
} else {
    $message = "No verification token provided.";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Email Verification</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="verification-container">
        <h2>Email Verification</h2>
        <p><?php echo $message; ?></p>
        <a href="login.php" class="btn">Go to Login Page</a>
    </div>
</body>
</html>