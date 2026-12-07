
<?php
session_start();
require_once 'config/database.php';

// Check student login
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$message = "";
$error = "";

// Check if student already voted
$stmt = $pdo->prepare("SELECT * FROM votes WHERE student_id = ?");
$stmt->execute([$student_id]);
$existingVote = $stmt->fetch(PDO::FETCH_ASSOC);

// Submit vote
if ($_SERVER["REQUEST_METHOD"] === "POST" && !$existingVote) {

    $vote = $_POST['vote'] ?? '';

    if ($vote === 'YES' || $vote === 'NO') {

        try {
            $stmt = $pdo->prepare("
                INSERT INTO votes (student_id, vote_option)
                VALUES (?, ?)
            ");

            $stmt->execute([$student_id, $vote]);

            $message = "Your vote has been submitted successfully!";

            $stmt = $pdo->prepare("
                SELECT * FROM votes WHERE student_id = ?
            ");
            $stmt->execute([$student_id]);
            $existingVote = $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            $error = "You have already submitted your vote.";
        }

    } else {
        $error = "Please select YES or NO.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cast Your Vote</title>

    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="login-container">

    <div class="login-box">

        <h1>Online Voting System</h1>

        <p>
            Welcome,
            <?= htmlspecialchars($_SESSION['full_name']) ?>!
        </p>

        <h2 style="text-align:center; margin-bottom:20px;">
            Should we have the quiz today or tomorrow?
        </h2>

        <?php if ($message): ?>
            <div class="success-message">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error-message">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($existingVote): ?>

            <h3 style="text-align:center; color:#1769aa;">
                You have already voted!
            </h3>

            <p style="margin-top:15px;">
                Your answer:
                <strong>
                    <?= htmlspecialchars($existingVote['vote_option']) ?>
                </strong>
            </p>

        <?php else: ?>

            <form method="POST">

                <button type="submit" name="vote" value="YES"
                    style="margin-bottom:15px;">
                    YES - Have the quiz today
                </button>

                <button type="submit" name="vote" value="NO">
                    NO - Have the quiz tomorrow
                </button>

            </form>

        <?php endif; ?>

        <a href="logout.php"
           style="display:block; text-align:center; margin-top:25px;">
            Logout
        </a>

    </div>

</div>

</body>
</html>
