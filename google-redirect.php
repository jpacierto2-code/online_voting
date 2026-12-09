
<?php
session_start();

require_once __DIR__ . '/vendor/autoload.php';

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

$client->setPrompt('select_account');

// Generate a random state to protect the OAuth flow
$state = bin2hex(random_bytes(32));

$_SESSION['google_oauth_state'] = $state;

$client->setState($state);

// Redirect to Google
$authUrl = $client->createAuthUrl();

header('Location: ' . $authUrl);
exit();
// Generate a random state to protect the OAuth flow
// Generate a random state to protect the OAuth flow
