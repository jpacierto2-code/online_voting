
<?php
session_start();
require_once '../config/database.php';

// Admin access only
if (!isset($_SESSION['admin_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Get voting results
$stmt = $pdo->query("
    SELECT
        vote_option,
        COUNT(*) AS total
    FROM votes
    GROUP BY vote_option
");

$results = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$yesVotes = $results['YES'] ?? 0;
$noVotes = $results['NO'] ?? 0;
$totalVotes = $yesVotes + $noVotes;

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

    <title>Admin Dashboard</title>

    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="dashboard-container">

    <div class="dashboard-header">
        <div>
            <h1>Admin Dashboard</h1>
            <p>Welcome, <?= htmlspecialchars($_SESSION['username']) ?>!</p>
        </div>

        <a href="../logout.php" class="logout-button">Logout</a>
    </div>

    <div class="dashboard-content">

        <h2>Voting Overview</h2>

        <p class="question">
            Should we have the quiz today or tomorrow?
        </p>

        <div class="dashboard-cards">

            <div class="dashboard-card">
                <h3>Total Votes</h3>
                <h1><?= $totalVotes ?></h1>
            </div>

            <div class="dashboard-card yes-card">
                <h3>YES Votes</h3>
                <h1><?= $yesVotes ?></h1>
                <p>Have the quiz today</p>
            </div>

            <div class="dashboard-card no-card">
                <h3>NO Votes</h3>
                <h1><?= $noVotes ?></h1>
                <p>Have the quiz tomorrow</p>
            </div>

        </div>

        <div class="dashboard-results">

            <h2>Voting Results</h2>

            <div class="result-row">
                <div class="result-label">
                    <span>YES - Today</span>
                    <strong><?= $yesPercentage ?>%</strong>
                </div>

                <div class="progress">
                    <div class="yes-bar"
                         style="width: <?= $yesPercentage ?>%;">
                    </div>
                </div>
            </div>

            <div class="result-row">
                <div class="result-label">
                    <span>NO - Tomorrow</span>
                    <strong><?= $noPercentage ?>%</strong>
                </div>

                <div class="progress">
                    <div class="no-bar"
                         style="width: <?= $noPercentage ?>%;">
                    </div>
                </div>
            </div>

            <a href="../results.php" class="view-results">
                View Full Results
            </a>

        </div>

    </div>

</div>

</body>
</html>
