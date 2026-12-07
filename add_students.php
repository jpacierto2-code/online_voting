
<?php
require 'config/database.php';

// Student accounts
$students = [
    [
        'student_number' => '2026-002',
        'full_name' => 'Wahiv Paquibot',
        'password' => 'wahiv123'
    ],
    [
        'student_number' => '2026-003',
        'full_name' => 'John Paul Acierto',
        'password' => 'johnpaul123'
    ],
    [
        'student_number' => '2026-004',
        'full_name' => 'Xander Dayrit',
        'password' => 'xander123'
    ],
    [
        'student_number' => '2026-005',
        'full_name' => 'Jerryco Araes',
        'password' => 'jerryco123'
    ],
    [
        'student_number' => '2026-006',
        'full_name' => 'Karl Ando',
        'password' => 'karl123'
    ]
];

$inserted = 0;
$skipped = 0;

foreach ($students as $student) {

    // Check if student already exists
    $check = $pdo->prepare(
        "SELECT student_id FROM students WHERE student_number = ?"
    );

    $check->execute([$student['student_number']]);

    if ($check->fetch()) {
        echo htmlspecialchars($student['student_number']) .
             " already exists. Skipped.<br>";

        $skipped++;
        continue;
    }

    // Hash password
    $hashedPassword = password_hash(
        $student['password'],
        PASSWORD_DEFAULT
    );

    // Insert student
    $stmt = $pdo->prepare("
        INSERT INTO students (student_number, full_name, password)
        VALUES (?, ?, ?)
    ");

    $stmt->execute([
        $student['student_number'],
        $student['full_name'],
        $hashedPassword
    ]);

    echo "Created: " .
         htmlspecialchars($student['full_name']) .
         " (" .
         htmlspecialchars($student['student_number']) .
         ")<br>";

    $inserted++;
}

echo "<hr>";
echo "Successfully added: " . $inserted . "<br>";
echo "Skipped existing accounts: " . $skipped;
?>
