
<?php
session_start();
require_once 'config/database.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $student_number = trim($_POST['student_number'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($student_number === '' || $password === '') {
        $error = "Please enter your username and password.";
    } else {

        // Check student account
        $stmt = $pdo->prepare("
            SELECT student_id, student_number, full_name, password
            FROM students
            WHERE student_number = ?
        ");

        $stmt->execute([$student_number]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($student && password_verify($password, $student['password'])) {

            session_regenerate_id(true);

            $_SESSION['student_id'] = $student['student_id'];
            $_SESSION['full_name'] = $student['full_name'];
            $_SESSION['role'] = 'student';

            header("Location: vote.php");
            exit();

        } else {

            // Check administrator account
            $stmt = $pdo->prepare("
                SELECT admin_id, username, password
                FROM admins
                WHERE username = ?
            ");

            $stmt->execute([$student_number]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin && password_verify($password, $admin['password'])) {

                session_regenerate_id(true);

                $_SESSION['admin_id'] = $admin['admin_id'];
                $_SESSION['username'] = $admin['username'];
                $_SESSION['role'] = 'admin';

                header("Location: admin/dashboard.php");
                exit();

            } else {
                $error = "Invalid username or password.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Online Voting System</title>

    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="login-container">

    <div class="login-box">

        <h1>Online Voting System</h1>

        <p>Login to access the voting system.</p>

        <?php if ($error): ?>
            <div class="error-message">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label>Student Number / Admin Username</label>

            <input
                type="text"
                name="student_number"
                placeholder="Enter your username"
                required
            >

            <label>Password</label>

            <input
                type="password"
                name="password"
                placeholder="Enter your password"
                required
            >

            <button type="submit">Login</button>

        </form>

    </div>

</div>

</body>
</html>
