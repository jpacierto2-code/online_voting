
<?php
session_start();
require_once 'config/database.php';

// Allow logged-in students and administrators
if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit();
}

// Count YES votes
$stmt = $pdo->query("
    SELECT COUNT(*) FROM votes
    WHERE vote_option = 'YES'
");
$yesVotes = $stmt->fetchColumn();

// Count NO votes
$stmt = $pdo->query("
    SELECT COUNT(*) FROM votes
    WHERE vote_option = 'NO'
");
$noVotes = $stmt->fetchColumn();

// Total votes
$totalVotes = $yesVotes + $noVotes;

// Calculate percentages
$yesPercentage = $totalVotes > 0
    ? round(($yesVotes / $totalVotes) * 100)
    : 0;

$noPercentage = $totalVotes > 0
    ? round(($noVotes / $totalVotes) * 100)
    : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Voting Results</title>

    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="login-container">

    <div class="login-box">

        <h1>Voting Results</h1>

        <p>Should we have the quiz today or tomorrow?</p>

        <div class="result-card">
            <h2>YES</h2>
            <h1><?= $yesVotes ?></h1>
            <p>Have the quiz today</p>
            <div class="progress">
                <div class="yes-bar"
                     style="width: <?= $yesPercentage ?>%;">
                </div>
            </div>
            <p><?= $yesPercentage ?>%</p>
        </div>

        <div class="result-card">
            <h2>NO</h2>
            <h1><?= $noVotes ?></h1>
            <p>Have the quiz tomorrow</p>
            <div class="progress">
                <div class="no-bar"
                     style="width: <?= $noPercentage ?>%;">
                </div>
            </div>
            <p><?= $noPercentage ?>%</p>
        </div>

        <div class="total-votes">
            Total Votes: <?= $totalVotes ?>
        </div>

        <a href="vote.php" style="display:block; text-align:center; margin-top:20px;">
            Back to Voting
        </a>

        <a href="logout.php" style="display:block; text-align:center; margin-top:15px;">
            Logout
        </a>

    </div>

</div>

</body>
</html>
