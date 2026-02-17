<?php
require "../includes/auth.php";
require "../includes/config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirect("dashboard.php");
}

$candidate_id = intval($_POST['candidate_id'] ?? 0);
$election_id = intval($_POST['election_id'] ?? 0);

// Validate election is active
$election = $voting_db->query("
    SELECT * FROM election 
    WHERE election_id = $election_id 
    AND status = 'ongoing'
    AND start_time <= NOW() 
    AND end_time >= NOW()
")->fetch_assoc();

if (!$election) {
    $_SESSION['error'] = "This election is no longer active";
    redirect("dashboard.php");
}

// Check if already voted
$voted = $voting_db->query("
    SELECT * FROM vote 
    WHERE student_id = '{$_SESSION['student_id']}' 
    AND election_id = $election_id
");

if ($voted->num_rows > 0) {
    $_SESSION['error'] = "You've already voted in this election";
    redirect("dashboard.php");
}

// Record vote
$voting_db->begin_transaction();

try {
    // 1. Insert vote record
    $stmt = $voting_db->prepare("
        INSERT INTO vote (student_id, candidate_id, election_id) 
        VALUES (?, ?, ?)
    ");
    $stmt->bind_param("sii", $_SESSION['student_id'], $candidate_id, $election_id);
    $stmt->execute();

    // 2. Update candidate's vote count
    $voting_db->query("
        UPDATE candidate 
        SET votes_count = votes_count + 1 
        WHERE candidate_id = $candidate_id
    ");

    $voting_db->commit();
    $_SESSION['success'] = "Your vote has been recorded!";
    redirect("results.php?election_id=$election_id");
} catch (Exception $e) {
    $voting_db->rollback();
    $_SESSION['error'] = "Error recording your vote. Please try again.";
    redirect("vote.php?election_id=$election_id");
}
?>