<?php
require "../includes/admin_auth.php";
require "../includes/config.php";

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_candidate'])) {
        // Add new candidate
        $name = sanitize_input($_POST['name']);
        $position = sanitize_input($_POST['position']);
        $election_id = intval($_POST['election_id']);
        
        // Handle image upload
        $image_name = '';
        if ($_FILES['image']['error'] == UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $image_name = 'candidate_' . time() . '.' . $ext;
            move_uploaded_file(
                $_FILES['image']['tmp_name'], 
                "../assets/images/candidates/" . $image_name
            );
        }
        
        $stmt = $voting_db->prepare("
            INSERT INTO candidate (name, position, image, election_id) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param("sssi", $name, $position, $image_name, $election_id);
        $stmt->execute();
        
        $_SESSION['success'] = "Candidate added successfully";
    } 
    elseif (isset($_POST['delete_candidate'])) {
        // Delete candidate
        $candidate_id = intval($_POST['candidate_id']);
        
        // First delete all votes for this candidate
        $voting_db->query("DELETE FROM vote WHERE candidate_id = $candidate_id");
        
        // Get image name before deletion
        $image = $voting_db->query("
            SELECT image FROM candidate 
            WHERE candidate_id = $candidate_id
        ")->fetch_assoc()['image'];
        
        // Delete from database
        $voting_db->query("DELETE FROM candidate WHERE candidate_id = $candidate_id");
        
        // Delete image file if exists
        if (!empty($image)) {
            $image_path = "../assets/images/candidates/" . $image;
            if (file_exists($image_path)) {
                unlink($image_path);
            }
        }
        
        $_SESSION['success'] = "Candidate and related votes deleted successfully";
    }
    
    redirect("manage_candidates.php");
}

// Get all elections for dropdown
$elections = $voting_db->query("
    SELECT * FROM election 
    ORDER BY start_time DESC
");

// Get all candidates with election info
$candidates = $voting_db->query("
    SELECT c.*, e.title as election_title 
    FROM candidate c
    JOIN election e ON c.election_id = e.election_id
    ORDER BY c.name ASC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Candidates | Campus Voting System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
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
        
        .add-candidate, .candidate-list {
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
        
        .form-group input,
        .form-group select {
            width: 90%;
            padding: 12px 15px;
            border: 2px solid #e0e3e9;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s;
            font-family: 'Poppins', sans-serif;
        }

        .form-group select {
            width: 99.5%;}

        .form-group input:focus,
        .form-group select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
            outline: none;
        }
        
        .form-group input[type="file"] {
            padding: 10px;
        }

        .form-group input[type="file"] {
           width: 93%;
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
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        th, td {
            padding: 15px;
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
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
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
            font-weight: bold;
            font-size: 20px;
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
        
        .btn.small {
            padding: 8px 15px;
            font-size: 14px;
        }
        
        .actions-cell {
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <h1>Manage Candidates</h1>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <div class="admin-panel">
            <!-- Add Candidate Form -->
            <section class="add-candidate">
                <h2>Add New Candidate</h2>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" required placeholder="John Doe">
                    </div>
                    
                    <div class="form-group">
                        <label>Position</label>
                        <input type="text" name="position" required placeholder="Student President">
                    </div>
                    
                    <div class="form-group">
                        <label>Election</label>
                        <select name="election_id" required>
                            <option value="">Select Election</option>
                            <?php while ($election = $elections->fetch_assoc()): ?>
                                <option value="<?php echo $election['election_id']; ?>">
                                    <?php echo htmlspecialchars($election['title']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Profile Image (Optional)</label>
                        <input type="file" name="image" accept="image/*">
                    </div>
                    
                    <button type="submit" name="add_candidate" class="btn primary">Add Candidate</button>
                </form>
            </section>
            
            <!-- Candidate List -->
            <section class="candidate-list">
                <h2>Existing Candidates</h2>
                
                <table>
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Position</th>
                            <th>Election</th>
                            <th class="actions-cell">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($candidate = $candidates->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($candidate['image'])): ?>
                                        <img src="../assets/images/candidates/<?php echo htmlspecialchars($candidate['image']); ?>" 
                                             class="candidate-thumbnail">
                                    <?php else: ?>
                                        <div class="placeholder-thumbnail">
                                            <?php echo strtoupper(substr($candidate['name'], 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($candidate['name']); ?></td>
                                <td><?php echo htmlspecialchars($candidate['position']); ?></td>
                                <td><?php echo htmlspecialchars($candidate['election_title']); ?></td>
                                <td class="actions-cell">
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="candidate_id" value="<?php echo $candidate['candidate_id']; ?>">
                                        <button type="submit" name="delete_candidate" class="btn danger small" 
                                                onclick="return confirm('Are you sure you want to delete this candidate and all their votes?')">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</body>
</html>