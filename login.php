
<?php
session_start();

require_once __DIR__ . '/config/database.php';

$error = '';
$googleError = $_SESSION['login_error'] ?? '';

unset($_SESSION['login_error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $login = trim($_POST['student_number'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {

        $error = 'Please enter your username and password.';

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

            header('Location: vote.php');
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

                header('Location: admin/dashboard.php');
                exit();

            } else {

                $error = 'Invalid student number, username, or password.';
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

    <style>
        .google-login {
            margin-top: 18px;
            text-align: center;
        }

        .google-login a {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            color: #333;
            text-decoration: none;
            background: white;
            font-weight: bold;
        }

        .google-login a:hover {
            background: #f5f5f5;
        }

        .google-login img {
            width: 20px;
            height: 20px;
        }

        .login-divider {
            margin: 18px 0;
            color: #888;
            text-align: center;
            font-size: 13px;
        }

        .error-message {
            background: #f8d7da;
            color: #842029;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
        }
    </style>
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

        <?php if ($googleError): ?>
            <div class="error-message">
                <?= htmlspecialchars($googleError) ?>
            </div>
        <?php endif; ?>

        <!-- Normal Login -->
        <form method="POST" action="">

            <label>Student Number / Admin Username</label>

            <input
                type="text"
                name="student_number"
                placeholder="Enter your student number or username"
                required
                autocomplete="username"
            >

            <label>Password</label>

            <input
                type="password"
                name="password"
                placeholder="Enter your password"
                required
                autocomplete="current-password"
            >

            <button type="submit">Login</button>

        </form>

        <div class="login-divider">
            OR
        </div>

        <!-- Google Login -->
        <div class="google-login">

            <a href="google-redirect.php">
                <img
                    src="https://developers.google.com/identity/images/g-logo.png"
                    alt="Google logo"
                >

                Continue with Google
            </a>

        </div>

    </div>

</div>

</body>
</html>
