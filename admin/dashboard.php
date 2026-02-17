<?php
require "../includes/admin_auth.php";
require "../includes/config.php";

// Get statistics
$election_count = $voting_db->query("SELECT COUNT(*) FROM election")->fetch_row()[0];
$candidate_count = $voting_db->query("SELECT COUNT(*) FROM candidate")->fetch_row()[0];
$vote_count = $voting_db->query("SELECT COUNT(*) FROM vote")->fetch_row()[0];
$pending_tickets = $voting_db->query("SELECT COUNT(*) FROM help_center WHERE status='pending'")->fetch_row()[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Campus Voting System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4a6bff;
            --primary-dark: #3a56cc;
            --primary-light: #e6ebff;
            --secondary: #6c757d;
            --success: #28a745;
            --info: #17a2b8;
            --warning: #ffc107;
            --danger: #dc3545;
            --light: #f8f9fa;
            --dark: #343a40;
            --white: #ffffff;
            --gray: #6c757d;
            --gray-light: #e9ecef;
            --border-radius: 8px;
            --box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7ff;
            color: var(--dark);
            line-height: 1.6;
            margin: 0;
            padding: 0;
        }
        
        .admin-dashboard {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
        }
        
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--gray-light);
        }
        
        h1 {
            color: var(--primary);
            font-size: 28px;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
        }
        
        h1 i {
            margin-right: 12px;
            font-size: 24px;
        }
        
        .logout-btn {
            display: inline-flex;
            align-items: center;
            padding: 10px 20px;
            background-color: var(--white);
            color: var(--danger);
            border-radius: var(--border-radius);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
            border: 1px solid var(--danger);
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .logout-btn:hover {
            background-color: var(--danger);
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.2);
        }
        
        .logout-btn i {
            margin-right: 8px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin: 40px 0;
        }
        
        .stat-card {
            background: var(--white);
            padding: 25px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            text-align: center;
            transition: var(--transition);
            border-top: 4px solid var(--primary);
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--primary-dark));
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.12);
        }
        
        .stat-card i {
            font-size: 36px;
            color: var(--primary);
            margin-bottom: 15px;
            background: var(--primary-light);
            width: 70px;
            height: 70px;
            line-height: 70px;
            border-radius: 50%;
            text-align: center;
            display: inline-block;
        }
        
        .stat-card h3 {
            margin-top: 0;
            margin-bottom: 10px;
            color: var(--gray);
            font-size: 16px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .stat-card p {
            font-size: 36px;
            font-weight: 700;
            margin: 15px 0;
            color: var(--primary-dark);
        }
        
        .stat-card .btn {
            width: 88%;
            display: inline-block;
            padding: 12px 20px;
            background-color: var(--primary);
            color: var(--white);
            border-radius: var(--border-radius);
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            transition: var(--transition);
            border: none;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(74, 107, 255, 0.3);
        }
        
        .stat-card .btn:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 7px 20px rgba(74, 107, 255, 0.4);
        }
        
        .quick-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }
        
        @media (max-width: 768px) {
            .quick-links {
                grid-template-columns: 1fr;
            }
        }
        
        .quick-link {
            background: var(--white);
            padding: 25px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            border-top: 4px solid var(--primary);
        }
        
        .quick-link:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.12);
        }
        
        .quick-link h3 {
            margin-top: 0;
            margin-bottom: 20px;
            color: var(--primary);
            font-size: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--gray-light);
            display: flex;
            align-items: center;
        }
        
        .quick-link h3 i {
            margin-right: 10px;
            color: var(--primary);
        }
        
        .quick-link ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .quick-link li {
            padding: 12px 0;
            border-bottom: 1px solid var(--gray-light);
            transition: var(--transition);
        }
        
        .quick-link li:hover {
            background-color: var(--primary-light);
        }
        
        .quick-link li:last-child {
            border-bottom: none;
        }
        
        .quick-link a {
            color: var(--dark);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
            display: flex;
            align-items: center;
        }
        
        .quick-link a:hover {
            color: var(--primary);
        }
        
        .quick-link a i {
            margin-right: 10px;
            color: var(--primary);
            font-size: 14px;
        }
        
        .quick-link small {
            display: block;
            color: var(--gray);
            font-size: 13px;
            margin-top: 5px;
            margin-left: 26px;
        }
        
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
            text-transform: capitalize;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-resolved {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-processing {
            background-color: #cce5ff;
            color: #004085;
        }
        
        .view-all {
            text-align: right;
            margin-top: 15px;
        }
        
        .view-all a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            transition: color 0.3s;
            display: inline-flex;
            align-items: center;
        }
        
        .view-all a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }
        
        .view-all a i {
            margin-left: 5px;
            font-size: 12px;
        }
        
        .empty-state {
            text-align: center;
            padding: 30px;
            color: var(--gray);
        }
        
        .empty-state i {
            font-size: 50px;
            color: var(--gray-light);
            margin-bottom: 15px;
        }
        
        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .stat-card, .quick-link {
            animation: fadeIn 0.5s ease forwards;
        }
        
        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }
        .quick-link:nth-child(1) { animation-delay: 0.5s; }
        .quick-link:nth-child(2) { animation-delay: 0.6s; }
    </style>
