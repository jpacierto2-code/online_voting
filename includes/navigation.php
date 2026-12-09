<?php
$role = $_SESSION['role'] ?? '';
?>


<nav class="main-navigation">
    <div class="nav-brand">
        Online Voting System
    </div>

    <div class="nav-links">
        <?php if ($role === 'student'): ?>

            <a href="vote.php">Vote</a>

        <?php elseif ($role === 'admin'): ?>

            <a href="dashboard.php">Dashboard</a>
            <a href="../results.php">Results</a>
            <a href="voted_students.php">Voted Students</a>

        <?php endif; ?>

        <a href="<?php echo $role === 'admin' ? '../logout.php' : 'logout.php'; ?>">
            Logout
        </a>
    </div>
</nav>