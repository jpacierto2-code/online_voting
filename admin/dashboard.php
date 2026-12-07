<?php
session_start();

require_once __DIR__ . '/../config/database.php';

// Admin authentication
if (
    !isset($_SESSION['admin_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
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

// Create default settings if none exist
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

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {
        die("Invalid request. Please refresh the page.");
    }

    if (isset($_POST['toggle_voting'])) {
        $newStatus = $settings['is_open'] ? 0 : 1;

        $stmt = $pdo->prepare("
            UPDATE voting_settings
            SET is_open = ?
            WHERE setting_id = ?
        ");

        $stmt->execute([
            $newStatus,
            $settings['setting_id']
        ]);
    }

    if (isset($_POST['toggle_results'])) {
        $newStatus = $settings['results_published'] ? 0 : 1;

        $stmt = $pdo->prepare("
            UPDATE voting_settings
            SET results_published = ?
            WHERE setting_id = ?
        ");

        $stmt->execute([
            $newStatus,
            $settings['setting_id']
        ]);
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

$adminUsername = $_SESSION['username'] ?? 'Administrator';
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
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f4f7fc;
    color: #243247;
}

.admin-layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */
.sidebar {
    width: 255px;
    background: #142f55;
    color: #fff;
    padding: 28px 18px;
    display: flex;
    flex-direction: column;
    position: fixed;
    top: 0;
    left: 0;
    height: 100vh;
    z-index: 10;
}

.brand {
    font-size: 19px;
    font-weight: 700;
    padding: 10px;
    margin-bottom: 40px;
}

.brand i {
    color: #65b5ff;
    margin-right: 9px;
}

.sidebar-label {
    color: #8fa9c9;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.5px;
    margin: 10px 12px 16px;
}

.sidebar a {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 14px 15px;
    color: #cbd8e9;
    text-decoration: none;
    border-radius: 9px;
    margin-bottom: 7px;
    font-size: 14px;
    transition: 0.25s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #24548b;
    color: #fff;
}

.sidebar a.active {
    border-left: 3px solid #65b5ff;
}

.sidebar a i {
    width: 19px;
    text-align: center;
}

.sidebar-bottom {
    margin-top: auto;
}

.admin-profile {
    border-top: 1px solid #345274;
    padding: 20px 10px;
    margin-top: 20px;
    font-size: 12px;
    line-height: 1.8;
    color: #cbd8e9;
}

.logout-link {
    color: #ffaaaa !important;
}

/* MAIN CONTENT */
.main-content {
    margin-left: 255px;
    padding: 35px;
    width: calc(100% - 255px);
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
    font-size: 28px;
    font-weight: 700;
    color: #1b304d;
}

.topbar p {
    color: #8996a8;
    margin-top: 7px;
    font-size: 14px;
}

.admin-badge {
    background: #e7f1ff;
    color: #2167b2;
    padding: 11px 18px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 600;
}

/* WELCOME */
.welcome-section {
    background: linear-gradient(115deg, #2469b5, #143e73);
    color: white;
    padding: 32px;
    border-radius: 15px;
    margin-bottom: 27px;
    box-shadow: 0 8px 20px rgba(27, 83, 145, 0.12);
}

.welcome-section h2 {
    font-size: 24px;
    margin-bottom: 11px;
}

.welcome-section p {
    color: #d8e9ff;
    font-size: 14px;
    line-height: 1.7;
}

/* STATISTICS */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 27px;
}

.stat-card {
    background: #fff;
    padding: 23px;
    border-radius: 13px;
    border: 1px solid #edf0f5;
    box-shadow: 0 4px 15px rgba(31, 55, 87, 0.04);
    transition: 0.25s;
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 22px rgba(31, 55, 87, 0.08);
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 13px;
    font-weight: 600;
    color: #65758a;
}

.stat-icon {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
}

.blue {
    background: #e7f1ff;
    color: #2875c7;
}

.green {
    background: #e4f7ec;
    color: #23965a;
}

.orange {
    background: #fff2df;
    color: #df962b;
}

.purple {
    background: #f1eaff;
    color: #8055c7;
}

.stat-card p {
    color: #9aa5b3;
    font-size: 12px;
    margin-top: 12px;
}

.stat-card h2 {
    font-size: 30px;
    margin-top: 13px;
    color: #233650;
}

/* DASHBOARD PANELS */
.dashboard-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 22px;
    margin-bottom: 27px;
}

.panel {
    background: #fff;
    border-radius: 13px;
    padding: 25px;
    border: 1px solid #edf0f5;
    box-shadow: 0 4px 15px rgba(31, 55, 87, 0.04);
}

.panel h3 {
    font-size: 17px;
    color: #253a56;
    margin-bottom: 22px;
}

.panel h3 i {
    color: #2875c7;
    margin-right: 8px;
}

.panel-subtitle {
    font-size: 12px;
    color: #9aa5b3;
    margin-top: -14px;
    margin-bottom: 25px;
}

/* VOTE DISTRIBUTION */
.vote-row {
    margin-bottom: 27px;
}

.vote-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;
    font-size: 13px;
}

.vote-info strong {
    color: #42536a;
}

.vote-info span {
    color: #8996a8;
    font-size: 12px;
}

.progress-track {
    height: 10px;
    background: #edf1f6;
    border-radius: 20px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    border-radius: 20px;
}

.yes-fill {
    background: #24a36a;
}

.no-fill {
    background: #e65a65;
}

/* PARTICIPATION CIRCLE */
.participation-circle {
    width: 175px;
    height: 175px;
    border-radius: 50%;
    margin: 15px auto 25px;
    background: conic-gradient(
        #7185e8 <?php echo $participation; ?>%,
        #edf0f6 <?php echo $participation; ?>%
    );
    display: flex;
    align-items: center;
    justify-content: center;
}

.circle-inner {
    width: 137px;
    height: 137px;
    background: white;
    border-radius: 50%;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
}

.circle-inner strong {
    font-size: 30px;
    color: #2469b5;
}

.circle-inner span {
    color: #99a4b2;
    font-size: 12px;
    margin-top: 4px;
}

.participation-details {
    display: flex;
    justify-content: space-around;
    text-align: center;
    margin-top: 20px;
}

.participation-details p {
    color: #9aa5b3;
    font-size: 12px;
}

.participation-details strong {
    display: block;
    font-size: 21px;
    color: #253a56;
    margin-bottom: 6px;
}

/* VOTING CONTROLS */
.control-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.control-box {
    padding: 23px;
    background: #fbfcfe;
    border: 1px solid #edf0f5;
    border-radius: 11px;
}

.control-box h4 {
    color: #344860;
    font-size: 15px;
    margin-bottom: 15px;
}

.control-box p {
    color: #8996a8;
    font-size: 13px;
    margin: 15px 0 18px;
    line-height: 1.6;
}

.status {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 30px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.5px;
}

.open-status,
.published-status {
    background: #e5f7ed;
    color: #218b52;
}

.closed-status,
.hidden-status {
    background: #fff0f0;
    color: #d84a55;
}

.control-button {
    display: inline-block;
    border: none;
    padding: 12px 17px;
    border-radius: 7px;
    color: white;
    background: #2469b5;
    cursor: pointer;
    font-size: 12px;
    font-weight: 600;
    transition: 0.2s;
}

.control-button:hover {
    filter: brightness(0.92);
    transform: translateY(-1px);
}

.close-button,
.hide-button {
    background: #df4c59;
}

.publish-button {
    background: #23965a;
}

/* SUMMARY AND QUICK LINKS */
.summary-panel {
    margin-top: 25px;
}

.summary-panel p {
    margin-bottom: 14px;
    font-size: 13px;
    color: #78879a;
}

.summary-panel strong {
    color: #344860;
}

.dashboard-links {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 22px;
}

.dashboard-links a {
    text-decoration: none;
    color: #2469b5;
    background: #edf5ff;
    padding: 12px 16px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    transition: 0.2s;
}

.dashboard-links a:hover {
    background: #dcecff;
}

.footer {
    text-align: center;
    color: #a1adbb;
    font-size: 12px;
    margin-top: 30px;
    padding-bottom: 10px;
}

/* TABLET */
@media (max-width: 1100px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .dashboard-grid {
        grid-template-columns: 1fr;
    }
}

/* MOBILE */
@media (max-width: 750px) {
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
        padding: 22px 15px;
    }

    .control-grid {
        grid-template-columns: 1fr;
    }
}

/* SMALL MOBILE */
@media (max-width: 480px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }

    .topbar h1 {
        font-size: 23px;
    }

    .welcome-section {
        padding: 23px;
    }

    .panel {
        padding: 18px;
    }

    .vote-info {
        flex-direction: column;
        align-items: flex-start;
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
                <strong>
                    <?php echo htmlspecialchars($adminUsername, ENT_QUOTES, 'UTF-8'); ?>
                </strong>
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
            <h2>
                Welcome back,
                <?php echo htmlspecialchars($adminUsername, ENT_QUOTES, 'UTF-8'); ?>!
            </h2>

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
                <h3>
                    <i class="fas fa-poll"></i>
                    Vote Distribution
                </h3>

                <p class="panel-subtitle">
                    Current YES and NO vote totals
                </p>

                <div class="vote-row">
                    <div class="vote-info">
                        <strong>YES - Quiz Today</strong>
                        <span>
                            <?php echo $yesVotes; ?> votes
                            (<?php echo $yesPercent; ?>%)
                        </span>
                    </div>

                    <div class="progress-track">
                        <div
                            class="progress-fill yes-fill"
                            style="width: <?php echo $yesPercent; ?>%">
                        </div>
                    </div>
                </div>

                <div class="vote-row">
                    <div class="vote-info">
                        <strong>NO - Quiz Tomorrow</strong>
                        <span>
                            <?php echo $noVotes; ?> votes
                            (<?php echo $noPercent; ?>%)
                        </span>
                    </div>

                    <div class="progress-track">
                        <div
                            class="progress-fill no-fill"
                            style="width: <?php echo $noPercent; ?>%">
                        </div>
                    </div>
                </div>

                <p style="color:#8995a3;font-size:12px;margin-top:20px;">
                    These statistics are visible to administrators.
                </p>
            </div>

            <div class="panel">
                <h3>
                    <i class="fas fa-chart-pie"></i>
                    Participation Overview
                </h3>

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

            <h3>
                <i class="fas fa-sliders-h"></i>
                Voting Management
            </h3>

            <p class="panel-subtitle">
                Control voting availability and publication of results.
            </p>

            <div class="control-grid">

                <!-- VOTING STATUS -->
                <div class="control-box">

                    <h4>Voting Status</h4>

                    <?php if ($settings['is_open']): ?>
                        <span class="status open-status">VOTING OPEN</span>
                    <?php else: ?>
                        <span class="status closed-status">VOTING CLOSED</span>
                    <?php endif; ?>

                    <p>
                        <?php
                        echo $settings['is_open']
                            ? 'Students can currently submit their votes.'
                            : 'Students cannot currently submit their votes.';
                        ?>
                    </p>

                    <form
                        method="POST"
                        action="dashboard.php"
                        onsubmit="return confirm('Are you sure you want to <?php echo $settings['is_open'] ? 'close' : 'open'; ?> voting?');"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
                        >

                        <button
                            type="submit"
                            name="toggle_voting"
                            class="control-button <?php echo $settings['is_open'] ? 'close-button' : ''; ?>"
                        >
                            <i class="fas <?php echo $settings['is_open'] ? 'fa-lock' : 'fa-lock-open'; ?>"></i>

                            <?php echo $settings['is_open'] ? 'Close Voting' : 'Open Voting'; ?>
                        </button>

                    </form>

                </div>

                <!-- RESULTS PUBLICATION -->
                <div class="control-box">

                    <h4>Results Publication</h4>

                    <?php if ($settings['results_published']): ?>
                        <span class="status published-status">
                            RESULTS PUBLISHED
                        </span>
                    <?php else: ?>
                        <span class="status hidden-status">
                            RESULTS HIDDEN
                        </span>
                    <?php endif; ?>

                    <p>
                        <?php
                        echo $settings['results_published']
                            ? 'Students can currently view the voting results.'
                            : 'Voting results are currently hidden from students.';
                        ?>
                    </p>

                    <form
                        method="POST"
                        action="dashboard.php"
                        onsubmit="return confirm('Are you sure you want to <?php echo $settings['results_published'] ? 'hide' : 'publish'; ?> the results?');"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
                        >

                        <button
                            type="submit"
                            name="toggle_results"
                            class="control-button <?php echo $settings['results_published'] ? 'hide-button' : 'publish-button'; ?>"
                        >
                            <i class="fas <?php echo $settings['results_published'] ? 'fa-eye-slash' : 'fa-eye'; ?>"></i>

                            <?php echo $settings['results_published'] ? 'Hide Results' : 'Publish Results'; ?>
                        </button>

                    </form>

                </div>

            </div>

        </section>

        <!-- QUICK LINKS -->
        <section class="panel summary-panel">

            <h3>
                <i class="fas fa-bolt"></i>
                Quick Access
            </h3>

            <p>
                <strong>Leading Option:</strong>
                <?php echo htmlspecialchars($leadingOption, ENT_QUOTES, 'UTF-8'); ?>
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
                    <i class="fas fa-users"></i>
                    Manage Students
                </a>

                <a href="voted_students.php">
                    <i class="fas fa-user-check"></i>
                    Voted Students
                </a>

                <a href="../results.php">
                    <i class="fas fa-chart-bar"></i>
                    View Results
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