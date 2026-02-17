<?php
require "../includes/auth.php";
require "../includes/config.php";

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Validate session
if (!isset($_SESSION['student_id']) || !isset($_SESSION['student_name'])) {
    header("Location: ../login.php");
    exit();
}

// Get student details
$stmt = $voting_db->prepare("
    SELECT student_id, name, email FROM student 
    WHERE student_id = ?
");
$stmt->bind_param("s", $_SESSION['student_id']);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

// Get voting history
try {
    $stmt = $voting_db->prepare("
        SELECT e.title, e.end_time, v.timestamp as voted_at 
        FROM vote v
        JOIN election e ON v.election_id = e.election_id
        WHERE v.student_id = ?
        ORDER BY v.timestamp DESC
    ");
    $stmt->bind_param("s", $_SESSION['student_id']);
    $stmt->execute();
    $votes = $stmt->get_result();
} catch (mysqli_sql_exception $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Campus Voting</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #4895ef;
            --primary-dark: #3f37c9;
            --secondary: #3a0ca3;
            --success: #4cc9f0;
            --danger: #f72585;
            --warning: #f8961e;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --light-gray: #e9ecef;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fa;
            color: var(--dark);
            line-height: 1.6;
        }

        .profile-container {
            max-width: 1000px;
            margin: 2rem auto;
            padding: 0 1.5rem;
        }

        .profile-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .profile-header h1 {
            color: var(--primary);
            font-size: 2rem;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            font-size: 0.9rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            gap: 0.5rem;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
            border: none;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(67, 97, 238, 0.15);
        }

        .btn-outline {
            background: transparent;
            color: var(--primary);
            border: 1px solid var(--primary);
        }

        .btn-outline:hover {
            background-color: rgba(67, 97, 238, 0.05);
        }

        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 2rem;
        }

        @media (max-width: 768px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }
        }

        .profile-card {
            background: white;
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .profile-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2.5rem;
            font-weight: bold;
            box-shadow: 0 4px 12px rgba(67, 97, 238, 0.2);
        }

        .profile-info {
            margin-bottom: 1.5rem;
        }

        .profile-info label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--gray);
            font-size: 0.85rem;
        }

        .profile-info .value {
            padding: 0.75rem 1rem;
            background: var(--light);
            border-radius: 0.5rem;
            font-size: 1rem;
            border-left: 3px solid var(--primary);
        }

        .profile-actions {
            display: flex;
            gap: 0.75rem;
            margin-top: 2rem;
        }

        .voting-history {
            background: white;
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }

        .voting-history h2 {
            color: var(--primary);
            font-size: 1.5rem;
            margin-top: 0;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .voting-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .voting-table th {
            background-color: var(--light);
            color: var(--dark);
            font-weight: 600;
            padding: 1rem;
            text-align: left;
            border-bottom: 2px solid var(--light-gray);
        }

        .voting-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--light-gray);
        }

        .voting-table tr:last-child td {
            border-bottom: none;
        }

        .voting-table tr:hover {
            background-color: var(--light);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.35rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.8rem;
            font-weight: 500;
            gap: 0.35rem;
        }

        .status-ongoing {
            background-color: rgba(244, 162, 50, 0.1);
            color: #f4a232;
        }

        .status-completed {
            background-color: rgba(76, 201, 240, 0.1);
            color: var(--success);
        }

        .no-votes {
            text-align: center;
            padding: 2rem;
            color: var(--gray);
        }

        .no-votes i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--light-gray);
        }

        .no-votes h3 {
            margin: 0 0 0.5rem;
            font-size: 1.25rem;
        }

        .vote-date {
            color: var(--gray);
            font-size: 0.85rem;
        }

        .election-title {
            font-weight: 500;
            color: var(--dark);
        }
    </style>
</head>
<body>
    <div class="profile-container">
        <div class="profile-header">
            <h1><i class="fas fa-user-circle"></i> My Profile</h1>
            <a href="dashboard.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <div class="profile-grid">
            <div class="profile-card">
                <div class="profile-avatar">
                    <?php echo strtoupper(substr($student['name'], 0, 1)); ?>
                </div>
                
                <div class="profile-info">
                    <label>Student ID</label>
                    <div class="value"><?php echo htmlspecialchars($student['student_id']); ?></div>
                </div>
                
                <div class="profile-info">
                    <label>Full Name</label>
                    <div class="value"><?php echo htmlspecialchars($student['name']); ?></div>
                </div>
                
                <div class="profile-info">
                    <label>Email Address</label>
                    <div class="value"><?php echo htmlspecialchars($student['email']); ?></div>
                </div>
                
                <div class="profile-actions">
                    <a href="../help-center.php" class="btn btn-primary">
                        <i class="fas fa-question-circle"></i> Get Help
                    </a>
                </div>
            </div>

            <div class="voting-history">
                <h2><i class="fas fa-history"></i> Voting History</h2>
                
                <?php if (isset($votes) && $votes->num_rows > 0): ?>
                    <table class="voting-table">
                        <thead>
                            <tr>
                                <th>Election</th>
                                <th>Voted On</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($vote = $votes->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="election-title"><?php echo htmlspecialchars($vote['title']); ?></div>
                                    </td>
                                    <td>
                                        <div class="vote-date">
                                            <?php echo date('M j, Y g:i A', strtotime($vote['voted_at'])); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo (strtotime($vote['end_time']) > time()) ? 'ongoing' : 'completed'; ?>">
                                            <i class="fas <?php echo (strtotime($vote['end_time']) > time()) ? 'fa-hourglass-half' : 'fa-check-circle'; ?>"></i>
                                            <?php echo (strtotime($vote['end_time']) > time()) ? 'Ongoing' : 'Completed'; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-votes">
                        <i class="fas fa-box-open"></i>
                        <h3>No Voting History</h3>
                        <p>You haven't participated in any elections yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>