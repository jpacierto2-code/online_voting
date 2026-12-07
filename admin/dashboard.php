
<?php
session_start();
require '../config/database.php';

// Check administrator login
if (!isset($_SESSION['admin_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Get voting settings
$stmt = $pdo->query("SELECT * FROM voting_settings LIMIT 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$settings) {
    $pdo->exec("INSERT INTO voting_settings (is_open, results_published) VALUES (1, 0)");
    $stmt = $pdo->query("SELECT * FROM voting_settings LIMIT 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
}

$settingId = $settings['setting_id'];

// Handle administrator actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['toggle_voting'])) {
        $newStatus = $settings['is_open'] ? 0 : 1;

        $stmt = $pdo->prepare(
            "UPDATE voting_settings SET is_open = ? WHERE setting_id = ?"
        );
        $stmt->execute([$newStatus, $settingId]);
    }

    if (isset($_POST['toggle_results'])) {
        $newStatus = $settings['results_published'] ? 0 : 1;

        $stmt = $pdo->prepare(
            "UPDATE voting_settings SET results_published = ? WHERE setting_id = ?"
        );
        $stmt->execute([$newStatus, $settingId]);
    }

    header("Location: dashboard.php");
    exit();
}

// Get updated settings
$stmt = $pdo->query("SELECT * FROM voting_settings LIMIT 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

// Get statistics
$totalStudents = (int) $pdo->query(
    "SELECT COUNT(*) FROM students"
)->fetchColumn();

$totalVotes = (int) $pdo->query(
    "SELECT COUNT(*) FROM votes"
)->fetchColumn();

$notVoted = max(0, $totalStudents - $totalVotes);

$participation = $totalStudents > 0
    ? round(($totalVotes / $totalStudents) * 100)
    : 0;

$yesVotes = (int) $pdo->query(
    "SELECT COUNT(*) FROM votes WHERE vote_option = 'YES'"
)->fetchColumn();

$noVotes = (int) $pdo->query(
    "SELECT COUNT(*) FROM votes WHERE vote_option = 'NO'"
)->fetchColumn();

$totalRecordedVotes = $yesVotes + $noVotes;

$yesPercent = $totalRecordedVotes > 0
    ? round(($yesVotes / $totalRecordedVotes) * 100)
    : 0;

$noPercent = $totalRecordedVotes > 0
    ? round(($noVotes / $totalRecordedVotes) * 100)
    : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../css/style.css">

    <style>
        .admin-container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 20px;
        }

        .admin-card {
            background: white;
            padding: 22px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .admin-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
        }

        .admin-stat {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .admin-stat h2 {
            margin: 8px 0 0;
            color: #1769aa;
        }

        .admin-button {
            display: inline-block;
            padding: 11px 18px;
            border: none;
            border-radius: 6px;
            color: white;
            background: #1769aa;
            cursor: pointer;
            text-decoration: none;
            margin: 5px 5px 5px 0;
            font-size: 14px;
        }

        .admin-button:hover {
            opacity: 0.85;
        }

        .close-button {
            background: #dc3545;
        }

        .publish-button {
            background: #198754;
        }

        .status-open {
            color: #198754;
            font-weight: bold;
        }

        .status-closed {
            color: #dc3545;
            font-weight: bold;
        }

        .progress-track {
            background: #e9ecef;
            height: 14px;
            border-radius: 10px;
            overflow: hidden;
            margin: 8px 0 15px;
        }

        .progress-fill {
            height: 100%;
            background: #1769aa;
        }

        .yes-fill {
            background: #198754;
        }

        .no-fill {
            background: #dc3545;
        }

        .admin-navigation {
            background: #0d4f87;
            padding: 16px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .admin-navigation a {
            color: white;
            text-decoration: none;
            margin-right: 18px;
        }

        .admin-navigation a:hover {
            text-decoration: underline;
        }

        @media (max-width: 600px) {
            .admin-container {
                padding: 12px;
            }

            .admin-navigation {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>

<nav class="admin-navigation">
    <strong style="color:white;">Online Voting System</strong>

    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="../results.php">Results</a>
        <a href="voted_students.php">Voted Students</a>
        <a href="../logout.php">Logout</a>
        <a href="students.php">Student Management</a>
    </div>
</nav>

<div class="admin-container">

    <h1>Administrator Dashboard</h1>
    <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>

    <div class="admin-card">
        <h2>Voting Control</h2>

        <p>
            Voting status:
            <?php if ($settings['is_open']): ?>
                <span class="status-open">OPEN</span>
            <?php else: ?>
                <span class="status-closed">CLOSED</span>
            <?php endif; ?>
        </p>

        <form method="POST">
            <button type="submit"
                    name="toggle_voting"
                    class="admin-button <?php echo $settings['is_open'] ? 'close-button' : ''; ?>"
                    onclick="return confirm('Are you sure you want to <?php echo $settings['is_open'] ? 'close' : 'open'; ?> voting?');">
                <?php echo $settings['is_open'] ? 'Close Voting' : 'Open Voting'; ?>
            </button>
        </form>

        <hr>

        <h3>Voting Results Publication</h3>

        <p>
            Results:
            <strong>
                <?php echo $settings['results_published'] ? 'PUBLISHED' : 'HIDDEN'; ?>
            </strong>
        </p>

        <form method="POST">
            <button type="submit"
                    name="toggle_results"
                    class="admin-button publish-button"
                    onclick="return confirm('Are you sure you want to change the results publication status?');">
                <?php echo $settings['results_published'] ? 'Hide Results' : 'Publish Results'; ?>
            </button>
        </form>
    </div>

    <div class="admin-stats">

        <div class="admin-stat">
            <p>Total Students</p>
            <h2><?php echo $totalStudents; ?></h2>
        </div>

        <div class="admin-stat">
            <p>Total Votes</p>
            <h2><?php echo $totalVotes; ?></h2>
        </div>

        <div class="admin-stat">
            <p>Students Not Voted</p>
            <h2><?php echo $notVoted; ?></h2>
        </div>

        <div class="admin-stat">
            <p>Participation</p>
            <h2><?php echo $participation; ?>%</h2>
        </div>

    </div>

    <div class="admin-card">
        <h2>Voting Progress</h2>

        <p>YES: <?php echo $yesVotes; ?> votes (<?php echo $yesPercent; ?>%)</p>
        <div class="progress-track">
            <div class="progress-fill yes-fill"
                 style="width: <?php echo $yesPercent; ?>%"></div>
        </div>

        <p>NO: <?php echo $noVotes; ?> votes (<?php echo $noPercent; ?>%)</p>
        <div class="progress-track">
            <div class="progress-fill no-fill"
                 style="width: <?php echo $noPercent; ?>%"></div>
        </div>
    </div>

    <div class="admin-card">
        <h2>Voter Monitoring</h2>
        <p>View the students who have already submitted their votes without displaying their answers.</p>

        <a href="voted_students.php" class="admin-button">
            View Voted Students
        </a>
    </div>

</div>

</body>
</html>
