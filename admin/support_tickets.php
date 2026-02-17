<?php
require "../includes/admin_auth.php";
require "../includes/config.php";

// Handle admin response
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['respond_ticket'])) {
    $query_id = intval($_POST['query_id']);
    $response = sanitize_input($_POST['response']);
    
    $stmt = $voting_db->prepare("
        UPDATE help_center 
        SET response = ?, status = 'resolved' 
        WHERE query_id = ?
    ");
    $stmt->bind_param("si", $response, $query_id);
    $stmt->execute();
    
    $_SESSION['success'] = "Response submitted successfully";
    redirect("support_tickets.php");
}

// Get all support tickets
$tickets = $voting_db->query("
    SELECT h.*, s.name as student_name, s.email as student_email 
    FROM help_center h
    LEFT JOIN student s ON h.student_id = s.student_id
    ORDER BY h.status ASC, h.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support Tickets | Admin Panel</title>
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
        
        .tabs {
            display: flex;
            margin-bottom: 25px;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .tab {
            padding: 12px 24px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            color: var(--gray);
            font-weight: 500;
            transition: all 0.2s;
            position: relative;
        }
        
        .tab:hover {
            color: var(--primary);
        }
        
        .tab.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
            font-weight: 600;
        }
        
        .tab-badge {
            position: absolute;
            top: -8px;
            right: 5px;
            background-color: var(--danger);
            color: white;
            border-radius: 10px;
            padding: 2px 6px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .tickets-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
        }
        
        .ticket-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .ticket-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        
        .ticket-header {
            padding: 20px;
            background-color: var(--light);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .ticket-user {
            display: flex;
            align-items: center;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-weight: 600;
        }
        
        .user-info h3 {
            margin: 0;
            font-size: 16px;
            color: var(--dark);
        }
        
        .user-info small {
            color: var(--gray);
            font-size: 13px;
        }
        
        .ticket-status {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
        }
        
        .status-pending {
            background-color: rgba(244, 162, 50, 0.1);
            color: #f4a232;
        }
        
        .status-resolved {
            background-color: rgba(76, 201, 240, 0.1);
            color: var(--success);
        }
        
        .ticket-body {
            padding: 20px;
        }
        
        .ticket-meta {
            display: flex;
            align-items: center;
            color: var(--gray);
            font-size: 14px;
            margin-bottom: 15px;
        }
        
        .ticket-meta i {
            margin-right: 8px;
            color: var(--primary-light);
        }
        
        .ticket-content {
            margin-bottom: 20px;
            padding: 15px;
            background-color: var(--light);
            border-radius: 8px;
            border-left: 3px solid var(--primary);
        }
        
        .ticket-content p {
            margin: 0;
            line-height: 1.6;
        }
        
        .ticket-response {
            background-color: #f0f8ff;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            border-left: 3px solid var(--success);
        }
        
        .response-header {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            color: var(--success);
            font-weight: 500;
        }
        
        .response-header i {
            margin-right: 8px;
        }
        
        .ticket-response-form {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px dashed var(--light-gray);
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }
        
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--light-gray);
            border-radius: 8px;
            min-height: 120px;
            font-family: inherit;
            resize: vertical;
            transition: all 0.2s;
        }
        
        .form-group textarea:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
            outline: none;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s;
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
        
        .no-tickets {
            text-align: center;
            padding: 50px 20px;
            color: var(--gray);
            grid-column: 1 / -1;
        }
        
        .no-tickets i {
            font-size: 60px;
            margin-bottom: 20px;
            color: var(--light-gray);
        }
        
        .no-tickets h3 {
            font-size: 20px;
            margin-bottom: 10px;
            color: var(--dark);
        }
        
        @media (max-width: 768px) {
            .ticket-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .ticket-status {
                margin-top: 10px;
            }
            
            .tabs {
                overflow-x: auto;
                white-space: nowrap;
                padding-bottom: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="page-header">
            <h1><i class="fas fa-headset"></i> Support Tickets</h1>
        </div>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert">
                <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <div class="tabs">
            <div class="tab active">All Tickets</div>
            <div class="tab">
                Pending
                <span class="tab-badge">
                    <?php 
                    $pending_count = $voting_db->query("SELECT COUNT(*) FROM help_center WHERE status = 'pending'")->fetch_row()[0];
                    echo $pending_count;
                    ?>
                </span>
            </div>
            <div class="tab">Resolved</div>
        </div>
        
        <div class="tickets-grid">
            <?php if ($tickets->num_rows > 0): ?>
                <?php while ($ticket = $tickets->fetch_assoc()): ?>
                    <div class="ticket-card">
                        <div class="ticket-header">
                            <div class="ticket-user">
                                <div class="user-avatar">
                                    <?php if ($ticket['student_name']): ?>
                                        <?php echo strtoupper(substr($ticket['student_name'], 0, 1)); ?>
                                    <?php else: ?>
                                        <i class="fas fa-user-secret"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="user-info">
                                    <h3>
                                        <?php echo $ticket['student_name'] ? htmlspecialchars($ticket['student_name']) : 'Anonymous User'; ?>
                                    </h3>
                                    <?php if ($ticket['student_email']): ?>
                                        <small><?php echo htmlspecialchars($ticket['student_email']); ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <span class="ticket-status status-<?php echo $ticket['status']; ?>">
                                <i class="fas <?php echo $ticket['status'] == 'resolved' ? 'fa-check-circle' : 'fa-clock'; ?>"></i>
                                <?php echo ucfirst($ticket['status']); ?>
                            </span>
                        </div>
                        
                        <div class="ticket-body">
                            <div class="ticket-meta">
                                <i class="far fa-calendar-alt"></i> 
                                <?php echo date('M j, Y \a\t g:i A', strtotime($ticket['created_at'])); ?>
                            </div>
                            
                            <div class="ticket-content">
                                <p><strong>Question:</strong> <?php echo htmlspecialchars($ticket['question']); ?></p>
                            </div>
                            
                            <?php if (!empty($ticket['response'])): ?>
                                <div class="ticket-response">
                                    <div class="response-header">
                                        <i class="fas fa-comment-dots"></i> Your Response
                                    </div>
                                    <p><?php echo htmlspecialchars($ticket['response']); ?></p>
                                </div>
                            <?php else: ?>
                                <form method="POST" class="ticket-response-form">
                                    <input type="hidden" name="query_id" value="<?php echo $ticket['query_id']; ?>">
                                    
                                    <div class="form-group">
                                        <label><i class="fas fa-reply"></i> Write Response</label>
                                        <textarea name="response" required placeholder="Type your detailed response here..."></textarea>
                                    </div>
                                    
                                    <button type="submit" name="respond_ticket" class="btn btn-primary">
                                        <i class="fas fa-paper-plane"></i> Submit Response
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-tickets">
                    <i class="far fa-folder-open"></i>
                    <h3>No Support Tickets Found</h3>
                    <p>There are currently no support tickets to display.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Tab functionality with filtering
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', function() {
                // Remove active class from all tabs
                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                
                // Add active class to clicked tab
                this.classList.add('active');
                
                // Get the filter type
                const filterType = this.textContent.trim().toLowerCase();
                
                // Filter tickets
                const tickets = document.querySelectorAll('.ticket-card');
                tickets.forEach(ticket => {
                    const status = ticket.querySelector('.ticket-status').textContent.toLowerCase().trim();
                    
                    if (filterType === 'all tickets') {
                        ticket.style.display = 'block';
                    } else if (filterType === 'pending' && status === 'pending') {
                        ticket.style.display = 'block';
                    } else if (filterType === 'resolved' && status === 'resolved') {
                        ticket.style.display = 'block';
                    } else if (filterType !== 'all tickets') {
                        ticket.style.display = 'none';
                    }
                });
            });
        });
    </script>
</body>
</html>