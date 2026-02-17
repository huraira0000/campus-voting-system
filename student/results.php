<?php
require "../includes/auth.php";
require "../includes/config.php";

$election_id = intval($_GET['election_id'] ?? 0);

// Get election details
$election = $voting_db->query("
    SELECT * FROM election 
    WHERE election_id = $election_id
")->fetch_assoc();

if (!$election) {
    $_SESSION['error'] = "Election not found";
    redirect("dashboard.php");
}

// Check if student voted in this election
$student_voted = $voting_db->query("
    SELECT * FROM vote 
    WHERE student_id = '{$_SESSION['student_id']}' 
    AND election_id = $election_id
")->num_rows > 0;

// Get candidates with vote counts
$candidates = $voting_db->query("
    SELECT c.*, COUNT(v.vote_id) as vote_count 
    FROM candidate c
    LEFT JOIN vote v ON c.candidate_id = v.candidate_id
    WHERE c.election_id = $election_id
    GROUP BY c.candidate_id
    ORDER BY vote_count DESC
");

// Calculate total votes
$total_votes = $voting_db->query("
    SELECT COUNT(*) as total FROM vote 
    WHERE election_id = $election_id
")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results: <?php echo htmlspecialchars($election['title']); ?> | Campus Voting</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        .results-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px;
        }
        
        header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(0,0,0,0.1);
        }
        
        h1 {
            color: var(--primary);
            font-size: 32px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .election-status {
            font-size: 18px;
            color: var(--gray);
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 14px;
        }
        
        .status-ongoing {
            background-color: var(--accent);
            color: white;
        }
        
        .status-completed {
            background-color: var(--success);
            color: white;
        }
        
        .voted-marker {
            display: inline-block;
            background-color: rgba(76, 201, 240, 0.1);
            color: var(--success);
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 500;
            margin-top: 10px;
        }
        
        .results-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .summary-card {
            background: var(--white);
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .summary-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .summary-card h3 {
            font-size: 16px;
            color: var(--gray);
            margin-top: 0;
            margin-bottom: 10px;
        }
        
        .summary-card p {
            font-size: 28px;
            font-weight: 600;
            color: var(--primary);
            margin: 0;
        }
        
        .results-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 40px;
        }
        
        @media (max-width: 768px) {
            .results-content {
                grid-template-columns: 1fr;
            }
        }
        
        .chart-container {
            background: var(--white);
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            height: 400px;
        }
        
        .candidate-results {
            background: var(--white);
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        
        .candidate-results h2 {
            font-size: 22px;
            margin-top: 0;
            margin-bottom: 20px;
            color: var(--primary);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        
        th {
            background-color: var(--light);
            font-weight: 600;
            color: var(--dark);
        }
        
        tr:hover {
            background-color: var(--light);
        }
        
        .candidate-thumbnail {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 10px;
            vertical-align: middle;
        }
        
        .back-link {
            text-align: center;
            margin-top: 30px;
        }
        
        .back-link a {
            display: inline-block;
            padding: 12px 25px;
            background-color: var(--primary);
            color: var(--white);
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .back-link a:hover {
            background-color: var(--secondary);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }
    </style>
</head>
<body>
    <div class="results-container">
        <header>
            <h1><?php echo htmlspecialchars($election['title']); ?></h1>
            <p class="election-status">
                Status: <span class="status-badge status-<?php echo $election['status']; ?>">
                    <?php echo ucfirst($election['status']); ?>
                </span>
            </p>
            <?php if ($student_voted): ?>
                <p class="voted-marker">✔ You voted in this election</p>
            <?php endif; ?>
        </header>

        <div class="results-summary">
            <div class="summary-card">
                <h3>Total Votes Cast</h3>
                <p><?php echo $total_votes; ?></p>
            </div>
            <div class="summary-card">
                <h3>Voting Period</h3>
                <p>
                    <?php echo date('M j, Y', strtotime($election['start_time'])); ?> - 
                    <?php echo date('M j, Y', strtotime($election['end_time'])); ?>
                </p>
            </div>
        </div>

        <div class="results-content">
            <div class="chart-container">
                <canvas id="resultsChart"></canvas>
            </div>

            <div class="candidate-results">
                <h2>Detailed Results</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Candidate</th>
                            <th>Position</th>
                            <th>Votes</th>
                            <th>Percentage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($candidate = $candidates->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($candidate['image'])): ?>
                                        <img src="../assets/images/candidates/<?php echo htmlspecialchars($candidate['image']); ?>" 
                                             class="candidate-thumbnail">
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($candidate['name']); ?>
                                </td>
                                <td><?php echo htmlspecialchars($candidate['position']); ?></td>
                                <td><?php echo $candidate['vote_count']; ?></td>
                                <td>
                                    <?php echo ($total_votes > 0) 
                                        ? round(($candidate['vote_count'] / $total_votes) * 100, 1) 
                                        : 0; ?>%
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="back-link">
            <a href="dashboard.php">&larr; Back to Dashboard</a>
        </div>
    </div>

    <script>
        // Enhanced Chart.js implementation
        const ctx = document.getElementById('resultsChart').getContext('2d');
        const chartData = {
            labels: [<?php 
                $candidates->data_seek(0); 
                while($c = $candidates->fetch_assoc()) {
                    echo "'" . addslashes($c['name']) . "',";
                }
            ?>],
            datasets: [{
                label: 'Votes',
                data: [<?php 
                    $candidates->data_seek(0); 
                    while($c = $candidates->fetch_assoc()) {
                        echo $c['vote_count'] . ",";
                    }
                ?>],
                backgroundColor: [
                    '#4361ee', '#4895ef', '#4cc9f0', '#3f37c9',
                    '#7209b7', '#f72585', '#b5179e', '#560bad'
                ],
                borderColor: [
                    '#3a56d4', '#3f85e5', '#43b5e5', '#382fc2',
                    '#6507a5', '#e01b7d', '#a3148e', '#4d099a'
                ],
                borderWidth: 1
            }]
        };

        new Chart(ctx, {
            type: 'bar',
            data: chartData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                const total = <?php echo $total_votes; ?>;
                                const value = context.raw;
                                const percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                                label += value + ' (' + percentage + '%)';
                                return label;
                            }
                        }
                    },
                    title: {
                        display: true,
                        text: 'Vote Distribution',
                        font: {
                            size: 18,
                            weight: '500'
                        },
                        color: '#212529'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                            font: {
                                weight: '500'
                            }
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: {
                                weight: '500'
                            }
                        }
                    }
                },
                animation: {
                    duration: 1000,
                    easing: 'easeOutQuart'
                }
            }
        });
    </script>
</body>
</html>