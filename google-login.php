<?php
// google-login.php
session_start();
include_once 'includes/db.php';

require_once 'vendor/autoload.php';

// ============================================================
//  PASTE YOUR GOOGLE CREDENTIALS HERE
// ============================================================
$clientID     = '626784746781-6nj3m70rfmam7c3ro8v0v0i4sgg4jhul.apps.googleusercontent.com';
$clientSecret = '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';
$redirectUri  = 'http://localhost/adaberan/google-login.php';
// ============================================================

$client = new Google_Client();
$client->setClientId($clientID);
$client->setClientSecret($clientSecret);
$client->setRedirectUri($redirectUri);
$client->addScope("email");
$client->addScope("profile");

// Step 2: Google redirects back with ?code=...
if (isset($_GET['code'])) {

    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);

    if (isset($token['error'])) {
        die('Google OAuth error: ' . htmlspecialchars($token['error_description'] ?? $token['error']));
    }

    // Pass the FULL token array (not just access_token string) — required by apiclient v2+
    $client->setAccessToken($token);

    // Get user info from Google
    $google_oauth        = new Google\Service\Oauth2($client);
    $google_account_info = $google_oauth->userinfo->get();

    $email               = $google_account_info->email;
    $name                = $google_account_info->name;
    $google_id           = $google_account_info->id;

    // Check if user already exists
    $safe_email = $conn->real_escape_string($email);
    $result     = $conn->query("SELECT * FROM users WHERE email='$safe_email' LIMIT 1");

    if ($result->num_rows === 1) {
        // Existing user — log them in
        $user = $result->fetch_assoc();
    } else {
        // New user — register automatically
        $safe_name     = $conn->real_escape_string($name);
        $random_pass   = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        $conn->query("INSERT INTO users (full_name, email, password, phone, address, district, city, role, created_at)
                      VALUES ('$safe_name', '$safe_email', '$random_pass', NULL, '', '', '', 'user', NOW())");
        $user_id = $conn->insert_id;
        $result  = $conn->query("SELECT * FROM users WHERE id='$user_id' LIMIT 1");
        $user    = $result->fetch_assoc();
    }

    // Set session
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['lang']      = $_SESSION['lang'] ?? 'en';

    header('Location: index.php');
    exit;

} else {
    // Step 1: Redirect user to Google's consent screen
    header('Location: ' . $client->createAuthUrl());
    exit;
}
