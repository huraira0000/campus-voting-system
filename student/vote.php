<?php
require "../includes/auth.php";
require "../includes/config.php";

$election_id = intval($_GET['election_id'] ?? 0);

// Verify election is active
$election = $voting_db->query("
    SELECT * FROM election 
    WHERE election_id = $election_id 
    AND status = 'ongoing'
    AND start_time <= NOW() 
    AND end_time >= NOW()
")->fetch_assoc();

if (!$election) {
    $_SESSION['error'] = "Invalid or inactive election";
    redirect("dashboard.php");
}

// Check if already voted
$voted = $voting_db->query("
    SELECT * FROM vote 
    WHERE student_id = '{$_SESSION['student_id']}' 
    AND election_id = $election_id
");

if ($voted->num_rows > 0) {
    $_SESSION['info'] = "You've already voted in this election";
    redirect("results.php?election_id=$election_id");
}

// Get candidates
$candidates = $voting_db->query("
    SELECT * FROM candidate 
    WHERE election_id = $election_id
    ORDER BY name ASC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cast Your Vote: <?php echo htmlspecialchars($election['title']); ?></title>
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

        .voting-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1.5rem;
        }

        header {
            text-align: center;
            margin-bottom: 2.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid rgba(0,0,0,0.08);
        }

        header h1 {
            color: var(--primary);
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        header p {
            color: var(--gray);
            margin: 0.5rem 0;
        }

        .alert {
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
            font-weight: 500;
        }

        .alert.error {
            background-color: rgba(247, 37, 133, 0.1);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        .candidates-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .candidate-card {
            background: white;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            display: flex;
            flex-direction: column;
        }

        .candidate-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .candidate-image {
    height: 200px; /* Fixed height for consistency */
    background-color: var(--light);
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
    width: 100%; /* Ensure full width */
}

.candidate-image img {
    width: 100%;
    height: 100%;
    object-fit: cover; /* This ensures the image covers the entire container */
    object-position: top; /* Focus on the top part of the image */
    transition: transform 0.3s ease;
}

        .candidate-card:hover .candidate-image img {
            transform: scale(1.05);
        }

        .placeholder-image {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: bold;
        }

        .candidate-info {
            padding: 1.5rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .candidate-info h3 {
            margin: 0 0 0.5rem;
            font-size: 1.25rem;
            color: var(--dark);
        }

        .position {
            color: var(--gray);
            margin: 0 0 1.5rem;
            font-size: 0.9rem;
        }

        form {
            margin-top: auto;
        }

        .vote-btn {
            width: 100%;
            padding: 0.75rem;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 0.5rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .vote-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }

        .vote-btn i {
            font-size: 0.9rem;
        }

        .back-link {
            text-align: center;
            margin-top: 2rem;
        }

        .back-link a {
            display: inline-flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            background: white;
            color: var(--primary);
            border-radius: 0.5rem;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            border: 1px solid rgba(67, 97, 238, 0.2);
        }

        .back-link a:hover {
            background: var(--light);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .back-link a i {
            margin-right: 0.5rem;
        }

        @media (max-width: 768px) {
            .candidates-list {
                grid-template-columns: 1fr;
            }
            
            header h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="voting-container">
        <header>
            <h1><?php echo htmlspecialchars($election['title']); ?></h1>
            <p><i class="fas fa-user-circle"></i> You're voting as: <?php echo htmlspecialchars($_SESSION['student_name']); ?></p>
            <p><i class="fas fa-clock"></i> Ends: <?php echo date('M j, Y g:i A', strtotime($election['end_time'])); ?></p>
        </header>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="candidates-list">
            <?php while ($candidate = $candidates->fetch_assoc()): ?>
                <div class="candidate-card">
                    <div class="candidate-image">
                        <?php if (!empty($candidate['image'])): ?>
                            <img src="../assets/images/candidates/<?php echo htmlspecialchars($candidate['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($candidate['name']); ?>">
                        <?php else: ?>
                            <div class="placeholder-image">
                                <?php echo strtoupper(substr($candidate['name'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="candidate-info">
                        <h3><?php echo htmlspecialchars($candidate['name']); ?></h3>
                        <p class="position"><?php echo htmlspecialchars($candidate['position']); ?></p>
                        <form method="POST" action="submit_vote.php">
                            <input type="hidden" name="candidate_id" value="<?php echo $candidate['candidate_id']; ?>">
                            <input type="hidden" name="election_id" value="<?php echo $election_id; ?>">
                            <button type="submit" class="vote-btn">
                                <i class="fas fa-vote-yea"></i> Vote for this candidate
                            </button>
                        </form>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <div class="back-link">
            <a href="dashboard.php"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        </div>
    </div>
</body>
</html>