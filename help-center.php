<?php
require "includes/config.php";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_question'])) {
    $student_id = isset($_SESSION['student_id']) ? $_SESSION['student_id'] : null;
    $question = sanitize_input($_POST['question']);
    
    $stmt = $voting_db->prepare("
        INSERT INTO help_center (student_id, question) 
        VALUES (?, ?)
    ");
    $stmt->bind_param("ss", $student_id, $question);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Your question has been submitted! We'll respond soon.";
    } else {
        $_SESSION['error'] = "Error submitting your question. Please try again.";
    }
    
    redirect("help-center.php");
}

// Get FAQs
$faqs = [
    [
        "question" => "How do I register to vote?", 
        "answer" => "Go to the Registration page and enter your university credentials. You'll need to verify your email to complete registration."
    ],
    [
        "question" => "Can I change my vote after submitting?", 
        "answer" => "No, votes cannot be changed once submitted. Please review your selection carefully before voting."
    ],
    [
        "question" => "When will election results be available?", 
        "answer" => "Results are typically available immediately after the election period ends, unless the admin has delayed publication."
    ]
];

// Get existing questions (for logged-in students)
$user_questions = [];
if (isset($_SESSION['student_id'])) {
    $student_id = $_SESSION['student_id'];
    $user_questions = $voting_db->query("
        SELECT * FROM help_center 
        WHERE student_id = '$student_id'
        ORDER BY created_at DESC
    ");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Help Center | Campus Voting System</title>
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
            color: var(--dark);
            line-height: 1.6;
        }
        
        .help-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px;
        }
        
        h1 {
            color: var(--primary);
            font-size: 36px;
            font-weight: 600;
            margin-bottom: 10px;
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
        
        .alert.info {
            background-color: rgba(67, 97, 238, 0.1);
            color: var(--primary);
            border-left: 4px solid var(--primary);
        }
        
        .help-sections {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 40px;
        }
        
        @media (max-width: 768px) {
            .help-sections {
                grid-template-columns: 1fr;
            }
        }
        
        h2 {
            font-size: 24px;
            font-weight: 600;
            color: var(--primary);
            margin-top: 0;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid rgba(67, 97, 238, 0.1);
        }
        
        .faq-item, .support-ticket {
            background: var(--white);
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            transition: all 0.3s ease;
            border: 1px solid rgba(0,0,0,0.05);
        }
        
        .faq-item:hover, .support-ticket:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .faq-item h3 {
            margin-top: 0;
            margin-bottom: 15px;
            color: var(--dark);
            font-size: 18px;
        }
        
        .faq-item p {
            color: var(--gray);
            margin-bottom: 0;
        }
        
        .support-form {
            background: var(--white);
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 30px;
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
        
        .form-group textarea {
            width: 93%;
            padding: 15px;
            border: 2px solid #e0e3e9;
            border-radius: 8px;
            min-height: 120px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s;
        }
        
        .form-group textarea:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
            outline: none;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 25px;
            background-color: var(--primary);
            color: var(--white);
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn:hover {
            background-color: var(--secondary);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }
        
        .ticket-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            font-size: 14px;
            color: var(--gray);
        }
        
        .support-ticket p {
            margin-bottom: 0;
        }
        
        .ticket-response {
            background: var(--light);
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
            border-left: 4px solid var(--accent);
        }
        
        .ticket-response p {
            margin-bottom: 0;
        }
        
        .ticket-response strong {
            color: var(--dark);
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-pending {
            background: var(--warning);
            color: var(--white);
        }
        
        .status-resolved {
            background: var(--success);
            color: var(--white);
        }
        
        a {
            color: var(--primary);
            text-decoration: none;
            transition: color 0.3s;
        }
        
        a:hover {
            color: var(--secondary);
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="help-container">
        <h1>Help Center</h1>
        <p>Find answers to common questions or contact our support team</p>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <div class="help-sections">
            <!-- FAQ Section -->
            <section class="faq-section">
                <h2>Frequently Asked Questions</h2>
                
                <?php foreach ($faqs as $faq): ?>
                    <div class="faq-item">
                        <h3><?php echo htmlspecialchars($faq['question']); ?></h3>
                        <p><?php echo htmlspecialchars($faq['answer']); ?></p>
                    </div>
                <?php endforeach; ?>
            </section>
            
            <!-- Support Section -->
            <section class="support-section">
                <h2>Contact Support</h2>
                
                <?php if (isset($_SESSION['student_id'])): ?>
                    <!-- Logged-in Student View -->
                    <form method="POST" class="support-form">
                        <div class="form-group">
                            <label>Your Question</label>
                            <textarea name="question" rows="4" placeholder="Describe your issue in detail..." required></textarea>
                        </div>
                        <button type="submit" name="submit_question" class="btn">Submit Question</button>
                    </form>
                    
                    <h3>Your Previous Questions</h3>
                    <?php if ($user_questions->num_rows > 0): ?>
                        <?php while ($question = $user_questions->fetch_assoc()): ?>
                            <div class="support-ticket">
                                <div class="ticket-meta">
                                    <span><?php echo date('M j, Y g:i A', strtotime($question['created_at'])); ?></span>
                                    <span class="status-badge status-<?php echo $question['status']; ?>">
                                        <?php echo ucfirst($question['status']); ?>
                                    </span>
                                </div>
                                <p><strong>Your question:</strong> <?php echo htmlspecialchars($question['question']); ?></p>
                                
                                <?php if (!empty($question['response'])): ?>
                                    <div class="ticket-response">
                                        <p><strong>Admin Response:</strong> <?php echo htmlspecialchars($question['response']); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p>You haven't submitted any questions yet.</p>
                    <?php endif; ?>
                <?php else: ?>
                    <!-- Guest View -->
                    <div class="alert info">
                        <p>Please <a href="login.php">login</a> to submit support questions or view your previous tickets.</p>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</body>
</html>