
<?php
session_start();
require '../config/database.php';

// Admin access only
if (!isset($_SESSION['admin_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$error = '';
$success = '';

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $action = $_POST['action'] ?? '';

        // ADD STUDENT
        if ($action === 'add') {

            $studentNumber = trim($_POST['student_number'] ?? '');
            $fullName = trim($_POST['full_name'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($studentNumber === '' || $fullName === '' || $password === '') {
                $error = "Please complete all fields.";
            } elseif (strlen($password) < 6) {
                $error = "Password must contain at least 6 characters.";
            } else {
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO students
                        (student_number, full_name, password)
                        VALUES (?, ?, ?)
                    ");

                    $stmt->execute([
                        $studentNumber,
                        $fullName,
                        password_hash($password, PASSWORD_DEFAULT)
                    ]);

                    $success = "Student account successfully added.";

                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        $error = "That student number already exists.";
                    } else {
                        $error = "Unable to add student account.";
                    }
                }
            }
        }

        // EDIT STUDENT
        elseif ($action === 'edit') {

            $studentId = (int) ($_POST['student_id'] ?? 0);
            $studentNumber = trim($_POST['student_number'] ?? '');
            $fullName = trim($_POST['full_name'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($studentId <= 0 || $studentNumber === '' || $fullName === '') {
                $error = "Please complete the required fields.";
            } elseif ($password !== '' && strlen($password) < 6) {
                $error = "New password must contain at least 6 characters.";
            } else {
                try {
                    if ($password !== '') {
                        $stmt = $pdo->prepare("
                            UPDATE students
                            SET student_number = ?, full_name = ?, password = ?
                            WHERE student_id = ?
                        ");

                        $stmt->execute([
                            $studentNumber,
                            $fullName,
                            password_hash($password, PASSWORD_DEFAULT),
                            $studentId
                        ]);

                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE students
                            SET student_number = ?, full_name = ?
                            WHERE student_id = ?
                        ");

                        $stmt->execute([
                            $studentNumber,
                            $fullName,
                            $studentId
                        ]);
                    }

                    $success = "Student account successfully updated.";

                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        $error = "That student number already exists.";
                    } else {
                        $error = "Unable to update student account.";
                    }
                }
            }
        }

        // DELETE STUDENT
        elseif ($action === 'delete') {

            $studentId = (int) ($_POST['student_id'] ?? 0);

            if ($studentId <= 0) {
                $error = "Invalid student account.";
            } else {
                $stmt = $pdo->prepare("
                    DELETE FROM students
                    WHERE student_id = ?
                ");

                $stmt->execute([$studentId]);

                if ($stmt->rowCount() > 0) {
                    $success = "Student account successfully deleted.";
                } else {
                    $error = "Student account not found.";
                }
            }
        }
    }
}

// Get students
$stmt = $pdo->query("
    SELECT
        s.student_id,
        s.student_number,
        s.full_name,
        CASE
            WHEN v.vote_id IS NULL THEN 'Not Voted'
            ELSE 'Voted'
        END AS voting_status
    FROM students s
    LEFT JOIN votes v ON s.student_id = v.student_id
    ORDER BY s.student_id DESC
");

$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Management</title>

    <link rel="stylesheet" href="../css/style.css">

    <style>
        body {
            background: #f4f7fb;
        }

        .navigation {
            background: #0d4f87;
            padding: 16px 25px;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .navigation a,
        .navigation strong {
            color: white;
            text-decoration: none;
            margin-right: 15px;
        }

        .container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 20px;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
        }

        input {
            width: 100%;
            padding: 11px;
            margin: 8px 0 15px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }

        label {
            font-weight: bold;
        }

        button {
            padding: 10px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            color: white;
            background: #1769aa;
        }

        .edit-button {
            background: #1769aa;
        }

        .delete-button {
            background: #dc3545;
        }

        .message {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        .success {
            background: #d1e7dd;
            color: #0f5132;
        }

        .error {
            background: #f8d7da;
            color: #842029;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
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

        .voted {
            color: #198754;
            font-weight: bold;
        }

        .not-voted {
            color: #dc3545;
            font-weight: bold;
        }

        .edit-form {
            display: none;
            margin-top: 10px;
            padding: 12px;
            background: #f4f7fb;
            border-radius: 6px;
        }

        @media(max-width: 600px) {
            .container {
                padding: 12px;
            }
        }
    </style>
</head>

<body>

<nav class="navigation">
    <strong>Online Voting System</strong>

    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="students.php">Students</a>
        <a href="voted_students.php">Voted Students</a>
        <a href="../results.php">Results</a>
        <a href="../logout.php">Logout</a>
    </div>
</nav>

<div class="container">

    <h1>Student Management</h1>
    <p>Add, edit, and manage student accounts.</p>

    <?php if ($success): ?>
        <div class="message success">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="message error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <!-- ADD STUDENT -->
    <div class="card">

        <h2>Add New Student</h2>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <input type="hidden" name="action" value="add">

            <label>Student Number</label>
            <input type="text" name="student_number"
                   placeholder="Example: 2026-007" required>

            <label>Full Name</label>
            <input type="text" name="full_name"
                   placeholder="Enter full name" required>

            <label>Password</label>
            <input type="password" name="password"
                   placeholder="Enter password" minlength="6" required>

            <button type="submit">Add Student</button>

        </form>

    </div>

    <!-- STUDENT LIST -->
    <div class="card">

        <h2>Registered Students (<?php echo count($students); ?>)</h2>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Student Number</th>
                        <th>Full Name</th>
                        <th>Voting Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($students): ?>

                    <?php foreach ($students as $index => $student): ?>

                        <tr>
                            <td><?php echo $index + 1; ?></td>

                            <td>
                                <?php echo htmlspecialchars($student['student_number']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($student['full_name']); ?>
                            </td>

                            <td class="<?php echo $student['voting_status'] === 'Voted' ? 'voted' : 'not-voted'; ?>">
                                <?php echo htmlspecialchars($student['voting_status']); ?>
                            </td>

                            <td>
                                <button type="button"
                                        class="edit-button"
                                        onclick="toggleEdit(<?php echo (int) $student['student_id']; ?>)">
                                    Edit
                                </button>

                                <form method="POST" style="display:inline;"
                                      onsubmit="return confirm('Delete this student account? Any existing vote belonging to this student may also be deleted.');">

                                    <input type="hidden" name="csrf_token"
                                           value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                    <input type="hidden" name="action" value="delete">

                                    <input type="hidden" name="student_id"
                                           value="<?php echo (int) $student['student_id']; ?>">

                                    <button type="submit" class="delete-button">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>

                        <tr id="edit-<?php echo (int) $student['student_id']; ?>"
                            class="edit-form">

                            <td colspan="5">

                                <form method="POST">

                                    <input type="hidden" name="csrf_token"
                                           value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                    <input type="hidden" name="action" value="edit">

                                    <input type="hidden" name="student_id"
                                           value="<?php echo (int) $student['student_id']; ?>">

                                    <label>Student Number</label>
                                    <input type="text" name="student_number"
                                           value="<?php echo htmlspecialchars($student['student_number']); ?>"
                                           required>

                                    <label>Full Name</label>
                                    <input type="text" name="full_name"
                                           value="<?php echo htmlspecialchars($student['full_name']); ?>"
                                           required>

                                    <label>New Password (leave blank to keep current password)</label>
                                    <input type="password" name="password"
                                           minlength="6"
                                           placeholder="Enter new password">

                                    <button type="submit">Save Changes</button>

                                </form>

                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">No students registered yet.</td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<script>
function toggleEdit(id) {
    const row = document.getElementById('edit-' + id);

    row.style.display =
        row.style.display === 'table-row' ? 'none' : 'table-row';
}
</script>

</body>
</html>
