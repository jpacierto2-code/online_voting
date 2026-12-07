
<?php
session_start();
require '../config/database.php';

// Admin access only
if (!isset($_SESSION['admin_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Get students who have voted, without retrieving their answers
$stmt = $pdo->query("
    SELECT
        students.student_number,
        students.full_name,
        votes.voted_at
    FROM votes
    INNER JOIN students
        ON votes.student_id = students.student_id
    ORDER BY votes.voted_at DESC
");

$votedStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voted Students</title>
    <link rel="stylesheet" href="../css/style.css">

    <style>
        .page-container {
            max-width: 1000px;
            margin: 30px auto;
            padding: 20px;
        }

        .table-container {
            overflow-x: auto;
            background: white;
            padding: 20px;
            border-radius: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #1769aa;
            color: white;
        }

        .back-button {
            display: inline-block;
            margin-bottom: 20px;
            color: #1769aa;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="page-container">

    <a href="dashboard.php" class="back-button">
        &larr; Back to Dashboard
    </a>

    <h1>Voted Students</h1>
    <p>Total students who have voted: <strong><?php echo count($votedStudents); ?></strong></p>

    <div class="table-container">

        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Student Number</th>
                    <th>Full Name</th>
                    <th>Date Voted</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($votedStudents) > 0): ?>

                    <?php foreach ($votedStudents as $index => $student): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><?php echo htmlspecialchars($student['student_number']); ?></td>
                            <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($student['voted_at']); ?></td>
                            <td>Voted</td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">No students have voted yet.</td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>

</body>
</html>
