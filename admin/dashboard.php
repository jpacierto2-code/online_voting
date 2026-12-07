
<?php
session_start();
require_once '../config/database.php';

// Admin authentication
if (!isset($_SESSION['admin_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Total registered students
$totalStudents = $pdo->query("
    SELECT COUNT(*) FROM students
")->fetchColumn();

// Total votes
$totalVotes = $pdo->query("
    SELECT COUNT(*) FROM votes
")->fetchColumn();

// YES votes
$yesVotes = $pdo->query("
    SELECT COUNT(*) FROM votes
    WHERE vote_option = 'YES'
")->fetchColumn();

// NO votes
$noVotes = $pdo->query("
    SELECT COUNT(*) FROM votes
    WHERE vote_option = 'NO'
")->fetchColumn();

// Students who have not voted
$notVoted = max(0, $totalStudents - $totalVotes);

// Participation percentage
$participation = $totalStudents > 0
    ? round(($totalVotes / $totalStudents) * 100)
    : 0;

// Vote percentages
$yesPercentage = $totalVotes > 0
    ? round(($yesVotes / $totalVotes) * 100)
    : 0;

$noPercentage = $totalVotes > 0
    ? round(($noVotes / $totalVotes) * 100)
    : 0;

// Determine leading option
if ($yesVotes > $noVotes) {
    $leadingOption = "YES - Quiz Today";
} elseif ($noVotes > $yesVotes) {
    $leadingOption = "NO - Quiz Tomorrow";
} else {
    $leadingOption = "Tied";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Online Voting System</title>

    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="admin-body">

<div class="admin-layout">

    <!-- SIDEBAR -->
    <aside class="admin-sidebar">

        <div class="sidebar-brand">
            <div class="brand-icon">V</div>
            <div>
                <h2>Online Voting</h2>
                <span>Administration</span>
            </div>
        </div>

        <div class="sidebar-label">MAIN MENU</div>

        <nav class="sidebar-nav">

            <a href="dashboard.php" class="active">
                <span>▦</span> Dashboard
            </a>

            <a href="../results.php">
                <span>▤</span> Voting Results
            </a>

            <a href="../vote.php">
                <span>☑</span> Voting Page
            </a>

        </nav>

        <div class="sidebar-bottom">
            <div class="admin-profile">
                <div class="profile-icon">A</div>
                <div>
                    <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>
                    <small>Administrator</small>
                </div>
            </div>

            <a href="../logout.php" class="sidebar-logout">
                Logout
            </a>
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="admin-main">

        <header class="admin-topbar">
            <div>
                <h1>Dashboard</h1>
                <p>Overview of your classroom voting activity.</p>
            </div>

            <div class="admin-status">
                <span class="status-dot"></span>
                Admin Account
            </div>
        </header>

        <section class="welcome-section">
            <div>
                <h2>Welcome back, <?= htmlspecialchars($_SESSION['username']) ?>!</h2>
                <p>Here's the current summary of the quiz voting.</p>
            </div>
            <div class="welcome-icon">📊</div>
        </section>

        <!-- STATISTICS -->
        <section class="stats-grid">

            <div class="stat-card">
                <div class="stat-top">
                    <span>Registered Students</span>
                    <div class="stat-icon blue">♙</div>
                </div>
                <h2><?= number_format($totalStudents) ?></h2>
                <p>Total student accounts</p>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <span>Total Votes</span>
                    <div class="stat-icon purple">✓</div>
                </div>
                <h2><?= number_format($totalVotes) ?></h2>
                <p>Successfully submitted</p>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <span>Not Yet Voted</span>
                    <div class="stat-icon orange">◷</div>
                </div>
                <h2><?= number_format($notVoted) ?></h2>
                <p>Students remaining</p>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <span>Participation</span>
                    <div class="stat-icon green">%</div>
                </div>
                <h2><?= $participation ?>%</h2>
                <p>Student participation rate</p>
            </div>

        </section>

        <!-- VOTING RESULTS -->
        <section class="dashboard-grid">

            <div class="panel results-panel">

                <div class="panel-heading">
                    <div>
                        <h2>Voting Results</h2>
                        <p>Current vote distribution</p>
                    </div>
                    <span class="live-label">LIVE TOTALS</span>
                </div>

                <div class="poll-question">
                    Should we have the quiz today or tomorrow?
                </div>

                <div class="vote-option">

                    <div class="vote-info">
                        <div>
                            <span class="vote-indicator yes-indicator"></span>
                            <strong>YES</strong>
                            <small>Have the quiz today</small>
                        </div>

                        <strong><?= number_format($yesVotes) ?> votes</strong>
                    </div>

                    <div class="progress-track">
                        <div class="progress-fill yes-fill"
                             style="width: <?= $yesPercentage ?>%;">
                        </div>
                    </div>

                    <div class="percentage">
                        <?= $yesPercentage ?>%
                    </div>

                </div>

                <div class="vote-option">

                    <div class="vote-info">
                        <div>
                            <span class="vote-indicator no-indicator"></span>
                            <strong>NO</strong>
                            <small>Have the quiz tomorrow</small>
                        </div>

                        <strong><?= number_format($noVotes) ?> votes</strong>
                    </div>

                    <div class="progress-track">
                        <div class="progress-fill no-fill"
                             style="width: <?= $noPercentage ?>%;">
                        </div>
                    </div>

                    <div class="percentage">
                        <?= $noPercentage ?>%
                    </div>

                </div>

                <div class="results-footer">
                    <span>Total votes collected</span>
                    <strong><?= number_format($totalVotes) ?></strong>
                </div>

            </div>

            <!-- PARTICIPATION -->
            <div class="panel participation-panel">

                <div class="panel-heading">
                    <div>
                        <h2>Participation</h2>
                        <p>Student voting progress</p>
                    </div>
                </div>

                <div class="participation-circle"
                     style="--progress: <?= $participation * 3.6 ?>deg;">

                    <div class="circle-inner">
                        <strong><?= $participation ?>%</strong>
                        <small>Participation</small>
                    </div>

                </div>

                <div class="participation-details">

                    <div>
                        <span class="detail-dot voted-dot"></span>
                        Students Voted
                        <strong><?= number_format($totalVotes) ?></strong>
                    </div>

                    <div>
                        <span class="detail-dot pending-dot"></span>
                        Not Yet Voted
                        <strong><?= number_format($notVoted) ?></strong>
                    </div>

                </div>

            </div>

        </section>

        <!-- SUMMARY -->
        <section class="panel summary-panel">

            <h2>Voting Summary</h2>

            <div class="summary-content">
                <div>
                    <span>Leading Option</span>
                    <strong><?= htmlspecialchars($leadingOption) ?></strong>
                </div>

                <div>
                    <span>Total Registered Students</span>
                    <strong><?= number_format($totalStudents) ?></strong>
                </div>

                <div>
                    <span>Total Votes Submitted</span>
                    <strong><?= number_format($totalVotes) ?></strong>
                </div>
            </div>

            <a href="../results.php" class="dashboard-button">
                View Full Results →
            </a>

        </section>

        <footer class="admin-footer">
            Online Voting System &copy; <?= date('Y') ?>.
            All rights reserved.
        </footer>

    </main>

</div>

</body>
</html>
