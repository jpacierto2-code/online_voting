
<?php
require_once 'config/database.php';

// Reset student account
$studentPassword = password_hash("student123", PASSWORD_DEFAULT);

$stmt = $pdo->prepare("
    UPDATE students
    SET password = ?
    WHERE student_number = ?
");

$stmt->execute([$studentPassword, "2026-001"]);

if ($stmt->rowCount() === 0) {
    $check = $pdo->prepare("
        SELECT student_id FROM students
        WHERE student_number = ?
    ");
    $check->execute(["2026-001"]);

    if (!$check->fetch()) {
        $stmt = $pdo->prepare("
            INSERT INTO students
            (student_number, password, full_name)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([
            "2026-001",
            $studentPassword,
            "Sample Student"
        ]);
    }
}

// Reset admin account
$adminPassword = password_hash("admin123", PASSWORD_DEFAULT);

$stmt = $pdo->prepare("
    UPDATE admins
    SET password = ?
    WHERE username = ?
");

$stmt->execute([$adminPassword, "admin"]);

if ($stmt->rowCount() === 0) {
    $check = $pdo->prepare("
        SELECT admin_id FROM admins
        WHERE username = ?
    ");
    $check->execute(["admin"]);

    if (!$check->fetch()) {
        $stmt = $pdo->prepare("
            INSERT INTO admins (username, password)
            VALUES (?, ?)
        ");
        $stmt->execute(["admin", $adminPassword]);
    }
}

echo "Accounts successfully reset!";
?>
