<?php
require_once "includes/config.php"; 
require "includes/functions.php";

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize inputs
    $student_id = sanitize_input($_POST['student_id']);
    $name = sanitize_input($_POST['name']);
    $email = sanitize_input($_POST['email']);
    $university_id = sanitize_input($_POST['university_id']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validate inputs
    if (!preg_match('/^[A-Za-z0-9]{3,20}$/', $student_id)) {
        $error = "Student ID must be 3-20 alphanumeric characters (e.g., S001 or AB123)";
    } elseif (!validate_university_email($email)) {
        $error = "Please use your university email (@university.edu)";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters";
    } else {
        // Check against official records
        $official_check = $campus_db->prepare("SELECT * FROM official_students WHERE student_id=? AND email=? AND university_id=? AND is_active=1");
        $official_check->bind_param("sss", $student_id, $email, $university_id);
        $official_check->execute();

        if ($official_check->get_result()->num_rows === 0) {
            $error = "Your credentials don't match official records";
        } else {
            // Check if already registered
            $existing = $voting_db->prepare("SELECT * FROM student WHERE student_id=?");
            $existing->bind_param("s", $student_id);
            $existing->execute();

            if ($existing->get_result()->num_rows > 0) {
                $error = "This student ID is already registered";
            } else {
                // Create new registration
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                
                $stmt = $voting_db->prepare("INSERT INTO student (student_id, name, email, university_id, password, verified) VALUES (?, ?, ?, ?, ?, FALSE)");
                $stmt->bind_param("sssss", $student_id, $name, $email, $university_id, $hashed_password);

                if ($stmt->execute()) {
                    $success = "Registration successful! Log in to activate your account.";
                } else {
                    $error = "Registration failed: " . $voting_db->error;
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration | Campus Voting System</title>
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
        
        .registration-container {
            background-color: var(--white);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 40px;
            width: 100%;
            max-width: 600px;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .registration-container:hover {
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
        }
        
        h2 {
            color: var(--primary);
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 30px;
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
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-weight: 500;
        }
        
        .alert.error {
            background-color: rgba(247, 37, 133, 0.1);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }
        
        .alert.success {
            background-color: rgba(76, 201, 240, 0.1);
            color: var(--success);
            border-left: 4px solid var(--success);
        }
        
        .form-group {
            margin-bottom: 25px;
            text-align: left;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }
        
        .form-group input {
            width: 92%;
            padding: 14px 16px;
            border: 2px solid #e0e3e9;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            background-color: var(--light);
        }
        
        .form-group input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
            outline: none;
            background-color: var(--white);
        }
        
        .form-group input::placeholder {
            color: #adb5bd;
        }
        
        .btn {
            width: 100%;
            padding: 15px;
            background-color: var(--primary);
            color: var(--white);
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        
        .btn:hover {
            background-color: var(--secondary);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }
        
        .login-link {
            margin-top: 25px;
            color: var(--gray);
            font-size: 15px;
        }
        
        .login-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }
        
        .login-link a:hover {
            text-decoration: underline;
            color: var(--secondary);
        }
        
        .password-hint {
            font-size: 13px;
            color: var(--gray);
            margin-top: 5px;
            text-align: left;
        }
        
        .registration-footer {
            margin-top: 30px;
            color: var(--gray);
            font-size: 13px;
        }
        
        @media (max-width: 480px) {
            .registration-container {
                padding: 30px 20px;
                border-radius: 0;
                min-height: 100vh;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="registration-container">
        <!-- Add your school logo here -->
        <!-- <img src="assets/images/logo.png" alt="Campus Logo" class="logo"> -->
        
        <h2>Student Registration</h2>
        
        <?php if ($error): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert success"><?php echo $success; ?></div>
        <?php else: ?>
            <form method="POST">
                <div class="form-group">
                    <label for="student_id">Student ID</label>
                    <input type="text" id="student_id" name="student_id" placeholder="e.g., AB1234" required>
                </div>
                
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" required>
                </div>
                
                <div class="form-group">
                    <label for="email">University Email</label>
                    <input type="email" id="email" name="email" placeholder="yourname@university.edu" required>
                </div>
                
                <div class="form-group">
                    <label for="university_id">University ID</label>
                    <input type="text" id="university_id" name="university_id" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                    <div class="password-hint">Minimum 8 characters</div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <button type="submit" class="btn">Register Now</button>
            </form>
            
            <div class="login-link">
                Already have an account? <a href="login.php">Login here</a>
            </div>
        <?php endif; ?>
        
        <div class="registration-footer">
            &copy; <?php echo date('Y'); ?> Campus Voting System
        </div>
    </div>
</body>
</html>