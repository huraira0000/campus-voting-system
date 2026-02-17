<?php
require "includes/config.php";
require "includes/functions.php";

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $student_id = sanitize_input($_POST['student_id']);
    $password = $_POST['password'];

    // 1. Verify student exists in official records
    $official_check = $campus_db->prepare("SELECT * FROM official_students WHERE student_id=? AND is_active=1");
    $official_check->bind_param("s", $student_id);
    $official_check->execute();

    if ($official_check->get_result()->num_rows === 0) {
        $error = "Invalid student ID or inactive account";
    } else {
        // 2. Check voting system registration
        $stmt = $voting_db->prepare("SELECT * FROM student WHERE student_id=?");
        $stmt->bind_param("s", $student_id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            // Auto-verify on first login
            if (!$user['verified']) {
                $update = $voting_db->prepare("UPDATE student SET verified=TRUE WHERE student_id=?");
                $update->bind_param("s", $student_id);
                $update->execute();
                
                $_SESSION['first_login'] = true;
            }

            // Successful login
            $_SESSION['student_id'] = $user['student_id'];
            $_SESSION['student_name'] = $user['name'];
            
            $redirect = $_SESSION['login_redirect'] ?? 'student/dashboard.php';
            unset($_SESSION['login_redirect']);
            
            redirect($redirect);
        } else {
            $error = "Invalid credentials";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login | Campus Voting System</title>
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
        
        .login-container {
            background-color: var(--white);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 40px;
            width: 100%;
            max-width: 500px;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .login-container:hover {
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
        
        .links {
            margin-top: 25px;
            display: flex;
            justify-content: space-between;
            font-size: 14px;
        }
        
        .links a {
            color: var(--gray);
            text-decoration: none;
            transition: color 0.3s;
            font-weight: 500;
        }
        
        .links a:hover {
            color: var(--primary);
            text-decoration: underline;
        }
        
        .login-footer {
            margin-top: 30px;
            color: var(--gray);
            font-size: 13px;
        }
        
        .logo {
            margin-bottom: 20px;
            max-width: 120px;
        }
        
        @media (max-width: 480px) {
            .login-container {
                padding: 30px 20px;
                border-radius: 0;
                min-height: 100vh;
                max-width: 100%;
            }
            
            .links {
                flex-direction: column;
                gap: 10px;
                align-items: center;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Add your school logo here -->
        <!-- <img src="assets/images/logo.png" alt="Campus Logo" class="logo"> -->
        
        <h2>Student Login</h2>
        
        <?php if ($error): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['first_login'])): ?>
            <div class="alert success">Account activated! Welcome <?php echo $_SESSION['student_name']; ?>.</div>
            <?php unset($_SESSION['first_login']); ?>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="student_id">Student ID</label>
                <input type="text" id="student_id" name="student_id" required placeholder="Enter your student ID">
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="Enter your password">
            </div>
            
            <button type="submit" class="btn">Login</button>
        </form>
        
        <div class="links">
            <a href="register.php">Create an account</a>
            <a href="forgot-password.php">Forgot password?</a>
        </div>
        
        <div class="login-footer">
            &copy; <?php echo date('Y'); ?> Campus Voting System
        </div>
    </div>
</body>
</html>