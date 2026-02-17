<?php
require "includes/config.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Recovery | Campus Voting System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --accent: #4895ef;
            --success: #4cc9f0;
            --danger: #f72585;
            --warning: #f8961e;
            --light: #f8f9fa;
            --dark: #212529;
            --white: #ffffff;
            --gray: #6c757d;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fa;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            color: var(--dark);
            line-height: 1.6;
            background-image: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
        }
        
        .recovery-container {
            background-color: var(--white);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 40px;
            width: 100%;
            max-width: 500px;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .recovery-container:hover {
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
        }
        
        h2 {
            color: var(--primary);
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 25px;
            position: relative;
        }
        
        h2:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background-color: var(--accent);
            border-radius: 3px;
        }
        
        p {
            margin-bottom: 30px;
            color: var(--dark);
            font-size: 16px;
            line-height: 1.7;
        }
        
        .support-email {
            display: inline-block;
            background-color: rgba(67, 97, 238, 0.1);
            color: var(--primary);
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 500;
            margin: 20px 0;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .support-email:hover {
            background-color: rgba(67, 97, 238, 0.2);
            transform: translateY(-2px);
        }
        
        .btn {
            width: 89%;
            display: inline-block;
            padding: 14px 30px;
            background-color: var(--primary);
            color: var(--white);
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            margin-top: 10px;
        }
        
        .btn:hover {
            background-color: var(--secondary);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }
        
        .recovery-footer {
            margin-top: 30px;
            color: var(--gray);
            font-size: 13px;
        }
        
        .icon {
            width: 60px;
            height: 60px;
            margin-bottom: 20px;
            color: var(--primary);
        }
        
        @media (max-width: 480px) {
            .recovery-container {
                padding: 30px 20px;
                border-radius: 0;
                min-height: 100vh;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="recovery-container">
        <!-- Add your school logo here -->
        <!-- <img src="assets/images/logo.png" alt="Campus Logo" class="logo"> -->
        
        <!-- Lock icon (using SVG) -->
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
        </svg>
        
        <h2>Password Recovery</h2>
        
        <p>To reset your password, please contact the election support team with your student ID and university email address.</p>
        
        <a href="mailto:election-support@university.edu" class="support-email">
            election-support@university.edu
        </a>
        
        <p>We'll help you regain access to your account as quickly as possible.</p>
        
        <a href="login.php" class="btn">Back to Login</a>
        
        <div class="recovery-footer">
            &copy; <?php echo date('Y'); ?> Campus Voting System
        </div>
    </div>
</body>
</html>