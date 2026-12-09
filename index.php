
<?php

require_once __DIR__ . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

session_start();

// Check if user is logged in
if (isset($_SESSION['role'])) {

    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
        exit();
    }

    if ($_SESSION['role'] === 'student') {
        header("Location: vote.php");
        exit();
    }
}

// If not logged in, go to login page
header("Location: login.php");
exit();

?>
// If not logged in, go to login page