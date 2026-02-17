<?php
require "../includes/auth.php";
require "../includes/config.php";

// Validate session
if (!isset($_SESSION['student_id']) || !isset($_SESSION['student_name'])) {
    header("Location: ../login.php");
    exit();
}

// Get active elections using prepared statement
$stmt = $voting_db->prepare("
    SELECT e.*, 
           EXISTS (
               SELECT 1 FROM vote 
               WHERE student_id = ? 
               AND election_id = e.election_id
           ) as has_voted
    FROM election e
    WHERE e.status = 'ongoing' 
    AND e.start_time <= NOW() 
    AND e.end_time >= NOW()
");
$stmt->bind_param("s", $_SESSION['student_id']);
$stmt->execute();
$elections = $stmt->get_result();

// Get upcoming elections
$upcoming = $voting_db->query("
    SELECT * FROM election 
    WHERE status = 'upcoming' 
    AND start_time > NOW()
    ORDER BY start_time ASC
    LIMIT 3
");

// Get completed elections
$completed = $voting_db->query("
    SELECT * FROM election 
    WHERE status = 'completed'
    ORDER BY end_time DESC
    LIMIT 3
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | Campus Voting</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #4895ef;
            --primary-dark: #3f37c9;
            --secondary: #3a0ca3;
            --accent: #7209b7;
            --success: #4cc9f0;
            --success-dark: #38b6db;
            --danger: #f72585;
            --warning: #f8961e;
            --light: #f8f9fa;
            --lighter: #f5f7fa;
            --dark: #212529;
            --darker: #1a1e21;
            --white: #ffffff;
            --gray: #6c757d;
            --light-gray: #e9ecef;
            --gradient-primary: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            --gradient-accent: linear-gradient(135deg, var(--accent) 0%, var(--primary-dark) 100%);
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--lighter);
            color: var(--dark);
            line-height: 1.6;
        }
        
        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid rgba(0,0,0,0.08);
            animation: fadeInDown 0.6s ease-out;
        }
        
        h1 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--darker);
            margin: 0;
            position: relative;
            display: inline-block;
        }
        
       
        
        .header-links {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            border: none;
            cursor: pointer;
            gap: 0.5rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .help-btn {
            background: var(--gradient-primary);
            color: var(--white);
        }
        
        .help-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.3);
        }
        
        .logout-btn {
            background-color: var(--white);
            color: var(--danger);
            border: 1px solid var(--danger);
        }
        
        .logout-btn:hover {
            background-color: var(--danger);
            color: var(--white);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(247, 37, 133, 0.2);
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin: 2.5rem 0;
        }
        
        .quick-action-btn {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.5rem;
            background-color: var(--white);
            border-radius: 1rem;
            text-decoration: none;
            color: var(--darker);
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            border: 1px solid rgba(0,0,0,0.03);
            position: relative;
            overflow: hidden;
        }
        
        .quick-action-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--gradient-primary);
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: 0;
        }
        
        .quick-action-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(0,0,0,0.15);
            color: var(--white);
            border-color: transparent;
        }
        
        .quick-action-btn:hover::before {
            opacity: 1;
        }
        
        .quick-action-btn:hover .icon {
            color: var(--white);
        }
        
        .quick-action-btn .icon {
            font-size: 1.5rem;
            color: var(--primary);
            z-index: 1;
            transition: all 0.3s ease;
        }
        
        .quick-action-btn span {
            z-index: 1;
            transition: all 0.3s ease;
            font-weight: 500;
        }
        
        section {
            margin-bottom: 2.5rem;
            background-color: var(--white);
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            border: 1px solid rgba(0,0,0,0.03);
            animation: fadeIn 0.8s ease-out;
        }
        
        h2 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--darker);
            margin-top: 0;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        h2 i {
            color: var(--primary);
        }
        
        .election-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1.5rem;
        }
        
        .election-card {
            position: relative;
            background-color: var(--white);
            border-radius: 1rem;
            padding: 1.75rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            border: 1px solid rgba(0,0,0,0.05);
            overflow: hidden;
        }
        
        .election-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: var(--gradient-primary);
            transition: width 0.3s ease;
        }
        
        .election-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
            border-color: var(--primary-light);
        }
        
        .election-card:hover::before {
            width: 8px;
        }
        
        .election-card h3 {
            font-size: 1.25rem;
            font-weight: 600;
            margin-top: 0;
            margin-bottom: 1rem;
            color: var(--darker);
            position: relative;
            padding-left: 0.5rem;
        }
        
        .election-meta {
            font-size: 0.9rem;
            color: var(--gray);
            margin-bottom: 1.5rem;
            padding-left: 0.5rem;
        }
        
        .election-card .btn {
            width: 93%;
            text-align: center;
            justify-content: center;
            padding: 0.75rem;
            font-weight: 500;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .election-card .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .voted-indicator {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--gradient-primary);
            color: var(--white);
            padding: 0.35rem 1rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.35rem;
            box-shadow: 0 2px 5px rgba(67, 97, 238, 0.2);
        }
        
        .voted-indicator i {
            font-size: 0.7rem;
        }
        
        .election-lists {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        
        .election-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .election-list li {
            padding: 1rem 0;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
        }
        
        .election-list li:hover {
            background-color: rgba(67, 97, 238, 0.03);
            transform: translateX(5px);
        }
        
        .election-list li:last-child {
            border-bottom: none;
        }
        
        .election-list li strong {
            font-weight: 500;
            color: var(--darker);
        }
        
        .election-list li span {
            color: var(--gray);
            font-size: 0.85rem;
        }
        
        .election-list li a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .election-list li a:hover {
            color: var(--primary-dark);
            text-decoration: none;
        }
        
        .election-list li a i {
            font-size: 0.8rem;
            transition: transform 0.3s ease;
        }
        
        .election-list li a:hover i {
            transform: translateX(3px);
        }
        
        .no-elections {
            color: var(--gray);
            font-style: italic;
            text-align: center;
            padding: 2rem;
            background-color: rgba(0,0,0,0.02);
            border-radius: 0.5rem;
        }
        
        .no-elections i {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: var(--light-gray);
            opacity: 0.5;
        }
        
        .countdown {
            font-weight: 600;
            color: var(--primary);
        }
        
        .urgent {
            color: var(--danger) !important;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }
        
        @media (max-width: 992px) {
            .dashboard-container {
                padding: 1.5rem;
            }
            
            header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .header-links {
                width: 100%;
                justify-content: flex-start;
            }
            
            .election-lists {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .election-grid {
                grid-template-columns: 1fr;
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
            }
            
            section {
                padding: 1.5rem;
            }
        }
        
        /* Floating animation for header */
        @keyframes floating {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-5px); }
            100% { transform: translateY(0px); }
        }
        
        .floating {
            animation: floating 3s ease-in-out infinite;
        }
        
        /* Wave decoration */
        .wave-decoration {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 100px;
            background: url('data:image/svg+xml;utf8,<svg viewBox="0 0 1200 120" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none"><path d="M0,0V46.29c47.79,22.2,103.59,32.17,158,28,70.36-5.37,136.33-33.31,206.8-37.5C438.64,32.43,512.34,53.67,583,72.05c69.27,18,138.3,24.88,209.4,13.08,36.15-6,69.85-17.84,104.45-29.34C989.49,25,1113-14.29,1200,52.47V0Z" fill="%234361ee" opacity=".05"/><path d="M0,0V15.81C13,36.92,27.64,56.86,47.69,72.05,99.41,111.27,165,111,224.58,91.58c31.15-10.15,60.09-26.07,89.67-39.8,40.92-19,84.73-46,130.83-49.67,36.26-2.85,70.9,9.42,98.6,31.56,31.77,25.39,62.32,62,103.63,73,40.44,10.79,81.35-6.69,119.13-24.28s75.16-39,116.92-43.05c59.73-5.85,113.28,22.88,168.9,38.84,30.2,8.66,59,6.17,87.09-7.5,22.43-10.89,48-26.93,60.65-49.24V0Z" fill="%234361ee" opacity=".1"/><path d="M0,0V5.63C149.93,59,314.09,71.32,475.83,42.57c43-7.64,84.23-20.12,127.61-26.46,59-8.63,112.48,12.24,165.56,35.4C827.93,77.22,886,95.24,951.2,90c86.53-7,172.46-45.71,248.8-84.81V0Z" fill="%234361ee"/></svg>') repeat-x;
            background-size: 1200px 100px;
            opacity: 0.1;
            z-index: -1;
        }
    </style>
