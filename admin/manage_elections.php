<?php
require "../includes/admin_auth.php";
require "../includes/config.php";

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['create_election'])) {
        $title = sanitize_input($_POST['title']);
        $start_time = sanitize_input($_POST['start_time']);
        $end_time = sanitize_input($_POST['end_time']);
        
        if (strtotime($start_time) >= strtotime($end_time)) {
            $_SESSION['error'] = "End time must be after start time";
        } else {
            $current_time = time();
            $start_timestamp = strtotime($start_time);
            $end_timestamp = strtotime($end_time);
            
            if ($current_time > $end_timestamp) {
                $status = 'completed';
            } elseif ($current_time >= $start_timestamp) {
                $status = 'ongoing';
            } else {
                $status = 'upcoming';
            }
            
            $stmt = $voting_db->prepare("INSERT INTO election (title, start_time, end_time, status) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $title, $start_time, $end_time, $status);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Election created successfully (Status: ".ucfirst($status).")";
            } else {
                $_SESSION['error'] = "Error creating election: " . $voting_db->error;
            }
        }
    } 
    elseif (isset($_POST['update_election'])) {
        $election_id = intval($_POST['election_id']);
        $title = sanitize_input($_POST['title']);
        $start_time = sanitize_input($_POST['start_time']);
        $end_time = sanitize_input($_POST['end_time']);
        
        if (strtotime($start_time) >= strtotime($end_time)) {
            $_SESSION['error'] = "End time must be after start time";
        } else {
            $current_time = time();
            $start_timestamp = strtotime($start_time);
            $end_timestamp = strtotime($end_time);
            
            if ($current_time > $end_timestamp) {
                $status = 'completed';
            } elseif ($current_time >= $start_timestamp) {
                $status = 'ongoing';
            } else {
                $status = 'upcoming';
            }
            
            $stmt = $voting_db->prepare("UPDATE election SET title = ?, start_time = ?, end_time = ?, status = ? WHERE election_id = ?");
            $stmt->bind_param("ssssi", $title, $start_time, $end_time, $status, $election_id);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Election updated successfully (Status: ".ucfirst($status).")";
            } else {
                $_SESSION['error'] = "Error updating election: " . $voting_db->error;
            }
        }
    }
    elseif (isset($_POST['delete_election'])) {
        $election_id = intval($_POST['election_id']);
        
        $votes_exist = $voting_db->query("SELECT COUNT(*) as total FROM vote WHERE election_id = $election_id")->fetch_assoc()['total'];
        
        if ($votes_exist > 0) {
            $_SESSION['error'] = "Cannot delete election with existing votes";
        } else {
            $voting_db->query("DELETE FROM candidate WHERE election_id = $election_id");
            $voting_db->query("DELETE FROM election WHERE election_id = $election_id");
            $_SESSION['success'] = "Election deleted successfully";
        }
    }
    
    redirect("manage_elections.php");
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

