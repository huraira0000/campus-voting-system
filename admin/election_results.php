<?php
require "../includes/admin_auth.php";
require "../includes/config.php";
require "../includes/functions.php";

$election_id = intval($_GET['election_id'] ?? 0);

// Get election data
$election = $voting_db->query("
    SELECT * FROM election 
    WHERE election_id = $election_id
")->fetch_assoc();

if (!$election) {
    $_SESSION['error'] = "Election not found";
    redirect("dashboard.php");
}

// Get candidates with vote counts
$candidates = $voting_db->query("
    SELECT c.*, COUNT(v.vote_id) as vote_count 
    FROM candidate c
    LEFT JOIN vote v ON c.candidate_id = v.candidate_id
    WHERE c.election_id = $election_id
    GROUP BY c.candidate_id
    ORDER BY vote_count DESC
");

// Calculate statistics
$total_votes = $voting_db->query("
    SELECT COUNT(*) as total FROM vote 
    WHERE election_id = $election_id
")->fetch_assoc()['total'];

$total_students = $voting_db->query("
    SELECT COUNT(*) as total FROM student
")->fetch_assoc()['total'];

$voted_students = $voting_db->query("
    SELECT COUNT(DISTINCT student_id) as total FROM vote 
    WHERE election_id = $election_id
")->fetch_assoc()['total'];

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="election_results_' . $election_id . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Rank', 'Candidate', 'Position', 'Votes', 'Percentage']);
    
    $candidates->data_seek(0);
    $rank = 1;
    while ($candidate = $candidates->fetch_assoc()) {
        $percentage = ($total_votes > 0) ? round(($candidate['vote_count'] / $total_votes) * 100, 1) : 0;
        fputcsv($output, [
            $rank++,
            $candidate['name'],
            $candidate['position'],
            $candidate['vote_count'],
            $percentage . '%'
        ]);
    }
    
    fclose($output);
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin: <?php echo htmlspecialchars($election['title']); ?> Results</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        .admin-results-container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 30px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }
        
        .page-header {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .page-header h1 {
            color: var(--primary);
            font-size: 28px;
            font-weight: 600;
            margin: 0 0 10px 0;
        }
        
        .election-meta {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            color: var(--gray);
            font-size: 14px;
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
        }
        
        .status-completed {
            background-color: rgba(76, 201, 240, 0.1);
            color: var(--success);
        }
        
        .status-ongoing {
            background-color: rgba(244, 162, 50, 0.1);
            color: #f4a232;
        }
        
        .status-upcoming {
            background-color: rgba(67, 97, 238, 0.1);
            color: var(--primary);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            text-align: center;
            transition: all 0.3s ease;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        .stat-card h3 {
            margin: 0 0 10px 0;
            color: var(--gray);
            font-size: 16px;
            font-weight: 500;
        }
        
        .stat-card p {
            font-size: 28px;
            font-weight: 600;
            margin: 0;
            color: var(--primary);
        }
        
        .stat-card small {
            display: block;
            color: var(--gray);
            font-size: 13px;
            margin-top: 5px;
        }
        
        .admin-actions {
            display: flex;
            gap: 15px;
            margin: 30px 0;
            flex-wrap: wrap;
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
        
        .btn-success {
            background-color: var(--success);
            color: white;
        }
        
        .btn-success:hover {
            background-color: #3aa8d4;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(76, 201, 240, 0.2);
        }
        
        .btn-warning {
            background-color: var(--warning);
            color: white;
        }
        
        .btn-warning:hover {
            background-color: #e68a19;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(248, 150, 30, 0.2);
        }
        
        .chart-container {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }
        
        .results-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border-radius: 12px;
            overflow: hidden;
        }
        
        .results-table th {
            background-color: var(--light);
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 2px solid var(--light-gray);
        }
        
        .results-table td {
            padding: 15px;
            border-bottom: 1px solid var(--light-gray);
            vertical-align: middle;
        }
        
        .results-table tr:last-child td {
            border-bottom: none;
        }
        
        .results-table tr:hover {
            background-color: var(--light);
        }
        
        .candidate-info {
            display: flex;
            align-items: center;
        }
        
        .candidate-thumbnail {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 15px;
        }
        
        .placeholder-thumbnail {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background-color: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-weight: bold;
            font-size: 20px;
        }
        
        .percentage-bar {
            height: 8px;
            background-color: var(--light-gray);
            border-radius: 4px;
            margin-top: 5px;
            overflow: hidden;
        }
        
        .percentage-fill {
            height: 100%;
            background-color: var(--primary);
            border-radius: 4px;
        }
        
        .no-results {
            text-align: center;
            padding: 50px 20px;
            color: var(--gray);
        }
        
        .no-results i {
            font-size: 60px;
            margin-bottom: 20px;
            color: var(--light-gray);
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            
            .results-table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <div class="admin-results-container">
        <div class="page-header">
            <h1><i class="fas fa-chart-pie"></i> <?php echo htmlspecialchars($election['title']); ?> Results</h1>
            <div class="election-meta">
                <span class="status-badge status-<?php echo $election['status']; ?>">
                    <i class="fas <?php 
                        echo $election['status'] == 'completed' ? 'fa-check-circle' : 
                            ($election['status'] == 'ongoing' ? 'fa-hourglass-half' : 'fa-clock'); 
                    ?>"></i>
                    <?php echo ucfirst($election['status']); ?>
                </span>
                <span><i class="far fa-calendar-alt"></i> <?php echo date('M j, Y', strtotime($election['start_time'])); ?> to <?php echo date('M j, Y', strtotime($election['end_time'])); ?></span>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Votes</h3>
                <p><?php echo $total_votes; ?></p>
                <small>Across all candidates</small>
            </div>
            <div class="stat-card">
                <h3>Candidates</h3>
                <p><?php echo $candidates->num_rows; ?></p>
                <small>In this election</small>
            </div>
            <div class="stat-card">
                <h3>Voter Turnout</h3>
                <p><?php echo round(($voted_students/$total_students)*100, 1); ?>%</p>
                <small><?php echo $voted_students; ?> of <?php echo $total_students; ?> students</small>
            </div>
            <div class="stat-card">
                <h3>Leading Candidate</h3>
                <p>
                    <?php 
                    $candidates->data_seek(0);
                    $leading = $candidates->fetch_assoc();
                    echo $leading ? htmlspecialchars($leading['name']) : 'N/A'; 
                    ?>
                </p>
                <small>
                    <?php 
                    if ($leading) {
                        $percentage = ($total_votes > 0) ? round(($leading['vote_count'] / $total_votes) * 100, 1) : 0;
                        echo $percentage . '% of votes';
                    }
                    ?>
                </small>
            </div>
        </div>

        <div class="admin-actions">
            <?php if ($election['status'] == 'completed'): ?>
                <form method="POST" action="update_election_status.php" style="display:inline;">
                    <input type="hidden" name="election_id" value="<?php echo $election_id; ?>">
                    <input type="hidden" name="status" value="ongoing">
                    <button type="submit" class="btn btn-warning" 
                            onclick="return confirm('Reopen this election? Results will be hidden from students.')">
                        <i class="fas fa-undo"></i> Reopen Election
                    </button>
                </form>
            <?php else: ?>
                <form method="POST" action="update_election_status.php" style="display:inline;">
                    <input type="hidden" name="election_id" value="<?php echo $election_id; ?>">
                    <input type="hidden" name="status" value="completed">
                    <button type="submit" class="btn btn-success" 
                            onclick="return confirm('Publish results? This will end the election.')">
                        <i class="fas fa-check-circle"></i> Publish Results
                    </button>
                </form>
            <?php endif; ?>
            
            <a href="?election_id=<?php echo $election_id; ?>&export=csv" class="btn btn-primary">
                <i class="fas fa-file-export"></i> Export as CSV
            </a>
        </div>

        <div class="chart-container">
            <canvas id="resultsChart"></canvas>
        </div>

        <?php if ($candidates->num_rows > 0): ?>
            <h2><i class="fas fa-list-ol"></i> Detailed Results</h2>
            <table class="results-table">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Candidate</th>
                        <th>Position</th>
                        <th>Votes</th>
                        <th>Percentage</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $candidates->data_seek(0);
                    $rank = 1;
                    while ($candidate = $candidates->fetch_assoc()): 
                        $percentage = ($total_votes > 0) ? round(($candidate['vote_count'] / $total_votes) * 100, 1) : 0;
                    ?>
                        <tr>
                            <td><?php echo $rank++; ?></td>
                            <td>
                                <div class="candidate-info">
                                    <?php if (!empty($candidate['image'])): ?>
                                        <img src="../assets/images/candidates/<?php echo htmlspecialchars($candidate['image']); ?>" 
                                             class="candidate-thumbnail">
                                    <?php else: ?>
                                        <div class="placeholder-thumbnail">
                                            <?php echo strtoupper(substr($candidate['name'], 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($candidate['name']); ?>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($candidate['position']); ?></td>
                            <td><?php echo $candidate['vote_count']; ?></td>
                            <td>
                                <?php echo $percentage; ?>%
                                <div class="percentage-bar">
                                    <div class="percentage-fill" style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-results">
                <i class="fas fa-exclamation-circle"></i>
                <h3>No Candidates Found</h3>
                <p>There are no candidates registered for this election.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Chart.js implementation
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
                    '#4361ee', '#4895ef', '#4cc9f0', '#3a0ca3',
                    '#560bad', '#7209b7', '#b5179e', '#f72585'
                ],
                borderWidth: 0,
                borderRadius: 4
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
                    title: {
                        display: true,
                        text: 'Vote Distribution',
                        font: {
                            size: 16,
                            weight: '600'
                        },
                        padding: {
                            bottom: 20
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const total = <?php echo $total_votes; ?>;
                                const value = context.raw;
                                const percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                                return `${value} votes (${percentage}%)`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        },
                        grid: {
                            drawBorder: false
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>