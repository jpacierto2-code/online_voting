
<?php
session_start();
require '../config/database.php';

// Admin authentication
if (!isset($_SESSION['admin_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get voting settings
$stmt = $pdo->query("SELECT * FROM voting_settings LIMIT 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$settings) {
    $pdo->exec("
        INSERT INTO voting_settings (is_open, results_published)
        VALUES (1, 0)
    ");

    $stmt = $pdo->query("SELECT * FROM voting_settings LIMIT 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Handle admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Invalid request. Please refresh the page.");
    }

    if (isset($_POST['toggle_voting'])) {

        $newStatus = $settings['is_open'] ? 0 : 1;

        $stmt = $pdo->prepare("
            UPDATE voting_settings
            SET is_open = ?
            WHERE setting_id = ?
        ");

        $stmt->execute([$newStatus, $settings['setting_id']]);
    }

    if (isset($_POST['toggle_results'])) {

        $newStatus = $settings['results_published'] ? 0 : 1;

        $stmt = $pdo->prepare("
            UPDATE voting_settings
            SET results_published = ?
            WHERE setting_id = ?
        ");

        $stmt->execute([$newStatus, $settings['setting_id']]);
    }

    header("Location: dashboard.php");
    exit();
}

// Refresh settings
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

$yesPercent = $totalVotes > 0
    ? round(($yesVotes / $totalVotes) * 100)
    : 0;

$noPercent = $totalVotes > 0
    ? round(($noVotes / $totalVotes) * 100)
    : 0;

$leadingOption = $yesVotes > $noVotes
    ? 'YES'
    : ($noVotes > $yesVotes ? 'NO' : 'Tied');
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Dashboard - Online Voting System</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f7fb;
    color: #263445;
}

.admin-layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */
.sidebar {
    width: 250px;
    background: #103f70;
    color: white;
    padding: 25px 18px;
    display: flex;
    flex-direction: column;
    position: fixed;
    height: 100vh;
}

.brand {
    font-size: 19px;
    font-weight: bold;
    padding: 10px;
    margin-bottom: 35px;
    line-height: 1.5;
}

.brand i {
    margin-right: 8px;
    color: #7dc4ff;
}

.sidebar-label {
    color: #a8c4df;
    font-size: 11px;
    text-transform: uppercase;
    margin: 10px 10px 15px;
    letter-spacing: 1px;
}

.sidebar a {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 13px;
    color: #dceafa;
    text-decoration: none;
    border-radius: 7px;
    margin-bottom: 7px;
    font-size: 14px;
    transition: 0.2s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #1d65a5;
    color: white;
}

.sidebar a i {
    width: 18px;
    text-align: center;
}

.sidebar-bottom {
    margin-top: auto;
}

.admin-profile {
    border-top: 1px solid #37658d;
    padding: 18px 10px;
    margin-top: 20px;
    font-size: 13px;
    color: #dceafa;
}

.logout-link {
    color: #ffb9b9 !important;
}

/* MAIN CONTENT */
.main-content {
    margin-left: 250px;
    padding: 30px;
    width: calc(100% - 250px);
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 15px;
}

.topbar h1 {
    font-size: 25px;
}

.topbar p {
    color: #8491a0;
    margin-top: 6px;
    font-size: 14px;
}

.admin-badge {
    background: #e3f1ff;
    color: #1769aa;
    padding: 10px 16px;
    border-radius: 20px;
    font-size: 13px;
}

/* WELCOME */
.welcome-section {
    background: linear-gradient(120deg, #1769aa, #103f70);
    color: white;
    padding: 28px;
    border-radius: 12px;
    margin-bottom: 25px;
}

.welcome-section h2 {
    font-size: 22px;
    margin-bottom: 10px;
}

.welcome-section p {
    color: #dceafa;
    font-size: 14px;
    line-height: 1.6;
}

/* STATISTICS */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 11px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.stat-icon {
    width: 43px;
    height: 43px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}

.blue {
    background: #e5f1ff;
    color: #1769aa;
}

.green {
    background: #e1f5e9;
    color: #198754;
}

.orange {
    background: #fff0db;
    color: #dc8b19;
}

.purple {
    background: #f0e8ff;
    color: #7952b3;
}

.stat-card p {
    color: #8995a3;
    font-size: 13px;
    margin-top: 17px;
}

.stat-card h2 {
    font-size: 27px;
    margin-top: 7px;
    color: #263445;
}

/* DASHBOARD GRID */
.dashboard-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 20px;
    margin-bottom: 25px;
}

.panel {
    background: white;
    border-radius: 11px;
    padding: 23px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
}

.panel h3 {
    font-size: 17px;
    margin-bottom: 20px;
}

.panel-subtitle {
    font-size: 13px;
    color: #8995a3;
    margin-top: -13px;
    margin-bottom: 20px;
}

/* VOTE PROGRESS */
.vote-row {
    margin-bottom: 22px;
}

.vote-info {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    font-size: 14px;
}

.progress-track {
    height: 11px;
    background: #edf1f5;
    border-radius: 20px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    border-radius: 20px;
}

.yes-fill {
    background: #198754;
}

.no-fill {
    background: #dc3545;
}

/* PARTICIPATION */
.participation-circle {
    width: 165px;
    height: 165px;
    border-radius: 50%;
    margin: 10px auto 20px;
    background: conic-gradient(
        #1769aa <?php echo $participation; ?>%,
        #eaf0f6 <?php echo $participation; ?>%
    );
    display: flex;
    align-items: center;
    justify-content: center;
}

.circle-inner {
    width: 130px;
    height: 130px;
    background: white;
    border-radius: 50%;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
}

.circle-inner strong {
    font-size: 27px;
    color: #1769aa;
}

.circle-inner span {
    color: #8995a3;
    font-size: 12px;
}

.participation-details {
    display: flex;
    justify-content: space-around;
    text-align: center;
    margin-top: 15px;
}

.participation-details p {
    color: #8995a3;
    font-size: 12px;
}

.participation-details strong {
    display: block;
    font-size: 19px;
    color: #263445;
    margin-bottom: 5px;
}

/* CONTROLS */
.control-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.control-box {
    padding: 20px;
    border: 1px solid #e8edf3;
    border-radius: 9px;
}

.control-box h4 {
    margin-bottom: 12px;
}

.control-box p {
    color: #7d8998;
    font-size: 13px;
    margin-bottom: 15px;
    line-height: 1.5;
}

.status {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    margin-bottom: 15px;
}

.open-status,
.published-status {
    background: #e1f5e9;
    color: #198754;
}

.closed-status,
.hidden-status {
    background: #fce8e8;
    color: #dc3545;
}

.control-button {
    display: inline-block;
    border: none;
    padding: 11px 16px;
    border-radius: 6px;
    color: white;
    background: #1769aa;
    cursor: pointer;
    font-size: 13px;
    font-weight: bold;
}

.control-button:hover {
    opacity: 0.85;
}

.close-button,
.hide-button {
    background: #dc3545;
}

.publish-button {
    background: #198754;
}

/* SUMMARY */
.summary-panel {
    margin-top: 25px;
}

.summary-panel p {
    margin-bottom: 12px;
    font-size: 14px;
    color: #637184;
}

.summary-panel strong {
    color: #263445;
}

.dashboard-links {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 20px;
}

.dashboard-links a {
    text-decoration: none;
    color: #1769aa;
    background: #eaf3fc;
    padding: 11px 15px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: bold;
}

.dashboard-links a:hover {
    background: #d7e9fa;
}

.footer {
    text-align: center;
    color: #9aa5b1;
    font-size: 12px;
    margin-top: 30px;
}

/* RESPONSIVE */
@media(max-width: 1100px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .dashboard-grid {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 750px) {
    .sidebar {
        width: 70px;
        padding: 20px 10px;
    }

    .brand {
        font-size: 0;
        text-align: center;
    }

    .brand i {
        font-size: 22px;
        margin: 0;
    }

    .sidebar-label,
    .sidebar a span,
    .admin-profile {
        display: none;
    }

    .sidebar a {
        justify-content: center;
        padding: 14px 5px;
    }

    .sidebar a i {
        font-size: 18px;
    }

    .main-content {
        margin-left: 70px;
        width: calc(100% - 70px);
        padding: 20px 14px;
    }

    .control-grid {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 480px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }

    .topbar h1 {
        font-size: 21px;
    }

    .welcome-section {
        padding: 20px;
    }
}
</style>
</head>

<body>

<div class="admin-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="brand">
            <i class="fas fa-vote-yea"></i>
            Online Voting
        </div>

        <div class="sidebar-label">MAIN MENU</div>

        <a href="dashboard.php" class="active">
            <i class="fas fa-chart-pie"></i>
            <span>Dashboard</span>
        </a>

        <a href="students.php">
            <i class="fas fa-users"></i>
            <span>Student Management</span>
        </a>

        <a href="voted_students.php">
            <i class="fas fa-user-check"></i>
            <span>Voted Students</span>
        </a>

        <a href="../results.php">
            <i class="fas fa-chart-bar"></i>
            <span>Voting Results</span>
        </a>

        <div class="sidebar-bottom">
            <div class="sidebar-label">ACCOUNT</div>

            <a href="../logout.php" class="logout-link">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>

            <div class="admin-profile">
                <i class="fas fa-user-shield"></i>
                Administrator<br>
                <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
            </div>
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Dashboard</h1>
                <p>Overview of your online voting system</p>
            </div>

            <div class="admin-badge">
                <i class="fas fa-user-shield"></i>
                Administrator
            </div>
        </div>

        <!-- WELCOME -->
        <section class="welcome-section">
            <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>
            <p>
                Manage student accounts, monitor voting participation,
                and control the voting process from your dashboard.
            </p>
        </section>

        <!-- STATISTICS -->
        <section class="stats-grid">

            <div class="stat-card">
                <div class="stat-top">
                    <span>Total Students</span>
                    <div class="stat-icon blue">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <h2><?php echo $totalStudents; ?></h2>
                <p>Registered student accounts</p>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <span>Total Votes</span>
                    <div class="stat-icon green">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <h2><?php echo $totalVotes; ?></h2>
                <p>Submitted votes</p>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <span>Not Yet Voted</span>
                    <div class="stat-icon orange">
                        <i class="fas fa-user-clock"></i>
                    </div>
                </div>
                <h2><?php echo $notVoted; ?></h2>
                <p>Students who have not voted</p>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <span>Participation</span>
                    <div class="stat-icon purple">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
                <h2><?php echo $participation; ?>%</h2>
                <p>Student voting participation</p>
            </div>

        </section>

        <!-- VOTING ANALYTICS -->
        <section class="dashboard-grid">

            <div class="panel">
                <h3><i class="fas fa-poll"></i> Vote Distribution</h3>
                <p class="panel-subtitle">Current YES and NO vote totals</p>

                <div class="vote-row">
                    <div class="vote-info">
                        <strong>YES - Quiz Today</strong>
                        <span><?php echo $yesVotes; ?> votes (<?php echo $yesPercent; ?>%)</span>
                    </div>

                    <div class="progress-track">
                        <div class="progress-fill yes-fill"
                             style="width: <?php echo $yesPercent; ?>%">
                        </div>
                    </div>
                </div>

                <div class="vote-row">
                    <div class="vote-info">
                        <strong>NO - Quiz Tomorrow</strong>
                        <span><?php echo $noVotes; ?> votes (<?php echo $noPercent; ?>%)</span>
                    </div>

                    <div class="progress-track">
                        <div class="progress-fill no-fill"
                             style="width: <?php echo $noPercent; ?>%">
                        </div>
                    </div>
                </div>

                <p style="color:#8995a3;font-size:12px;margin-top:20px;">
                    These statistics are visible to administrators.
                </p>
            </div>

            <div class="panel">
                <h3><i class="fas fa-chart-pie"></i> Participation Overview</h3>

                <div class="participation-circle">
                    <div class="circle-inner">
                        <strong><?php echo $participation; ?>%</strong>
                        <span>Participation</span>
                    </div>
                </div>

                <div class="participation-details">
                    <div>
                        <strong><?php echo $totalVotes; ?></strong>
                        <p>Voted</p>
                    </div>

                    <div>
                        <strong><?php echo $notVoted; ?></strong>
                        <p>Not Voted</p>
                    </div>
                </div>
            </div>

        </section>

        <!-- VOTING CONTROLS -->
        <section class="panel">

            <h3><i class="fas fa-sliders-h"></i> Voting Management</h3>
            <p class="panel-subtitle">
                Control voting availability and publication of results.
            </p>

            <div class="control-grid">

                <div class="control-box">
                    <h4>Voting Status</h4>

                    <?php if ($settings['is_open']): ?>
                        <span class="status open-status">VOTING OPEN</span>
                    <?php else: ?>
                        <span class="status closed-status">VOTING CLOSED</span>
                    <?php endif; ?>

                    <p>
                        <?php echo $settings['is_open']
                            ? 'Students can currently submit their votes.'
                            : 'Students cannot currently submit their votes.'; ?>
                    </p>

                    <form method="POST"
                          onsubmit="return confirm('Are you sure you want to <?php echo $settings['is_open'] ? 'close' : 'open'; ?> voting?');">

                        <input type="hidden" name="csrf_token"
                               value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                        <button type="submit" name="toggle_voting"
                                class="control-button <?php echo $settings['is_open'] ? 'close-button' : ''; ?>">

                            <i class="fas <?php echo $settings['is_open'] ? 'fa-lock' : 'fa-lock-open'; ?>"></i>

                            <?php echo $settings['is_open'] ? 'Close Voting' : 'Open Voting'; ?>

                        </button>
                    </form>
                </div>

                <div class="control-box">
                    <h4>Results Publication</h4>

                    <?php if ($settings['results_published']): ?>
                        <span class="status published-status">RESULTS PUBLISHED</span>
                    <?php else: ?>
                        <span class="status hidden-status">RESULTS HIDDEN</span>
                    <?php endif; ?>

                    <p>
                        <?php echo $settings['results_published']
                            ? 'Students can currently view the voting results.'
                            : 'Voting results are currently hidden from students.'; ?>
                    </p>

                    <form method="POST"
                          onsubmit="return confirm('Are you sure you want to <?php echo $settings['results_published'] ? 'hide' : 'publish'; ?> the results?');">

                        <input type="hidden" name="csrf_token"
                               value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                        <button type="submit" name="toggle_results"
                                class="control-button <?php echo $settings['results_published'] ? 'hide-button' : 'publish-button'; ?>">

                            <i class="fas <?php echo $settings['results_published'] ? 'fa-eye-slash' : 'fa-eye'; ?>"></i>

                            <?php echo $settings['results_published'] ? 'Hide Results' : 'Publish Results'; ?>

                        </button>
                    </form>
                </div>

            </div>

        </section>

        <!-- QUICK LINKS -->
        <section class="panel summary-panel">

            <h3><i class="fas fa-bolt"></i> Quick Access</h3>

            <p>
                <strong>Leading Option:</strong>
                <?php echo $leadingOption; ?>
            </p>

            <p>
                <strong>Total Registered Students:</strong>
                <?php echo $totalStudents; ?>
            </p>

            <p>
                <strong>Total Submitted Votes:</strong>
                <?php echo $totalVotes; ?>
            </p>

            <div class="dashboard-links">
                <a href="students.php">
                    <i class="fas fa-users"></i> Manage Students
                </a>

                <a href="voted_students.php">
                    <i class="fas fa-user-check"></i> Voted Students
                </a>

                <a href="../results.php">
                    <i class="fas fa-chart-bar"></i> View Results
                </a>
            </div>

        </section>

        <div class="footer">
            Online Voting System &copy; <?php echo date('Y'); ?>
        </div>

    </main>

</div>

</body>
</html>
