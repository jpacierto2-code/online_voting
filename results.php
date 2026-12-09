
<?php
session_start();
require 'config/database.php';

// Require login
if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit();
}

// Get voting settings
$stmt = $pdo->query("SELECT * FROM voting_settings LIMIT 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

// Hide unpublished results from students
if ($_SESSION['role'] === 'student' &&
    (!$settings || !$settings['results_published'])) {

    header("Location: vote.php");
    exit();
}

// Allow only students and administrators
if (!in_array($_SESSION['role'], ['student', 'admin'], true)) {
    header("Location: login.php");
    exit();
}

// Count votes
$yesVotes = (int) $pdo->query(
    "SELECT COUNT(*) FROM votes WHERE vote_option = 'YES'"
)->fetchColumn();

$noVotes = (int) $pdo->query(
    "SELECT COUNT(*) FROM votes WHERE vote_option = 'NO'"
)->fetchColumn();

$totalVotes = $yesVotes + $noVotes;

$yesPercent = $totalVotes > 0
    ? round(($yesVotes / $totalVotes) * 100)
    : 0;

$noPercent = $totalVotes > 0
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

    <style>
        .results-container {
            max-width: 750px;
            margin: 35px auto;
            padding: 20px;
        }

        .result-card {
            background: white;
            padding: 25px;
            margin: 20px 0;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .result-track {
            height: 18px;
            background: #e9ecef;
            border-radius: 10px;
            overflow: hidden;
            margin: 10px 0 20px;
        }

        .result-fill {
            height: 100%;
        }

        .yes-fill {
            background: #198754;
        }

        .no-fill {
            background: #dc3545;
        }

        .back-link {
            display: inline-block;
            margin-top: 15px;
            color: #1769aa;
            text-decoration: none;
        }

        .results-navigation {
            background: #0d4f87;
            padding: 16px 25px;
        }

        .results-navigation a {
            color: white;
            text-decoration: none;
            margin-right: 18px;
        }
    </style>
</head>

<body>

<nav class="results-navigation">
    <?php if ($_SESSION['role'] === 'admin'): ?>
        <a href="admin/dashboard.php">Dashboard</a>
        <a href="admin/voted_students.php">Voted Students</a>
    <?php else: ?>
        <a href="vote.php">Vote</a>
    <?php endif; ?>

    <a href="logout.php">Logout</a>
</nav>

<div class="results-container">

    <h1>Voting Results</h1>

    <div class="result-card">

        <h2>Should we have the quiz today or tomorrow?</h2>

        <h3>Total Votes: <?php echo $totalVotes; ?></h3>

        <p>YES - Quiz today: <?php echo $yesVotes; ?> votes (<?php echo $yesPercent; ?>%)</p>

        <div class="result-track">
            <div class="result-fill yes-fill"
                 style="width: <?php echo $yesPercent; ?>%">
            </div>
        </div>

        <p>NO - Quiz tomorrow: <?php echo $noVotes; ?> votes (<?php echo $noPercent; ?>%)</p>

        <div class="result-track">
            <div class="result-fill no-fill"
                 style="width: <?php echo $noPercent; ?>%">
            </div>
        </div>

    </div>

    <?php if ($_SESSION['role'] === 'admin'): ?>
        <a href="admin/dashboard.php" class="back-link">
            Back to Dashboard
        </a>
    <?php else: ?>
        <a href="vote.php" class="back-link">
            Back to Voting Page
        </a>
    <?php endif; ?>

</div>

</body>
</html>
asdasd