
<?php
session_start();
require 'config/database.php';

// Student access only
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$studentId = $_SESSION['student_id'];
$message = "";
$error = "";

// Get voting settings
$stmt = $pdo->query("SELECT * FROM voting_settings LIMIT 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if student already voted
$stmt = $pdo->prepare("SELECT vote_id, vote_option FROM votes WHERE student_id = ?");
$stmt->execute([$studentId]);
$existingVote = $stmt->fetch(PDO::FETCH_ASSOC);

// Process vote
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vote_option'])) {

    if (!$settings || !$settings['is_open']) {
        $error = "Voting is currently closed.";
    } elseif ($existingVote) {
        $error = "You have already submitted your vote.";
    } else {
        $vote = $_POST['vote_option'];

        if (!in_array($vote, ['YES', 'NO'], true)) {
            $error = "Invalid voting option.";
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO votes (student_id, vote_option)
                    VALUES (?, ?)
                ");

                $stmt->execute([$studentId, $vote]);

                $message = "Your vote has been submitted successfully.";

                $stmt = $pdo->prepare("
                    SELECT vote_id, vote_option
                    FROM votes
                    WHERE student_id = ?
                ");
                $stmt->execute([$studentId]);
                $existingVote = $stmt->fetch(PDO::FETCH_ASSOC);

            } catch (PDOException $e) {
                $error = "Your vote could not be submitted. Please try again.";
            }
        }
    }
}

// Refresh voting settings
$stmt = $pdo->query("SELECT * FROM voting_settings LIMIT 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Voting</title>
    <link rel="stylesheet" href="css/style.css">

    <style>
        .student-navigation {
            background: #0d4f87;
            padding: 16px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .student-navigation a,
        .student-navigation strong {
            color: white;
            text-decoration: none;
        }

        .student-navigation a:hover {
            text-decoration: underline;
        }

        .student-navigation a {
            margin-left: 15px;
        }

        .voting-status {
            padding: 12px;
            border-radius: 6px;
            margin: 15px 0;
            background: #e8f5e9;
            color: #198754;
        }

        .closed-status {
            background: #f8d7da;
            color: #842029;
        }

        .message {
            padding: 12px;
            background: #d1e7dd;
            color: #0f5132;
            border-radius: 6px;
            margin: 15px 0;
        }

        .error {
            padding: 12px;
            background: #f8d7da;
            color: #842029;
            border-radius: 6px;
            margin: 15px 0;
        }

        .vote-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 20px;
        }

        .vote-buttons button {
            min-width: 120px;
            padding: 14px 25px;
            border: none;
            border-radius: 6px;
            background: #1769aa;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }

        .vote-buttons button:hover {
            opacity: 0.85;
        }

        .vote-buttons button:disabled {
            background: #999;
            cursor: not-allowed;
        }

        @media (max-width: 500px) {
            .student-navigation {
                flex-direction: column;
                align-items: flex-start;
            }

            .vote-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<nav class="student-navigation">
    <strong>Online Voting System</strong>

    <div>
        <a href="vote.php">Vote</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="voting-container">

    <h1>Student Voting</h1>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION['full_name']); ?>!
    </p>

    <?php if ($message): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <?php if (!$settings || !$settings['is_open']): ?>

        <div class="voting-status closed-status">
            Voting is currently CLOSED. You cannot submit a vote right now.
        </div>

    <?php elseif ($existingVote): ?>

        <div class="message">
            You have already voted. Thank you for participating!
        </div>

    <?php else: ?>

        <div class="voting-status">
            Voting is currently OPEN.
        </div>

        <h2>Should we have the quiz today or tomorrow?</h2>

        <p>Select your answer below.</p>

        <form method="POST" id="voteForm">

            <div class="vote-buttons">

                <button type="submit"
                        name="vote_option"
                        value="YES">
                    YES
                </button>

                <button type="submit"
                        name="vote_option"
                        value="NO">
                    NO
                </button>

            </div>

        </form>

        <script>
            document.getElementById('voteForm').addEventListener('submit', function(event) {
                const selectedButton = event.submitter;
                const choice = selectedButton.value;

                const answer = choice === 'YES'
                    ? 'YES - Quiz today'
                    : 'NO - Quiz tomorrow';

                const confirmed = confirm(
                    'Are you sure you want to submit your vote?\n\n' +
                    'Your answer: ' + answer
                );

                if (!confirmed) {
                    event.preventDefault();
                }
            });
        </script>

    <?php endif; ?>

</div>

</body>
</html>
