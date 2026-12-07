
<?php
session_start();

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config/database.php';

function loginError($message)
{
    $_SESSION['login_error'] = $message;

    header("Location: login.php");
    exit();
}

// Check Google's response
if (isset($_GET['error'])) {
    loginError("Google login was cancelled or denied.");
}

// Validate OAuth state
$receivedState = $_GET['state'] ?? '';
$storedState = $_SESSION['google_oauth_state'] ?? '';

unset($_SESSION['google_oauth_state']);

if (
    empty($receivedState) ||
    empty($storedState) ||
    !hash_equals($storedState, $receivedState)
) {
    loginError("Invalid Google login request. Please try again.");
}

// Check authorization code
if (empty($_GET['code'])) {
    loginError("Google authorization code is missing.");
}

try {

    // Configure Google client
    $client = new Google\Client();

    $client->setAuthConfig(
        __DIR__ . '/config/google-oauth.json'
    );

    $client->setRedirectUri(
        'http://localhost/online_voting/google-callback.php'
    );

    $client->setScopes([
        'openid',
        'email',
        'profile'
    ]);

    // Exchange authorization code for token
    $token = $client->fetchAccessTokenWithAuthCode(
        $_GET['code']
    );

    if (
        isset($token['error']) ||
        empty($token['id_token'])
    ) {
        loginError("Unable to verify your Google account.");
    }

    // Verify Google's ID token
    $payload = $client->verifyIdToken($token['id_token']);

    if (!$payload) {
        loginError("Google account verification failed.");
    }

    // Verify email
    $email = $payload['email'] ?? '';
    $emailVerified = $payload['email_verified'] ?? false;

    if (
        empty($email) ||
        $emailVerified !== true
    ) {
        loginError("Please use a verified Google email address.");
    }

    // Find registered student using Google email
$stmt = $pdo->prepare("
    SELECT student_id, student_number, full_name, email
    FROM students
    WHERE LOWER(TRIM(email)) = LOWER(TRIM(?))
    LIMIT 1
");

$stmt->execute([$email]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    die("Your Google email is not registered. Please contact the administrator.");
}

    $stmt->execute([$email]);

    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    // Do not automatically register unknown Google accounts
    if (!$student) {
        loginError(
            "Your Google email is not registered. Please contact the administrator."
        );
    }

    // Create student session
    session_regenerate_id(true);

    $_SESSION['student_id'] = $student['student_id'];
    $_SESSION['student_number'] = $student['student_number'];
    $_SESSION['full_name'] = $student['full_name'];
    $_SESSION['role'] = 'student';

    // Redirect to voting page
    header("Location: vote.php");
    exit();

} catch (Throwable $e) {

    error_log("Google OAuth Error: " . $e->getMessage());

    loginError("Google login failed. Please try again.");

}
