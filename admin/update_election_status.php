<?php
require "../includes/admin_auth.php";
require "../includes/config.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $election_id = intval($_POST['election_id']);
    $new_status = sanitize_input($_POST['status']);
    $current_time = date('Y-m-d H:i:s');
    
    // Get current election data
    $election = $voting_db->query("
        SELECT * FROM election 
        WHERE election_id = $election_id
    ")->fetch_assoc();
    
    if ($new_status == 'ongoing') {
        // When reopening election
        if ($election['end_time'] < $current_time) {
            // Extend the election period by 3 days if it already ended
            $new_end_time = date('Y-m-d H:i:s', strtotime('+3 days'));
            $voting_db->query("
                UPDATE election 
                SET status = 'ongoing',
                    end_time = '$new_end_time'
                WHERE election_id = $election_id
            ");
            $_SESSION['success'] = "Election reopened and extended by 3 days";
        } else {
            // Just change status if still within original period
            $voting_db->query("
                UPDATE election 
                SET status = 'ongoing'
                WHERE election_id = $election_id
            ");
            $_SESSION['success'] = "Election reopened";
        }
    } elseif ($new_status == 'completed') {
        // When publishing results
        $voting_db->query("
            UPDATE election 
            SET status = 'completed'
            WHERE election_id = $election_id
        ");
        $_SESSION['success'] = "Results published successfully";
    }
}

redirect("election_results.php?election_id=$election_id");
?>