<?php
require "../includes/admin_auth.php";
require "../includes/config.php";

// Toggle results visibility
if (isset($_GET['toggle_results'])) {
    $election_id = intval($_GET['election_id']);
    $current_status = $voting_db->query("
        SELECT status FROM election WHERE election_id = $election_id
    ")->fetch_assoc()['status'];
    
    // Toggle between completed and ongoing
    $new_status = ($current_status == 'completed') ? 'ongoing' : 'completed';
    
    $voting_db->query("
        UPDATE election 
        SET status = '$new_status' 
        WHERE election_id = $election_id
    ");
    
    $_SESSION['success'] = "Results visibility updated";
    redirect("results.php");
}

// Update statuses for non-completed elections
$voting_db->query("
    UPDATE election 
    SET status = CASE 
        WHEN NOW() > end_time THEN 'completed'
        WHEN NOW() >= start_time THEN 'ongoing'
        ELSE 'upcoming'
    END
    WHERE status != 'completed'
");

$elections = $voting_db->query("
    SELECT e.*, 
           (SELECT COUNT(*) FROM vote WHERE election_id = e.election_id) as vote_count,
           (SELECT COUNT(*) FROM candidate WHERE election_id = e.election_id) as candidate_count
    FROM election e
    ORDER BY end_time DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Results | Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #4895ef;
            --primary-dark: #3f37c9;
            --secondary: #3a0ca3;
            --success: #4cc9f0;
            --danger: #f72585;
            --warning: #f8961e;
            --info: #560bad;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --light-gray: #e9ecef;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
            color: var(--dark);
            line-height: 1.6;
        }
        
        .admin-container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 30px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--light-gray);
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
            color: var(--primary);
            font-size: 1.2em;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            background-color: rgba(76, 201, 240, 0.1);
            color: var(--success);
            border-left: 4px solid var(--success);
            font-weight: 500;
        }
        
        .alert i {
            margin-right: 12px;
            font-size: 1.2em;
        }
        
        .elections-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }
        
        @media (max-width: 768px) {
            .elections-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .election-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .election-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        .card-header {
            padding: 20px;
            background-color: var(--primary);
            color: white;
            position: relative;
        }
        
        .card-header h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
        }
        
        .card-body {
            padding: 20px;
        }
        
        .election-period {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            color: var(--gray);
            font-size: 14px;
        }
        
        .election-period i {
            margin-right: 8px;
            color: var(--primary-light);
        }
        
        .election-stats {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-item {
            flex: 1;
            text-align: center;
            padding: 12px;
            background-color: var(--light);
            border-radius: 8px;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 12px;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .election-status {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 15px;
        }
        
        .status-ongoing {
            background-color: rgba(244, 162, 50, 0.1);
            color: #f4a232;
        }
        
        .status-completed {
            background-color: rgba(76, 201, 240, 0.1);
            color: var(--success);
        }
        
        .status-upcoming {
            background-color: rgba(67, 97, 238, 0.1);
            color: var(--primary);
        }
        
        .card-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 18px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            cursor: pointer;
            border: none;
        }
        
        .btn i {
            margin-right: 8px;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.2);
        }
        
        .btn-success {
            background-color: var(--success);
            color: white;
        }
        
        .btn-success:hover {
            background-color: #3aa8d4;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(76, 201, 240, 0.2);
        }
        
        .btn-danger {
            background-color: var(--danger);
            color: white;
        }
        
        .btn-danger:hover {
            background-color: #e01b7d;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(247, 37, 133, 0.2);
        }
        
        .time-left {
            font-size: 13px;
            color: var(--gray);
            margin-top: 5px;
            display: flex;
            align-items: center;
        }
        
        .time-left i {
            margin-right: 6px;
        }
        
        .ended-text {
            color: var(--danger);
        }
        
        .ongoing-text {
            color: var(--success);
        }
        
        .upcoming-text {
            color: var(--primary);
        }
        
        .no-elections {
            text-align: center;
            padding: 40px;
            color: var(--gray);
            grid-column: 1 / -1;
        }
        
        .no-elections i {
            font-size: 50px;
            margin-bottom: 20px;
            color: var(--light-gray);
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="page-header">
            <h1><i class="fas fa-chart-pie"></i> Election Results Dashboard</h1>
        </div>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert">
                <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($elections->num_rows > 0): ?>
            <div class="elections-grid">
                <?php while ($election = $elections->fetch_assoc()): 
                    $current_time = time();
                    $start_timestamp = strtotime($election['start_time']);
                    $end_timestamp = strtotime($election['end_time']);
                    
                    if ($current_time > $end_timestamp) {
                        $time_left_text = 'Ended on '.date('M j, Y', $end_timestamp);
                        $time_left_class = 'ended-text';
                    } elseif ($current_time > $start_timestamp) {
                        $days_left = ceil(($end_timestamp - $current_time) / (60 * 60 * 24));
                        $time_left_text = 'Ends in '.$days_left.' day'.($days_left != 1 ? 's' : '');
                        $time_left_class = 'ongoing-text';
                    } else {
                        $days_left = ceil(($start_timestamp - $current_time) / (60 * 60 * 24));
                        $time_left_text = 'Starts in '.$days_left.' day'.($days_left != 1 ? 's' : '');
                        $time_left_class = 'upcoming-text';
                    }
                ?>
                    <div class="election-card">
                        <div class="card-header">
                            <h3><?php echo htmlspecialchars($election['title']); ?></h3>
                        </div>
                        <div class="card-body">
                            <span class="election-status status-<?php echo $election['status']; ?>">
                                <i class="fas <?php 
                                    echo $election['status'] == 'completed' ? 'fa-check-circle' : 
                                        ($election['status'] == 'ongoing' ? 'fa-hourglass-half' : 'fa-clock'); 
                                ?>"></i>
                                <?php echo ucfirst($election['status']); ?>
                            </span>
                            
                            <div class="election-period">
                                <i class="far fa-calendar-alt"></i>
                                <?php echo date('M j, Y', $start_timestamp); ?> 
                                <i class="fas fa-arrow-right" style="margin: 0 8px;"></i>
                                <?php echo date('M j, Y', $end_timestamp); ?>
                            </div>
                            
                            <div class="time-left">
                                <i class="far fa-clock"></i>
                                <span class="<?php echo $time_left_class; ?>"><?php echo $time_left_text; ?></span>
                            </div>
                            
                            <div class="election-stats">
                                <div class="stat-item">
                                    <div class="stat-value"><?php echo $election['candidate_count']; ?></div>
                                    <div class="stat-label">Candidates</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-value"><?php echo $election['vote_count']; ?></div>
                                    <div class="stat-label">Votes</div>
                                </div>
                            </div>
                            
                            <div class="card-actions">
                                <a href="election_results.php?election_id=<?php echo $election['election_id']; ?>" 
                                   class="btn btn-primary" target="_blank">
                                    <i class="fas fa-chart-bar"></i> View Results
                                </a>
                                
                                <?php if ($current_time > $end_timestamp): ?>
                                    <a href="?toggle_results=1&election_id=<?php echo $election['election_id']; ?>" 
                                       class="btn <?php echo ($election['status'] == 'completed') ? 'btn-danger' : 'btn-success'; ?>">
                                        <i class="fas <?php echo ($election['status'] == 'completed') ? 'fa-eye-slash' : 'fa-eye'; ?>"></i>
                                        <?php echo ($election['status'] == 'completed') ? 'Reopen Election' : 'Publish Results'; ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="no-elections">
                <i class="far fa-folder-open"></i>
                <h3>No Elections Found</h3>
                <p>There are currently no elections to display results for.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>