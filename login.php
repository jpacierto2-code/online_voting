
<?php
session_start();
require_once 'config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $login = trim($_POST['student_number'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {

        $error = "Please enter your student number or admin username and password.";

    } else {

        // Check student account
        $stmt = $pdo->prepare("
            SELECT student_id, student_number, full_name, password
            FROM students
            WHERE student_number = ?
            LIMIT 1
        ");

        $stmt->execute([$login]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($student && password_verify($password, $student['password'])) {

            session_regenerate_id(true);

            $_SESSION['student_id'] = $student['student_id'];
            $_SESSION['student_number'] = $student['student_number'];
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
                LIMIT 1
            ");

            $stmt->execute([$login]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin && password_verify($password, $admin['password'])) {

                session_regenerate_id(true);

                $_SESSION['admin_id'] = $admin['admin_id'];
                $_SESSION['username'] = $admin['username'];
                $_SESSION['role'] = 'admin';

                header("Location: admin/dashboard.php");
                exit();

            } else {

                $error = "Invalid student number, username, or password.";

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

        <?php if (!empty($error)): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <label>Student Number / Admin Username</label>

            <input
                type="text"
                name="student_number"
                placeholder="Enter student number or username"
                required
                autocomplete="username"
            >

            <label>Password</label>

            <input
                type="password"
                name="password"
                placeholder="Enter password"
                required
                autocomplete="current-password"
            >

            <button type="submit">Login</button>

        </form>

    </div>

</div>

</body>
</html>
