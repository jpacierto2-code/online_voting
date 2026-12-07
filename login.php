<?php
session_start();

require_once __DIR__ . '/config/database.php';

// Redirect users who are already logged in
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

// Get login error
$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);

// Process login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_btn'])) {

    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {
        $_SESSION['login_error'] = "Please enter your username and password.";
        header("Location: login.php");
        exit();
    }

    try {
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

            $_SESSION['role'] = 'student';
            $_SESSION['student_id'] = $student['student_id'];
            $_SESSION['student_number'] = $student['student_number'];
            $_SESSION['full_name'] = $student['full_name'];

            header("Location: vote.php");
            exit();
        }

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

            $_SESSION['role'] = 'admin';
            $_SESSION['admin_id'] = $admin['admin_id'];
            $_SESSION['username'] = $admin['username'];

            header("Location: admin/dashboard.php");
            exit();
        }

        // Invalid credentials
        $_SESSION['login_error'] = "Invalid student number, username, or password.";
        header("Location: login.php");
        exit();

    } catch (PDOException $e) {
        error_log("Login error: " . $e->getMessage());

        $_SESSION['login_error'] = "Unable to process login. Please try again.";
        header("Location: login.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Online Voting System</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
            font-family: 'DM Sans', sans-serif;
            color: #263b59;
            background:
                radial-gradient(circle at 10% 15%, #d5e9ff 0, transparent 30%),
                radial-gradient(circle at 90% 85%, #dce3ff 0, transparent 30%),
                #f2f6fc;
        }

        .login-wrapper {
            width: 100%;
            max-width: 1000px;
            min-height: 600px;
            display: flex;
            overflow: hidden;
            background: #fff;
            border: 1px solid rgba(255,255,255,0.8);
            border-radius: 26px;
            box-shadow: 0 25px 70px rgba(39,73,120,0.13);
        }

        .welcome-panel {
            width: 45%;
            padding: 55px 45px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            color: white;
            position: relative;
            overflow: hidden;
            background: linear-gradient(145deg, #173f75, #276db6 65%, #5196d5);
        }

        .welcome-panel::before {
            content: "";
            position: absolute;
            width: 320px;
            height: 320px;
            border: 1px solid rgba(255,255,255,0.13);
            border-radius: 50%;
            top: -130px;
            right: -130px;
        }

        .welcome-panel::after {
            content: "";
            position: absolute;
            width: 240px;
            height: 240px;
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 50%;
            bottom: -100px;
            left: -100px;
        }

        .brand {
            font-family: 'Outfit', sans-serif;
            font-size: 17px;
            font-weight: 700;
            letter-spacing: 1.5px;
            margin-bottom: 75px;
            position: relative;
            z-index: 1;
        }

        .brand span {
            color: #a9d5ff;
        }

        .vote-icon {
            width: 85px;
            height: 85px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 42px;
            border-radius: 22px;
            background: rgba(255,255,255,0.13);
            border: 1px solid rgba(255,255,255,0.2);
            margin-bottom: 30px;
            position: relative;
            z-index: 1;
        }

        .welcome-panel h1 {
            font-family: 'Outfit', sans-serif;
            font-size: 39px;
            line-height: 1.2;
            font-weight: 700;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }

        .welcome-panel p {
            font-size: 14px;
            line-height: 1.9;
            color: #d9eaff;
            max-width: 330px;
            position: relative;
            z-index: 1;
        }

        .welcome-footer {
            margin-top: 75px;
            font-size: 10px;
            letter-spacing: 2px;
            color: #c5e0ff;
            position: relative;
            z-index: 1;
        }

        .form-panel {
            width: 55%;
            padding: 65px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-panel h2 {
            font-family: 'Outfit', sans-serif;
            font-size: 34px;
            color: #1d3555;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #8a9bb0;
            font-size: 14px;
            margin-bottom: 38px;
            line-height: 1.6;
        }

        .error-message {
            background: #fff1f1;
            color: #d34b56;
            border: 1px solid #ffdddd;
            padding: 14px 16px;
            border-radius: 11px;
            font-size: 13px;
            margin-bottom: 22px;
        }

        label {
            display: block;
            color: #344b68;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        input {
            width: 100%;
            height: 52px;
            padding: 0 17px;
            margin-bottom: 23px;
            border: 1px solid #e2eaf3;
            border-radius: 11px;
            background: #f8faff;
            color: #263b59;
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            outline: none;
            transition: all 0.25s ease;
        }

        input::placeholder {
            color: #a6b2c2;
        }

        input:focus {
            background: white;
            border-color: #4b8fd1;
            box-shadow: 0 0 0 4px rgba(75,143,209,0.11);
        }

        .login-button {
            width: 100%;
            height: 53px;
            border: none;
            border-radius: 11px;
            color: white;
            background: linear-gradient(110deg, #286cba, #438fdb);
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 7px 17px rgba(40,108,186,0.2);
            transition: all 0.25s ease;
        }

        .login-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(40,108,186,0.28);
        }

        .divider {
            display: flex;
            align-items: center;
            gap: 15px;
            margin: 28px 0;
            color: #a1adbd;
            font-size: 11px;
        }

        .divider::before,
        .divider::after {
            content: "";
            height: 1px;
            flex: 1;
            background: #e9eef5;
        }

        .google-button {
            width: 100%;
            height: 51px;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            border: 1px solid #e2eaf3;
            border-radius: 11px;
            background: white;
            color: #40546d;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.25s ease;
        }

        .google-button:hover {
            background: #f6f9fd;
            border-color: #b8cce3;
            transform: translateY(-1px);
        }

        .google-button img {
            width: 19px;
            height: 19px;
        }

        .security-note {
            margin-top: 38px;
            text-align: center;
            font-size: 11px;
            color: #9baabd;
        }

        @media (max-width: 800px) {
            .login-wrapper {
                max-width: 520px;
                flex-direction: column;
            }

            .welcome-panel,
            .form-panel {
                width: 100%;
            }

            .welcome-panel {
                padding: 35px;
            }

            .brand {
                margin-bottom: 30px;
            }

            .vote-icon {
                width: 65px;
                height: 65px;
                font-size: 32px;
                margin-bottom: 20px;
            }

            .welcome-panel h1 {
                font-size: 30px;
            }

            .welcome-footer {
                margin-top: 30px;
            }

            .form-panel {
                padding: 45px 35px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 12px;
            }

            .login-wrapper {
                border-radius: 18px;
            }

            .welcome-panel {
                padding: 28px;
            }

            .form-panel {
                padding: 35px 25px;
            }

            .form-panel h2 {
                font-size: 29px;
            }
        }
    </style>
</head>

<body>

<div class="login-wrapper">

    <div class="welcome-panel">
        <div class="brand">
            ONLINE <span>VOTING</span> SYSTEM
        </div>

        <div class="vote-icon">🗳️</div>

        <h1>Your Voice.<br>Your Choice.</h1>

        <p>
            A simple and secure online voting platform.
            Log in to participate and make your voice count.
        </p>

        <div class="welcome-footer">
            SECURE &nbsp; • &nbsp; SIMPLE &nbsp; • &nbsp; TRANSPARENT
        </div>
    </div>

    <div class="form-panel">

        <h2>Welcome Back!</h2>

        <p class="subtitle">
            Enter your account details to access the system.
        </p>

        <?php if (!empty($error)): ?>
            <div class="error-message">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <label for="login">
                Student Number / Admin Username
            </label>

            <input
                type="text"
                id="login"
                name="login"
                placeholder="Enter your student number or username"
                required
                autocomplete="username"
            >

            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                required
                autocomplete="current-password"
            >

            <button
                type="submit"
                name="login_btn"
                class="login-button"
            >
                Login to Account
            </button>

        </form>

        <div class="divider">OR</div>

        <a href="google-redirect.php" class="google-button">
            <img
                src="https://developers.google.com/identity/images/g-logo.png"
                alt="Google logo"
            >
            Continue with Google
        </a>

        <p class="security-note">
            🔒 Your account and voting information are protected.
        </p>

    </div>

</div>

</body>
</html>