// Get all elections and group by status
$elections = $voting_db->query("
    SELECT e.*, 
           (SELECT COUNT(*) FROM candidate WHERE election_id = e.election_id) as candidate_count,
           (SELECT COUNT(*) FROM vote WHERE election_id = e.election_id) as vote_count
    FROM election e
    ORDER BY e.start_time DESC
");

// Group elections by status
$elections_by_status = [
    'ongoing' => [],
    'upcoming' => [],
    'completed' => []
];

while ($election = $elections->fetch_assoc()) {
    $elections_by_status[$election['status']][] = $election;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Elections | Campus Voting System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
            color: var(--dark);
            line-height: 1.6;
        }
        
        .admin-container {
           
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px;
        }
        
        h1 {
            color: var(--primary);
            font-size: 32px;
            font-weight: 600;
            margin-bottom: 30px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-weight: 500;
        }
        
        .alert.success {
            background-color: rgba(76, 201, 240, 0.1);
            color: var(--success);
            border-left: 4px solid var(--success);
        }
        
        .alert.error {
            background-color: rgba(247, 37, 133, 0.1);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }
        
        .admin-panel {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 40px;
        }
        
        @media (max-width: 768px) {
            .admin-panel {
                grid-template-columns: 1fr;
            }
        }
        
        .create-election, .election-list {
            background: var(--white);
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        
        h2 {
            font-size: 22px;
            color: var(--primary);
            margin-top: 0;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid rgba(67, 97, 238, 0.1);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }
        
        .form-group input {
            width: 90%;
            padding: 12px 15px;
            border: 2px solid #e0e3e9;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .form-group input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
            outline: none;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .btn.primary {
            background-color: var(--primary);
            color: var(--white);
        }
        
        .btn.primary:hover {
            background-color: var(--secondary);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }
        
        .election-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
        }
        
        .election-card {
            background: var(--white);
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border-left: 4px solid;
            position: relative;
        }
        
        .election-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .election-card.upcoming {
            border-left-color: var(--accent);
        }
        
        .election-card.ongoing {
            border-left-color: var(--success);
        }
        
        .election-card.completed {
            border-left-color: var(--warning);
        }
        
        .election-card h3 {
            margin-top: 0;
            margin-bottom: 10px;
            font-size: 18px;
            color: var(--dark);
        }
        
        .election-card p {
            color: var(--gray);
            margin-bottom: 15px;
        }
        
        .election-stats {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .stat-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            background-color: var(--light);
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            color: white;
        }
        
        .status-badge.upcoming {
            background-color: var(--accent);
        }
        
        .status-badge.ongoing {
            background-color: var(--success);
        }
        
        .status-badge.completed {
            background-color: var(--warning);
        }
        
        .election-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .btn.small {
            padding: 8px 15px;
            font-size: 14px;
        }
        
        .btn.danger {
            background-color: var(--danger);
            color: var(--white);
        }
        
        .btn.danger:hover {
            background-color: #e01b7d;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(247, 37, 133, 0.3);
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 100;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            overflow: auto;
        }
        
        .modal-content {
            background-color: var(--white);
            margin: 10% auto;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            animation: modalFadeIn 0.3s;
        }
        
        @keyframes modalFadeIn {
            from {opacity: 0; transform: translateY(-20px);}
            to {opacity: 1; transform: translateY(0);}
        }
        
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 20px;
        }
        
        /* New styles for status sections */
        .status-section {
            margin-bottom: 40px;
        }
        
        .status-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid rgba(67, 97, 238, 0.1);
        }
        
        .status-title {
            font-size: 20px;
            font-weight: 600;
            margin: 0;
            color: var(--primary);
        }
        
        .status-count {
            margin-left: 10px;
            background-color: var(--primary);
            color: white;
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 14px;
        }
        
        .back-to-dashboard {
            margin-bottom: 20px;
        }
        
        .back-to-dashboard a {
            display: inline-flex;
            align-items: center;
            padding: 10px 15px;
            background-color: var(--light);
            color: var(--dark);
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .back-to-dashboard a:hover {
            background-color: #e0e3e9;
        }
        
        .back-to-dashboard i {
            margin-right: 8px;
        }
        
        .no-elections {
            padding: 20px;
            text-align: center;
            color: var(--gray);
            background-color: var(--light);
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="back-to-dashboard">
            <a href="../admin/dashboard.php">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
        
        <h1>Manage Elections</h1>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <div class="admin-panel">
            <section class="create-election">
                <h2>Create New Election</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>Election Title</label>
                        <input type="text" name="title" required placeholder="Student Council Election 2023">
                    </div>
                    
                    <div class="form-group">
                        <label>Start Time</label>
                        <input type="datetime-local" name="start_time" required>
                    </div>
                    
                    <div class="form-group">
                        <label>End Time</label>
                        <input type="datetime-local" name="end_time" required>
                    </div>
                    
                    <button type="submit" name="create_election" class="btn primary">Create Election</button>
                </form>
            </section>
            
            <section class="election-list">
                <h2>Existing Elections</h2>
                
                <!-- Ongoing Elections Section -->
                <div class="status-section">
                    <div class="status-header">
                        <h3 class="status-title">Ongoing Elections</h3>
                        <span class="status-count"><?php echo count($elections_by_status['ongoing']); ?></span>
                    </div>
                    
                    <div class="election-grid">
                        <?php foreach ($elections_by_status['ongoing'] as $election): 
                            $current_time = time();
                            $start_timestamp = strtotime($election['start_time']);
                            $end_timestamp = strtotime($election['end_time']);
                        ?>
                            <div class="election-card ongoing">
                                <h3><?php echo htmlspecialchars($election['title']); ?></h3>
                                <p>
                                    <?php echo date('M j, Y g:i A', $start_timestamp); ?> - 
                                    <?php echo date('M j, Y g:i A', $end_timestamp); ?>
                                </p>
                                
                                <div class="election-stats">
                                    <span class="stat-badge"><?php echo $election['candidate_count']; ?> Candidates</span>
                                    <span class="stat-badge"><?php echo $election['vote_count']; ?> Votes</span>
                                    <span class="status-badge ongoing">
                                        Ongoing
                                    </span>
                                </div>
                                
                                <div class="election-actions">
                                    <button onclick="openEditModal(
                                        <?php echo $election['election_id']; ?>,
                                        '<?php echo htmlspecialchars($election['title'], ENT_QUOTES); ?>',
                                        '<?php echo date('Y-m-d\TH:i', $start_timestamp); ?>',
                                        '<?php echo date('Y-m-d\TH:i', $end_timestamp); ?>'
                                    )" class="btn small primary">
                                        Edit
                                    </button>
                                    
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="election_id" value="<?php echo $election['election_id']; ?>">
                                        <button type="submit" name="delete_election" class="btn small danger"
                                                onclick="return confirm('Delete this election? All candidates will be removed!')">
                                            Delete
                                        </button>
                                    </form>
                                    
                                    <a href="manage_candidates.php?election_id=<?php echo $election['election_id']; ?>" 
                                       class="btn small">
                                        Manage Candidates
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <?php if (empty($elections_by_status['ongoing'])): ?>
                            <div class="no-elections">
                                <p>No ongoing elections at this time.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Upcoming Elections Section -->
                <div class="status-section">
                    <div class="status-header">
                        <h3 class="status-title">Upcoming Elections</h3>
                        <span class="status-count"><?php echo count($elections_by_status['upcoming']); ?></span>
                    </div>
                    
                    <div class="election-grid">
                        <?php foreach ($elections_by_status['upcoming'] as $election): 
                            $current_time = time();
                            $start_timestamp = strtotime($election['start_time']);
                            $end_timestamp = strtotime($election['end_time']);
                        ?>
                            <div class="election-card upcoming">
                                <h3><?php echo htmlspecialchars($election['title']); ?></h3>
                                <p>
                                    <?php echo date('M j, Y g:i A', $start_timestamp); ?> - 
                                    <?php echo date('M j, Y g:i A', $end_timestamp); ?>
                                </p>
                                
                                <div class="election-stats">
                                    <span class="stat-badge"><?php echo $election['candidate_count']; ?> Candidates</span>
                                    <span class="stat-badge"><?php echo $election['vote_count']; ?> Votes</span>
                                    <span class="status-badge upcoming">
                                        Upcoming
                                    </span>
                                </div>
                                
                                <div class="election-actions">
                                    <button onclick="openEditModal(
                                        <?php echo $election['election_id']; ?>,
                                        '<?php echo htmlspecialchars($election['title'], ENT_QUOTES); ?>',
                                        '<?php echo date('Y-m-d\TH:i', $start_timestamp); ?>',
                                        '<?php echo date('Y-m-d\TH:i', $end_timestamp); ?>'
                                    )" class="btn small primary">
                                        Edit
                                    </button>
                                    
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="election_id" value="<?php echo $election['election_id']; ?>">
                                        <button type="submit" name="delete_election" class="btn small danger"
                                                onclick="return confirm('Delete this election? All candidates will be removed!')">
                                            Delete
                                        </button>
                                    </form>
                                    
                                    <a href="manage_candidates.php?election_id=<?php echo $election['election_id']; ?>" 
                                       class="btn small">
                                        Manage Candidates
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <?php if (empty($elections_by_status['upcoming'])): ?>
                            <div class="no-elections">
                                <p>No upcoming elections scheduled.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Completed Elections Section -->
                <div class="status-section">
                    <div class="status-header">
                        <h3 class="status-title">Completed Elections</h3>
                        <span class="status-count"><?php echo count($elections_by_status['completed']); ?></span>
                    </div>
                    
                    <div class="election-grid">
                        <?php foreach ($elections_by_status['completed'] as $election): 
                            $current_time = time();
                            $start_timestamp = strtotime($election['start_time']);
                            $end_timestamp = strtotime($election['end_time']);
                        ?>
                            <div class="election-card completed">
                                <h3><?php echo htmlspecialchars($election['title']); ?></h3>
                                <p>
                                    <?php echo date('M j, Y g:i A', $start_timestamp); ?> - 
                                    <?php echo date('M j, Y g:i A', $end_timestamp); ?>
                                </p>
                                
                                <div class="election-stats">
                                    <span class="stat-badge"><?php echo $election['candidate_count']; ?> Candidates</span>
                                    <span class="stat-badge"><?php echo $election['vote_count']; ?> Votes</span>
                                    <span class="status-badge completed">
                                        Completed
                                    </span>
                                </div>
                                
                                <div class="election-actions">
                                    <button onclick="openEditModal(
                                        <?php echo $election['election_id']; ?>,
                                        '<?php echo htmlspecialchars($election['title'], ENT_QUOTES); ?>',
                                        '<?php echo date('Y-m-d\TH:i', $start_timestamp); ?>',
                                        '<?php echo date('Y-m-d\TH:i', $end_timestamp); ?>'
                                    )" class="btn small primary">
                                        Edit
                                    </button>
                                    
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="election_id" value="<?php echo $election['election_id']; ?>">
                                        <button type="submit" name="delete_election" class="btn small danger"
                                                onclick="return confirm('Delete this election? All candidates will be removed!')">
                                            Delete
                                        </button>
                                    </form>
                                    
                                    <a href="manage_candidates.php?election_id=<?php echo $election['election_id']; ?>" 
                                       class="btn small">
                                        Manage Candidates
                                    </a>
                                    
                                    <a href="../admin/results.php?toggle_results=1&election_id=<?php echo $election['election_id']; ?>" 
                                       class="btn small <?php echo ($election['status'] == 'completed') ? 'danger' : 'primary'; ?>">
                                        <?php echo ($election['status'] == 'completed') ? 'Reopen Election' : 'Publish Results'; ?>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <?php if (empty($elections_by_status['completed'])): ?>
                            <div class="no-elections">
                                <p>No completed elections to display.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </div>
    </div>
    
    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <h2>Edit Election</h2>
            <form method="POST" id="editForm">
                <input type="hidden" name="election_id" id="modalElectionId">
                
                <div class="form-group">
                    <label>Election Title</label>
                    <input type="text" name="title" id="modalTitle" required>
                </div>
                
                <div class="form-group">
                    <label>Start Time</label>
                    <input type="datetime-local" name="start_time" id="modalStartTime" required>
                </div>
                
                <div class="form-group">
                    <label>End Time</label>
                    <input type="datetime-local" name="end_time" id="modalEndTime" required>
                </div>
                
                <div class="form-actions">
                    <button type="button" onclick="closeModal()" class="btn">Cancel</button>
                    <button type="submit" name="update_election" class="btn primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openEditModal(id, title, startTime, endTime) {
            document.getElementById('modalElectionId').value = id;
            document.getElementById('modalTitle').value = title;
            document.getElementById('modalStartTime').value = startTime;
            document.getElementById('modalEndTime').value = endTime;
            document.getElementById('editModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            if (event.target == document.getElementById('editModal')) {
                closeModal();
            }
        }
    </script>
</body>
</html>