</head>
<body>
    <div class="wave-decoration"></div>
    
    <div class="dashboard-container">
        <header class="animate__animated animate__fadeInDown">
            <div>
                <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['student_name']); ?>! 👋</h1>
                <p style="color: var(--gray); margin-top: 0.5rem;">Your campus voting dashboard</p>
            </div>
            <div class="header-links">
                <a href="../help-center.php" class="btn help-btn floating">
                    <i class="fas fa-question-circle"></i>
                    Help Center
                </a>
                <a href="../includes/logout.php" class="btn logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </header>

        <!-- Quick Actions Section -->
        <div class="quick-actions animate__animated animate__fadeIn">
            <a href="../help-center.php" class="quick-action-btn">
                <i class="fas fa-question-circle icon"></i>
                <span>Get Help</span>
            </a>
            <a href="profile.php" class="quick-action-btn">
                <i class="fas fa-user-circle icon"></i>
                <span>My Profile</span>
            </a>
        </div>

        <section class="active-elections">
            <h2><i class="fas fa-vote-yea"></i> Active Elections</h2>
            <?php if ($elections->num_rows > 0): ?>
                <div class="election-grid">
                    <?php while ($election = $elections->fetch_assoc()): ?>
                        <div class="election-card <?php echo $election['has_voted'] ? 'voted' : ''; ?>">
                            <?php if ($election['has_voted']): ?>
                                <span class="voted-indicator"><i class="fas fa-check"></i> Voted</span>
                            <?php endif; ?>
                            <h3><?php echo htmlspecialchars($election['title']); ?></h3>
                            <div class="election-meta">
                                <span>Ends: <span class="countdown" data-end="<?php echo date('Y-m-d H:i:s', strtotime($election['end_time'])); ?>">
                                    <?php echo date('M j, Y g:i A', strtotime($election['end_time'])); ?>
                                </span></span>
                            </div>
                            <a href="vote.php?election_id=<?php echo $election['election_id']; ?>" class="btn" style="background: <?php echo $election['has_voted'] ? 'var(--success)' : 'var(--primary)'; ?>; color: white;">
                                <i class="fas <?php echo $election['has_voted'] ? 'fa-eye' : 'fa-check-circle'; ?>"></i>
                                <?php echo $election['has_voted'] ? 'View Your Vote' : 'Vote Now'; ?>
                            </a>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="no-elections">
                    <i class="fas fa-calendar-times"></i>
                    <p>No active elections at this time. Check back later!</p>
                </div>
            <?php endif; ?>
        </section>

        <div class="election-lists">
            <section class="upcoming-elections">
                <h2><i class="fas fa-clock"></i> Upcoming Elections</h2>
                <?php if ($upcoming->num_rows > 0): ?>
                    <ul class="election-list">
                        <?php while ($election = $upcoming->fetch_assoc()): ?>
                            <li>
                                <strong><?php echo htmlspecialchars($election['title']); ?></strong>
                                <span>Starts: <?php echo date('M j, Y g:i A', strtotime($election['start_time'])); ?></span>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <div class="no-elections">
                        <i class="fas fa-calendar-plus"></i>
                        <p>No upcoming elections scheduled.</p>
                    </div>
                <?php endif; ?>
            </section>

            <section class="past-elections">
                <h2><i class="fas fa-poll"></i> Recent Results</h2>
                <?php if ($completed->num_rows > 0): ?>
                    <ul class="election-list">
                        <?php while ($election = $completed->fetch_assoc()): ?>
                            <li>
                                <a href="results.php?election_id=<?php echo $election['election_id']; ?>">
                                    <?php echo htmlspecialchars($election['title']); ?>
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                                <span>Ended: <?php echo date('M j, Y', strtotime($election['end_time'])); ?></span>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <div class="no-elections">
                        <i class="fas fa-calendar-check"></i>
                        <p>No completed elections yet.</p>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script>
        // Enhanced countdown timer with jQuery
        $(document).ready(function() {
            $('.countdown').each(function() {
                const endTime = new Date($(this).data('end'));
                const countdownElement = $(this);
                
                function updateCountdown() {
                    const now = new Date();
                    const diff = endTime - now;
                    
                    if (diff <= 0) {
                        countdownElement.text('Election ended');
                        countdownElement.removeClass('urgent');
                        return;
                    }
                    
                    const days = Math.floor(diff / (1000 * 60 * 60 * 24));
                    const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                    const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                    
                    let countdownText = '';
                    if (days > 0) {
                        countdownText = `${days}d ${hours}h ${minutes}m`;
                    } else if (hours > 0) {
                        countdownText = `${hours}h ${minutes}m`;
                    } else {
                        countdownText = `${minutes}m`;
                    }
                    
                    countdownElement.text(countdownText);
                    
                    // Add urgency styling when less than 24 hours remain
                    if (days === 0 && hours < 24) {
                        countdownElement.addClass('urgent');
                    } else {
                        countdownElement.removeClass('urgent');
                    }
                }
                
                updateCountdown();
                setInterval(updateCountdown, 60000);
            });
            
            // Add hover effects to cards
            $('.election-card').hover(
                function() {
                    $(this).find('.btn').css('transform', 'translateY(-3px)');
                },
                function() {
                    $(this).find('.btn').css('transform', 'translateY(0)');
                }
            );
            
            // Smooth scroll for anchor links
            $('a[href^="#"]').on('click', function(event) {
                event.preventDefault();
                $('html, body').animate({
                    scrollTop: $($(this).attr('href')).offset().top - 20
                }, 500);
            });
        });
    </script>
</body>
</html>