</head>
<body>
    <div class="admin-dashboard">
        <header>
            <h1><i class="fas fa-tachometer-alt"></i>Admin Dashboard</h1>
            <a href="../includes/logout_admin.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>Logout
            </a>
        </header>
        
        <div class="welcome-banner">
            <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['admin_name']); ?>!</h2>
            <p>Here's what's happening with your system today.</p>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-vote-yea"></i>
                <h3>Active Elections</h3>
                <p><?php echo $election_count; ?></p>
                <a href="manage_elections.php" class="btn">Manage Elections</a>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-users"></i>
                <h3>Registered Candidates</h3>
                <p><?php echo $candidate_count; ?></p>
                <a href="manage_candidates.php" class="btn">Manage Candidates</a>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-chart-bar"></i>
                <h3>Total Votes Cast</h3>
                <p><?php echo $vote_count; ?></p>
                <a href="results.php" class="btn">View Results</a>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-ticket-alt"></i>
                <h3>Pending Support Tickets</h3>
                <p><?php echo $pending_tickets; ?></p>
                <a href="support_tickets.php" class="btn">Respond to Tickets</a>
            </div>
        </div>
        
        <div class="quick-links">
            <div class="quick-link">
                <h3><i class="fas fa-calendar-alt"></i>Recent Elections</h3>
                <?php
                $elections = $voting_db->query("
                    SELECT * FROM election 
                    ORDER BY start_time DESC 
                    LIMIT 5
                ");
                
                if ($elections->num_rows > 0): ?>
                    <ul>
                        <?php while ($election = $elections->fetch_assoc()): ?>
                            <li>
                                <a href="manage_elections.php?election_id=<?php echo $election['election_id']; ?>">
                                    <i class="fas fa-chevron-right"></i>
                                    <?php echo htmlspecialchars($election['title']); ?>
                                </a>
                                <small>
                                    <?php echo date('M j, Y', strtotime($election['start_time'])); ?> - 
                                    <?php echo date('M j, Y', strtotime($election['end_time'])); ?>
                                </small>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                    <div class="view-all">
                        <a href="manage_elections.php">View All Elections <i class="fas fa-arrow-right"></i></a>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-calendar-times"></i>
                        <p>No elections found</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="quick-link">
                <h3><i class="fas fa-question-circle"></i>Recent Support Tickets</h3>
                <?php
                $tickets = $voting_db->query("
                    SELECT h.*, s.name as student_name 
                    FROM help_center h
                    LEFT JOIN student s ON h.student_id = s.student_id
                    ORDER BY created_at DESC 
                    LIMIT 5
                ");
                
                if ($tickets->num_rows > 0): ?>
                    <ul>
                        <?php while ($ticket = $tickets->fetch_assoc()): ?>
                            <li>
                                <a href="support_tickets.php?query_id=<?php echo $ticket['query_id']; ?>">
                                    <i class="fas fa-chevron-right"></i>
                                    <?php echo htmlspecialchars(substr($ticket['question'], 0, 50)); ?>...
                                </a>
                                <small>
                                    <?php echo $ticket['student_name'] ?: 'Anonymous'; ?> - 
                                    <?php echo date('M j, g:i a', strtotime($ticket['created_at'])); ?>
                                    <span class="status-badge status-<?php echo $ticket['status']; ?>">
                                        <?php echo ucfirst($ticket['status']); ?>
                                    </span>
                                </small>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                    <div class="view-all">
                        <a href="support_tickets.php">View All Tickets <i class="fas fa-arrow-right"></i></a>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>No recent tickets</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>